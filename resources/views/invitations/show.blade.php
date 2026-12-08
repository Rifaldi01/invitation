<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $invitation->title }} — SATYAINVITE</title>
    <meta name="description" content="Undangan pernikahan {{ $invitation->title }}">
    <meta name="theme-color" content="#183b32">
    <script src="https://cdn.tailwindcss.com"></script>
    @php
        $design = $invitation->design_settings ?? [];
        $background = is_string($design['background'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $design['background']) ? $design['background'] : '#f5f0e7';
        $font = in_array($design['font'] ?? '', ['Georgia', 'Arial', 'system-ui'], true) ? $design['font'] : 'Georgia';
        $blocks = $invitation->blocks ?? [];
    @endphp
    <style>
        body{background:{{ $background }};font-family:{{ $font }},serif}
        html{scroll-behavior:smooth}
        .si-open{transition:opacity .7s ease,transform .7s ease}
        .si-open.is-hidden{opacity:0;transform:translateY(12px)}
    </style>
</head>
<body class="min-h-screen text-stone-800">
<main class="mx-auto max-w-4xl px-4 py-8 md:px-8">
    @if(count($blocks))
        @foreach($blocks as $block)
            @if($block['visible'] ?? true)
                @include('invitations.blocks.render', ['block' => $block, 'renderer' => $renderer])
            @endif
        @endforeach
    @else
        <section class="flex min-h-[80vh] flex-col items-center justify-center rounded-[2rem] bg-white px-6 py-20 text-center shadow-sm">
            <p class="text-xs tracking-[.4em] text-amber-800">THE WEDDING OF</p>
            <h1 class="mt-8 font-serif text-5xl md:text-7xl">{{ $invitation->groom_name }}</h1>
            <p class="my-3 font-serif text-4xl text-emerald-800">&amp;</p>
            <h2 class="font-serif text-5xl md:text-7xl">{{ $invitation->bride_name }}</h2>
            <p class="mt-10 max-w-xl leading-8 text-stone-600">{{ $invitation->content['welcome'] ?? 'Dengan penuh sukacita, kami mengundang Anda untuk hadir di hari bahagia kami.' }}</p>
        </section>
    @endif
    <footer class="mt-10 border-t border-stone-200 py-10 text-center text-sm text-stone-500">
        <p>Terima kasih atas doa dan kehadiran Anda.</p>
        <p class="mt-2 font-serif text-2xl text-emerald-900">{{ $invitation->title }}</p>
        <p class="mt-4 text-[10px] tracking-[.25em]">POWERED BY SATYAINVITE</p>
    </footer>
</main>
</body>
</html>
