<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#183b32">
    <meta name="description" content="Satyainvite membantu Anda menciptakan undangan digital yang personal, elegan, dan berkesan untuk setiap momen istimewa.">
    <meta property="og:title" content="Satyainvite — Every Moment Deserves an Elegant Invitation">
    <meta property="og:description" content="Undangan digital dengan desain eksklusif, personal, dan mudah dibagikan.">
    <title>Satyainvite — Every Moment Deserves an Elegant Invitation</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400;1,500&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: { colors: { forest:'#183B32', ivory:'#F5F0E7', champagne:'#C5A46D', ink:'#252525', muted:'#77746D' }, fontFamily: { sans:['DM Sans','sans-serif'], editorial:['Playfair Display','serif'] } } } };
    </script>
    <style>
        :root{--forest:#183b32;--ivory:#f5f0e7;--champagne:#c5a46d;--ink:#252525}
        html{scroll-behavior:smooth} body{font-family:'DM Sans',sans-serif;background:#fbfaf7;color:var(--ink)}
        .editorial{font-family:'Playfair Display',serif}.eyebrow{letter-spacing:.24em}
        .hero-image{background-image:linear-gradient(180deg,rgba(13,31,26,.04),rgba(13,31,26,.32)),url('https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=1800&q=88');background-size:cover;background-position:center}
        .grain{background-image:url("data:image/svg+xml,%3Csvg viewBox='0 0 180 180' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.8' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='.12'/%3E%3C/svg%3E")}
        .template-card{transition:transform .35s ease,box-shadow .35s ease}.template-card:hover{transform:translateY(-6px);box-shadow:0 24px 60px rgba(30,40,32,.12)}
        .nav-link{transition:color .2s ease}.nav-link:hover{color:var(--champagne)}
        @media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}.template-card{transition:none}}
    </style>
