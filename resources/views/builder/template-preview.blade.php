<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Preview {{ $template->name }}</title><script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-[#faf7f2] text-stone-800">
<header class="sticky top-0 z-20 flex items-center justify-between border-b bg-white/95 px-5 py-3 backdrop-blur">
    <div><p class="text-xs uppercase tracking-widest text-rose-600">Preview Template</p><h1 class="font-semibold">{{ $template->name }}</h1></div>
    <a href="{{ route('builder.create') }}" class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white">Pilih template</a>
</header>
<main class="mx-auto max-w-3xl px-5 py-8">
    <section class="flex min-h-[65vh] flex-col items-center justify-center rounded-[2rem] bg-gradient-to-b from-rose-100 via-white to-amber-50 p-8 text-center">
        <p class="text-xs tracking-[.4em] text-rose-700">THE WEDDING OF</p>
        <h2 class="mt-8 font-serif text-5xl md:text-7xl">Nama Mempelai</h2>
        <p class="my-3 font-serif text-4xl text-rose-600">&amp;</p>
        <h2 class="font-serif text-5xl md:text-7xl">Nama Pasangan</h2>
        <p class="mt-10 text-xs tracking-[.3em]">SAVE THE DATE</p>
    </section>
    <div class="py-8 text-center"><span class="rounded-full bg-rose-100 px-4 py-2 text-xs font-semibold uppercase tracking-wider text-rose-800">{{ $template->category }}</span></div>
    @php $schema = $template->schema ?? []; @endphp
    @if(!empty($schema['blocks']))
        @foreach($schema['blocks'] as $block)
            @if($block['visible'] ?? true)
                @include('invitations.blocks.render', ['block' => $block, 'renderer' => $renderer])
            @endif
        @endforeach
    @else
        @foreach(($schema['sections'] ?? []) as $section)
            <section class="border-t border-rose-200 py-12 text-center">
                <p class="text-xs tracking-[.3em] text-rose-600">{{ strtoupper($section['type'] ?? 'SECTION') }}</p>
                <h2 class="mt-3 font-serif text-4xl">{{ $section['label'] ?? ucfirst($section['type'] ?? 'Section') }}</h2>
            </section>
        @endforeach
    @endif
    <footer class="py-12 text-center text-sm text-stone-500">Preview desain {{ $template->name }}</footer>
</main>
</body>
</html>
