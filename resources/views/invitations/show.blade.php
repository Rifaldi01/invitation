<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $invitation->title }}</title>
    <meta name="description" content="Undangan pernikahan {{ $invitation->title }}">
    <script src="https://cdn.tailwindcss.com"></script>
    @php
        $design = $invitation->design_settings ?? [];
        $background = is_string($design['background'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $design['background']) ? $design['background'] : '#faf7f2';
        $font = in_array($design['font'] ?? '', ['Georgia', 'Arial', 'system-ui'], true) ? $design['font'] : 'Georgia';
    @endphp
    <style>body{background:{{ $background }};font-family:{{ $font }},serif}</style>
</head>
<body class="text-stone-800">
<main class="mx-auto max-w-3xl px-5 py-10 text-center">
    <section class="my-6 flex min-h-[75vh] flex-col items-center justify-center rounded-[2rem] bg-gradient-to-b from-rose-100/70 via-white to-amber-50 p-8">
        <p class="text-xs tracking-[.4em] text-rose-700">THE WEDDING OF</p>
        <p class="mt-8 font-serif text-5xl md:text-7xl">{{ $invitation->groom_name }}</p>
        <p class="my-3 font-serif text-4xl text-rose-600">&amp;</p>
        <p class="font-serif text-5xl md:text-7xl">{{ $invitation->bride_name }}</p>
        <p class="mt-12 text-xs tracking-[.3em]">WE INVITE YOU TO CELEBRATE OUR WEDDING</p>
        <a href="#invitation" class="mt-8 rounded-full bg-rose-700 px-6 py-3 text-white">Buka Undangan</a>
    </section>

    <section id="invitation" class="py-12">
        <p class="font-serif text-3xl text-rose-800">Assalamu’alaikum Warahmatullahi Wabarakatuh</p>
        <p class="mt-6 leading-8 text-stone-600">{{ $invitation->content['welcome'] ?? 'Dengan penuh sukacita, kami mengundang Anda untuk hadir di hari bahagia kami.' }}</p>
    </section>

    @if(!empty($invitation->blocks))
        @foreach($invitation->blocks as $block)
            @if($block['visible'] ?? true)
                @include('invitations.blocks.render', ['block' => $block, 'renderer' => $renderer])
            @endif
        @endforeach
    @else
        @foreach(($invitation->sections ?? []) as $section)
            @if($section['visible'] ?? true)
                <section class="border-t border-rose-200 py-12">
                    <p class="text-xs tracking-[.3em] text-rose-600">{{ strtoupper($section['type']) }}</p>
                    <h2 class="mt-3 font-serif text-4xl">{{ $section['label'] ?? ucfirst($section['type']) }}</h2>
                    @if(($section['type'] ?? '')==='event')
                        <p class="mt-4 text-stone-500">Informasi waktu dan lokasi acara dapat ditambahkan melalui editor.</p>
                    @elseif(($section['type'] ?? '')==='rsvp')
                        <p class="mt-4 text-stone-500">Merupakan suatu kehormatan bagi kami atas kehadiran dan doa restu Anda.</p>
                    @endif
                </section>
            @endif
        @endforeach
    @endif

    <footer class="py-12 text-sm text-stone-500">Terima kasih atas doa dan restu Anda.<div class="mt-2 font-serif text-2xl text-rose-800">{{ $invitation->title }}</div></footer>
</main>
</body>
</html>
