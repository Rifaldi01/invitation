<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\CmsMedia;
use App\Models\InvitationTemplate;
use App\Models\TemplateRevision;
use App\Models\WeddingInvitation;
use App\Services\BlockValidator;
use App\Services\BlockRenderer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use JsonException;

class CmsTemplateController extends Controller
{
    private function authorizeMaster(Request $request): void
    {
        abort_unless($request->user() && $request->user()->role === 'admin_master', 403);
    }

    public function index(Request $request)
    {
        $this->authorizeMaster($request);
        $templates = InvitationTemplate::latest()->paginate(12);

        return view('master.dashboard', compact('templates'));
    }

    public function create(Request $request)
    {
        $this->authorizeMaster($request);
        $template = new InvitationTemplate([
            'name' => '', 'category' => 'classic', 'is_premium' => false,
            'is_published' => false,
            'schema' => ['version' => 1, 'settings' => [], 'blocks' => $this->starterBlocks()],
        ]);

        $mediaUrls = [];

        return view('master.cms.editor', compact('template', 'mediaUrls'));
    }

    public function edit(Request $request, InvitationTemplate $template)
    {
        $this->authorizeMaster($request);
        $template->load('revisions');
        $schema = $template->schema ?: ['version' => 1, 'settings' => [], 'blocks' => []];
        // Compatibility: old templates stored schema.sections.
        if (empty($schema['blocks']) && ! empty($schema['sections'])) {
            $schema['blocks'] = collect($schema['sections'])->map(fn ($section) => [
                'id' => (string) ($section['id'] ?? Str::uuid()),
                'type' => 'heading',
                'content' => ['text' => $section['label'] ?? ucfirst($section['type'] ?? 'Section'), 'level' => 'h2'],
                'style' => [], 'visible' => $section['visible'] ?? true,
            ])->values()->all();
            $schema['settings'] ??= [];
        }
        $template->setAttribute('schema', $schema);

        $mediaIds = [];
        $collectMediaIds = function (array $blocks) use (&$collectMediaIds, &$mediaIds): void {
            foreach ($blocks as $block) {
                $content = is_array($block['content'] ?? null) ? $block['content'] : [];
                foreach (['media_id', 'background_image_media_id'] as $mediaKey) {
                    if (! empty($content[$mediaKey])) $mediaIds[] = (int) $content[$mediaKey];
                }
                foreach (is_array($content['items'] ?? null) ? $content['items'] : [] as $item) {
                    if (! empty($item['media_id'])) {
                        $mediaIds[] = (int) $item['media_id'];
                    }
                }
                $children = is_array($block['children'] ?? null) ? $block['children'] : [];
                $collectMediaIds($children);
            }
        };
        $collectMediaIds(is_array($schema['blocks'] ?? null) ? $schema['blocks'] : []);
        $mediaUrls = empty($mediaIds)
            ? []
            : CmsMedia::whereIn('id', array_unique($mediaIds))
                ->get(['id', 'file_path'])
                ->mapWithKeys(fn (CmsMedia $media) => [$media->id => $media->url])
                ->all();

        return view('master.cms.editor', compact('template', 'mediaUrls'));
    }

    public function previewSaved(Request $request, InvitationTemplate $template, BlockRenderer $renderer)
    {
        $this->authorizeMaster($request);

        $schema = is_array($template->schema) ? $template->schema : [];
        $mediaIds = [];
        $collectMediaIds = function (array $blocks) use (&$collectMediaIds, &$mediaIds): void {
            foreach ($blocks as $block) {
                $content = is_array($block['content'] ?? null) ? $block['content'] : [];
                foreach (['media_id', 'background_image_media_id', 'qris_media_id_1', 'qris_media_id_2'] as $key) {
                    if (! empty($content[$key])) $mediaIds[] = (int) $content[$key];
                }
                foreach (is_array($content['items'] ?? null) ? $content['items'] : [] as $item) {
                    if (! empty($item['media_id'])) $mediaIds[] = (int) $item['media_id'];
                }
                $collectMediaIds(is_array($block['children'] ?? null) ? $block['children'] : []);
            }
        };
        $collectMediaIds(is_array($schema['blocks'] ?? null) ? $schema['blocks'] : []);
        $mediaUrls = empty($mediaIds)
            ? []
            : CmsMedia::whereIn('id', array_unique($mediaIds))
                ->get(['id', 'file_path'])
                ->mapWithKeys(fn (CmsMedia $media) => [$media->id => $media->url])
                ->all();

        return response()->view('builder.template-preview', compact('template', 'renderer', 'mediaUrls'));
    }

