@php
    $type = $block['type'] ?? '';
    $content = is_array($block['content'] ?? null) ? $block['content'] : [];
    $style = is_array($block['style'] ?? null) ? $block['style'] : [];
    $requestedAlign = $style['align'] ?? 'center';
    $align = in_array($requestedAlign, ['left','center','right','justify'], true) ? $requestedAlign : 'center';
    $color = is_string($style['color'] ?? null) && preg_match('/^#[0-9a-fA-F]{6}$/', $style['color']) ? $style['color'] : '#444444';
    $css = ['text-align:'.$align, 'color:'.$color];
    foreach (['background'=>'background','backgroundColor'=>'background-color','width'=>'width','maxWidth'=>'max-width','minHeight'=>'min-height','padding'=>'padding','margin'=>'margin','gap'=>'gap','borderRadius'=>'border-radius','fontSize'=>'font-size','fontWeight'=>'font-weight','lineHeight'=>'line-height','letterSpacing'=>'letter-spacing','textTransform'=>'text-transform','display'=>'display','gridTemplateColumns'=>'grid-template-columns','justifyContent'=>'justify-content','alignItems'=>'align-items'] as $key=>$property) {
        if (isset($style[$key]) && is_string($style[$key]) && !preg_match('/[<>;{}]/', $style[$key])) $css[] = $property.':'.$style[$key];
    }
    $inlineStyle = implode(';', $css);
    $mediaId = isset($content['media_id']) ? (int) $content['media_id'] : null;
    $mediaUrl = $renderer->mediaUrl($mediaId) ?: ($content['url'] ?? null);
    if (!is_string($mediaUrl) || trim($mediaUrl) === '') $mediaUrl = null;
    $galleryItems = is_array($content['items'] ?? null) ? $content['items'] : [];
    $children = is_array($block['children'] ?? null) ? $block['children'] : [];
    $iconPaths = [
        'heart' => ['M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z'],
        'calendar' => ['M8 2v4','M16 2v4','M3 10h18','M5 4h14a2 2 0 0 1 2 2v14H3V6a2 2 0 0 1 2-2Z'],
        'clock' => ['M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Z','M12 6v6l4 2'],
        'pin' => ['M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z','M12 10a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z'],
        'music' => ['M9 18V5l12-2v13','M9 18a3 3 0 1 1-3-3c1.7 0 3 1.3 3 3Z','M21 16a3 3 0 1 1-3-3c1.7 0 3 1.3 3 3Z'],
        'camera' => ['M14 5l1.5 2H20a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2h4.5L10 5h4Z','M12 16a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Z'],
        'gift' => ['M20 12v10H4V12','M2 7h20v5H2z','M12 7v15','M12 7H7.5a2.5 2.5 0 1 1 2.5-2.5C10 6 12 7 12 7Z','M12 7h4.5A2.5 2.5 0 1 0 14 4.5C14 6 12 7 12 7Z'],
        'rings' => ['M7 7a5 5 0 1 0 0 10 5 5 0 0 0 0-10Z','M17 7a5 5 0 1 0 0 10 5 5 0 0 0 0-10Z'],
        'church' => ['M3 21h18','M5 21V10l7-5 7 5v11','M9 21v-6h6v6','M12 2v5','M9 4h6'],
        'flower' => ['M12 12c-4-7-9-3-5 1-6 4-1 9 3 5 4 6 9 1 5-3 6-4 1-9-3-5Z','M12 12v.01'],
        'star' => ['m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8l-6.2 3.2L7 14.2 2 9.3l6.9-1L12 2Z'],
        'mail' => ['M3 5h18v14H3z','m3 6 9 7 9-7'],
        'phone' => ['M5 3h4l2 5-3 2a16 16 0 0 0 6 6l2-3 5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2Z'],
        'check' => ['m5 12 4 4L19 6'],
        'sparkles' => ['m12 3 1.9 5.8L20 11l-6.1 2.2L12 19l-1.9-5.8L4 11l6.1-2.2L12 3Z','m19 14 1.2 2.8L23 18l-2.8 1.2L19 22l-1.2-2.8L15 18l2.8-1.2L19 14Z'],
    ];
    $iconName = is_string($content['name'] ?? null) && isset($iconPaths[$content['name']]) ? $content['name'] : 'heart';
    $iconSize = is_numeric($content['size'] ?? null) ? max(12, min(240, (int) $content['size'])) : 48;
