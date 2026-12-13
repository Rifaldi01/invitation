@php
    $type = $block['type'] ?? '';
    $content = is_array($block['content'] ?? null) ? $block['content'] : [];
    $style = is_array($block['style'] ?? null) ? $block['style'] : [];
    $requestedAlign = $style['align'] ?? 'center';
    $align = in_array($requestedAlign, ['left','center','right','justify'], true) ? $requestedAlign : 'center';
    $headingLevel = in_array($content['level'] ?? 'h2', ['h1', 'h2', 'h3', 'h4'], true) ? ($content['level'] ?? 'h2') : 'h2';
    $buttonUrl = is_string($content['url'] ?? null) && filter_var($content['url'], FILTER_VALIDATE_URL) ? $content['url'] : '#';
    $color = is_string($style['color'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $style['color']) ? $style['color'] : '#444444';
    $backgroundImageUrl = isset($style['background_image_media_id']) ? $renderer->mediaUrl((int) $style['background_image_media_id']) : null;
    $css = ['text-align:'.$align, 'color:'.$color];
    if ($backgroundImageUrl) $css[] = 'background-image:url('.e($backgroundImageUrl).')';
    foreach (['background'=>'background','backgroundColor'=>'background-color','width'=>'width','maxWidth'=>'max-width','minHeight'=>'min-height','padding'=>'padding','margin'=>'margin','gap'=>'gap','borderRadius'=>'border-radius','fontSize'=>'font-size','fontWeight'=>'font-weight','lineHeight'=>'line-height','letterSpacing'=>'letter-spacing','textTransform'=>'text-transform','display'=>'display','gridTemplateColumns'=>'grid-template-columns','justifyContent'=>'justify-content','alignItems'=>'align-items','backgroundSize'=>'background-size','backgroundPosition'=>'background-position','backgroundRepeat'=>'background-repeat'] as $key=>$property) {
        if (isset($style[$key]) && is_string($style[$key]) && !preg_match('/[<>;{}]/', $style[$key])) $css[] = $property.':'.$style[$key];
    }
    $inlineStyle = implode(';', $css);
    $responsiveId = 'si-responsive-'.preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($block['id'] ?? uniqid()));
    $responsiveWidth = function ($value, $default = '100%') {
        $allowed = ['auto', '100%', '95%', '90%', '85%', '80%', '75%', '66.6667%', '50%', '1200px', '1100px', '960px', '800px', '720px', '640px', '540px', '480px'];
        return is_string($value) && in_array($value, $allowed, true) ? $value : $default;
    };
    $widthDesktop = $responsiveWidth($style['widthDesktop'] ?? null);
    $widthTablet = $responsiveWidth($style['widthTablet'] ?? null);
    $widthMobile = $responsiveWidth($style['widthMobile'] ?? null);
    $maxWidth = in_array($style['maxWidth'] ?? '1200px', ['none', '1200px', '1100px', '960px', '800px', '720px', '640px', '540px', '480px'], true) ? ($style['maxWidth'] ?? '1200px') : '1200px';
    $widthAlign = in_array($style['widthAlign'] ?? 'center', ['left', 'center', 'right'], true) ? ($style['widthAlign'] ?? 'center') : 'center';
    if (in_array($type, ['section', 'card'], true)) {
        $css[] = 'width:'.$widthDesktop;
        $css[] = 'max-width:'.($maxWidth === 'none' ? '100%' : $maxWidth);
        $css[] = 'margin-left:'.($widthAlign === 'right' ? 'auto' : ($widthAlign === 'center' ? 'auto' : '0'));
        $css[] = 'margin-right:'.($widthAlign === 'left' ? 'auto' : ($widthAlign === 'center' ? 'auto' : '0'));
        $inlineStyle = implode(';', $css);
    }
    $mediaId = isset($content['media_id']) ? (int) $content['media_id'] : null;
    $mediaUrl = $renderer->mediaUrl($mediaId) ?: ($content['url'] ?? null);
    if (!is_string($mediaUrl) || trim($mediaUrl) === '') $mediaUrl = null;
    $galleryItems = is_array($content['items'] ?? null) ? $content['items'] : [];
    $imageShape = in_array($style['imageShape'] ?? 'rounded', ['square', 'rounded', 'extra-rounded', 'circle'], true) ? ($style['imageShape'] ?? 'rounded') : 'rounded';
    $imageShapeCss = match ($imageShape) {
        'square' => 'width:100%;max-width:650px;height:auto;aspect-ratio:1;border-radius:0;',
        'extra-rounded' => 'border-radius:24px;',
        'circle' => 'width:260px;height:260px;aspect-ratio:1;border-radius:50%;',
        default => 'border-radius:12px;',
    };
    $children = is_array($block['children'] ?? null) ? $block['children'] : [];
    $iconLibrary = in_array($content['icon_library'] ?? 'fontawesome', ['fontawesome', 'boxicons', 'lineicons'], true) ? ($content['icon_library'] ?? 'fontawesome') : 'fontawesome';
    $iconClass = is_string($content['icon_class'] ?? null) ? trim($content['icon_class']) : '';
    $iconTokens = preg_split('/\s+/', $iconClass, -1, PREG_SPLIT_NO_EMPTY);
    $validIcon = count($iconTokens) >= 1 && count($iconTokens) <= 4 && collect($iconTokens)->every(fn ($token) => preg_match('/^[a-z0-9-]+$/i', $token));
    $allowedPrefix = ['fontawesome' => 'fa-', 'boxicons' => 'bx', 'lineicons' => 'lni'];
    if (! $validIcon || ! str_starts_with($iconTokens[0] ?? '', $allowedPrefix[$iconLibrary])) {
        $iconClass = 'fa-solid fa-heart';
    }
    $iconSize = is_numeric($content['size'] ?? null) ? max(12, min(240, (int) $content['size'])) : 48;
    $inlineIcon = is_array($content['inline_icon'] ?? null) ? $content['inline_icon'] : [];
    $inlineIconEnabled = ($inlineIcon['enabled'] ?? false) === true;
    $inlineIconClass = is_string($inlineIcon['class'] ?? null) && preg_match('/^fa-(solid|regular|brands) fa-[a-z0-9-]+$/', $inlineIcon['class']) ? $inlineIcon['class'] : 'fa-solid fa-heart';
    $inlineIconSize = is_numeric($inlineIcon['size'] ?? null) ? max(10, min(80, (int) $inlineIcon['size'])) : 18;
    $inlineIconGap = is_numeric($inlineIcon['gap'] ?? null) ? max(0, min(40, (int) $inlineIcon['gap'])) : 8;
    $inlineIconColor = is_string($inlineIcon['color'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $inlineIcon['color']) ? $inlineIcon['color'] : 'currentColor';
    $inlineIconPosition = ($inlineIcon['position'] ?? 'left') === 'right' ? 'right' : 'left';
    $inlineIconHtml = $inlineIconEnabled ? '<i class="'.e($inlineIconClass).'" style="font-size:'.$inlineIconSize.'px;color:'.e($inlineIconColor).';line-height:1" aria-hidden="true"></i>' : '';
    $renderInlineIcon = fn (string $text) => $inlineIconEnabled ? ($inlineIconPosition === 'left' ? $inlineIconHtml.$text : $text.$inlineIconHtml) : $text;
@endphp
@if(in_array($type, ['section', 'card'], true))
    <style>
        #{{ $responsiveId }} { width: {{ $widthDesktop }}; max-width: {{ $maxWidth === 'none' ? '100%' : $maxWidth }}; }
        @media (max-width: 1023px) { #{{ $responsiveId }} { width: {{ $widthTablet }} !important; } }
        @media (max-width: 639px) { #{{ $responsiveId }} { width: {{ $widthMobile }} !important; } }
    </style>
@endif
<section id="{{ $responsiveId }}" class="si-render-block si-block-{{ $type }}" data-block-id="{{ $block['id'] ?? '' }}" data-background-image="{{ $backgroundImageUrl ?? '' }}" style="{{ $inlineStyle }}">
    @switch($type)
        @case('section')
        @case('container')
        @case('row')
        @case('column')
        @case('card')
        @case('columns')
            <div class="si-block-inner" style="{{ in_array($type, ['row','columns'], true) ? 'display:grid;grid-template-columns:repeat('.max(1,min(4,(int)($content['columns'] ?? 2))).',minmax(0,1fr));gap:1rem;' : '' }}">
                @foreach($children as $child)
                    @if($child['visible'] ?? true)
                        @include('invitations.blocks.render', ['block' => $child, 'renderer' => $renderer])
                    @endif
                @endforeach
                @if(empty($children) && in_array($type, ['section','container','row','column','card'], true))
                    <div class="text-sm text-stone-400">{{ $content['label'] ?? ucfirst($type).' container' }}</div>
                @endif
            </div>

            @break
        @case('modal')
            @php
                $giftMethods = is_array($content['allowed_methods'] ?? null) ? $content['allowed_methods'] : ['qris', 'bank'];
                $giftPersonOne = trim((string) ($content['gift_person_1_name'] ?? 'Mempelai Wanita')) ?: 'Mempelai Wanita';
                $giftPersonTwo = trim((string) ($content['gift_person_2_name'] ?? 'Mempelai Pria')) ?: 'Mempelai Pria';
                $giftQrisOne = $renderer->mediaUrl(isset($content['qris_media_id_1']) ? (int) $content['qris_media_id_1'] : null);
                $giftQrisTwo = $renderer->mediaUrl(isset($content['qris_media_id_2']) ? (int) $content['qris_media_id_2'] : null);
            @endphp
            <div class="text-center">
                <button type="button" class="inline-flex items-center rounded-full bg-gradient-to-r from-emerald-950 to-emerald-800 px-7 py-3 font-semibold text-white shadow-lg shadow-emerald-950/15 transition hover:-translate-y-0.5" style="gap:{{ $inlineIconGap }}px" onclick="this.nextElementSibling.showModal()">{!! $renderInlineIcon(e($content['trigger_text'] ?? 'Kirim Hadiah')) !!}</button>
                <dialog class="w-[min(94vw,620px)] max-h-[88vh] overflow-y-auto rounded-3xl border border-amber-200/80 bg-[#fffdf8] p-0 text-left shadow-2xl backdrop:bg-stone-950/65">
                    <div class="relative overflow-hidden p-5 sm:p-7">
                        <div class="pointer-events-none absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-emerald-900 via-amber-400 to-emerald-900"></div>
                        <button type="button" class="absolute right-4 top-3 z-10 grid h-9 w-9 place-items-center rounded-full bg-white text-xl text-stone-500 shadow-sm transition hover:bg-stone-100" onclick="this.closest('dialog').close()" aria-label="Tutup">×</button>
                        <div class="mb-5 text-center">
                            <span class="mx-auto mb-2 grid h-11 w-11 place-items-center rounded-full bg-amber-50 text-amber-700">♡</span>
                            <h3 class="pr-7 font-serif text-2xl text-emerald-950 sm:text-3xl">{{ $content['title'] ?? 'Wedding Gift' }}</h3>
                            @if(!empty($content['description']))<p class="mx-auto mt-2 max-w-md text-sm leading-6 text-stone-600">{{ $content['description'] }}</p>@endif
                        </div>
                        @if(in_array('qris', $giftMethods, true))
                            <section class="mb-5">
                                <div class="mb-3 flex items-center gap-3"><span class="h-px flex-1 bg-amber-200"></span><h4 class="text-xs font-bold uppercase tracking-[.2em] text-emerald-900">Scan QRIS</h4><span class="h-px flex-1 bg-amber-200"></span></div>
                                <div class="grid grid-cols-2 gap-3 sm:gap-4">
                                    @foreach([['name'=>$giftPersonOne,'url'=>$giftQrisOne],['name'=>$giftPersonTwo,'url'=>$giftQrisTwo]] as $giftQris)
                                        <div class="rounded-2xl border border-amber-200/80 bg-white p-3 text-center shadow-[0_8px_24px_rgba(24,59,50,.06)]">
                                            @if($giftQris['url'])
                                                <img src="{{ $giftQris['url'] }}" alt="QRIS {{ $giftQris['name'] }}" class="mx-auto aspect-square w-full max-w-52 rounded-xl bg-white object-contain p-1">
                                            @else
                                                <div class="mx-auto grid aspect-square w-full max-w-52 place-items-center rounded-xl bg-stone-50 text-xs text-stone-400">QRIS belum tersedia</div>
                                            @endif
                                            <p class="mt-3 text-sm font-semibold text-emerald-950">{{ $giftQris['name'] }}</p>
                                        </div>
                                    @endforeach
                                </div>
                            </section>
                        @endif
                        @if(in_array('bank', $giftMethods, true))
                            <section class="rounded-2xl border border-amber-200/80 bg-white p-4 shadow-[0_8px_24px_rgba(24,59,50,.05)]">
                                <div class="mb-2 flex items-center gap-2"><span class="text-amber-600">✦</span><h4 class="text-xs font-bold uppercase tracking-[.18em] text-emerald-900">No. Rekening</h4></div>
                                @foreach([['name'=>$giftPersonOne,'number'=>$content['account_number_1'] ?? '', 'bank'=>$content['bank_1'] ?? ''],['name'=>$giftPersonTwo,'number'=>$content['account_number_2'] ?? '', 'bank'=>$content['bank_2'] ?? '']] as $giftAccount)
                                    @if(trim((string) $giftAccount['number']) !== '')
                                        <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 border-b border-stone-100 py-3 last:border-0">
                                            <span class="text-sm font-semibold text-emerald-950">{{ $giftAccount['name'] }}</span>
                                            <span class="text-right text-sm text-stone-700">{{ $giftAccount['number'] }} - {{ $giftAccount['bank'] ?: 'Bank' }}</span>
                                        </div>
                                    @endif
                                @endforeach
                            </section>
                        @endif
                    </div>
                </dialog>
            </div>

            @break
        @case('icon')
            <span class="inline-flex items-center justify-center" role="img" aria-label="{{ $content['aria_label'] ?? 'Icon' }}">
                <i class="{{ $iconClass }}" style="font-size: {{ $iconSize }}px; line-height: 1;" aria-hidden="true"></i>
            </span>

            @break
        @case('wedding_event')
            @php
                $eventOpacity = max(0, min(90, (int) ($content['overlay_opacity'] ?? 65))) / 100;
                $eventBackground = $renderer->mediaUrl(isset($content['background_image_media_id']) ? (int) $content['background_image_media_id'] : null);
                $eventBackgroundColor = is_string($content['background_color'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $content['background_color']) ? $content['background_color'] : '#183b32';
            @endphp
            <section class="relative overflow-hidden rounded-2xl bg-cover bg-center px-5 py-10 text-white sm:px-10" data-background-image="{{ $eventBackground ?? '' }}" style="min-height:760px;background-color:{{ $eventBackgroundColor }};background-image:linear-gradient(rgba(0,0,0,{{ $eventOpacity }}),rgba(0,0,0,{{ $eventOpacity }})){{ $eventBackground ? ',url('.e($eventBackground).')' : '' }}">
                <div class="mx-auto max-w-3xl text-center">
                    <div class="mb-10 font-serif text-3xl tracking-widest">{{ $content['logo_text'] ?? 'I ♥ D' }}</div>
                    <h2 class="mb-5 font-serif text-4xl italic sm:text-5xl">{{ $content['couple_names'] ?? 'Akad Nikah' }}</h2>
                    @foreach([1,2] as $eventNumber)
                        @if($eventNumber === 2)<hr class="my-6 border-white/70">@endif
                        <div class="py-5"><h3 class="font-serif text-2xl font-semibold">{{ $content['event_'.$eventNumber.'_title'] ?? ($eventNumber === 1 ? 'Akad Nikah' : 'Resepsi') }}</h3><p class="mt-3">{{ $content['event_'.$eventNumber.'_date'] ?? 'Tanggal acara' }}</p><p class="mt-2">{{ $content['event_'.$eventNumber.'_time'] ?? 'Waktu acara' }}</p><p class="mt-5 font-semibold">{{ $content['event_'.$eventNumber.'_venue'] ?? 'Nama tempat' }}</p><p class="mt-1 text-sm italic">{{ $content['event_'.$eventNumber.'_address'] ?? 'Alamat acara' }}</p>
                            @php $eventMap = trim((string) ($content['event_'.$eventNumber.'_map_url'] ?? '')); @endphp
                            @if($eventMap !== '' && filter_var($eventMap, FILTER_VALIDATE_URL))<a href="{{ $eventMap }}" target="_blank" rel="noopener noreferrer" class="mt-5 inline-flex items-center gap-2 rounded-xl border-2 border-white px-6 py-2.5 text-white"><i class="fa-solid fa-location-dot"></i> Location</a>@endif
                        </div>
                    @endforeach
                </div>
            </section>
            @break
        @case('google_map')
            @php
                $mapUrl = trim((string) ($content['map_url'] ?? ''));
                $mapParts = $mapUrl !== '' ? parse_url($mapUrl) : false;
                $mapHost = strtolower((string) (is_array($mapParts) ? ($mapParts['host'] ?? '') : ''));
                $mapPath = is_array($mapParts) ? (string) ($mapParts['path'] ?? '') : '';
                $validMapUrl = filter_var($mapUrl, FILTER_VALIDATE_URL)
                    && (
                        (in_array($mapHost, ['google.com', 'www.google.com', 'maps.google.com', 'google.co.id', 'www.google.co.id', 'maps.google.co.id'], true) && ($mapPath === '/' || str_starts_with($mapPath, '/maps')))
                        || in_array($mapHost, ['maps.app.goo.gl', 'goo.gl'], true)
                    );
                $mapQuery = '';
                if ($validMapUrl) {
                    $mapParameters = [];
                    parse_str((string) ($mapParts['query'] ?? ''), $mapParameters);
                    if (preg_match('/!3d(-?\\d+(?:\\.\\d+)?)!4d(-?\\d+(?:\\.\\d+)?)/', $mapUrl, $coordinates)) {
                        $mapQuery = $coordinates[1].','.$coordinates[2];
                    } elseif (preg_match('/@(-?\\d+(?:\\.\\d+)?),(-?\\d+(?:\\.\\d+)?)/', $mapUrl, $coordinates)) {
                        $mapQuery = $coordinates[1].','.$coordinates[2];
                    } elseif (!empty($mapParameters['ll'])) {
                        $mapQuery = (string) $mapParameters['ll'];
                    } elseif (!empty($mapParameters['q']) || !empty($mapParameters['query']) || !empty($mapParameters['destination'])) {
                        $mapQuery = (string) ($mapParameters['q'] ?? $mapParameters['query'] ?? $mapParameters['destination']);
                    } elseif (preg_match('~/maps/(?:place|search)/([^/?]+)~', $mapPath, $place)) {
                        $mapQuery = str_replace('+', ' ', rawurldecode($place[1]));
                    }
                }
                $mapEmbedUrl = null;
                if ($validMapUrl && in_array($mapHost, ['maps.app.goo.gl', 'goo.gl'], true)) {
                    // Short links must be expanded by the server before embedding.
                    // Google blocks maps.app.goo.gl pages inside iframes.
                    $mapEmbedUrl = null;
                } elseif ($validMapUrl && str_starts_with($mapPath, '/maps/embed')) {
                    $mapEmbedUrl = $mapUrl;
                } elseif ($validMapUrl && $mapQuery !== '') {
                    $mapEmbedUrl = 'https://www.google.com/maps?q='.rawurlencode($mapQuery).'&output=embed';
                } elseif ($validMapUrl && str_starts_with($mapPath, '/maps')) {
                    // Preserve canonical Maps parameters (for example cid or api=1)
                    // when the destination URL does not contain a simple q/query value.
                    $mapEmbedUrl = $mapUrl.(str_contains($mapUrl, '?') ? '&' : '?').'output=embed';
                }
            @endphp
            @if($mapEmbedUrl)
                <div class="overflow-hidden rounded-2xl border border-stone-200 bg-stone-50 shadow-sm">
                    <iframe src="{{ $mapEmbedUrl }}" title="Lokasi acara pada Google Maps" loading="lazy" referrerpolicy="no-referrer-when-downgrade" class="block w-full border-0" style="height:360px" allowfullscreen></iframe>
                    <a href="{{ $mapUrl }}" target="_blank" rel="noopener noreferrer" class="block px-4 py-3 text-center text-sm font-semibold text-emerald-900 transition hover:bg-emerald-50">Buka di Google Maps ↗</a>
                </div>
            @elseif($mapUrl !== '')
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                    Link pendek Google Maps belum berhasil diubah menjadi tautan peta. Buka kembali editor undangan, simpan ulang setelah proses konversi, lalu periksa pratinjau. Jika masih gagal, gunakan tautan Google Maps lengkap.
                    <a href="{{ $mapUrl }}" target="_blank" rel="noopener noreferrer" class="mt-2 block font-semibold underline">Buka lokasi di Google Maps ↗</a>
                </div>
            @endif

            @break
        @case('heading')
            <{{ $headingLevel }} class="inline-flex items-center font-serif {{ $headingLevel === 'h1' ? 'text-4xl md:text-5xl' : ($headingLevel === 'h2' ? 'text-3xl md:text-4xl' : 'text-2xl') }}" style="gap:{{ $inlineIconGap }}px">{!! $renderInlineIcon(e($content['text'] ?? '')) !!}</{{ $headingLevel }}>

            @break
        @case('paragraph')
            <div class="prose mx-auto max-w-none leading-8">{!! $renderer->safeHtml($content['html'] ?? '') !!}</div>

            @break
        @case('image')
            @if($mediaUrl)<figure><img src="{{ $mediaUrl }}" alt="{{ $content['alt'] ?? '' }}" loading="lazy" class="mx-auto max-h-[650px] object-cover" style="display:block;max-width:100%;object-fit:cover;{{ $imageShapeCss }}">@if(!empty($content['caption']))<figcaption class="mt-2 text-sm text-stone-500">{{ $content['caption'] }}</figcaption>@endif</figure>@endif

            @break
        @case('audio')
            @if($mediaUrl)<audio controls preload="none" class="mx-auto w-full max-w-md" @if(!empty($content['loop'])) loop @endif><source src="{{ $mediaUrl }}">Browser Anda tidak mendukung pemutar audio.</audio>@endif

            @break
        @case('video')
            @if($mediaUrl)<video controls playsinline preload="metadata" class="mx-auto max-h-[550px] w-full rounded-2xl"><source src="{{ $mediaUrl }}">Browser Anda tidak mendukung pemutar video.</video>@endif

            @break
        @case('file')
            @if($mediaUrl)<a href="{{ $mediaUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center rounded-full bg-emerald-800 px-6 py-3 text-white" style="gap:{{ $inlineIconGap }}px">{!! $renderInlineIcon(e($content['label'] ?? 'Unduh file')) !!}</a>@endif

            @break
        @case('button')
            <a href="{{ $buttonUrl }}" @if($buttonUrl !== '#') target="_blank" rel="noopener noreferrer" @endif class="inline-flex items-center rounded-full bg-emerald-800 px-6 py-3 text-white" style="gap:{{ $inlineIconGap }}px">{!! $renderInlineIcon(e($content['text'] ?? 'Selengkapnya')) !!}</a>

            @break
        @case('quote')
            <blockquote class="mx-auto max-w-xl border-l-4 border-amber-300 pl-5 text-left text-xl italic">“{{ $content['text'] ?? '' }}”@if(!empty($content['author']))<footer class="mt-2 text-sm not-italic text-stone-500">{{ $content['author'] }}</footer>@endif</blockquote>

            @break
        @case('divider')
            <hr class="mx-auto max-w-xs border-stone-200">

            @break
        @case('spacer')
            <div aria-hidden="true" style="height:{{ min(300,max(0,(int)($content['height'] ?? 40))) }}px"></div>

            @break
        @case('countdown')
            @php
                $countdownDate = trim((string) ($content['date'] ?? ''));
                $countdownBackground = trim((string) ($content['background_image_url'] ?? ''));
                if (! filter_var($countdownBackground, FILTER_VALIDATE_URL) || ! in_array(strtolower((string) parse_url($countdownBackground, PHP_URL_SCHEME)), ['http','https'], true)) $countdownBackground = '';
                $countdownOpacity = max(0, min(90, (int) ($content['overlay_opacity'] ?? 45))) / 100;
                $calendarUrl = $countdownDate !== '' ? 'https://calendar.google.com/calendar/render?action=TEMPLATE&text='.urlencode('Save The Date'). '&dates='.urlencode(str_replace(['-',':'], '', $countdownDate)).'/'.urlencode(str_replace(['-',':'], '', $countdownDate)).'&details='.urlencode('Wedding celebration') : '';
            @endphp
            <section class="relative flex min-h-[360px] items-center justify-center overflow-hidden bg-cover bg-center px-4 py-12 text-white sm:min-h-[460px]" style="background-image:linear-gradient(rgba(0,0,0,{{ $countdownOpacity }}),rgba(0,0,0,{{ $countdownOpacity }})){{ $countdownBackground ? ',url('.e($countdownBackground).')' : '' }}">
                <div class="w-full max-w-3xl text-center">
                    <h2 class="font-serif text-3xl italic tracking-wide sm:text-4xl">{{ $content['label'] ?? 'Countdown Times' }}</h2>
                    @if($countdownDate !== '')
                        <div class="mx-auto mt-9 grid max-w-2xl grid-cols-4 gap-2 sm:gap-6" data-countdown-target="{{ $countdownDate }}">
                            @foreach(['days'=>'Hari','hours'=>'Jam','minutes'=>'Menit','seconds'=>'Detik'] as $unit => $unitLabel)
                                <div><div class="font-serif text-2xl sm:text-3xl" data-countdown-{{ $unit }}>00</div><div class="text-sm sm:text-base">{{ $unitLabel }}</div></div>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-8 text-sm">Tanggal acara belum diatur.</p>
                    @endif
                    @if($calendarUrl !== '')<a href="{{ $calendarUrl }}" target="_blank" rel="noopener noreferrer" class="mt-8 inline-flex items-center gap-2 rounded-xl border-2 border-white px-6 py-2.5 text-white transition hover:bg-white hover:text-stone-900"><i class="fa-regular fa-calendar-check"></i> {{ $content['button_text'] ?? 'Save The Date' }}</a>@endif
                </div>
            </section>
            @break
        @case('html')
            <div class="prose mx-auto">{!! $renderer->safeHtml($content['html'] ?? '') !!}</div>

            @break
        @case('gallery')
            @php
                $galleryLimit = max(1, min(30, (int) ($content['max_images'] ?? 5)));
                $galleryItems = array_slice($galleryItems, 0, $galleryLimit);
                $galleryVariant = $content['component_variant'] ?? 'gallery';
            @endphp
            @if(in_array($galleryVariant, ['gallery-loop', 'masonry-gallery'], true))
                <div class="mx-auto max-w-3xl columns-2 gap-3 space-y-3">
            @else
                <div class="mx-auto grid max-w-3xl grid-cols-2 gap-3">
            @endif
                <?php foreach ($galleryItems as $item): ?>
                    <?php
                        $item = is_array($item) ? $item : [];
                        $galleryUrl = $renderer->mediaUrl(isset($item['media_id']) ? (int) $item['media_id'] : null) ?: ($item['url'] ?? null);
                    ?>
                    <?php if (is_string($galleryUrl) && trim($galleryUrl) !== ''): ?>
                        <img src="{{ $galleryUrl }}" alt="{{ $item['alt'] ?? '' }}" loading="lazy" class="mb-3 w-full break-inside-avoid object-cover" style="{{ $imageShapeCss }}">
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>

            @break
    @endswitch
</section>
@once
<script>
(function(){
    function updateCountdowns(){
        document.querySelectorAll('[data-countdown-target]').forEach(function(el){
            var target=new Date(el.dataset.countdownTarget+'T00:00:00').getTime();
            if(!Number.isFinite(target))return;
            var distance=Math.max(0,target-Date.now());
            var values={days:Math.floor(distance/86400000),hours:Math.floor(distance%86400000/3600000),minutes:Math.floor(distance%3600000/60000),seconds:Math.floor(distance%60000/1000)};
            Object.keys(values).forEach(function(key){var node=el.querySelector('[data-countdown-'+key+']');if(node)node.textContent=String(values[key]).padStart(2,'0');});
        });
    }
    updateCountdowns();window.setInterval(updateCountdowns,1000);
})();
</script>
@endonce
