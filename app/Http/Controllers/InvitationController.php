<?php

namespace App\Http\Controllers;

use App\Models\InvitationTemplate;
use App\Models\SubscriptionPlan;
use App\Models\WeddingInvitation;
use App\Services\BlockRenderer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InvitationController extends Controller
{
    public function index(Request $request)
    {
        $invitations = WeddingInvitation::where('user_id', $request->user()->id)->latest()->get();

        return view('builder.index', compact('invitations'));
    }

    public function create(Request $request)
    {
        $plan = $this->activePlan($request->user()->id);
        $templates = InvitationTemplate::where('is_published', true)->orderByDesc('created_at')->get();

        $canUsePremium = (bool) ($plan?->premium_templates ?? false);
        $freeTemplateLimit = (int) ($plan?->template_limit ?? 3);
        $availableTemplateIds = $canUsePremium
            ? $templates->pluck('id')->all()
            : $templates->where('is_premium', false)->sortBy('id')->take($freeTemplateLimit)->pluck('id')->all();

        return view('builder.create', compact('templates', 'availableTemplateIds', 'canUsePremium', 'freeTemplateLimit'));
    }

    public function previewTemplate(InvitationTemplate $template, BlockRenderer $renderer)
    {
        abort_unless($template->is_published, 404);

        return view('builder.template-preview', compact('template', 'renderer'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'groom_name' => ['required', 'string', 'max:80'],
            'bride_name' => ['required', 'string', 'max:80'],
            'template_id' => ['required', 'integer', 'exists:invitation_templates,id'],
        ]);

        $plan = $this->activePlan($request->user()->id);
        $template = InvitationTemplate::where('is_published', true)->findOrFail($data['template_id']);

        if ($template->is_premium && ! ($plan?->premium_templates ?? false)) {
            return back()->withErrors(['template_id' => 'Template ini hanya tersedia untuk paket premium.'])->withInput();
        }

        if (! ($plan?->premium_templates ?? false) && ! $template->is_premium) {
            $allowed = InvitationTemplate::where('is_published', true)
                ->where('is_premium', false)
                ->orderBy('id')
                ->limit($plan?->template_limit ?? 3)
                ->pluck('id')
                ->all();

            if (! in_array($template->id, $allowed, true)) {
                return back()->withErrors(['template_id' => 'Template tidak tersedia pada paket Anda.'])->withInput();
            }
        }

        $slugBase = Str::slug($data['groom_name'].'-'.$data['bride_name']) ?: 'undangan';
        $slug = $slugBase;
        $n = 2;
        while (WeddingInvitation::where('slug', $slug)->exists()) {
            $slug = $slugBase.'-'.$n++;
        }

        $expiresAt = now()->addDays($plan?->duration_days ?? 7);
        if (($plan?->duration_months ?? 0) > 0) {
            $expiresAt = now()->addMonths($plan->duration_months);
        }

        // Simpan snapshot lengkap. Perubahan template Master tidak mengubah undangan yang sudah dibuat.
        $schema = $template->schema ?? ['version' => 2, 'settings' => [], 'blocks' => []];
        $blocks = is_array($schema['blocks'] ?? null) ? $schema['blocks'] : [];

        $invitation = WeddingInvitation::create([
            'user_id' => $request->user()->id,
            'template_id' => $template->id,
            'slug' => $slug,
            'groom_name' => $data['groom_name'],
            'bride_name' => $data['bride_name'],
            'title' => $data['groom_name'].' & '.$data['bride_name'],
            'sections' => $schema['sections'] ?? [],
            'blocks' => $blocks,
            'design_settings' => $schema['settings'] ?? [],
            'template_snapshot' => [
                'template_id' => $template->id,
                'template_name' => $template->name,
                'template_slug' => $template->slug,
                'schema' => $schema,
                'captured_at' => now()->toIso8601String(),
            ],
            'content' => ['welcome' => 'Dengan penuh sukacita, kami mengundang Anda untuk hadir di hari bahagia kami.'],
            'expires_at' => $expiresAt,
        ]);

        return redirect()->route('builder.edit', $invitation)
            ->with('success', 'Undangan berhasil dibuat menggunakan template '.$template->name.'. Silakan sesuaikan kontennya.');
    }

    public function edit(Request $request, WeddingInvitation $invitation)
    {
        abort_unless($invitation->user_id === $request->user()->id, 403);

        // Kompatibilitas untuk undangan lama yang dibuat sebelum snapshot tersedia.
        if (! $invitation->template_snapshot && $invitation->template_id) {
            $template = InvitationTemplate::find($invitation->template_id);
            if ($template) {
                $schema = $template->schema ?? [];
                $invitation->template_snapshot = [
                    'template_id' => $template->id,
                    'template_name' => $template->name,
                    'template_slug' => $template->slug,
                    'schema' => $schema,
                    'captured_at' => $invitation->created_at?->toIso8601String(),
                ];
                if (empty($invitation->blocks)) {
                    $invitation->blocks = $schema['blocks'] ?? [];
                }
            }
        }

        $renderer = app(BlockRenderer::class);

        return view('builder.edit', compact('invitation', 'renderer'));
    }

    public function update(Request $request, WeddingInvitation $invitation)
    {
        abort_unless($invitation->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'groom_name' => ['required', 'string', 'max:80'],
            'bride_name' => ['required', 'string', 'max:80'],
            'blocks_json' => ['nullable', 'string', 'max:2000000'],
            'status' => ['nullable', 'in:draft,published'],
        ]);

        $base = Str::slug($data['groom_name'].'-'.$data['bride_name']) ?: 'undangan';
        $slug = $base;
        $n = 2;
        while (WeddingInvitation::where('slug', $slug)->where('id', '!=', $invitation->id)->exists()) {
            $slug = $base.'-'.$n++;
        }

        if (! empty($data['blocks_json'])) {
            try {
                $incoming = json_decode($data['blocks_json'], true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                throw ValidationException::withMessages(['blocks_json' => 'Data blok undangan tidak valid.']);
            }

            if (! is_array($incoming)) {
                throw ValidationException::withMessages(['blocks_json' => 'Format blok undangan tidak valid.']);
            }

            $invitation->blocks = $this->applyPermittedBlockChanges($invitation, $incoming);
        }

        $invitation->groom_name = $data['groom_name'];
        $invitation->bride_name = $data['bride_name'];
        $invitation->title = $data['groom_name'].' & '.$data['bride_name'];
        $invitation->slug = $slug;

        if (($data['status'] ?? null) === 'published') {
            abort_if($invitation->expires_at && $invitation->expires_at->isPast(), 403, 'Masa aktif undangan telah berakhir.');
            $invitation->published_at ??= now();
            $invitation->status = 'published';
        } elseif (($data['status'] ?? null) === 'draft') {
            $invitation->status = 'draft';
        }

        $invitation->save();

        return back()->with('success', 'Perubahan undangan berhasil disimpan.');
    }

    /**
     * Apply only the properties explicitly permitted by the Master.
     * Block identity, type, order, visibility and all unapproved fields remain server-controlled.
     */
    private function applyPermittedBlockChanges(WeddingInvitation $invitation, array $incoming): array
    {
        $original = is_array($invitation->blocks) ? $invitation->blocks : [];
        if (count($incoming) !== count($original)) {
            throw ValidationException::withMessages(['blocks_json' => 'Struktur template tidak boleh ditambah atau dikurangi dari editor User.']);
        }

        $incomingById = collect($incoming)->keyBy(fn ($block) => is_array($block) ? (string) ($block['id'] ?? '') : '');
        $updated = [];

        foreach ($original as $index => $block) {
            $id = (string) ($block['id'] ?? '');
            $submitted = $incomingById->get($id);
            if (! is_array($submitted)) {
                throw ValidationException::withMessages(['blocks_json' => 'Blok template tidak boleh dihapus atau diganti.']);
            }

            $permissions = is_array($block['permissions'] ?? null) ? $block['permissions'] : [];
            $content = is_array($block['content'] ?? null) ? $block['content'] : [];
            $submittedContent = is_array($submitted['content'] ?? null) ? $submitted['content'] : [];

            if (($permissions['user_can_edit_text'] ?? false) === true) {
                foreach ($submittedContent as $key => $value) {
                    if (in_array($key, ['media_id', 'items'], true)) {
                        continue;
                    }
                    if (array_key_exists($key, $content) && (is_scalar($value) || $value === null)) {
                        $content[$key] = $value;
                    }
                }
            }

            if (($permissions['user_can_replace_image'] ?? false) === true) {
                if (array_key_exists('media_id', $submittedContent)) {
                    $content['media_id'] = is_numeric($submittedContent['media_id']) ? (int) $submittedContent['media_id'] : null;
                }
                if (($block['type'] ?? '') === 'gallery' && is_array($submittedContent['items'] ?? null)) {
                    $content['items'] = array_slice(array_map(function ($item) {
                        return [
                            'media_id' => is_array($item) && is_numeric($item['media_id'] ?? null) ? (int) $item['media_id'] : null,
                            'alt' => is_array($item) && is_string($item['alt'] ?? null) ? Str::limit($item['alt'], 160) : '',
                            'url' => null,
                        ];
                    }, $submittedContent['items']), 0, 30);
                }
            }

            $style = is_array($block['style'] ?? null) ? $block['style'] : [];
            $submittedStyle = is_array($submitted['style'] ?? null) ? $submitted['style'] : [];

            if (($permissions['user_can_change_color'] ?? false) === true
                && is_string($submittedStyle['color'] ?? null)
                && preg_match('/^#[0-9a-fA-F]{6}$/', $submittedStyle['color'])) {
                $style['color'] = $submittedStyle['color'];
            }

            if (($permissions['user_can_change_alignment'] ?? false) === true
                && in_array($submittedStyle['align'] ?? null, ['left', 'center', 'right'], true)) {
                $style['align'] = $submittedStyle['align'];
            }

            $block['content'] = $content;
            $block['style'] = $style;
            $updated[] = $block;
        }

        return $updated;
    }

    public function show(string $slug)
    {
        $invitation = WeddingInvitation::where('slug', $slug)->firstOrFail();
        abort_unless($invitation->status === 'published' && (! $invitation->expires_at || $invitation->expires_at->isFuture()), 404);
        $renderer = app(BlockRenderer::class);

        return view('invitations.show', compact('invitation', 'renderer'));
    }

    private function activePlan(int $userId): ?SubscriptionPlan
    {
        $subscription = \DB::table('user_subscriptions')
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->where('ends_at', '>', now())
            ->latest('ends_at')
            ->first();

        return $subscription
            ? SubscriptionPlan::find($subscription->plan_id)
            : SubscriptionPlan::where('code', 'free')->first();
    }
}
