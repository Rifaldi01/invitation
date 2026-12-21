<?php

namespace App\Http\Controllers;

use App\Models\CmsMedia;
use App\Models\InvitationTemplate;
use App\Models\InvitationRecipient;
use App\Models\SubscriptionPlan;
use App\Models\WeddingInvitation;
use App\Services\BlockRenderer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class InvitationController extends Controller
{
    public function index(Request $request)
    {
        $invitations = WeddingInvitation::where('user_id', $request->user()->id)->latest()->get();

        return view('builder.index', compact('invitations'));
    }

    public function destroy(Request $request, WeddingInvitation $invitation)
    {
        // Undangan hanya boleh dihapus oleh pemiliknya.
        abort_unless((int) $invitation->user_id === (int) $request->user()->id, 404);

        $mediaPaths = DB::transaction(function () use ($invitation, $request) {
            $media = CmsMedia::query()
                ->where('uploaded_by', $request->user()->id)
                ->where('metadata->invitation_id', $invitation->id)
                ->get(['id', 'file_path']);

            $paths = $media->pluck('file_path')->filter()->values()->all();

            // Hapus penerima dan media terkait agar tidak meninggalkan data yatim.
            $invitation->recipients()->delete();
            if ($media->isNotEmpty()) {
                CmsMedia::whereIn('id', $media->pluck('id'))->delete();
            }
            $invitation->delete();

            return $paths;
        });

        foreach ($mediaPaths as $path) {
            Storage::disk('public')->delete($path);
        }

        return redirect()->route('dashboard')->with('success', 'Undangan berhasil dihapus.');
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

        if ((int) data_get($invitation->template_snapshot, 'schema.settings.user_permissions_version', 0) < 1) {
            $invitation->blocks = $this->withLegacyEditablePermissions(
                is_array($invitation->blocks) ? $invitation->blocks : []
            );
        }
        $invitation->blocks = $this->syncBackgroundPermissionsFromMaster(
            $invitation,
            is_array($invitation->blocks) ? $invitation->blocks : []
        );

        $renderer = app(BlockRenderer::class);

        return view('builder.edit', compact('invitation', 'renderer'));
    }

    public function uploadMedia(Request $request, WeddingInvitation $invitation)
    {
        abort_unless($invitation->user_id === $request->user()->id, 403);

        $purpose = $request->input('purpose');
        abort_unless(in_array($purpose, ['image', 'gallery', 'audio', 'video', 'file', 'gift_qris_1', 'gift_qris_2', 'section_background', 'card_background', 'wedding_event_background'], true), 422, 'Jenis media tidak valid.');

        $allowedBlockTypes = match ($purpose) {
            'gift_qris_1', 'gift_qris_2' => ['modal'],
            'section_background' => ['section'],
            'card_background' => ['card'],
            'wedding_event_background' => ['wedding_event'],
            'image', 'gallery' => ['image', 'gallery'],
            'audio' => ['audio'],
            'video' => ['video'],
            'file' => ['file'],
        };

        $uploadBlocks = is_array($invitation->blocks) ? $invitation->blocks : [];
        if ((int) data_get($invitation->template_snapshot, 'schema.settings.user_permissions_version', 0) < 1) {
            $uploadBlocks = $this->withLegacyEditablePermissions($uploadBlocks);
        }
        $uploadBlocks = $this->syncBackgroundPermissionsFromMaster($invitation, $uploadBlocks);

        if (! $this->canUploadPurpose($uploadBlocks, $allowedBlockTypes, $purpose)) {
            abort(403, 'Master belum mengizinkan penambahan atau penggantian media jenis ini.');
        }

        if (in_array($purpose, ['section_background', 'card_background', 'wedding_event_background'], true)) {
            $targetId = (string) $request->input('block_id', '');
            $target = $this->findBlockById($uploadBlocks, $targetId);
            $expectedType = match ($purpose) { 'section_background' => 'section', 'card_background' => 'card', default => 'wedding_event' };
            abort_unless($target && ($target['type'] ?? '') === $expectedType, 422, 'Komponen tujuan tidak ditemukan.');
            $targetPermissions = is_array($target['permissions'] ?? null) ? $target['permissions'] : [];
            abort_unless(($targetPermissions['user_can_change_background'] ?? false) === true, 403, 'Master belum mengizinkan perubahan background.');
        }

        if ($purpose === 'gallery') {
            $targetId = (string) $request->input('block_id', '');
            $findTarget = function (array $blocks) use (&$findTarget, $targetId): ?array {
                foreach ($blocks as $candidate) {
                    if (! is_array($candidate)) continue;
                    if ((string) ($candidate['id'] ?? '') === $targetId) return $candidate;
                    $nested = $findTarget(is_array($candidate['children'] ?? null) ? $candidate['children'] : []);
                    if ($nested !== null) return $nested;
                }
                return null;
            };
            $target = $findTarget($uploadBlocks);
            abort_unless($target && ($target['type'] ?? '') === 'gallery', 422, 'Blok galeri tidak ditemukan.');
            $targetContent = is_array($target['content'] ?? null) ? $target['content'] : [];
            $maxImages = max(1, min(30, (int) ($targetContent['max_images'] ?? 5)));
            $currentImages = is_array($targetContent['items'] ?? null) ? count($targetContent['items']) : 0;
            $pendingImages = \App\Models\CmsMedia::where('uploaded_by', $request->user()->id)
                ->whereJsonContains('metadata->invitation_id', $invitation->id)
                ->whereJsonContains('metadata->block_id', $targetId)
                ->count();
            abort_if(($currentImages + $pendingImages) >= $maxImages, 422, 'Batas maksimal '.$maxImages.' foto untuk galeri ini sudah tercapai.');
        }

        $rules = match ($purpose) {
            'gift_qris_1', 'gift_qris_2', 'image', 'gallery', 'section_background', 'card_background', 'wedding_event_background' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240'],
            'audio' => ['required', 'file', 'mimes:mp3,wav,ogg,m4a,aac', 'max:51200'],
            'video' => ['required', 'file', 'mimes:mp4,webm,mov', 'max:51200'],
            'file' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx', 'max:20480'],
        };

        $validated = $request->validate(['file' => $rules]);
        $file = $validated['file'];
        $fileType = in_array($purpose, ['gift_qris_1', 'gift_qris_2', 'gallery', 'section_background', 'card_background', 'wedding_event_background'], true) ? 'image' : ($purpose === 'file' ? 'document' : $purpose);
        $path = $file->store('invitations/'.$invitation->id.'/'.$fileType, 'public');

        $media = CmsMedia::create([
            'uploaded_by' => $request->user()->id,
            'name' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'original_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'file_type' => $fileType,
            'file_size' => $file->getSize(),
            'metadata' => ['extension' => strtolower($file->getClientOriginalExtension()), 'invitation_id' => $invitation->id, 'block_id' => in_array($purpose, ['gallery', 'section_background', 'card_background', 'wedding_event_background'], true) ? (string) $request->input('block_id') : null, 'upload_session' => $purpose === 'gallery' ? (string) $request->input('upload_session') : null],
        ]);

        return response()->json([
            'id' => $media->id,
            'name' => $media->name,
            'url' => $media->url,
            'type' => $media->file_type,
            'mime_type' => $media->mime_type,
        ], 201);
    }

    /**
     * Older templates were normalized with all user permissions set to false.
     * Migrate those legacy defaults once to content-only editing; Master can
     * explicitly lock an element after opening and saving the template again.
     */
    private function withLegacyEditablePermissions(array $blocks): array
    {
        $mediaTypes = ['image', 'gallery', 'audio', 'video', 'file'];
        $layoutTypes = ['section', 'container', 'row', 'column', 'card', 'columns', 'divider', 'spacer'];

        foreach ($blocks as &$block) {
            if (! is_array($block)) {
                continue;
            }

            $type = $block['type'] ?? '';
            $permissions = is_array($block['permissions'] ?? null) ? $block['permissions'] : [];
            $permissions['user_can_edit_text'] = ! in_array($type, $layoutTypes, true);
            $permissions['user_can_replace_image'] = in_array($type, $mediaTypes, true);
            $permissions['user_can_add_section'] = false;
            $permissions['user_can_delete_section'] = false;
            $permissions['user_allowed_blocks'] = [];
            $block['permissions'] = $permissions;

            $children = is_array($block['children'] ?? null) ? $block['children'] : [];
            $block['children'] = $this->withLegacyEditablePermissions($children);
        }
        unset($block);

        return $blocks;
    }

    /**
     * Refresh layout-edit permissions from the latest Master template.
     * Invitation content, styles, block order and structure remain snapshot-based.
     */
    private function syncBackgroundPermissionsFromMaster(WeddingInvitation $invitation, array $blocks): array
    {
        if (! $invitation->template_id) return $blocks;

        $template = InvitationTemplate::find($invitation->template_id);
        $masterBlocks = is_array($template?->schema) ? ($template->schema['blocks'] ?? []) : [];
        if (! is_array($masterBlocks)) return $blocks;

        $permissionById = [];
        $indexPermissions = function (array $items) use (&$indexPermissions, &$permissionById): void {
            foreach ($items as $item) {
                if (! is_array($item)) continue;
                $id = (string) ($item['id'] ?? '');
                if ($id !== '' && in_array($item['type'] ?? '', ['section', 'card', 'wedding_event'], true)) {
                    $permissions = is_array($item['permissions'] ?? null) ? $item['permissions'] : [];
                    $permissionById[$id] = [
                        'user_can_change_background' => ($permissions['user_can_change_background'] ?? false) === true,
                        'user_can_change_radius' => ($permissions['user_can_change_radius'] ?? false) === true,
                        'user_can_change_spacing' => ($permissions['user_can_change_spacing'] ?? false) === true,
                    ];
                }
                $children = is_array($item['children'] ?? null) ? $item['children'] : [];
                $indexPermissions($children);
            }
        };
        $indexPermissions($masterBlocks);

        $applyPermissions = function (array $items) use (&$applyPermissions, $permissionById): array {
            foreach ($items as &$item) {
                if (! is_array($item)) continue;
                $id = (string) ($item['id'] ?? '');
                if (array_key_exists($id, $permissionById) && in_array($item['type'] ?? '', ['section', 'card', 'wedding_event'], true)) {
                    $item['permissions'] = is_array($item['permissions'] ?? null) ? $item['permissions'] : [];
                    foreach ($permissionById[$id] as $permissionKey => $allowed) {
                        $item['permissions'][$permissionKey] = $allowed;
                    }
                }
                $children = is_array($item['children'] ?? null) ? $item['children'] : [];
                $item['children'] = $applyPermissions($children);
            }
            unset($item);
            return $items;
        };

        return $applyPermissions($blocks);
    }

    private function findBlockById(array $blocks, string $targetId): ?array
    {
        foreach ($blocks as $block) {
            if (! is_array($block)) continue;
            if ((string) ($block['id'] ?? '') === $targetId) return $block;
            $found = $this->findBlockById(is_array($block['children'] ?? null) ? $block['children'] : [], $targetId);
            if ($found !== null) return $found;
        }
        return null;
    }

    private function canUploadPurpose(array $blocks, array $allowedBlockTypes, string $purpose): bool
    {
        foreach ($blocks as $block) {
            if (! is_array($block)) {
                continue;
            }

            $permissions = is_array($block['permissions'] ?? null) ? $block['permissions'] : [];
            $type = $block['type'] ?? '';
            $content = is_array($block['content'] ?? null) ? $block['content'] : [];

            if (in_array($purpose, ['section_background', 'card_background', 'wedding_event_background'], true)) {
                $expectedType = match ($purpose) { 'section_background' => 'section', 'card_background' => 'card', default => 'wedding_event' };
                $allowed = $type === $expectedType && ($permissions['user_can_change_background'] ?? false) === true;
            } elseif (in_array($purpose, ['gift_qris_1', 'gift_qris_2'], true)) {
                $giftMethods = is_array($content['allowed_methods'] ?? null) ? $content['allowed_methods'] : ['qris', 'bank'];
                $allowed = $type === 'modal' && in_array('modal', $allowedBlockTypes, true) && in_array('qris', $giftMethods, true);
            } else {
                $allowed = $type === $purpose
                    && in_array($type, $allowedBlockTypes, true)
                    && (($permissions['user_can_replace_image'] ?? true) === true);
            }

            if ($allowed) {
                return true;
            }

            if ($this->canUploadPurpose(
                is_array($block['children'] ?? null) ? $block['children'] : [],
                $allowedBlockTypes,
                $purpose
            )) {
                return true;
            }
        }

        return false;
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

        // Keep personal URLs valid after a guest list has been generated.
        if ($invitation->recipients()->exists()) {
            $slug = $invitation->slug;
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
     * Merge the user's changes into the immutable Master template structure.
     * Existing block identity/type/order/style remain protected unless explicitly permitted.
     */
    private function applyPermittedBlockChanges(WeddingInvitation $invitation, array $incoming): array
    {
        $original = is_array($invitation->blocks) ? $invitation->blocks : [];
        if ((int) data_get($invitation->template_snapshot, 'schema.settings.user_permissions_version', 0) < 1) {
            $original = $this->withLegacyEditablePermissions($original);
        }
        $original = $this->syncBackgroundPermissionsFromMaster($invitation, $original);

        return $this->mergeBlockList($original, $incoming, [], (int) $invitation->user_id);
    }

    private function mergeBlockList(array $original, array $submitted, ?array $parentPermissions, int $userId): array
    {
        $submittedById = [];
        foreach ($submitted as $item) {
            if (! is_array($item) || ! is_string($item['id'] ?? null) || $item['id'] === '') {
                throw ValidationException::withMessages(['blocks_json' => 'Identitas blok tidak valid.']);
            }
            if (isset($submittedById[$item['id']])) {
                throw ValidationException::withMessages(['blocks_json' => 'ID blok duplikat ditemukan.']);
            }
            $submittedById[$item['id']] = $item;
        }

        $updated = [];
        $originalIds = [];

        foreach ($original as $block) {
            if (! is_array($block)) {
                continue;
            }

            $id = (string) ($block['id'] ?? '');
            $originalIds[] = $id;
            $submittedBlock = $submittedById[$id] ?? null;

            if (! is_array($submittedBlock)) {
                throw ValidationException::withMessages(['blocks_json' => 'Struktur template tidak dapat diubah oleh User. Blok yang hilang harus dikembalikan.']);
            }

            if (($submittedBlock['type'] ?? null) !== ($block['type'] ?? null)) {
                throw ValidationException::withMessages(['blocks_json' => 'Jenis blok template tidak boleh diganti.']);
            }

            $permissions = is_array($block['permissions'] ?? null) ? $block['permissions'] : [];
            $content = is_array($block['content'] ?? null) ? $block['content'] : [];
            $submittedContent = is_array($submittedBlock['content'] ?? null) ? $submittedBlock['content'] : [];

            $giftBankEnabled = ($block['type'] ?? '') === 'modal'
                && in_array('bank', is_array($content['allowed_methods'] ?? null) ? $content['allowed_methods'] : ['qris', 'bank'], true);

            if (((($permissions['user_can_edit_text'] ?? true) === true) || $giftBankEnabled)
                && ! in_array(($block['type'] ?? ''), ['section', 'container', 'row', 'column', 'card', 'columns', 'divider', 'spacer'], true)) {
                $editableContentKeys = match ($block['type'] ?? '') {
                    'modal' => $giftBankEnabled ? ['account_number_1', 'bank_1', 'account_number_2', 'bank_2'] : [],
                    'heading' => ['text'],
                    'paragraph', 'html' => ['html'],
                    'image' => ['alt', 'caption'],
                    'audio' => ['loop'],
                    'file' => ['label'],
                    'button' => ['text', 'url'],
                    'quote' => ['text', 'author'],
                    'countdown' => ['label', 'date'],
                    'google_map' => ['map_url'],
                    'wedding_event' => ['event_1_title','event_1_date','event_1_time','event_1_venue','event_1_address','event_1_map_url','event_2_title','event_2_date','event_2_time','event_2_venue','event_2_address','event_2_map_url'],
                    default => [],
                };

                foreach ($submittedContent as $key => $value) {
                    if (in_array($key, $editableContentKeys, true) && (is_scalar($value) || $value === null)) {
                        if (($block['type'] ?? '') === 'google_map' && $key === 'map_url') {
                            $mapUrl = trim((string) $value);
                            if ($mapUrl !== '') {
                                $parts = parse_url($mapUrl);
                                $host = strtolower((string) ($parts['host'] ?? ''));
                                $path = (string) ($parts['path'] ?? '');
                                $validGoogleHost = in_array($host, ['google.com', 'www.google.com', 'maps.google.com', 'google.co.id', 'www.google.co.id', 'maps.google.co.id'], true)
                                    && ($path === '/' || str_starts_with($path, '/maps'));
                                $validShortHost = in_array($host, ['maps.app.goo.gl', 'goo.gl'], true);
                                if (! filter_var($mapUrl, FILTER_VALIDATE_URL) || (! $validGoogleHost && ! $validShortHost)) {
                                    throw ValidationException::withMessages(['blocks_json' => 'Masukkan tautan Google Maps yang valid.']);
                                }

                                // Resolve Google Maps short links on the server so users only need to paste
                                // the normal maps.app.goo.gl link. The public iframe receives the final URL.
                                if ($validShortHost) {
                                    $resolvedMapUrl = $this->resolveGoogleMapsShortLink($mapUrl);
                                    // Keep the original short URL when Google blocks server-side expansion.
                                    // The public iframe can still follow the short-link redirect in the visitor's browser.
                                    if ($resolvedMapUrl) {
                                        $mapUrl = $resolvedMapUrl;
                                    }
                                }
                            }
                            $content[$key] = Str::limit($mapUrl, 2000, '');
                        } else {
                            $content[$key] = is_string($value) ? Str::limit($value, 20000, '') : $value;
                        }
                    }
                }
            }

            $mediaPermission = (($block['type'] ?? '') === 'modal' && in_array('qris', is_array($content['allowed_methods'] ?? null) ? $content['allowed_methods'] : ['qris','bank'], true)) || ($permissions['user_can_replace_image'] ?? in_array(($block['type'] ?? ''), ['image', 'gallery', 'audio', 'video', 'file'], true));
            if (($block['type'] ?? '') === 'wedding_event' && ($permissions['user_can_change_background'] ?? false) === true) {
                if (array_key_exists('background_color', $submittedContent) && is_string($submittedContent['background_color']) && preg_match('/^#[0-9a-fA-F]{6}$/', $submittedContent['background_color'])) $content['background_color'] = $submittedContent['background_color'];
                if (array_key_exists('overlay_opacity', $submittedContent)) $content['overlay_opacity'] = max(0, min(90, (int) $submittedContent['overlay_opacity']));
                if (array_key_exists('background_image_media_id', $submittedContent)) {
                    $backgroundMediaId = is_numeric($submittedContent['background_image_media_id']) ? (int) $submittedContent['background_image_media_id'] : null;
                    if ($backgroundMediaId && ! $this->userCanUseMedia($backgroundMediaId, $userId)) throw ValidationException::withMessages(['blocks_json' => 'Gambar background tidak ditemukan atau bukan milik akun Anda.']);
                    $content['background_image_media_id'] = $backgroundMediaId;
                }
            }

            if (($block['type'] ?? '') === 'modal' && in_array('qris', is_array($content['allowed_methods'] ?? null) ? $content['allowed_methods'] : ['qris','bank'], true)) {
                foreach (['qris_media_id_1', 'qris_media_id_2'] as $giftMediaKey) {
                    if (array_key_exists($giftMediaKey, $submittedContent)) {
                        $giftMediaId = is_numeric($submittedContent[$giftMediaKey]) ? (int) $submittedContent[$giftMediaKey] : null;
                        if ($giftMediaId && ! $this->userCanUseMedia($giftMediaId, $userId)) {
                            throw ValidationException::withMessages(['blocks_json' => 'Media QRIS tidak ditemukan atau bukan milik akun Anda.']);
                        }
                        $content[$giftMediaKey] = $giftMediaId;
                    }
                }
            }
            if ($mediaPermission === true) {
                if (array_key_exists('media_id', $submittedContent)) {
                    $mediaId = is_numeric($submittedContent['media_id']) ? (int) $submittedContent['media_id'] : null;
                    if ($mediaId && ! $this->userCanUseMedia($mediaId, $userId)) {
                        throw ValidationException::withMessages(['blocks_json' => 'Media tidak ditemukan atau bukan milik akun Anda.']);
                    }
                    $content['media_id'] = $mediaId;
                }

                if (($block['type'] ?? '') === 'gallery' && is_array($submittedContent['items'] ?? null)) {
                    $content['items'] = $this->normalizeGalleryItems($submittedContent['items'], $userId);
                }
            }

            if (($block['type'] ?? '') === 'modal' && $giftBankEnabled) {
                foreach (['account_number_1', 'account_number_2'] as $accountKey) {
                    $accountValue = trim((string) ($content[$accountKey] ?? ''));
                    if ($accountValue !== '' && ! preg_match('/^[0-9.\\- ]{5,40}$/', $accountValue)) {
                        throw ValidationException::withMessages(['blocks_json' => 'Nomor rekening hanya boleh berisi angka, spasi, titik, atau tanda hubung (5–40 karakter).']);
                    }
                }
                foreach (['bank_1', 'bank_2'] as $bankKey) {
                    $content[$bankKey] = Str::limit(trim((string) ($content[$bankKey] ?? '')), 60, '');
                }
            }

            $style = is_array($block['style'] ?? null) ? $block['style'] : [];
            $submittedStyle = is_array($submittedBlock['style'] ?? null) ? $submittedBlock['style'] : [];

            if (($permissions['user_can_change_color'] ?? false) === true
                && is_string($submittedStyle['color'] ?? null)
                && preg_match('/^#[0-9a-fA-F]{6}$/', $submittedStyle['color'])) {
                $style['color'] = $submittedStyle['color'];
            }

            if (($permissions['user_can_change_alignment'] ?? false) === true
                && in_array($submittedStyle['align'] ?? null, ['left', 'center', 'right', 'justify'], true)) {
                $style['align'] = $submittedStyle['align'];
            }

            $isLayoutCard = in_array(($block['type'] ?? ''), ['section', 'card'], true);
            if (($permissions['user_can_change_background'] ?? false) === true && $isLayoutCard) {
                foreach (['backgroundColor' => '/^#[0-9a-fA-F]{6}$/', 'backgroundPosition' => '/^(center|top|bottom|left|right|center top|center bottom)$/', 'backgroundSize' => '/^(cover|contain|auto)$/', 'backgroundRepeat' => '/^(no-repeat|repeat|repeat-x|repeat-y)$/'] as $key => $pattern) {
                    $value = $submittedStyle[$key] ?? null;
                    if (is_string($value) && preg_match($pattern, $value)) $style[$key] = $value;
                }
                if (array_key_exists('background_image_media_id', $submittedStyle)) {
                    $backgroundMediaId = is_numeric($submittedStyle['background_image_media_id']) ? (int) $submittedStyle['background_image_media_id'] : null;
                    if ($backgroundMediaId && ! $this->userCanUseMedia($backgroundMediaId, $userId)) throw ValidationException::withMessages(['blocks_json' => 'Gambar background tidak ditemukan atau bukan milik akun Anda.']);
                    $style['background_image_media_id'] = $backgroundMediaId;
                }
            }
            if (($permissions['user_can_change_radius'] ?? false) === true && $isLayoutCard) {
                $radius = $submittedStyle['borderRadius'] ?? null;
                if (is_string($radius) && preg_match('/^(0|8|16|24|9999)px$/', $radius)) $style['borderRadius'] = $radius;
            }
            if (($permissions['user_can_change_spacing'] ?? false) === true && $isLayoutCard) {
                foreach (['padding' => '/^(0|8|16|24|32|40)px$/', 'gap' => '/^(0|8|12|16|24|32)px$/'] as $key => $pattern) {
                    $value = $submittedStyle[$key] ?? null;
                    if (is_string($value) && preg_match($pattern, $value)) $style[$key] = $value;
                }
            }

            $originalChildren = is_array($block['children'] ?? null) ? $block['children'] : [];
            $submittedChildren = is_array($submittedBlock['children'] ?? null) ? $submittedBlock['children'] : [];
            $block['children'] = $this->mergeBlockList($originalChildren, $submittedChildren, $permissions, $userId);
            $block['content'] = $content;
            $block['style'] = $style;
            $updated[] = $block;
        }

        foreach ($submittedById as $id => $submittedBlock) {
            if (! in_array($id, $originalIds, true)) {
                throw ValidationException::withMessages(['blocks_json' => 'User tidak diizinkan menambahkan block atau section baru.']);
            }
        }

        return $updated;
    }

    private function normalizeUserAddedBlock(array $submitted, int $userId): array
    {
        $type = $submitted['type'] ?? '';
        $allowedTypes = \App\Services\BlockValidator::TYPES;
        if (! in_array($type, $allowedTypes, true)) {
            throw ValidationException::withMessages(['blocks_json' => 'Jenis komponen tidak didukung.']);
        }

        $source = is_array($submitted['content'] ?? null) ? $submitted['content'] : [];
        $contentKeys = [
            'heading' => ['text', 'level'],
            'paragraph' => ['html'],
            'image' => ['media_id', 'alt', 'caption'],
            'gallery' => ['items'],
            'audio' => ['media_id', 'loop'],
            'video' => ['media_id'],
            'file' => ['media_id', 'label'],
            'button' => ['text', 'url'],
            'quote' => ['text', 'author'],
            'divider' => [],
            'spacer' => ['height'],
            'columns' => ['columns'],
            'countdown' => ['label', 'date'],
            'html' => ['html'],
            'section' => ['label'],
            'container' => ['label'],
            'row' => ['columns'],
            'column' => ['label'],
            'card' => ['label'],
        ];

        $content = [];
        foreach ($contentKeys[$type] ?? [] as $key) {
            if (! array_key_exists($key, $source)) {
                continue;
            }
            $value = $source[$key];
            if ($key === 'media_id') {
                $mediaId = is_numeric($value) ? (int) $value : null;
                if ($mediaId && ! $this->userCanUseMedia($mediaId, $userId)) {
                    throw ValidationException::withMessages(['blocks_json' => 'Media tidak ditemukan atau bukan milik akun Anda.']);
                }
                $content[$key] = $mediaId;
            } elseif ($key === 'items' && $type === 'gallery' && is_array($value)) {
                $content[$key] = $this->normalizeGalleryItems($value, $userId);
            } elseif (is_scalar($value) || $value === null) {
                $content[$key] = is_string($value) ? Str::limit($value, 20000, '') : $value;
            }
        }

        $styleSource = is_array($submitted['style'] ?? null) ? $submitted['style'] : [];
        $style = [];
        if (is_string($styleSource['color'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $styleSource['color'])) {
            $style['color'] = $styleSource['color'];
        }
        if (in_array($styleSource['align'] ?? null, ['left', 'center', 'right', 'justify'], true)) {
            $style['align'] = $styleSource['align'];
        }

        return [
            'id' => (string) Str::uuid(),
            'type' => $type,
            'content' => $content,
            'style' => $style,
            'permissions' => [
                // Komponen yang ditambahkan User tetap dapat diedit oleh pemilik undangan.
                'user_can_edit_text' => true,
                'user_can_replace_image' => in_array($type, ['image', 'gallery', 'audio', 'video', 'file'], true),
                'user_can_change_color' => false,
                'user_can_change_alignment' => false,
                // Hak menambah/menghapus komponen berikutnya tetap dikendalikan
                // oleh container Master yang menaungi komponen ini.
                'user_can_add_section' => false,
                'user_can_delete_section' => false,
                'user_allowed_blocks' => [],
            ],
            'visible' => true,
            'children' => [],
        ];
    }

    private function normalizeGalleryItems(array $items, int $userId): array
    {
        $normalized = [];
        foreach (array_slice($items, 0, 30) as $item) {
            if (! is_array($item)) {
                continue;
            }
            $mediaId = is_numeric($item['media_id'] ?? null) ? (int) $item['media_id'] : null;
            if ($mediaId && ! $this->userCanUseMedia($mediaId, $userId)) {
                throw ValidationException::withMessages(['blocks_json' => 'Salah satu foto galeri tidak dapat digunakan.']);
            }
            $normalized[] = [
                'media_id' => $mediaId,
                'alt' => is_string($item['alt'] ?? null) ? Str::limit($item['alt'], 160, '') : '',
                'url' => null,
            ];
        }

        return $normalized;
    }

    private function userCanUseMedia(int $mediaId, int $userId): bool
    {
        return CmsMedia::whereKey($mediaId)
            ->where(function ($query) use ($userId) {
                $query->where('uploaded_by', $userId)
                    ->orWhereHas('uploader.roles', fn ($roles) => $roles->where('name', 'admin_master')->where('guard_name', 'web'));
            })
            ->exists();
    }

    public function previewInvitation(Request $request, WeddingInvitation $invitation, BlockRenderer $renderer)
    {
        abort_unless((int) $invitation->user_id === (int) $request->user()->id, 403);

        return view('invitations.show', compact('invitation', 'renderer'));
    }

    public function show(string $slug)
    {
        $invitation = WeddingInvitation::where('slug', $slug)->firstOrFail();
        abort_unless($invitation->status === 'published' && (! $invitation->expires_at || $invitation->expires_at->isFuture()), 404);
        $renderer = app(BlockRenderer::class);

        return view('invitations.show', compact('invitation', 'renderer'));
    }


    public function recipients(Request $request, WeddingInvitation $invitation)
    {
        abort_unless((int) $invitation->user_id === (int) $request->user()->id, 403);

        return response()->json([
            'recipients' => $invitation->recipients()->latest()->get()->map(fn (InvitationRecipient $recipient) => [
                'id' => $recipient->id,
                'name' => $recipient->name,
                'url' => $recipient->url,
            ])->values(),
        ]);
    }

    public function storeRecipients(Request $request, WeddingInvitation $invitation)
    {
        abort_unless((int) $invitation->user_id === (int) $request->user()->id, 403);

        $data = $request->validate([
            'names' => ['required', 'array', 'min:1', 'max:300'],
            'names.*' => ['required', 'string', 'max:120'],
        ]);

        $names = collect($data['names'])
            ->map(fn ($name) => trim(preg_replace('/\\s+/u', ' ', $name)))
            ->filter(fn ($name) => $name !== '')
            ->unique(fn ($name) => mb_strtolower($name))
            ->values();

        if ($names->isEmpty()) {
            throw ValidationException::withMessages(['names' => 'Masukkan minimal satu nama tamu.']);
        }

        $created = [];
        DB::transaction(function () use ($invitation, $names, &$created) {
            foreach ($names as $name) {
                $recipient = $invitation->recipients()->create([
                    'name' => $name,
                    'token' => Str::random(48),
                ]);
                $created[] = [
                    'id' => $recipient->id,
                    'name' => $recipient->name,
                    'url' => $recipient->url,
                ];
            }
        });

        return response()->json([
            'message' => count($created).' link undangan personal berhasil dibuat.',
            'recipients' => $created,
        ], 201);
    }

    public function destroyRecipient(Request $request, WeddingInvitation $invitation, InvitationRecipient $recipient)
    {
        abort_unless((int) $invitation->user_id === (int) $request->user()->id, 403);
        abort_unless((int) $recipient->wedding_invitation_id === (int) $invitation->id, 404);

        $recipient->delete();

        return response()->json(['message' => 'Link tamu berhasil dihapus.']);
    }

    public function showGuest(string $slug, string $token)
    {
        $invitation = WeddingInvitation::where('slug', $slug)->firstOrFail();
        abort_unless(
            $invitation->status === 'published'
            && (! $invitation->expires_at || $invitation->expires_at->isFuture()),
            404
        );

        $recipient = $invitation->recipients()->where('token', $token)->firstOrFail();
        $renderer = app(BlockRenderer::class);

        return view('invitations.show', compact('invitation', 'recipient', 'renderer'));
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
    /**
     * Expand a maps.app.goo.gl / goo.gl URL into its canonical Google Maps URL.
     * Redirects are restricted to Google-owned hosts to avoid arbitrary URL fetching.
     */
    private function resolveGoogleMapsShortLink(string $shortUrl): ?string
    {
        $shortParts = parse_url($shortUrl);
        if (
            ! is_array($shortParts)
            || strtolower((string) ($shortParts['scheme'] ?? '')) !== 'https'
            || ! in_array(strtolower((string) ($shortParts['host'] ?? '')), ['maps.app.goo.gl', 'goo.gl'], true)
        ) {
            return null;
        }

        $effectiveUrl = null;

        try {
            $response = Http::withOptions([
                'allow_redirects' => [
                    'max' => 10,
                    'strict' => true,
                    'referer' => true,
                    'track_redirects' => true,
                ],
                'on_stats' => function (\GuzzleHttp\TransferStats $stats) use (&$effectiveUrl): void {
                    $effectiveUrl = (string) $stats->getEffectiveUri();
                },
            ])->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/131.0.0.0 Safari/537.36',
                'Accept' => 'text/html,application/xhtml+xml,*/*;q=0.8',
            ])->connectTimeout(8)->timeout(20)->get($shortUrl);

            if (! $response->successful() || ! is_string($effectiveUrl) || $effectiveUrl === '') {
                return null;
            }

            $final = parse_url($effectiveUrl);
            $finalHost = strtolower((string) (is_array($final) ? ($final['host'] ?? '') : ''));
            $finalPath = (string) (is_array($final) ? ($final['path'] ?? '') : '');

            $allowedHosts = [
                'google.com', 'www.google.com', 'maps.google.com',
                'google.co.id', 'www.google.co.id', 'maps.google.co.id',
            ];

            if (
                ! is_array($final)
                || strtolower((string) ($final['scheme'] ?? '')) !== 'https'
                || ! in_array($finalHost, $allowedHosts, true)
                || ! str_starts_with($finalPath, '/maps')
            ) {
                return null;
            }

            return $effectiveUrl;
        } catch (\Throwable $exception) {
            report($exception);
            return null;
        }
    }

}
