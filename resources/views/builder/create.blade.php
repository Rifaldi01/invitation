<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Pilih Template Undangan</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .template-card:has(input:checked){border-color:#e11d48;box-shadow:0 0 0 2px rgba(225,29,72,.16)}
        .template-card input:focus-visible{outline:2px solid #e11d48;outline-offset:3px}
    </style>
</head>
<body class="min-h-screen bg-[#faf8f6] text-slate-800">
<main class="mx-auto max-w-7xl px-5 py-8 md:px-8">
    <a href="{{ route('dashboard') }}" class="text-sm font-medium text-rose-700">← Kembali ke undangan saya</a>
    <header class="mt-6 max-w-3xl">
        <p class="text-xs font-semibold uppercase tracking-[.3em] text-rose-600">Wedding Studio</p>
        <h1 class="mt-2 text-3xl font-semibold md:text-4xl">Pilih desain undangan Anda</h1>
        <p class="mt-3 leading-7 text-slate-500">Pilih salah satu template yang telah disiapkan. Anda dapat melihat preview terlebih dahulu sebelum membuat undangan.</p>
    </header>

    @if($errors->any())
        <div class="mt-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
            <ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ route('builder.store') }}" class="mt-8" id="create-invitation-form">
        @csrf
        <section>
            <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                <div><h2 class="text-xl font-semibold">Katalog template</h2><p class="mt-1 text-sm text-slate-500">Template berlabel Premium memerlukan paket premium.</p></div>
                <span class="text-sm text-slate-500">{{ $templates->count() }} template tersedia</span>
            </div>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                <label class="template-card relative cursor-pointer rounded-2xl border-2 border-slate-200 bg-white p-3 transition hover:-translate-y-0.5 hover:shadow-md">
                    <input class="absolute right-4 top-4 h-4 w-4 accent-rose-600" type="radio" name="template_id" value="" required {{ old('template_id') === '' ? 'checked' : '' }}>
                    <div class="flex aspect-[4/5] items-center justify-center overflow-hidden rounded-xl bg-gradient-to-br from-stone-100 via-rose-50 to-amber-100 p-5 text-center">
                        <div><p class="text-[10px] tracking-[.35em] text-rose-700">THE WEDDING OF</p><p class="mt-6 font-serif text-3xl text-stone-800">Your</p><p class="font-serif text-3xl text-rose-700">Story</p><p class="mt-6 text-[9px] tracking-[.25em] text-stone-500">START FROM SCRATCH</p></div>
                    </div>
                    <div class="px-1 pb-1 pt-3"><div class="font-semibold">Mulai dari kosong</div><p class="mt-1 text-xs text-slate-500">Buat desain tanpa template.</p></div>
                </label>

                @forelse($templates as $template)
                    @php
                        $isAvailable = in_array($template->id, $availableTemplateIds, true);
                        $thumbnail = $template->thumbnail;
                        $thumbnailUrl = $thumbnail ? (str_starts_with($thumbnail, 'http') ? $thumbnail : asset('storage/'.$thumbnail)) : null;
                    @endphp
                    <article class="template-card relative rounded-2xl border-2 border-slate-200 bg-white p-3 transition hover:-translate-y-0.5 hover:shadow-md">
                        <label class="block {{ $isAvailable ? 'cursor-pointer' : 'cursor-not-allowed opacity-70' }}">
                            <input class="absolute right-7 top-7 z-10 h-4 w-4 accent-rose-600" type="radio" name="template_id" value="{{ $template->id }}" {{ old('template_id') == $template->id ? 'checked' : '' }} {{ $isAvailable ? '' : 'disabled' }}>
                            <div class="relative flex aspect-[4/5] items-center justify-center overflow-hidden rounded-xl bg-gradient-to-br from-rose-100 via-white to-amber-100 text-center">
                                @if($thumbnailUrl)
                                    <img src="{{ $thumbnailUrl }}" alt="{{ $template->name }}" class="h-full w-full object-cover">
                                @else
                                    <div class="p-5"><p class="text-[10px] tracking-[.35em] text-rose-700">THE WEDDING OF</p><p class="mt-6 font-serif text-3xl text-stone-800">{{ $template->name }}</p><p class="mt-6 text-[9px] tracking-[.25em] text-stone-500">{{ strtoupper($template->category) }}</p></div>
                                @endif
                                @if($template->is_premium)
                                    <span class="absolute left-3 top-3 rounded-full bg-amber-400 px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-amber-950">Premium</span>
                                @endif
                                @unless($isAvailable)
                                    <div class="absolute inset-0 flex items-center justify-center bg-slate-950/55 p-4 text-center text-sm font-semibold text-white">Tidak tersedia pada paket Anda</div>
                                @endunless
                            </div>
                            <div class="px-1 pb-1 pt-3">
                                <div class="font-semibold">{{ $template->name }}</div>
                                <p class="mt-1 text-xs capitalize text-slate-500">{{ $template->category }} · {{ $template->is_premium ? 'Premium' : 'Gratis' }}</p>
                            </div>
                        </label>
                        <a href="{{ route('builder.templates.preview', $template) }}" target="_blank" class="mt-2 block rounded-lg border border-slate-200 px-3 py-2 text-center text-xs font-semibold text-slate-700 hover:bg-slate-50">Lihat preview</a>
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-sm text-slate-500 sm:col-span-2 lg:col-span-3">Belum ada template yang dipublikasikan oleh Admin Master. Anda tetap dapat memilih “Mulai dari kosong”.</div>
                @endforelse
            </div>
        </section>

        <section class="mt-10 rounded-2xl border border-slate-200 bg-white p-5 md:p-7">
            <h2 class="text-xl font-semibold">Data mempelai</h2>
            <p class="mt-1 text-sm text-slate-500">Data ini akan digunakan untuk membuat alamat undangan.</p>
            <div class="mt-5 grid gap-4 md:grid-cols-2">
                <label class="block text-sm font-medium">Nama mempelai pria
                    <input name="groom_name" value="{{ old('groom_name') }}" required maxlength="80" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal outline-none focus:border-rose-500 focus:ring-2 focus:ring-rose-100" placeholder="Contoh: Rifaldi">
                </label>
                <label class="block text-sm font-medium">Nama mempelai wanita
                    <input name="bride_name" value="{{ old('bride_name') }}" required maxlength="80" class="mt-2 w-full rounded-xl border border-slate-300 px-4 py-3 font-normal outline-none focus:border-rose-500 focus:ring-2 focus:ring-rose-100" placeholder="Contoh: Aisyah">
                </label>
            </div>
            <div class="mt-5 rounded-xl bg-rose-50 p-4"><p class="text-xs font-semibold uppercase tracking-wider text-rose-700">Alamat undangan</p><p id="domain-preview" class="mt-1 font-semibold text-rose-950">nama-pria-nama-wanita.{{ config('invitation.domain') }}</p></div>
            <button type="submit" class="mt-6 w-full rounded-xl bg-rose-600 px-6 py-3.5 font-semibold text-white shadow-sm transition hover:bg-rose-700 md:w-auto">Gunakan template dan lanjutkan <span aria-hidden="true">→</span></button>
        </section>
    </form>
</main>
<script>
    const slugify = value => value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');
    function updateDomain(){
        const groom = document.querySelector('[name="groom_name"]').value || 'nama-pria';
        const bride = document.querySelector('[name="bride_name"]').value || 'nama-wanita';
        document.querySelector('#domain-preview').textContent = slugify(groom)+'-'+slugify(bride)+'.{{ config('invitation.domain') }}';
    }
    document.querySelectorAll('[name="groom_name"],[name="bride_name"]').forEach(el => el.addEventListener('input', updateDomain));
</script>
</body>
</html>
