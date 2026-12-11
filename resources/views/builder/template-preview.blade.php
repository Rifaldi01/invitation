<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Preview {{ $template->name }} — SATYAINVITE</title>
    <script src="https://cdn.tailwindcss.com"></script>
    @php
        $settings = $template->schema['settings'] ?? [];
        $background = is_string($settings['background'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $settings['background']) ? $settings['background'] : '#f5f0e7';
        $font = in_array($settings['font'] ?? '', ['Georgia','Arial','system-ui'], true) ? $settings['font'] : 'Georgia';
    @endphp
    <style>body{background:{{ $background }};font-family:{{ $font }},serif}</style>
</head>
<body class="min-h-screen text-stone-800">
<header class="sticky top-0 z-20 flex items-center justify-between border-b border-stone-200 bg-white/95 px-5 py-3 backdrop-blur">
    <div><p class="text-xs uppercase tracking-widest text-amber-700">SATYAINVITE · Preview Template</p><h1 class="font-semibold">{{ $template->name }}</h1></div>
    <a href="{{ route('builder.create') }}" class="rounded-lg bg-emerald-900 px-4 py-2 text-sm font-semibold text-white">Gunakan template</a>
</header>
<main class="mx-auto max-w-4xl px-5 py-8">
    <div class="mb-6 text-center"><span class="rounded-full bg-amber-100 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-amber-900">{{ $template->category }}</span></div>
    @php $schema = $template->schema ?? []; @endphp
    @if(!empty($schema['blocks']))
        @foreach($schema['blocks'] as $block)
            @if($block['visible'] ?? true)
                @include('invitations.blocks.render', ['block' => $block, 'renderer' => $renderer])
            @endif
        @endforeach
    @else
        <div class="rounded-2xl border border-dashed border-stone-300 bg-white p-12 text-center text-stone-500">Template belum memiliki blok.</div>
    @endif
    <footer class="py-10 text-center text-xs tracking-wider text-stone-500">PREVIEW DESAIN · SATYAINVITE</footer>
</main>
</body>
</html>
