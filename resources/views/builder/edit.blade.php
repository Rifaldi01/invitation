<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Editor Undangan — SATYAINVITE</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body{background:#f5f0e7;color:#252525}
        .si-panel{background:#fff;border:1px solid #e7e0d5;border-radius:18px}
        .si-field{width:100%;border:1px solid #ddd5c8;border-radius:10px;padding:9px 11px;background:#fff}
        .si-preview{background:#fff;border:1px solid #e7e0d5;border-radius:22px;min-height:70vh}
    </style>
</head>
<body>
<form method="POST" action="{{ route('builder.update', $invitation) }}" id="invitation-editor">
    @csrf
    @method('PUT')
    <input type="hidden" name="blocks_json" id="blocks-json">
    <header class="sticky top-0 z-30 border-b border-stone-200 bg-white/95 px-4 py-3 backdrop-blur">
        <div class="mx-auto flex max-w-[1500px] flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('dashboard') }}" class="text-sm text-emerald-800">← Undangan saya</a>
                <div class="mt-1 font-semibold">SATYAINVITE <span class="font-normal text-stone-400">/ Editor</span></div>
                <div class="text-xs text-stone-500">{{ data_get($invitation->template_snapshot, 'template_name', 'Template undangan') }}</div>
            </div>
            <div class="flex gap-2">
                <button name="status" value="draft" class="rounded-xl border border-stone-300 px-4 py-2 text-sm font-semibold">Simpan Draft</button>
                <button name="status" value="published" class="rounded-xl bg-emerald-900 px-4 py-2 text-sm font-semibold text-white">Publikasikan</button>
            </div>
        </div>
    </header>

    <main class="mx-auto grid max-w-[1500px] gap-5 p-4 lg:grid-cols-[320px_minmax(0,1fr)] lg:p-6">
        <aside class="space-y-4">
            <section class="si-panel p-5">
                <p class="text-xs font-semibold uppercase tracking-[.2em] text-amber-700">Informasi undangan</p>
                <h1 class="mt-2 text-xl font-semibold">Data mempelai</h1>
                <label class="mt-4 block text-sm">Nama mempelai pria
                    <input class="si-field mt-1" name="groom_name" maxlength="80" required value="{{ old('groom_name', $invitation->groom_name) }}">
                </label>
                <label class="mt-3 block text-sm">Nama mempelai wanita
                    <input class="si-field mt-1" name="bride_name" maxlength="80" required value="{{ old('bride_name', $invitation->bride_name) }}">
                </label>
                <div class="mt-4 rounded-xl bg-[#f5f0e7] p-3 text-xs leading-6">
                    <div class="font-semibold text-emerald-900">Alamat undangan</div>
                    <div class="break-all">{{ url('/i/'.$invitation->slug) }}</div>
                    <div class="mt-1 text-stone-500">Aktif sampai {{ $invitation->expires_at?->format('d M Y') ?? 'Tidak dibatasi' }}</div>
                </div>
            </section>

            <section class="si-panel p-5">
                <p class="text-xs font-semibold uppercase tracking-[.2em] text-amber-700">Kustomisasi</p>
                <h2 class="mt-1 text-lg font-semibold">Konten yang diizinkan</h2>
                <p class="mt-1 text-xs leading-5 text-stone-500">Anda hanya dapat mengubah bagian yang diizinkan Master. Struktur, urutan, dan komponen template tetap terkunci.</p>
                <div id="block-controls" class="mt-4 space-y-4">
                    @foreach(($invitation->blocks ?? []) as $index => $block)
                        @php
                            $blockContent = is_array($block['content'] ?? null) ? $block['content'] : [];
                            $blockStyle = is_array($block['style'] ?? null) ? $block['style'] : [];
                            $permissions = is_array($block['permissions'] ?? null) ? $block['permissions'] : [];
                            $canText = (bool) ($permissions['user_can_edit_text'] ?? false);
                            $canMedia = (bool) ($permissions['user_can_replace_image'] ?? false);
                            $canColor = (bool) ($permissions['user_can_change_color'] ?? false);
                            $canAlign = (bool) ($permissions['user_can_change_alignment'] ?? false);
                        @endphp
                        <div class="rounded-xl border border-stone-200 p-3" data-block-control="{{ $index }}">
                            <div class="mb-3 flex items-center justify-between gap-2">
                                <span class="text-xs font-bold uppercase tracking-wider text-stone-500">{{ ucfirst($block['type'] ?? 'blok') }}</span>
                                <span class="text-[10px] text-stone-400">#{{ $index + 1 }}</span>
                            </div>

                            @if($canText)
                                @foreach(['text','html','author','caption','alt','label','url','date','left','right'] as $key)
                                    @if(array_key_exists($key, $blockContent))
                                        <label class="mb-2 block text-xs capitalize text-stone-600">{{ $key }}
                                            @if(in_array($key, ['html','left','right'], true))
                                                <textarea class="si-field mt-1" rows="3" data-content="{{ $key }}">{{ $blockContent[$key] }}</textarea>
                                            @else
                                                <input class="si-field mt-1" data-content="{{ $key }}" value="{{ $blockContent[$key] }}">
                                            @endif
                                        </label>
                                    @endif
                                @endforeach
                            @endif

                            @if($canMedia && in_array($block['type'] ?? '', ['image','audio','video','file'], true))
                                <label class="mb-2 block text-xs text-stone-600">ID Media
                                    <input class="si-field mt-1" type="number" min="1" data-content="media_id" value="{{ $blockContent['media_id'] ?? '' }}" placeholder="ID dari Media Library">
                                </label>
                            @endif

                            @if($canColor)
                                <label class="mb-2 block text-xs text-stone-600">Warna teks
                                    <input class="mt-1 block h-10 w-full rounded-lg border border-stone-300 p-1" type="color" data-style="color" value="{{ preg_match('/^#[0-9a-fA-F]{6}$/', $blockStyle['color'] ?? '') ? $blockStyle['color'] : '#444444' }}">
                                </label>
                            @endif

                            @if($canAlign)
                                <label class="mb-2 block text-xs text-stone-600">Perataan
                                    <select class="si-field mt-1" data-style="align">
                                        @foreach(['left'=>'Kiri','center'=>'Tengah','right'=>'Kanan'] as $value => $label)
                                            <option value="{{ $value }}" @selected(($blockStyle['align'] ?? 'center') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </label>
                            @endif

                            @if(! $canText && ! $canMedia && ! $canColor && ! $canAlign)
                                <p class="text-xs text-stone-400">Master mengunci seluruh pengaturan blok ini.</p>
                            @endif
                        </div>
                    @endforeach
                    @if(empty($invitation->blocks))
                        <p class="rounded-xl bg-amber-50 p-3 text-xs text-amber-900">Template ini belum memiliki blok. Hubungi Master untuk memperbarui desain template.</p>
                    @endif
                </div>
            </section>
        </aside>

        <section class="min-w-0">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div><p class="text-xs font-semibold uppercase tracking-[.2em] text-amber-700">Live template layout</p><h2 class="text-lg font-semibold">Pratinjau undangan</h2></div>
                <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-900">Struktur dikunci oleh Master</span>
            </div>
            <div class="si-preview overflow-hidden p-5 md:p-10" id="invitation-live-preview">
                <div class="mx-auto max-w-3xl">
                    @forelse(($invitation->blocks ?? []) as $block)
                        @if($block['visible'] ?? true)
                            @include('invitations.blocks.render', ['block' => $block, 'renderer' => $renderer])
                        @endif
                    @empty
                        <div class="py-24 text-center text-stone-400">Belum ada konten template.</div>
                    @endforelse
                </div>
            </div>
        </section>
    </main>
</form>

<script>
(function () {
    const initial = @json($invitation->blocks ?? []);
    const form = document.getElementById('invitation-editor');
    const hidden = document.getElementById('blocks-json');
    const blocks = JSON.parse(JSON.stringify(initial));

    document.querySelectorAll('[data-block-control]').forEach(function (panel) {
        const index = Number(panel.dataset.blockControl);
        panel.querySelectorAll('[data-content]').forEach(function (field) {
            field.addEventListener('input', function () {
                blocks[index].content = blocks[index].content || {};
                blocks[index].content[field.dataset.content] = field.type === 'number'
                    ? (field.value === '' ? null : Number(field.value))
                    : field.value;
                updateLivePreview(index);
            });
        });
        panel.querySelectorAll('[data-style]').forEach(function (field) {
            field.addEventListener('change', function () {
                blocks[index].style = blocks[index].style || {};
                blocks[index].style[field.dataset.style] = field.value;
                updateLivePreview(index);
            });
        });
    });

    function updateLivePreview(index) {
        const block = blocks[index];
        const preview = document.querySelector('[data-block-id="' + CSS.escape(String(block.id || '')) + '"]');
        if (!preview) return;
        const content = block.content || {};
        const style = block.style || {};
        preview.style.color = style.color || '';
        preview.style.textAlign = style.align || '';
        const heading = preview.querySelector('h1,h2,h3,h4');
        if (heading && typeof content.text === 'string') heading.textContent = content.text;
        const quote = preview.querySelector('blockquote');
        if (quote && typeof content.text === 'string') quote.firstChild.textContent = '“' + content.text + '”';
        const button = preview.querySelector('a');
        if (button && typeof content.text === 'string') button.textContent = content.text;
        const caption = preview.querySelector('figcaption');
        if (caption && typeof content.caption === 'string') caption.textContent = content.caption;
        const time = preview.querySelector('time');
        if (time && typeof content.date === 'string') { time.textContent = content.date; time.setAttribute('datetime', content.date); }
    }

    form.addEventListener('submit', function () {
        hidden.value = JSON.stringify(blocks);
    });
})();
</script>
</body>
</html>
