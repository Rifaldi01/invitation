<?php

namespace App\Services;

use App\Models\CmsMedia;

class BlockRenderer
{
    public function mediaUrl(?int $id): ?string
    {
        if (!$id) return null;
        return CmsMedia::find($id)?->url;
    }

    public function safeHtml(?string $html): string
    {
        $clean = preg_replace('#<(script|style|iframe|object|embed|svg)[^>]*>.*?</\\1>#is', '', (string) $html);
        $allowed = '<p><br><strong><b><em><i><u><s><ul><ol><li><a><blockquote><h2><h3><h4><span>';
        $clean = strip_tags($clean, $allowed);

        return preg_replace_callback('/<([a-z][a-z0-9]*)\\b([^>]*)>/i', function ($match) {
            $tag = strtolower($match[1]);
            $attributes = $match[2];

            if ($tag === 'a') {
                preg_match('/\\bhref\\s*=\\s*(["\\'])(.*?)\\1/i', $attributes, $hrefMatch);
                $href = html_entity_decode($hrefMatch[2] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if ($href !== '' && preg_match('/^(https?:\\/\\/|mailto:|tel:|\\/|#)/i', $href)) {
                    return '<a href="'.e($href).'" target="_blank" rel="noopener noreferrer">';
                }

                return '<a>';
            }

            if ($tag === 'span') {
                preg_match('/\\bstyle\\s*=\\s*(["\\'])(.*?)\\1/i', $attributes, $styleMatch);
                $safeStyles = [];
                foreach (explode(';', $styleMatch[2] ?? '') as $declaration) {
                    if (! str_contains($declaration, ':')) {
                        continue;
                    }

                    [$property, $value] = array_map('trim', explode(':', $declaration, 2));
                    $property = strtolower($property);
                    $value = strtolower($value);

                    if (in_array($property, ['color', 'background-color'], true)
                        && preg_match('/^(#[0-9a-f]{3,8}|[a-z]{3,20}|rgba?\\([0-9.,%\\s]+\\))$/i', $value)) {
                        $safeStyles[] = $property.':'.$value;
                    } elseif ($property === 'font-size'
                        && preg_match('/^\\d{1,3}(px|pt|em|rem|%)$/', $value)) {
                        $safeStyles[] = $property.':'.$value;
                    }
                }

                return $safeStyles ? '<span style="'.e(implode(';', $safeStyles)).'">' : '<span>';
            }

            return '<'.$tag.'>';
        }, $clean);
    }
}
