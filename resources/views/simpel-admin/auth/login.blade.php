<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login Verifikator Simpel - SILAYAN Kecamatan Mlarak</title>
    <link rel="icon" type="image/png" href="{{ asset('images/simpel-icon-192.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gradient-to-br from-indigo-950 via-slate-900 to-[#3d0710] flex items-center justify-center p-4">

    <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl border border-slate-200 overflow-hidden">
        <div class="bg-indigo-950 text-white px-6 py-6 flex items-center gap-3.5 border-b border-indigo-900">
            <img src="{{ asset('images/simpel-icon-192.png') }}" alt="Simpel" class="w-12 h-12 rounded-2xl bg-white p-1 flex-shrink-0">
            <div>
                <span class="inline-block px-2 py-0.5 rounded-md bg-amber-400 text-slate-950 text-[10px] font-extrabold uppercase tracking-wider mb-1">
                    Portal Verifikasi Simpel
                </span>
                <h1 class="font-extrabold text-lg leading-tight">SILAYAN MLARAK</h1>
                <p class="text-xs text-indigo-200">Khusus Petugas &amp; Verifikator Pelayanan</p>
            </div>
        </div>

        <form method="POST" action="{{ route('simpel.admin.login.store') }}" class="p-6 sm:p-7 space-y-4">
            @csrf

            <div class="rounded-2xl bg-indigo-50 border border-indigo-100 p-3.5 text-xs text-indigo-900 flex items-start gap-2.5">
                <i class="fa-solid fa-user-shield text-indigo-600 mt-0.5"></i>
                <span>Gunakan salah satu dari <strong>6 akun peran internal Simpel</strong> (Petugas Loket, Kasi Pelayanan, Camat, Sekcam, Pengelola Pengaduan, atau Pengelola Sistem). Akun admin website tidak memiliki akses di portal ini.</span>
            </div>

            <div>
                <label for="email" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Email atau Username Petugas</label>
                <input id="email" type="text" name="email" value="{{ old('email') }}" required autofocus
                       placeholder="petugas.simpel@mlarak.ponorogo.go.id / petugas_loket"
                       class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-indigo-600 focus:ring-indigo-600 @error('email') border-rose-500 @enderror">
                @error('email')
                    <p class="text-rose-600 text-[11px] mt-1 font-semibold">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">Kata Sandi</label>
                <input id="password" type="password" name="password" required
                       placeholder="••••••••"
                       class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-indigo-600 focus:ring-indigo-600">
            </div>

            <label class="inline-flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-600">
                <span>Ingat sesi login saya</span>
            </label>

            <button type="submit"
                    class="w-full py-3 rounded-xl bg-indigo-950 hover:bg-indigo-900 text-white font-extrabold text-xs uppercase tracking-wider shadow-lg transition flex items-center justify-center gap-2 cursor-pointer">
                <i class="fa-solid fa-right-to-bracket"></i> Masuk ke Portal Verifikasi
            </button>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <a href="{{ route('simpel.index') }}" class="hover:text-indigo-700 font-semibold">
                    &larr; Kembali ke Aplikasi Simpel
                </a>
                <a href="{{ route('home') }}" class="hover:text-indigo-700">Portal Web</a>
            </div>
        </form>
    </div>

</body>
</html>

