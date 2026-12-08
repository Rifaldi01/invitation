
@php
    $type = $block['type'] ?? '';

    $content = is_array($block['content'] ?? null)
        ? $block['content']
        : [];

    $style = is_array($block['style'] ?? null)
        ? $block['style']
        : [];

    /*
    |--------------------------------------------------------------------------
    | Alignment
    |--------------------------------------------------------------------------
    */
    $requestedAlign = $style['align'] ?? 'center';

    $align = in_array(
        $requestedAlign,
        ['left', 'center', 'right'],
        true
    ) ? $requestedAlign : 'center';

    /*
    |--------------------------------------------------------------------------
    | Text Color
    |--------------------------------------------------------------------------
    */
    $requestedColor = $style['color'] ?? '#444444';

    $color = is_string($requestedColor)
        && preg_match('/^#[0-9a-fA-F]{6}$/', $requestedColor)
            ? $requestedColor
            : '#444444';

    /*
    |--------------------------------------------------------------------------
    | Media URL
    |--------------------------------------------------------------------------
    */
    $mediaId = isset($content['media_id'])
        ? (int) $content['media_id']
        : null;

    $mediaUrl = $renderer->mediaUrl($mediaId)
        ?: ($content['url'] ?? null);

    /*
    |--------------------------------------------------------------------------
    | Validate Media URL
    |--------------------------------------------------------------------------
    */
    if (!is_string($mediaUrl) || trim($mediaUrl) === '') {
        $mediaUrl = null;
    }

    /*
    |--------------------------------------------------------------------------
    | Gallery Items
    |--------------------------------------------------------------------------
    */
    $galleryItems = is_array($content['items'] ?? null)
        ? $content['items']
        : [];
@endphp

<section
    class="border-t border-rose-100 py-10"
    style="text-align: {{ $align }}; color: {{ $color }};"