</head>
<body class="antialiased">
    <header class="absolute inset-x-0 top-0 z-30 border-b border-white/15 text-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-5 py-5 lg:px-8">
            <a href="/" class="flex items-center gap-3" aria-label="Satyainvite beranda">
                <span class="grid h-10 w-10 place-items-center rounded-full border border-champagne/80 text-champagne editorial text-xl">S</span>
                <span class="text-xl font-semibold tracking-[.12em]">SATYA<span class="font-normal text-champagne">INVITE</span></span>
            </a>
            <nav class="hidden items-center gap-9 text-sm text-white/85 md:flex" aria-label="Navigasi utama">
                <a class="nav-link" href="#koleksi">Koleksi</a><a class="nav-link" href="#keunggulan">Keunggulan</a><a class="nav-link" href="#proses">Cara kerja</a>
            </nav>
            <div class="flex items-center gap-3 text-sm">
                <a href="{{ route('login') }}" class="hidden px-3 py-2 text-white/90 transition hover:text-champagne sm:inline-flex">Masuk</a>
                <a href="{{ route('register') }}" class="rounded-full border border-champagne bg-champagne px-5 py-2.5 font-semibold text-ink transition hover:bg-[#d6b982]">Mulai sekarang <span aria-hidden="true">↗</span></a>
            </div>
        </div>
    </header>

    <main>
        <section class="relative min-h-[760px] overflow-hidden bg-forest text-white lg:min-h-[820px]">
            <div class="absolute inset-0 hero-image opacity-75"></div><div class="grain absolute inset-0 opacity-30"></div>
            <div class="absolute inset-0 bg-gradient-to-r from-[#102a23]/95 via-[#102a23]/65 to-[#102a23]/10"></div>
            <div class="relative mx-auto grid min-h-[760px] max-w-7xl items-center px-5 pb-20 pt-36 lg:min-h-[820px] lg:grid-cols-[1.05fr_.95fr] lg:px-8">
                <div class="max-w-2xl">
                    <p class="eyebrow text-[10px] font-semibold uppercase text-champagne sm:text-xs">A more meaningful way to invite</p>
                    <h1 class="editorial mt-7 text-5xl leading-[1.12] sm:text-6xl lg:text-[76px]">Setiap momen,<br><i class="font-normal text-[#dfc79f]">layak dikenang.</i></h1>
                    <p class="mt-7 max-w-lg text-base leading-8 text-white/75 sm:text-lg">Rangkai cerita istimewa dalam sebuah undangan digital yang dirancang dengan detail, sentuhan personal, dan keanggunan yang abadi.</p>
                    <div class="mt-9 flex flex-wrap items-center gap-4">
                        <a href="{{ route('register') }}" class="rounded-full bg-champagne px-7 py-4 text-sm font-semibold text-ink transition hover:bg-[#dfc79f]">Ciptakan undangan <span class="ml-2">↗</span></a>
                        <a href="#koleksi" class="rounded-full border border-white/40 px-7 py-4 text-sm font-medium text-white transition hover:border-champagne hover:text-champagne">Jelajahi inspirasi</a>
                    </div>
                    <div class="mt-14 flex items-center gap-5 text-xs text-white/60"><span class="h-px w-12 bg-champagne"></span><span>DESIGNED FOR YOUR MOMENT</span><span class="hidden sm:inline">·</span><span class="hidden sm:inline">MADE TO BE REMEMBERED</span></div>
                </div>
                <div class="relative mx-auto mt-14 hidden w-full max-w-[430px] lg:block">
                    <div class="absolute -inset-5 rotate-3 rounded-[220px_220px_18px_18px] border border-champagne/60"></div>
                    <div class="relative overflow-hidden rounded-[220px_220px_14px_14px] border-[7px] border-[#f5f0e7]/90 bg-ivory p-3 shadow-2xl">
                        <div class="relative flex min-h-[520px] flex-col items-center justify-between overflow-hidden rounded-[210px_210px_8px_8px] bg-[#e8e1d4] px-8 py-12 text-center text-forest">
                            <img class="absolute inset-0 h-full w-full object-cover opacity-35 mix-blend-multiply" src="https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=900&q=85" alt="Inspirasi suasana pernikahan" loading="lazy">
                            <div class="relative z-10"><p class="eyebrow text-[9px] font-semibold">THE WEDDING CELEBRATION OF</p><h2 class="editorial mt-8 text-5xl leading-tight">Aruna <i>&</i><br>Aditya</h2></div>
                            <div class="relative z-10"><span class="mx-auto mb-4 block h-px w-12 bg-champagne"></span><p class="eyebrow text-[9px]">SATURDAY · 20 JUNE 2027</p><p class="editorial mt-3 text-xl italic">A day to remember</p></div>
                        </div>
                    </div>
                    <div class="absolute -bottom-7 -left-14 rounded-xl border border-white/30 bg-[#f5f0e7] px-5 py-4 text-forest shadow-xl"><p class="eyebrow text-[9px] text-muted">YOUR STORY, YOUR WAY</p><p class="editorial mt-1 text-lg">Made uniquely yours.</p></div>
                </div>
            </div>
            <div class="absolute bottom-0 right-0 h-24 w-1/3 bg-gradient-to-t from-[#102a23]/40 to-transparent"></div>
        </section>

        <section class="border-b border-[#e8e2d8] bg-ivory">
            <div class="mx-auto grid max-w-7xl gap-6 px-5 py-8 text-center sm:grid-cols-3 sm:divide-x sm:divide-[#d8cdbb] lg:px-8">
                <div><p class="editorial text-2xl text-forest">Thoughtfully designed</p><p class="mt-1 text-xs tracking-wide text-muted">Estetika yang diperhatikan</p></div>
                <div><p class="editorial text-2xl text-forest">Personal by nature</p><p class="mt-1 text-xs tracking-wide text-muted">Cerita yang sepenuhnya milik Anda</p></div>
                <div><p class="editorial text-2xl text-forest">Effortlessly shared</p><p class="mt-1 text-xs tracking-wide text-muted">Mudah dibagikan kepada orang terkasih</p></div>
            </div>
        </section>

        <section id="koleksi" class="mx-auto max-w-7xl px-5 py-24 lg:px-8 lg:py-32">
            <div class="flex flex-col justify-between gap-6 md:flex-row md:items-end">
                <div class="max-w-2xl"><p class="eyebrow text-[10px] font-semibold uppercase text-[#9b7b4d]">The signature collection</p><h2 class="editorial mt-4 text-4xl leading-tight text-forest sm:text-5xl">Temukan gaya yang<br><i>mewakili cerita Anda.</i></h2></div>
                <p class="max-w-sm text-sm leading-7 text-muted">Dari keanggunan klasik hingga kesederhanaan modern, setiap konsep dirancang untuk memberi ruang bagi cerita yang berbeda.</p>
            </div>
            <div class="mt-12 grid gap-6 md:grid-cols-3">
                <article class="template-card group"><div class="relative aspect-[4/5] overflow-hidden rounded-t-[160px] bg-[#e8e1d4]"><img src="https://images.unsplash.com/photo-1519741497674-611481863552?auto=format&fit=crop&w=900&q=85" alt="Inspirasi undangan klasik elegan" class="h-full w-full object-cover transition duration-700 group-hover:scale-105" loading="lazy"><span class="absolute left-5 top-5 rounded-full bg-ivory/90 px-3 py-1.5 text-[9px] font-semibold tracking-[.18em] text-forest">TIMELESS</span></div><div class="border-b border-[#e8e2d8] py-5"><h3 class="editorial text-2xl text-forest">The Classic Affair</h3><p class="mt-1 text-xs tracking-wide text-muted">Klasik · Anggun · Abadi</p></div></article>
                <article class="template-card group md:mt-12"><div class="relative aspect-[4/5] overflow-hidden rounded-t-[160px] bg-[#e4e8df]"><img src="https://images.unsplash.com/photo-1465495976277-4387d4b0e4a6?auto=format&fit=crop&w=900&q=85" alt="Inspirasi undangan modern minimalis" class="h-full w-full object-cover transition duration-700 group-hover:scale-105" loading="lazy"><span class="absolute left-5 top-5 rounded-full bg-ivory/90 px-3 py-1.5 text-[9px] font-semibold tracking-[.18em] text-forest">MODERN</span></div><div class="border-b border-[#e8e2d8] py-5"><h3 class="editorial text-2xl text-forest">Modern Romance</h3><p class="mt-1 text-xs tracking-wide text-muted">Minimalis · Bersih · Personal</p></div></article>
                <article class="template-card group"><div class="relative aspect-[4/5] overflow-hidden rounded-t-[160px] bg-[#e9e0d5]"><img src="https://images.unsplash.com/photo-1511285560929-80b456fea0bc?auto=format&fit=crop&w=900&q=85" alt="Inspirasi undangan floral eksklusif" class="h-full w-full object-cover transition duration-700 group-hover:scale-105" loading="lazy"><span class="absolute left-5 top-5 rounded-full bg-ivory/90 px-3 py-1.5 text-[9px] font-semibold tracking-[.18em] text-forest">BOTANICAL</span></div><div class="border-b border-[#e8e2d8] py-5"><h3 class="editorial text-2xl text-forest">Garden in Bloom</h3><p class="mt-1 text-xs tracking-wide text-muted">Romantis · Natural · Lembut</p></div></article>
            </div>
            <p class="mt-7 text-center text-[11px] text-muted">Visual di atas merupakan inspirasi arah desain koleksi, bukan daftar template aktif.</p>
        </section>

        <section id="keunggulan" class="bg-forest py-24 text-ivory lg:py-28">
            <div class="mx-auto grid max-w-7xl gap-14 px-5 lg:grid-cols-2 lg:items-center lg:px-8">
                <div><p class="eyebrow text-[10px] font-semibold uppercase text-champagne">Beyond an invitation</p><h2 class="editorial mt-5 text-4xl leading-tight sm:text-5xl">Bukan sekadar tautan.<br><i>Sebuah pengalaman.</i></h2><p class="mt-6 max-w-lg text-sm leading-8 text-white/65">Setiap detail memiliki peran. Satyainvite menyatukan keindahan visual dan fitur interaktif agar tamu dapat merasakan makna acara sejak undangan dibuka.</p><a href="{{ route('register') }}" class="mt-8 inline-flex items-center gap-3 border-b border-champagne pb-2 text-sm text-champagne">Mulai merancang undangan <span>↗</span></a></div>
                <div class="grid grid-cols-2 gap-x-8 gap-y-10">
                    @foreach ([['01','RSVP Digital','Konfirmasi kehadiran tamu dengan lebih praktis.'],['02','Galeri Cerita','Abadikan momen melalui foto dan video.'],['03','Musik & Animasi','Bangun suasana yang lebih personal.'],['04','Detail Acara','Bagikan waktu, lokasi, dan informasi acara.']] as $feature)
                        <div class="border-t border-white/20 pt-5"><p class="editorial text-3xl text-champagne">{{ $feature[0] }}</p><h3 class="mt-4 text-sm font-semibold">{{ $feature[1] }}</h3><p class="mt-2 text-xs leading-6 text-white/55">{{ $feature[2] }}</p></div>
                    @endforeach
                </div>
            </div>
        </section>

        <section id="proses" class="mx-auto max-w-7xl px-5 py-24 lg:px-8 lg:py-32">
            <div class="mx-auto max-w-2xl text-center"><p class="eyebrow text-[10px] font-semibold uppercase text-[#9b7b4d]">A thoughtful process</p><h2 class="editorial mt-4 text-4xl text-forest sm:text-5xl">Mudah dimulai,<br><i>indah hasil akhirnya.</i></h2></div>
            <div class="mt-14 grid gap-10 md:grid-cols-3">
                @foreach ([['01','Pilih desain','Temukan konsep yang paling dekat dengan karakter acara Anda.'],['02','Personalisasi','Lengkapi detail acara dan sesuaikan konten sesuai kebutuhan.'],['03','Bagikan undangan','Publikasikan dan bagikan kepada keluarga serta orang terkasih.']] as $step)
                    <div class="relative border-t border-[#d9d0c3] pt-6"><span class="editorial text-5xl text-champagne">{{ $step[0] }}</span><h3 class="editorial mt-5 text-2xl text-forest">{{ $step[1] }}</h3><p class="mt-3 text-sm leading-7 text-muted">{{ $step[2] }}</p></div>
                @endforeach
            </div>
        </section>

        <section class="px-5 pb-24 lg:px-8 lg:pb-32"><div class="relative mx-auto max-w-7xl overflow-hidden rounded-[2rem] bg-[#e9e1d4] px-7 py-16 text-center sm:px-14 sm:py-24"><div class="absolute inset-0 opacity-20" style="background-image:radial-gradient(#9b7b4d .7px,transparent .7px);background-size:12px 12px"></div><div class="relative"><p class="eyebrow text-[10px] font-semibold uppercase text-[#8a6e45]">Your moment starts here</p><h2 class="editorial mx-auto mt-5 max-w-3xl text-4xl leading-tight text-forest sm:text-6xl">Ceritakan momen Anda.<br><i>Biarkan kami membantu merangkainya.</i></h2><a href="{{ route('register') }}" class="mt-9 inline-flex rounded-full bg-forest px-8 py-4 text-sm font-semibold text-ivory transition hover:bg-[#245447]">Buat undangan Satyainvite <span class="ml-3">↗</span></a></div></div></section>
    </main>

    <footer class="bg-[#102a23] text-ivory">
        <div class="mx-auto flex max-w-7xl flex-col gap-8 px-5 py-10 sm:flex-row sm:items-center sm:justify-between lg:px-8">
            <a href="/" class="flex items-center gap-3"><span class="grid h-9 w-9 place-items-center rounded-full border border-champagne text-champagne editorial">S</span><span class="text-sm font-semibold tracking-[.16em]">SATYA<span class="font-normal text-champagne">INVITE</span></span></a>
            <p class="text-xs text-white/45">© {{ date('Y') }} Satyainvite. Dibuat untuk momen yang berarti.</p>
            <div class="flex gap-5 text-xs text-white/65"><a href="{{ route('login') }}" class="hover:text-champagne">Masuk</a><a href="{{ route('register') }}" class="hover:text-champagne">Daftar</a></div>
        </div>
    </footer>
</body>
</html>