@endphp
<section class="si-render-block si-block-{{ $type }}" data-block-id="{{ $block['id'] ?? '' }}" style="{{ $inlineStyle }}">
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
            <div><button type="button" class="inline-flex rounded-full bg-emerald-900 px-6 py-3 font-semibold text-white" onclick="this.nextElementSibling.showModal()">{{ $content['trigger_text'] ?? 'Lihat Pembayaran' }}</button><dialog class="w-[min(92vw,520px)] rounded-2xl p-0 shadow-2xl backdrop:bg-stone-950/60"><div class="relative p-6 text-center"><button type="button" class="absolute right-4 top-3 text-2xl text-stone-500" onclick="this.closest('dialog').close()" aria-label="Tutup">×</button><h3 class="pr-6 font-serif text-2xl">{{ $content['title'] ?? 'Informasi Pembayaran' }}</h3>@if(!empty($content['description']))<p class="mt-2 text-sm text-stone-600">{{ $content['description'] }}</p>@endif @if($mediaUrl)<img src="{{ $mediaUrl }}" alt="QRIS" class="mx-auto mt-4 max-h-72 w-auto rounded-xl object-contain">@endif @if(!empty($content['bank_name']) || !empty($content['account_number']))<div class="mt-4 rounded-xl bg-stone-50 p-4 text-left"><p class="text-xs uppercase tracking-wider text-stone-500">{{ $content['bank_name'] ?? 'Rekening' }}</p><p class="mt-1 text-xl font-bold tracking-wider">{{ $content['account_number'] ?? '' }}</p><p class="mt-1 text-sm text-stone-600">a.n. {{ $content['account_holder'] ?? '' }}</p></div>@endif</div></dialog></div>
            @break
        @case('icon')
            <span class="inline-flex items-center justify-center" role="img" aria-label="{{ $content['aria_label'] ?? ucfirst($iconName) }}">
                <svg xmlns="http://www.w3.org/2000/svg" width="{{ $iconSize }}" height="{{ $iconSize }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    @foreach($iconPaths[$iconName] as $path)
                        <path d="{{ $path }}"></path>
                    @endforeach
                </svg>
            </span>
            @break
        @case('heading')
            @php $level = in_array($content['level'] ?? 'h2', ['h1','h2','h3','h4'], true) ? $content['level'] : 'h2'; @endphp
            <{{ $level }} class="font-serif {{ $level === 'h1' ? 'text-4xl md:text-5xl' : ($level === 'h2' ? 'text-3xl md:text-4xl' : 'text-2xl') }}">{{ $content['text'] ?? '' }}</{{ $level }}>
            @break
        @case('paragraph')
            <div class="prose mx-auto max-w-none leading-8">{!! $renderer->safeHtml($content['html'] ?? '') !!}</div>
            @break
        @case('image')
            @if($mediaUrl)<figure><img src="{{ $mediaUrl }}" alt="{{ $content['alt'] ?? '' }}" loading="lazy" class="mx-auto max-h-[650px] object-cover" style="border-radius:{{ is_string($style['borderRadius'] ?? null) ? $style['borderRadius'] : '16px' }}">@if(!empty($content['caption']))<figcaption class="mt-2 text-sm text-stone-500">{{ $content['caption'] }}</figcaption>@endif</figure>@endif
            @break
        @case('audio')
            @if($mediaUrl)<audio controls preload="none" class="mx-auto w-full max-w-md" @if(!empty($content['loop'])) loop @endif><source src="{{ $mediaUrl }}">Browser Anda tidak mendukung pemutar audio.</audio>@endif
            @break
        @case('video')
            @if($mediaUrl)<video controls playsinline preload="metadata" class="mx-auto max-h-[550px] w-full rounded-2xl"><source src="{{ $mediaUrl }}">Browser Anda tidak mendukung pemutar video.</video>@endif
            @break
        @case('file')
            @if($mediaUrl)<a href="{{ $mediaUrl }}" target="_blank" rel="noopener noreferrer" class="inline-flex rounded-full bg-emerald-800 px-6 py-3 text-white">{{ $content['label'] ?? 'Unduh file' }}</a>@endif
            @break
        @case('button')
            @php $buttonUrl = is_string($content['url'] ?? null) && filter_var($content['url'], FILTER_VALIDATE_URL) ? $content['url'] : '#'; @endphp
            <a href="{{ $buttonUrl }}" @if($buttonUrl !== '#') target="_blank" rel="noopener noreferrer" @endif class="inline-flex rounded-full bg-emerald-800 px-6 py-3 text-white">{{ $content['text'] ?? 'Selengkapnya' }}</a>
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
            <div><p class="font-serif text-2xl">{{ $content['label'] ?? 'Menuju hari bahagia' }}</p>@if(!empty($content['date']))<time datetime="{{ $content['date'] }}">{{ $content['date'] }}</time>@endif</div>
            @break
        @case('html')
            <div class="prose mx-auto">{!! $renderer->safeHtml($content['html'] ?? '') !!}</div>
            @break
        @case('gallery')
            <div class="mx-auto grid max-w-2xl grid-cols-2 gap-3">@foreach($galleryItems as $item)@php $item = is_array($item) ? $item : []; $url = $renderer->mediaUrl(isset($item['media_id']) ? (int)$item['media_id'] : null) ?: ($item['url'] ?? null); @endphp @if(is_string($url) && trim($url) !== '')<img src="{{ $url }}" alt="{{ $item['alt'] ?? '' }}" loading="lazy" class="h-48 w-full rounded-xl object-cover">@endif @endforeach</div>
            @break
    @endswitch
</section>
