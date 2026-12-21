<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#183b32">
    <title>Preview {{ $template->name }} — SATYAINVITE</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css">
    <link rel="stylesheet" href="https://cdn.lineicons.com/4.0/lineicons.css">
    @php
        $schema = is_array($template->schema) ? $template->schema : [];
        $settings = is_array($schema['settings'] ?? null) ? $schema['settings'] : [];
        $cover = is_array($settings['cover'] ?? null) ? $settings['cover'] : [];
        $pageBackground = is_array($settings['page_background'] ?? null) ? $settings['page_background'] : [];
        $coverColor = preg_match('/^#[0-9a-fA-F]{6}$/', $cover['background_color'] ?? '') ? $cover['background_color'] : '#183b32';
        $coverText = preg_match('/^#[0-9a-fA-F]{6}$/', $cover['text_color'] ?? '') ? $cover['text_color'] : '#f5f0e7';
        $coverImage = is_string($cover['background_image_url'] ?? null) && preg_match('~^(https?://|/storage/)~i', $cover['background_image_url']) ? $cover['background_image_url'] : '';
        $coverType = in_array($cover['background_type'] ?? 'color', ['color','image','video'], true) ? $cover['background_type'] : 'color';
        $pageColor = preg_match('/^#[0-9a-fA-F]{6}$/', $pageBackground['color'] ?? '') ? $pageBackground['color'] : '#f5f0e7';
        $pageImage = is_string($pageBackground['url'] ?? null) && preg_match('~^(https?://|/storage/)~i', $pageBackground['url']) ? $pageBackground['url'] : '';
        $coverTitle = $cover['title'] ?? 'The Wedding Of';
        $coverSubtitle = $cover['subtitle'] ?? $template->name;
        $coverButton = $cover['button_text'] ?? 'Buka Undangan';
        $musicUrl = is_string($cover['music_url'] ?? null) && preg_match('~^(https?://|/storage/)~i', $cover['music_url']) ? $cover['music_url'] : '';
        $isVideo = $coverType === 'video' && preg_match('~\\.(mp4|webm|mov)(\\?.*)?$~i', $coverImage);
    @endphp
    <style>
        html{scroll-behavior:smooth}body{margin:0;background:{{ $pageColor }};font-family:Georgia,serif}
        .preview-cover{position:fixed;inset:0;z-index:50;display:flex;align-items:center;justify-content:center;text-align:center;color:{{ $coverText }};background-color:{{ $coverColor }};background-image:{{ $coverType === 'image' && $coverImage ? "url('".e($coverImage)."')" : 'none' }};background-position:center;background-size:cover}
        .preview-cover:before{content:"";position:absolute;inset:0;background:rgba(0,0,0,.38)}
        .preview-cover-inner{position:relative;z-index:1;padding:32px;max-width:680px}
        .preview-cover-button{display:inline-flex;margin-top:28px;padding:13px 28px;border:1px solid currentColor;border-radius:999px;color:inherit;text-decoration:none;letter-spacing:.08em;font:600 12px system-ui}
        .preview-page{min-height:100vh;background-color:{{ $pageColor }};{{ $pageImage ? "background-image:url('".e($pageImage)."');background-size:cover;background-position:center;background-attachment:fixed;" : '' }}}
        .preview-topbar{position:fixed;top:12px;right:12px;z-index:60}
        .preview-topbar a{display:inline-block;background:#183b32;color:#fff;padding:9px 13px;border-radius:999px;font:12px system-ui;text-decoration:none}
        @media(max-width:640px){.preview-cover-inner{padding:24px}.preview-topbar{top:8px;right:8px}}
    </style>
</head>
<body>
    <div class="preview-topbar"><a href="javascript:window.close()">✕ Tutup Preview</a></div>
    <section id="preview-cover" class="preview-cover">
        @if($isVideo)
            <video autoplay muted loop playsinline class="absolute inset-0 h-full w-full object-cover"><source src="{{ $coverImage }}"></video>
        @endif
        <div class="preview-cover-inner">
            <p class="mb-5 text-xs uppercase tracking-[.35em] opacity-90">SATYAINVITE · TEMPLATE PREVIEW</p>
            <p class="mb-4 text-sm tracking-[.2em]">{{ $coverTitle }}</p>
            <h1 class="text-4xl md:text-6xl" style="font-family:Georgia,serif">{{ $coverSubtitle ?: $template->name }}</h1>
            <button type="button" id="open-preview" class="preview-cover-button">{{ $coverButton }}</button>
        </div>
    </section>

    <main id="preview-page" class="preview-page hidden">
        <div class="mx-auto max-w-5xl px-4 py-8 md:px-8 md:py-12">
            <div class="mb-8 text-center">
                <span class="inline-flex rounded-full bg-amber-100 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-amber-900">{{ $template->category }}</span>
                <p class="mt-3 text-xs uppercase tracking-[.25em] text-stone-500">Full page preview</p>
            </div>
            @forelse(($schema['blocks'] ?? []) as $block)
                @if($block['visible'] ?? true)
                    @include('invitations.blocks.render', ['block' => $block, 'renderer' => $renderer])
                @endif
            @empty
                <div class="rounded-2xl border border-dashed border-stone-300 bg-white/80 p-12 text-center text-stone-500">Template belum memiliki blok.</div>
            @endforelse
            <footer class="py-12 text-center text-xs tracking-wider text-stone-500">PREVIEW DESAIN · SATYAINVITE</footer>
        </div>
    </main>
    @if($musicUrl && preg_match('~\\.(mp3|wav|ogg|m4a|aac)(\\?.*)?$~i', $musicUrl))
        <audio id="preview-music" src="{{ $musicUrl }}" loop preload="none"></audio>
    @endif
    <script>
        document.getElementById('open-preview').addEventListener('click',function(){
            document.getElementById('preview-cover').classList.add('hidden');
            document.getElementById('preview-page').classList.remove('hidden');
            @if($musicUrl && preg_match('~\\.(mp3|wav|ogg|m4a|aac)(\\?.*)?$~i', $musicUrl))
            const music=document.getElementById('preview-music');if(music)music.play().catch(()=>{});
            @endif
        });
    </script>
</body>
</html>
