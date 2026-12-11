<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $invitation->title }} — SATYAINVITE</title>
    <meta name="description" content="Undangan pernikahan {{ $invitation->title }}">
    <meta name="theme-color" content="#183b32">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css">
    <link rel="stylesheet" href="https://cdn.lineicons.com/4.0/lineicons.css">
    @php
        $design = $invitation->design_settings ?? [];
        $background = is_string($design['background'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $design['background']) ? $design['background'] : '#f5f0e7';
        $font = in_array($design['font'] ?? '', ['Georgia', 'Arial', 'system-ui'], true) ? $design['font'] : 'Georgia';
        $blocks = $invitation->blocks ?? [];
        $recipient = $recipient ?? null;
        // Cover is read from the immutable Master template snapshot; User cannot edit these settings.
        $cover = data_get($invitation->template_snapshot, 'schema.settings.cover', []);
        $cover = is_array($cover) ? $cover : [];
        $coverBg = is_string($cover['background_color'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $cover['background_color']) ? $cover['background_color'] : '#183b32';
        $coverText = is_string($cover['text_color'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $cover['text_color']) ? $cover['text_color'] : '#f5f0e7';
        $coverImage = is_string($cover['background_image_url'] ?? null) && preg_match('~^(https?://|/storage/)~i', $cover['background_image_url']) ? $cover['background_image_url'] : null;
        $coverBackgroundType = in_array($cover['background_type'] ?? 'color', ['color', 'image', 'video', 'code'], true) ? ($cover['background_type'] ?? 'color') : 'color';
        $coverCustomCss = is_string($cover['custom_css'] ?? null) ? $cover['custom_css'] : '';
        $pageBackground = data_get($invitation->template_snapshot, 'schema.settings.page_background', []);
        $pageBackground = is_array($pageBackground) ? $pageBackground : [];
        $pageBackgroundType = in_array($pageBackground['type'] ?? 'color', ['color', 'image', 'video', 'code'], true) ? ($pageBackground['type'] ?? 'color') : 'color';
        $pageBackgroundColor = is_string($pageBackground['color'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $pageBackground['color']) ? $pageBackground['color'] : $background;
        $pageBackgroundUrl = is_string($pageBackground['url'] ?? null) && preg_match('~^(https?://|/storage/)~i', $pageBackground['url']) ? $pageBackground['url'] : null;
        $pageBackgroundCss = is_string($pageBackground['custom_css'] ?? null) ? $pageBackground['custom_css'] : '';
        $musicUrl = is_string($cover['music_url'] ?? null) && preg_match('~^(https?://|/storage/)~i', $cover['music_url']) ? $cover['music_url'] : null;
        // YouTube links are handled through an embedded player, not an HTML audio source.
        $youtubeMusicId = null;
        if ($musicUrl) {
            $musicHost = strtolower((string) parse_url($musicUrl, PHP_URL_HOST));
            $musicPath = (string) parse_url($musicUrl, PHP_URL_PATH);
            $musicQuery = [];
            parse_str((string) parse_url($musicUrl, PHP_URL_QUERY), $musicQuery);
            if (in_array($musicHost, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'music.youtube.com'], true)) {
                $candidate = $musicQuery['v'] ?? null;
                if (! $candidate && preg_match('~^/(?:embed|shorts|live)/([A-Za-z0-9_-]{11})~', $musicPath, $match)) {
                    $candidate = $match[1];
                }
                $youtubeMusicId = is_string($candidate) && preg_match('/^[A-Za-z0-9_-]{11}$/', $candidate) ? $candidate : null;
            } elseif ($musicHost === 'youtu.be') {
                $candidate = trim($musicPath, '/');
                $youtubeMusicId = preg_match('/^[A-Za-z0-9_-]{11}$/', $candidate) ? $candidate : null;
            }
        }
        $coverTitle = is_string($cover['title'] ?? null) ? $cover['title'] : 'The Wedding Of';
        $coverSubtitle = is_string($cover['subtitle'] ?? null) ? $cover['subtitle'] : $invitation->title;
        $coverButton = is_string($cover['button_text'] ?? null) ? $cover['button_text'] : 'Buka Undangan';
    @endphp
    <style>
        body{background:{{ $background }};font-family:{{ $font }},serif}
        html{scroll-behavior:smooth}
        .si-open{transition:opacity .7s ease,transform .7s ease}
        .si-open.is-hidden{opacity:0;transform:translateY(12px)}
        body{background:{{ $pageBackgroundColor }}}
        #si-cover{background-color:{{ $coverBg }};color:{{ $coverText }};isolation:isolate}
        #si-cover .si-cover-media{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;z-index:0}
        #si-cover .si-cover-shade{position:absolute;inset:0;background:linear-gradient(#0004,#0007);z-index:1}
        #si-cover .si-cover-inner{position:relative;z-index:2}
        #si-invitation-content{display:none} #si-invitation-content.is-visible{display:block}
        @if($coverCustomCss) #si-cover{ {{ $coverCustomCss }} } @endif
        @if($pageBackgroundCss) body{ {{ $pageBackgroundCss }} } @endif
    </style>
</head>
<body class="min-h-screen text-stone-800">
@if($pageBackgroundUrl && $pageBackgroundType==='image')
    <img src="{{ $pageBackgroundUrl }}" alt="" class="pointer-events-none fixed inset-0 z-0 h-full w-full object-cover" aria-hidden="true">
@elseif($pageBackgroundUrl && $pageBackgroundType==='video')
    <video src="{{ $pageBackgroundUrl }}" class="pointer-events-none fixed inset-0 z-0 h-full w-full object-cover" autoplay muted loop playsinline aria-hidden="true"></video>
@endif
@if($musicUrl && ! $youtubeMusicId)
    <audio id="si-cover-music" src="{{ $musicUrl }}" loop preload="none"></audio>
@endif
@if($youtubeMusicId)
    <div id="si-youtube-music" class="fixed bottom-4 right-4 z-40 hidden h-[200px] w-[200px] overflow-hidden rounded-xl bg-black shadow-xl" aria-label="Pemutar musik YouTube"></div>
@endif
<section id="si-cover" class="fixed inset-0 z-50 flex min-h-screen items-center justify-center overflow-hidden px-6 py-12 text-center">
    @if($coverImage && $coverBackgroundType==='image')
        <img src="{{ $coverImage }}" alt="" class="si-cover-media" aria-hidden="true">
        <div class="si-cover-shade"></div>
    @elseif($coverImage && $coverBackgroundType==='video')
        <video src="{{ $coverImage }}" class="si-cover-media" autoplay muted loop playsinline aria-hidden="true"></video>
        <div class="si-cover-shade"></div>
    @endif
    <div class="si-cover-inner w-full max-w-xl rounded-[2rem] border border-white/20 bg-black/10 px-7 py-14 backdrop-blur-[2px] md:px-12">
        <p class="text-xs uppercase tracking-[.35em] opacity-80">{{ $coverTitle }}</p>
        <h1 class="mt-6 font-serif text-4xl leading-tight md:text-6xl">{{ $invitation->groom_name }} <span class="text-amber-300">&amp;</span> {{ $invitation->bride_name }}</h1>
        <div class="mx-auto mt-8 h-px w-20 bg-current opacity-50"></div>
        <p class="mt-7 text-sm tracking-wide opacity-80">Kepada Yth.</p>
        <p class="mt-2 font-serif text-2xl md:text-3xl">{{ $recipient?->name ?? 'Tamu Undangan' }}</p>
        <p class="mt-5 text-sm opacity-80">{{ $coverSubtitle }}</p>
        <button id="si-open-invitation" type="button" class="mt-9 rounded-full border border-current px-8 py-3 text-sm font-semibold tracking-wide transition hover:bg-white hover:text-emerald-950">{{ $coverButton }}</button>
    </div>
</section>
<main id="si-invitation-content" class="relative z-10 mx-auto max-w-4xl px-4 py-8 md:px-8">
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
<script>
(function () {
    const cover = document.getElementById('si-cover');
    const openButton = document.getElementById('si-open-invitation');
    const content = document.getElementById('si-invitation-content');
    const music = document.getElementById('si-cover-music');
    const youtubeMusic = document.getElementById('si-youtube-music');
    const youtubeMusicId = @json($youtubeMusicId);
    if (!cover || !openButton || !content) return;
    openButton.addEventListener('click', function () {
        cover.classList.add('si-open','is-hidden');
        content.classList.add('is-visible');
        window.setTimeout(function () { cover.remove(); }, 750);
        if (music) music.play().catch(function () {});
        // Start YouTube playback only in the visitor's explicit button-click gesture.
        if (youtubeMusic && youtubeMusicId) {
            const player = document.createElement('iframe');
            player.width = '200';
            player.height = '200';
            player.title = 'Background music';
            player.allow = 'autoplay; encrypted-media';
            player.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(youtubeMusicId)
                + '?autoplay=1&loop=1&playlist=' + encodeURIComponent(youtubeMusicId)
                + '&controls=1&playsinline=1&rel=0';
            youtubeMusic.classList.remove('hidden');
            youtubeMusic.appendChild(player);
        }
    });
})();
</script>
</body>
</html>
