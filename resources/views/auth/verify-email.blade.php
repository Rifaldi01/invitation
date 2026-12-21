<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Email - {{ config('app.name', 'SATYAINVITE') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[#f5f0e7] text-[#252525] flex items-center justify-center p-5">
    <main class="w-full max-w-lg rounded-3xl border border-[#c5a46d]/40 bg-white p-8 shadow-xl">
        <p class="text-xs font-semibold tracking-[.28em] text-[#183b32]">SATYAINVITE</p>
        <h1 class="mt-5 text-2xl font-semibold">Verifikasi alamat email</h1>
        <p class="mt-3 text-sm leading-6 text-gray-600">
            Sebelum melanjutkan, silakan verifikasi alamat email melalui tautan yang kami kirimkan.
            Jika email belum diterima, Anda dapat meminta pengiriman ulang.
        </p>

        @if (session('status') === 'verification-link-sent')
            <div class="mt-5 rounded-xl bg-green-50 p-4 text-sm text-green-800">
                Tautan verifikasi baru telah dikirim ke alamat email Anda.
            </div>
        @endif

        <form method="POST" action="{{ route('verification.send') }}" class="mt-6">
            @csrf
            <button type="submit" class="w-full rounded-xl bg-[#183b32] px-5 py-3 text-sm font-semibold text-white hover:bg-[#245044]">
                Kirim ulang email verifikasi
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="mt-3 text-center">
            @csrf
            <button type="submit" class="text-sm text-gray-500 underline hover:text-[#183b32]">Keluar dari akun</button>
        </form>
    </main>
</body>
</html>
