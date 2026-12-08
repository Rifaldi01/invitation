<?php

namespace App\Http\Controllers;

use App\Models\InvitationTemplate;
use App\Models\SubscriptionPlan;
use App\Models\WeddingInvitation;
use App\Services\BlockRenderer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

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

        // Semua template published ditampilkan. Paket menentukan template mana yang dapat dipilih.
        $canUsePremium = (bool) ($plan?->premium_templates ?? false);
        $freeTemplateLimit = (int) ($plan?->template_limit ?? 3);
        $availableTemplateIds = $canUsePremium
            ? $templates->pluck('id')->all()
            : $templates->where('is_premium', false)->sortBy('id')->take($freeTemplateLimit)->pluck('id')->all();

        return view('builder.create', compact(
            'templates',
            'availableTemplateIds',
            'canUsePremium',
            'freeTemplateLimit'
        ));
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
            'template_id' => ['nullable', 'exists:invitation_templates,id'],
        ]);

        $plan = $this->activePlan($request->user()->id);
        $template = ! empty($data['template_id'])
            ? InvitationTemplate::where('is_published', true)->findOrFail($data['template_id'])
            : null;

        if ($template) {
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

        // Snapshot schema: perubahan template master tidak mengubah undangan yang telah dibuat.
        $schema = $template?->schema ?? [];
        $sections = $schema['sections'] ?? $this->defaultSections();
        $blocks = $schema['blocks'] ?? [];

        $invitation = WeddingInvitation::create([
            'user_id' => $request->user()->id,
            'template_id' => $template?->id,
            'slug' => $slug,
            'groom_name' => $data['groom_name'],
            'bride_name' => $data['bride_name'],
            'title' => $data['groom_name'].' & '.$data['bride_name'],
            'sections' => $sections,
            'blocks' => $blocks,
            'design_settings' => $schema['settings'] ?? [],
            'content' => ['welcome' => 'Dengan penuh sukacita, kami mengundang Anda untuk hadir di hari bahagia kami.'],
            'expires_at' => $expiresAt,
        ]);

        return redirect()->route('builder.edit', $invitation)
            ->with('success', 'Undangan berhasil dibuat menggunakan template '.$template?->name.'. Silakan sesuaikan kontennya.');
    }

    public function edit(Request $request, WeddingInvitation $invitation)
    {
        abort_unless($invitation->user_id === $request->user()->id, 403);
        $templates = InvitationTemplate::where('is_published', true)->get();

        return view('builder.edit', compact('invitation', 'templates'));
    }

    public function update(Request $request, WeddingInvitation $invitation)
    {
        abort_unless($invitation->user_id === $request->user()->id, 403);
        $data = $request->validate([
            'groom_name' => ['required', 'string', 'max:80'],
            'bride_name' => ['required', 'string', 'max:80'],
            'content' => ['nullable', 'array'],
            'sections_json' => ['nullable', 'string'],
            'template_id' => ['nullable', 'exists:invitation_templates,id'],
            'status' => ['nullable', 'in:draft,published'],
        ]);

        $base = Str::slug($data['groom_name'].'-'.$data['bride_name']) ?: 'undangan';
        $slug = $base;
        $n = 2;
        while (WeddingInvitation::where('slug', $slug)->where('id', '!=', $invitation->id)->exists()) {
            $slug = $base.'-'.$n++;
        }

        if (! empty($data['sections_json'])) {
            $sections = json_decode($data['sections_json'], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($sections)) {
                $data['sections'] = $sections;
            }
        }
        unset($data['sections_json']);

        // Jangan mengganti template_id dari halaman edit biasa: undangan sudah memiliki snapshot.
        unset($data['template_id']);

        $invitation->fill($data);
        $invitation->slug = $slug;
        $invitation->title = $data['groom_name'].' & '.$data['bride_name'];

        if (($data['status'] ?? null) === 'published') {
            abort_if($invitation->expires_at && $invitation->expires_at->isPast(), 403, 'Masa aktif undangan telah berakhir.');
            $invitation->published_at ??= now();
        }

        $invitation->save();

        return back()->with('success', 'Perubahan undangan berhasil disimpan.');
    }

    public function show(string $slug)
    {
        $invitation = WeddingInvitation::with('template')->where('slug', $slug)->firstOrFail();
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

    private function defaultSections(): array
    {
        return [
            ['id' => (string) Str::uuid(), 'type' => 'hero', 'label' => 'Pembuka', 'visible' => true],
            ['id' => (string) Str::uuid(), 'type' => 'couple', 'label' => 'Mempelai', 'visible' => true],
            ['id' => (string) Str::uuid(), 'type' => 'event', 'label' => 'Detail Acara', 'visible' => true],
            ['id' => (string) Str::uuid(), 'type' => 'gallery', 'label' => 'Galeri', 'visible' => true],
            ['id' => (string) Str::uuid(), 'type' => 'rsvp', 'label' => 'RSVP', 'visible' => true],
        ];
    }
}