>
    @switch($type)

        {{-- =========================================================
             HEADING
        ========================================================== --}}
        @case('heading')

            @php
                $requestedLevel = $content['level'] ?? 'h2';

                $level = in_array(
                    $requestedLevel,
                    ['h1', 'h2', 'h3', 'h4'],
                    true
                ) ? $requestedLevel : 'h2';

                $headingText = $content['text'] ?? '';
            @endphp

            @if($level === 'h1')
                <h1 class="font-serif text-4xl md:text-5xl">
                    {{ $headingText }}
                </h1>
            @elseif($level === 'h3')
                <h3 class="font-serif text-2xl">
                    {{ $headingText }}
                </h3>
            @elseif($level === 'h4')
                <h4 class="font-serif text-xl">
                    {{ $headingText }}
                </h4>
            @else
                <h2 class="font-serif text-3xl md:text-4xl">
                    {{ $headingText }}
                </h2>
            @endif

            @break


            {{-- =========================================================
                 PARAGRAPH
            ========================================================== --}}
        @case('paragraph')

            <div class="prose mx-auto max-w-none leading-8">
                {!! $renderer->safeHtml($content['html'] ?? '') !!}
            </div>

            @break


            {{-- =========================================================
                 IMAGE
            ========================================================== --}}
        @case('image')

            @if($mediaUrl)
                <figure>
                    <img
                        src="{{ $mediaUrl }}"
                        alt="{{ $content['alt'] ?? '' }}"
                        loading="lazy"
                        class="mx-auto max-h-[650px] rounded-2xl object-cover"
                    >

                    @if(!empty($content['caption']))
                        <figcaption class="mt-2 text-sm text-stone-500">
                            {{ $content['caption'] }}
                        </figcaption>
                    @endif
                </figure>
            @endif

            @break


            {{-- =========================================================
                 AUDIO
            ========================================================== --}}
        @case('audio')

            @if($mediaUrl)
                <audio
                    controls
                    preload="none"
                    class="mx-auto w-full max-w-md"
                    @if(!empty($content['loop'])) loop @endif
                >
                    <source src="{{ $mediaUrl }}">
                    Browser Anda tidak mendukung pemutar audio.
                </audio>
            @endif

            @break


            {{-- =========================================================
                 VIDEO
            ========================================================== --}}
        @case('video')

            @if($mediaUrl)
                <video
                    controls
                    playsinline
                    preload="metadata"
                    class="mx-auto max-h-[550px] w-full rounded-2xl"
                >
                    <source src="{{ $mediaUrl }}">
                    Browser Anda tidak mendukung pemutar video.
                </video>
            @endif

            @break


            {{-- =========================================================
                 FILE / DOCUMENT
            ========================================================== --}}
        @case('file')

            @if($mediaUrl)
                <a
                    href="{{ $mediaUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex rounded-full bg-rose-700 px-6 py-3 text-white"
                >
                    {{ $content['label'] ?? 'Unduh file' }}
                </a>
            @endif

            @break


            {{-- =========================================================
                 BUTTON
            ========================================================== --}}
        @case('button')

            @php
                $requestedButtonUrl = $content['url'] ?? '#';

                $buttonUrl = is_string($requestedButtonUrl)
                    && filter_var($requestedButtonUrl, FILTER_VALIDATE_URL)
                        ? $requestedButtonUrl
                        : '#';
            @endphp

            <a
                href="{{ $buttonUrl }}"
                @if($buttonUrl !== '#')
                    target="_blank"
                rel="noopener noreferrer"
                @endif
                class="inline-flex rounded-full bg-rose-700 px-6 py-3 text-white"
            >
                {{ $content['text'] ?? 'Selengkapnya' }}
            </a>

            @break


            {{-- =========================================================
                 QUOTE
            ========================================================== --}}
        @case('quote')

            <blockquote class="mx-auto max-w-xl border-l-4 border-rose-300 pl-5 text-left text-xl italic">
                “{{ $content['text'] ?? '' }}”

                @if(!empty($content['author']))
                    <footer class="mt-2 text-sm not-italic text-stone-500">
                        {{ $content['author'] }}
                    </footer>
                @endif
            </blockquote>

            @break


            {{-- =========================================================
                 DIVIDER
            ========================================================== --}}
        @case('divider')

            <hr class="mx-auto max-w-xs border-rose-200">

            @break


            {{-- =========================================================
                 SPACER
            ========================================================== --}}
        @case('spacer')

            @php
                $requestedHeight = (int) ($content['height'] ?? 40);

                $spacerHeight = min(
                    300,
                    max(0, $requestedHeight)
                );
            @endphp

            <div
                aria-hidden="true"
                style="height: {{ $spacerHeight }}px;"
            ></div>

            @break


            {{-- =========================================================
                 COUNTDOWN
            ========================================================== --}}
        @case('countdown')

            <div>
                <p class="font-serif text-2xl">
                    {{ $content['label'] ?? 'Menuju hari bahagia' }}
                </p>

                @if(!empty($content['date']))
                    <time datetime="{{ $content['date'] }}">
                        {{ $content['date'] }}
                    </time>
                @endif
            </div>

            @break


            {{-- =========================================================
                 CUSTOM HTML
            ========================================================== --}}
        @case('html')

            <div class="prose mx-auto">
                {!! $renderer->safeHtml($content['html'] ?? '') !!}
            </div>

            @break


            {{-- =========================================================
                 GALLERY
            ========================================================== --}}
        @case('gallery')

            <div class="mx-auto grid max-w-2xl grid-cols-2 gap-3">

                @foreach($galleryItems as $galleryItem)

                    @php
                        $galleryItem = is_array($galleryItem)
                            ? $galleryItem
                            : [];

                        $galleryMediaId = isset($galleryItem['media_id'])
                            ? (int) $galleryItem['media_id']
                            : null;

                        $galleryUrl = $renderer->mediaUrl($galleryMediaId)
                            ?: ($galleryItem['url'] ?? null);

                        if (!is_string($galleryUrl) || trim($galleryUrl) === '') {
                            $galleryUrl = null;
                        }
                    @endphp

                    @if($galleryUrl)
                        <img
                            src="{{ $galleryUrl }}"
                            alt="{{ $galleryItem['alt'] ?? '' }}"
                            loading="lazy"
                            class="h-48 w-full rounded-xl object-cover"
                        >
                    @endif

                @endforeach

            </div>

            @break


            {{-- =========================================================
                 COLUMNS
            ========================================================== --}}
        @case('columns')

            <div class="mx-auto grid max-w-2xl grid-cols-1 gap-4 sm:grid-cols-2">

                <div>
                    {{ $content['left'] ?? '' }}
                </div>

                <div>
                    {{ $content['right'] ?? '' }}
                </div>

            </div>

            @break


            {{-- =========================================================
                 UNKNOWN BLOCK
            ========================================================== --}}
        @default

            {{-- Block tidak dikenali tidak ditampilkan --}}

    @endswitch

</section>