    public function preview(Request $request, BlockValidator $validator, BlockRenderer $renderer)
    {
        $this->authorizeMaster($request);

        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:50'],
            'schema_json' => ['required', 'json', 'max:2000000'],
        ]);

        try {
            $decoded = json_decode($data['schema_json'], true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return response('Data preview tidak valid.', 422);
        }

        $schema = $validator->validate($decoded);
        $template = new InvitationTemplate([
            'name' => $data['name'] ?: 'Preview Template',
            'category' => $data['category'] ?: 'classic',
            'schema' => $schema,
        ]);

        $mediaIds = [];
        $collectMediaIds = function (array $blocks) use (&$collectMediaIds, &$mediaIds): void {
            foreach ($blocks as $block) {
                $content = is_array($block['content'] ?? null) ? $block['content'] : [];
                foreach (['media_id', 'background_image_media_id', 'qris_media_id_1', 'qris_media_id_2'] as $key) {
                    if (! empty($content[$key])) $mediaIds[] = (int) $content[$key];
                }
                foreach (is_array($content['items'] ?? null) ? $content['items'] : [] as $item) {
                    if (! empty($item['media_id'])) $mediaIds[] = (int) $item['media_id'];
                }
                $children = is_array($block['children'] ?? null) ? $block['children'] : [];
                $collectMediaIds($children);
            }
        };
        $collectMediaIds(is_array($schema['blocks'] ?? null) ? $schema['blocks'] : []);
        $mediaUrls = empty($mediaIds)
            ? []
            : CmsMedia::whereIn('id', array_unique($mediaIds))
                ->get(['id', 'file_path'])
                ->mapWithKeys(fn (CmsMedia $media) => [$media->id => $media->url])
                ->all();

        return response()->view('builder.template-preview', compact('template', 'renderer', 'mediaUrls'));
    }

    public function store(Request $request, BlockValidator $validator)
    {
        $this->authorizeMaster($request);

        return $this->persist($request, $validator, new InvitationTemplate);
    }

    public function update(Request $request, InvitationTemplate $template, BlockValidator $validator)
    {
        $this->authorizeMaster($request);

        return $this->persist($request, $validator, $template);
    }

    private function persist(Request $request, BlockValidator $validator, InvitationTemplate $template)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'category' => ['required', 'string', 'max:50'],
            'is_premium' => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
            'schema_json' => ['required', 'json', 'max:2000000'],
        ]);

        try {
            $decoded = json_decode($data['schema_json'], true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return back()->withErrors(['schema_json' => 'Format data editor tidak valid.'])->withInput();
        }
        $schema = $validator->validate($decoded);

        $slugBase = Str::slug($data['name']);
        $slug = $slugBase;
        $counter = 2;
        while (InvitationTemplate::where('slug', $slug)->where('id', '!=', $template->id ?? 0)->exists()) {
            $slug = $slugBase.'-'.$counter++;
        }

        if ($template->exists) {
            TemplateRevision::create([
                'template_id' => $template->id,
                'created_by' => $request->user()->id,
                'schema' => $template->schema ?? [],
                'note' => 'Autosnapshot sebelum perubahan',
            ]);
        }

        $template->fill([
            'name' => $data['name'], 'slug' => $slug, 'category' => $data['category'],
            'is_premium' => $request->boolean('is_premium'),
            'is_published' => $request->boolean('is_published'),
            'schema' => $schema,
            'created_by' => $template->created_by ?: $request->user()->id,
        ])->save();

        // Master owns the cover and page background. Propagate only these
        // presentation settings to existing invitations while preserving each
        // invitation's blocks, text, recipient links, and other snapshot data.
        $masterSettings = is_array($schema['settings'] ?? null) ? $schema['settings'] : [];
        WeddingInvitation::where('template_id', $template->id)
            ->chunkById(100, function ($invitations) use ($masterSettings) {
                foreach ($invitations as $invitation) {
                    $snapshot = is_array($invitation->template_snapshot) ? $invitation->template_snapshot : [];
                    $snapshotSchema = is_array($snapshot['schema'] ?? null) ? $snapshot['schema'] : [];
                    $snapshotSchema['settings'] = is_array($snapshotSchema['settings'] ?? null)
                        ? $snapshotSchema['settings']
                        : [];

                    foreach (['cover', 'page_background'] as $settingKey) {
                        if (array_key_exists($settingKey, $masterSettings)) {
                            $snapshotSchema['settings'][$settingKey] = $masterSettings[$settingKey];
                        }
                    }

                    $snapshot['schema'] = $snapshotSchema;
                    $invitation->template_snapshot = $snapshot;
                    $invitation->design_settings = $snapshotSchema['settings'];
                    $invitation->save();
                }
            });

        return redirect()->route('master.templates.edit', $template)->with('success', 'Template berhasil disimpan dan background diterapkan ke undangan yang sudah dibuat.');
    }

    public function destroy(Request $request, InvitationTemplate $template)
    {
        $this->authorizeMaster($request);
        abort_if($template->invitations()->exists(), 422, 'Template sedang digunakan oleh undangan.');
        $template->delete();

        return redirect()->route('master.dashboard')->with('success', 'Template berhasil dihapus.');
    }

    private function starterBlocks(): array
    {
        return [
            ['id' => (string) Str::uuid(), 'type' => 'heading', 'content' => ['text' => 'The Wedding Of', 'level' => 'h1'], 'style' => ['align' => 'center'], 'visible' => true],
            ['id' => (string) Str::uuid(), 'type' => 'paragraph', 'content' => ['html' => '<p>Dengan penuh kebahagiaan, kami mengundang Anda.</p>'], 'style' => ['align' => 'center'], 'visible' => true],
            ['id' => (string) Str::uuid(), 'type' => 'image', 'content' => ['media_id' => null, 'alt' => 'Foto pasangan'], 'style' => ['width' => '100%'], 'visible' => true],
        ];
    }
}
