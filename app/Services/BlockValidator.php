<?php

namespace App\Services;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BlockValidator
{
    public const TYPES = [
        'heading', 'paragraph', 'image', 'gallery', 'audio', 'video', 'file',
        'button', 'icon', 'quote', 'divider', 'spacer', 'columns', 'countdown', 'html',
        'section', 'container', 'row', 'column', 'card', 'modal', 'google_map', 'wedding_event',
    ];

    public function validate(array $schema): array
    {
        $blocks = $this->validateBlocks($schema['blocks'] ?? [], 0);
        $settings = is_array($schema['settings'] ?? null) ? $schema['settings'] : [];

        return ['version' => 3, 'settings' => $settings, 'blocks' => $blocks];
    }

    private function validateBlocks($blocks, int $depth): array
    {
        if (!is_array($blocks) || count($blocks) > 100 || $depth > 8) {
            throw ValidationException::withMessages(['schema_json' => 'Struktur blok tidak valid (maksimal 100 blok dan 8 tingkat).']);
        }

        $normalized = [];
        $ids = [];
        foreach ($blocks as $block) {
            if (!is_array($block) || !in_array($block['type'] ?? '', self::TYPES, true)) {
                throw ValidationException::withMessages(['schema_json' => 'Terdapat jenis blok yang tidak didukung.']);
            }
            $type = $block['type'];
            $id = Str::limit((string) ($block['id'] ?? Str::uuid()), 80, '');
            if ($id === '' || in_array($id, $ids, true)) {
                throw ValidationException::withMessages(['schema_json' => 'Setiap blok dalam satu tingkat harus memiliki ID unik.']);
            }
            $ids[] = $id;
            $content = is_array($block['content'] ?? null) ? $block['content'] : [];
            $style = is_array($block['style'] ?? null) ? $block['style'] : [];
            $permissions = is_array($block['permissions'] ?? null) ? $block['permissions'] : [];

            $normalized[] = [
                'id' => $id,
                'type' => $type,
                'content' => $content,
                'style' => $this->sanitizeStyle($style),
                'permissions' => [
                    'user_can_edit_text' => (bool) ($permissions['user_can_edit_text'] ?? ! in_array($type, ['section', 'container', 'row', 'column', 'card', 'columns', 'divider', 'spacer'], true)),
                    'user_can_replace_image' => (bool) ($permissions['user_can_replace_image'] ?? in_array($type, ['image', 'gallery', 'audio', 'video', 'file'], true)),
                    'user_can_change_color' => (bool) ($permissions['user_can_change_color'] ?? false),
                    'user_can_change_alignment' => (bool) ($permissions['user_can_change_alignment'] ?? false),
                    'user_can_change_background' => (bool) ($permissions['user_can_change_background'] ?? false),
                    'user_can_change_radius' => (bool) ($permissions['user_can_change_radius'] ?? false),
                    'user_can_change_spacing' => (bool) ($permissions['user_can_change_spacing'] ?? false),
                    'user_can_add_section' => (bool) ($permissions['user_can_add_section'] ?? false),
                    'user_can_delete_section' => (bool) ($permissions['user_can_delete_section'] ?? false),
                    'user_allowed_blocks' => array_values(array_intersect(is_array($permissions['user_allowed_blocks'] ?? null) ? $permissions['user_allowed_blocks'] : [], self::TYPES)),
                ],
                'visible' => (bool) ($block['visible'] ?? true),
                'children' => in_array($type, ['section', 'container', 'row', 'column', 'card', 'columns'], true)
                    ? $this->validateBlocks($block['children'] ?? [], $depth + 1)
                    : [],
            ];
        }
        return $normalized;
    }

    private function sanitizeStyle(array $style): array
    {
        $allowed = ['color', 'background', 'backgroundColor', 'align', 'width', 'maxWidth',
            'minHeight', 'padding', 'margin', 'gap', 'borderRadius', 'border', 'fontSize',
            'fontWeight', 'lineHeight', 'letterSpacing', 'textTransform', 'display',
            'gridTemplateColumns', 'justifyContent', 'alignItems', 'widthDesktop', 'widthTablet', 'widthMobile', 'widthAlign'];
        $clean = [];
        foreach ($allowed as $key) {
            $value = $style[$key] ?? null;
            if (!is_scalar($value)) continue;
            $value = trim((string) $value);
            if (strlen($value) > 100 || preg_match('/[<>;{}]/', $value)) continue;
            if (in_array($key, ['color', 'background', 'backgroundColor'], true)
                && !preg_match('/^(#[0-9a-fA-F]{3,8}|transparent|[a-zA-Z]{3,20})$/', $value)) continue;
            $clean[$key] = $value;
        }
        if (isset($clean['align']) && !in_array($clean['align'], ['left', 'center', 'right', 'justify'], true)) unset($clean['align']);
        return $clean;
    }
}
