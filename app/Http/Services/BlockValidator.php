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
        foreach ($blocks as $block) {
            if (! is_array($block) || ! in_array($block['type'] ?? '', self::TYPES, true)) {
                throw ValidationException::withMessages(['schema_json' => 'Terdapat jenis blok yang tidak didukung.']);
            }
            $type = $block['type'];
            $content = is_array($block['content'] ?? null) ? $block['content'] : [];
            $style = is_array($block['style'] ?? null) ? $block['style'] : [];
            $normalized[] = [
                'id' => Str::limit((string) ($block['id'] ?? Str::uuid()), 80, ''),
                'type' => $type,
                'content' => $content,
                'style' => $style,
                'visible' => (bool) ($block['visible'] ?? true),
            ];
        }

        return [
            'version' => 1,
            'settings' => is_array($schema['settings'] ?? null) ? $schema['settings'] : [],
            'blocks' => $normalized,
        ];
    }
}
