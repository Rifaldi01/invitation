<?php

namespace App\Services;

use App\Models\CmsMedia;

class BlockRenderer
{
    public function mediaUrl(?int $id): ?string
    {
        if (! $id) {
            return null;
        }

        return CmsMedia::find($id)?->url;
    }

    public function safeHtml(?string $html): string
    {
        $clean = preg_replace('#<(script|style|iframe|object|embed|svg)[^>]*>.*?</\\1>#is', '', (string) $html);
        $allowed = '<p><br><strong><b><em><i><u><s><ul><ol><li><a><blockquote><h2><h3><h4><span>';
        $clean = strip_tags($clean, $allowed);

        // Strip every attribute, including event handlers and unsafe URL attributes.
        return preg_replace('/<([a-z][a-z0-9]*)\\b[^>]*>/i', '<$1>', $clean);
    }
}
