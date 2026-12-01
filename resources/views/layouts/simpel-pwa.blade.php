<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Aplikasi Pelayanan Simpel') - {{ $siteSettings['instansi_nama'] ?? 'Kecamatan Mlarak' }}</title>
    <meta name="description" content="@yield('meta_description', 'Aplikasi Pelayanan Simpel (SILAYAN MLARAK) Kecamatan Mlarak, Kabupaten Ponorogo.')">

    <!-- PWA Meta & Manifest -->
    <meta name="theme-color" content="#5c0c16">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Simpel Mlarak">
    <link rel="manifest" href="/simpel-manifest.webmanifest">
    <link rel="icon" type="image/png" href="{{ asset('images/simpel-icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/simpel-icon-192.png') }}">

    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&family=Figtree:wght@400;500;600;700&family=Outfit:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>[x-cloak] { display: none !important; }</style>
    @stack('styles')
</head>
<body class="bg-slate-100 text-slate-800 antialiased min-h-screen selection:bg-emerald-600 selection:text-white">

    @yield('content')

    @include('frontend.simpel.partials._mobile-upload-picker')

    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw-simpel.js', { scope: '/' }).catch(() => {});
            });
        }
    </script>
    @stack('scripts')
</body>
</html>

