<?php

namespace App\Services;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BlockValidator
{
    public const TYPES = ['heading', 'paragraph', 'image', 'gallery', 'audio', 'video', 'file', 'button', 'quote', 'divider', 'spacer', 'columns', 'countdown', 'html'];

    public function validate(array $schema): array
    {
        $blocks = $schema['blocks'] ?? [];
        if (! is_array($blocks) || count($blocks) > 100) {
            throw ValidationException::withMessages(['schema_json' => 'Jumlah blok tidak valid (maksimal 100 blok).']);
        }

        $normalized = [];
        $ids = [];

        foreach ($blocks as $block) {
            if (! is_array($block) || ! in_array($block['type'] ?? '', self::TYPES, true)) {
                throw ValidationException::withMessages(['schema_json' => 'Terdapat jenis blok yang tidak didukung.']);
            }

            $type = $block['type'];
            $id = Str::limit((string) ($block['id'] ?? Str::uuid()), 80, '');
            if ($id === '' || in_array($id, $ids, true)) {
                throw ValidationException::withMessages(['schema_json' => 'Setiap blok harus memiliki ID unik.']);
            }
            $ids[] = $id;

            $content = is_array($block['content'] ?? null) ? $block['content'] : [];
            $style = is_array($block['style'] ?? null) ? $block['style'] : [];
            $rawPermissions = is_array($block['permissions'] ?? null) ? $block['permissions'] : [];

            $normalized[] = [
                'id' => $id,
                'type' => $type,
                'content' => $content,
                'style' => $style,
                'permissions' => [
                    'user_can_edit_text' => (bool) ($rawPermissions['user_can_edit_text'] ?? false),
                    'user_can_replace_image' => (bool) ($rawPermissions['user_can_replace_image'] ?? false),
                    'user_can_change_color' => (bool) ($rawPermissions['user_can_change_color'] ?? false),
                    'user_can_change_alignment' => (bool) ($rawPermissions['user_can_change_alignment'] ?? false),
                ],
                'visible' => (bool) ($block['visible'] ?? true),
            ];
        }

        $settings = is_array($schema['settings'] ?? null) ? $schema['settings'] : [];

        return [
            'version' => 2,
            'settings' => $settings,
            'blocks' => $normalized,
        ];
    }
}
