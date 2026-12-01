<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel Internal Simpel') - SIMPEL MLARAK</title>
    <link rel="icon" type="image/png" href="{{ asset('images/simpel-icon-192.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] { display: none !important; }
    </style>
    @stack('styles')
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col">
@php
    /** @var \App\Models\User $currentUser */
    $currentUser = Auth::user();

    $pelayananItems = [];
    if ($currentUser->canViewExecutiveDashboard()) {
        $pelayananItems[] = [
            'label' => 'Dasbor Pimpinan',
            'desc' => 'Ringkasan KPI, SLA & IKM pimpinan',
            'url' => route('simpel.admin.eksekutif'),
            'icon' => 'fa-solid fa-chart-line',
            'icon_bg' => 'bg-amber-100 text-amber-700',
            'active' => request()->routeIs('simpel.admin.eksekutif'),
            'external' => false,
        ];
    }
    if ($currentUser->canViewPermohonan()) {
        $pelayananItems[] = [
            'label' => $currentUser->canSignCamat() ? 'Berkas TTD' : 'Antrean Permohonan',
            'desc' => 'Verifikasi & pemrosesan berkas layanan',
            'url' => route('simpel.admin.dashboard'),
            'icon' => 'fa-solid fa-inbox',
            'icon_bg' => 'bg-indigo-100 text-indigo-700',
            'active' => request()->routeIs('simpel.admin.dashboard') || request()->routeIs('simpel.admin.permohonan.*'),
            'external' => false,
        ];
    }
    if ($currentUser->canVerifyLoketDocuments()) {
        $pelayananItems[] = [
            'label' => 'Input Pengajuan Loket',
            'desc' => 'Pendaftaran langsung pemohon di loket',
            'url' => route('simpel.admin.loket.create'),
            'icon' => 'fa-solid fa-user-plus',
            'icon_bg' => 'bg-emerald-100 text-emerald-700',
            'active' => request()->routeIs('simpel.admin.loket.*'),
            'external' => false,
        ];
    }
    if ($currentUser->canViewJadwal()) {
        $pelayananItems[] = [
            'label' => 'Jadwal Petugas & Libur',
            'desc' => 'Jadwal piket loket PATEN & hari libur',
            'url' => route('simpel.admin.jadwal.index'),
            'icon' => 'fa-solid fa-calendar-days',
            'icon_bg' => 'bg-sky-100 text-sky-700',
            'active' => request()->routeIs('simpel.admin.jadwal.*'),
            'external' => false,
        ];
    }

    $pengaduanItems = [];
    if ($currentUser->canViewPengaduanAndSkm()) {
        $pengaduanItems[] = [
            'label' => 'Pengaduan Layanan',
            'desc' => 'Daftar tiket aduan & tanggapan resmi',
            'url' => route('simpel.admin.pengaduan.index'),
            'icon' => 'fa-solid fa-bullhorn',
            'icon_bg' => 'bg-rose-100 text-rose-700',
            'active' => request()->routeIs('simpel.admin.pengaduan.*'),
            'external' => false,
        ];
        $pengaduanItems[] = [
            'label' => 'Register Tindak Lanjut',
            'desc' => 'Rencana & realisasi perbaikan layanan',
            'url' => route('simpel.admin.tindak-lanjut.index'),
            'icon' => 'fa-solid fa-list-check',
            'icon_bg' => 'bg-violet-100 text-violet-700',
            'active' => request()->routeIs('simpel.admin.tindak-lanjut.*'),
            'external' => false,
        ];
        $pengaduanItems[] = [
            'label' => 'Survei Kepuasan (SKM)',
            'desc' => 'Rekap nilai IKM per unsur pelayanan',
            'url' => route('simpel.admin.skm.index'),
            'icon' => 'fa-solid fa-chart-pie',
            'icon_bg' => 'bg-teal-100 text-teal-700',
            'active' => request()->routeIs('simpel.admin.skm.*'),
            'external' => false,
        ];
    }

    $sistemItems = [];
    if ($currentUser->canViewWaTracker()) {
        $sistemItems[] = [
            'label' => 'Tracker Pengiriman WA',
            'desc' => 'Log status terkirim/gagal pesan WA',
            'url' => route('simpel.admin.notifikasi.index'),
            'icon' => 'fa-solid fa-satellite-dish',
            'icon_bg' => 'bg-emerald-100 text-emerald-700',
            'active' => request()->routeIs('simpel.admin.notifikasi.*'),
            'external' => false,
        ];
    }
    if ($currentUser->hasSimpelRole('admin', 'kasi_pelayanan')) {
        $sistemItems[] = [
            'label' => 'Master Template WA',
            'desc' => 'Kelola teks notifikasi & token WARA',
            'url' => route('simpel.admin.template-wa.index'),
            'icon' => 'fa-brands fa-whatsapp',
            'icon_bg' => 'bg-green-100 text-green-700',
            'active' => request()->routeIs('simpel.admin.template-wa.*'),
            'external' => false,
        ];
    }
    if ($currentUser->canManageSystem()) {
        $sistemItems[] = [
            'label' => 'Pengaturan & Akun Sistem',
            'desc' => 'Kelola pengguna, master syarat & SLA',
            'url' => route('simpel.admin.sistem.index'),
            'icon' => 'fa-solid fa-gears',
            'icon_bg' => 'bg-amber-100 text-amber-700',
            'active' => request()->routeIs('simpel.admin.sistem.*'),
            'external' => false,
        ];
    }
    if ($currentUser->canViewAuditLog()) {
        $sistemItems[] = [
            'label' => 'Log Audit Sistem',
            'desc' => 'Rekam jejak aktivitas petugas internal',
            'url' => route('simpel.admin.audit.index'),
            'icon' => 'fa-solid fa-shield-halved',
            'icon_bg' => 'bg-slate-200 text-slate-700',
            'active' => request()->routeIs('simpel.admin.audit.*'),
            'external' => false,
        ];
    }
    $sistemItems[] = [
        'label' => 'Portal Publik Simpel',
        'desc' => 'Buka halaman layanan warga (tab baru)',
        'url' => route('simpel.index'),
        'icon' => 'fa-solid fa-mobile-screen-button',
        'icon_bg' => 'bg-indigo-100 text-indigo-700',
        'active' => false,
        'external' => true,
    ];

    $navParents = array_values(array_filter([
        [
            'key' => 'pelayanan',
            'label' => 'Pelayanan',
            'icon' => 'fa-solid fa-layer-group',
            'items' => $pelayananItems,
            'active' => collect($pelayananItems)->contains('active', true),
        ],
        [
            'key' => 'pengaduan',
            'label' => 'Pengaduan & SKM',
            'icon' => 'fa-solid fa-comments',
            'items' => $pengaduanItems,
            'active' => collect($pengaduanItems)->contains('active', true),
        ],
        [
            'key' => 'sistem',
            'label' => 'Notifikasi & Sistem',
            'icon' => 'fa-solid fa-sliders',
            'items' => $sistemItems,
            'active' => collect($sistemItems)->contains('active', true),
        ],
    ], fn (array $group) => count($group['items']) > 0));
@endphp

    <!-- Dedicated Simpel Internal Top Navigation Bar (3 Menu Parent + Dropdown Menu Child) -->
    <header x-data="{ openDropdown: null }"
            @keydown.escape.window="openDropdown = null"
            class="sticky top-0 z-40 bg-indigo-950 text-white border-b border-indigo-900 shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-4 min-w-0">
                <a href="{{ route($currentUser->simpelHomeRoute()) }}" class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-white p-1 flex items-center justify-center flex-shrink-0">
                        <img src="{{ asset('images/simpel-icon-192.png') }}" alt="Simpel" class="w-full h-full object-contain rounded-lg">
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="font-extrabold text-base tracking-tight truncate">SIMPEL MLARAK</span>
                            <span class="px-2 py-0.5 rounded-full bg-amber-400 text-slate-950 text-[10px] font-extrabold uppercase">
                                {{ strtoupper($currentUser->simpelRoleCode() ?? 'INTERNAL') }}
                            </span>
                        </div>
                        <p class="text-[11px] text-indigo-200 truncate">Sistem Layanan &amp; Akuntabilitas Kec. Mlarak</p>
                    </div>
                </a>

                <!-- Desktop Navigation: 3 Menu Parent dengan Submenu Dropdown -->
                <nav class="hidden md:flex items-center gap-1.5 ml-3 pl-4 border-l border-indigo-800">
                    @foreach($navParents as $parent)
                        <div class="relative"
                             @click.outside="if (openDropdown === '{{ $parent['key'] }}') openDropdown = null">
                            <button type="button"
                                    @click="openDropdown = (openDropdown === '{{ $parent['key'] }}' ? null : '{{ $parent['key'] }}')"
                                    :aria-expanded="openDropdown === '{{ $parent['key'] }}'"
                                    class="px-3.5 py-2 rounded-xl text-xs font-bold transition flex items-center gap-2 cursor-pointer {{ $parent['active'] ? 'bg-indigo-800 text-white ring-1 ring-indigo-600/70 shadow-sm' : 'text-indigo-100 hover:bg-indigo-900 hover:text-white' }}">
                                <i class="{{ $parent['icon'] }} {{ $parent['active'] ? 'text-amber-300' : 'text-indigo-300' }}"></i>
                                <span>{{ $parent['label'] }}</span>
                                <i class="fa-solid fa-chevron-down text-[10px] opacity-80 transition-transform duration-150"
                                   :class="openDropdown === '{{ $parent['key'] }}' ? 'rotate-180 text-amber-300' : ''"></i>
                            </button>

                            <!-- Submenu Dropdown (Menu Child) -->
                            <div x-show="openDropdown === '{{ $parent['key'] }}'"
                                 x-cloak
                                 x-transition:enter="transition ease-out duration-150"
                                 x-transition:enter-start="opacity-0 translate-y-1.5 scale-95"
                                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave="transition ease-in duration-100"
                                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                 x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                                 class="absolute left-0 mt-2 w-72 rounded-2xl bg-white text-slate-800 shadow-xl border border-slate-200/90 py-2 z-50 overflow-hidden">
                                <div class="px-3.5 py-1.5 border-b border-slate-100 flex items-center justify-between">
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">{{ $parent['label'] }}</span>
                                    <span class="text-[10px] font-semibold text-slate-400">{{ count($parent['items']) }} menu</span>
                                </div>
                                <div class="p-1.5 space-y-0.5">
                                    @foreach($parent['items'] as $child)
                                        <a href="{{ $child['url'] }}"
                                           @if($child['external']) target="_blank" rel="noopener" @endif
                                           @click="openDropdown = null"
                                           class="flex items-start gap-3 px-3 py-2.5 rounded-xl transition group {{ $child['active'] ? 'bg-indigo-50/90 text-indigo-950 ring-1 ring-indigo-200/80' : 'hover:bg-slate-50 text-slate-700' }}">
                                            <span class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0 text-xs {{ $child['icon_bg'] }} group-hover:scale-105 transition-transform">
                                                <i class="{{ $child['icon'] }}"></i>
                                            </span>
                                            <span class="min-w-0 flex-1">
                                                <span class="flex items-center justify-between gap-1.5">
                                                    <span class="text-xs font-bold truncate {{ $child['active'] ? 'text-indigo-950' : 'text-slate-800' }}">
                                                        {{ $child['label'] }}
                                                    </span>
                                                    @if($child['external'])
                                                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px] text-slate-400"></i>
                                                    @elseif($child['active'])
                                                        <span class="w-2 h-2 rounded-full bg-emerald-500 flex-shrink-0"></span>
                                                    @endif
                                                </span>
                                                <span class="block text-[11px] text-slate-500 leading-snug mt-0.5">
                                                    {{ $child['desc'] }}
                                                </span>
                                            </span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach
                </nav>
            </div>

            <div class="flex items-center gap-3 flex-shrink-0">
                <div class="hidden sm:block text-right">
                    <p class="text-xs font-bold text-white leading-tight">{{ $currentUser->name }}</p>
                    <p class="text-[10px] font-semibold text-amber-300">{{ $currentUser->role_label }}</p>
                </div>

                <form method="POST" action="{{ route('simpel.admin.logout') }}">
                    @csrf
                    <button type="submit"
                            class="px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-right-from-bracket"></i>
                        <span class="hidden sm:inline">Keluar</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Mobile Navigation (< 768px): 3 Menu Parent dengan Panel Submenu Child -->
        <div class="md:hidden bg-indigo-900/95 border-t border-indigo-800"
             @click.outside="if (openDropdown && openDropdown.startsWith('mob_')) openDropdown = null">
            <div class="px-3 py-2 grid {{ count($navParents) === 2 ? 'grid-cols-2' : (count($navParents) === 1 ? 'grid-cols-1' : 'grid-cols-3') }} gap-1.5">
                @foreach($navParents as $parent)
                    @php $mobKey = 'mob_' . $parent['key']; @endphp
                    <button type="button"
                            @click="openDropdown = (openDropdown === '{{ $mobKey }}' ? null : '{{ $mobKey }}')"
                            class="px-2.5 py-2 rounded-xl text-[11px] font-bold transition flex items-center justify-center gap-1.5 cursor-pointer {{ $parent['active'] ? 'bg-indigo-700 text-white shadow-sm' : 'text-indigo-200 hover:bg-indigo-800/80' }}">
                        <i class="{{ $parent['icon'] }} text-[11px] {{ $parent['active'] ? 'text-amber-300' : 'text-indigo-300' }}"></i>
                        <span class="truncate">{{ $parent['label'] }}</span>
                        <i class="fa-solid fa-chevron-down text-[9px] opacity-80 transition-transform"
                           :class="openDropdown === '{{ $mobKey }}' ? 'rotate-180 text-amber-300' : ''"></i>
                    </button>
                @endforeach
            </div>

            @foreach($navParents as $parent)
                @php $mobKey = 'mob_' . $parent['key']; @endphp
                <div x-show="openDropdown === '{{ $mobKey }}'"
                     x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="px-3 pb-3 pt-1 border-t border-indigo-800/80 bg-indigo-950/95 space-y-1">
                    @foreach($parent['items'] as $child)
                        <a href="{{ $child['url'] }}"
                           @if($child['external']) target="_blank" rel="noopener" @endif
                           @click="openDropdown = null"
                           class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-semibold transition {{ $child['active'] ? 'bg-indigo-800 text-amber-300' : 'text-indigo-100 hover:bg-indigo-900' }}">
                            <span class="flex items-center gap-2.5 truncate">
                                <i class="{{ $child['icon'] }} w-4 text-center text-indigo-300"></i>
                                <span class="truncate">{{ $child['label'] }}</span>
                            </span>
                            @if($child['external'])
                                <i class="fa-solid fa-arrow-up-right-from-square text-[10px] text-indigo-400"></i>
                            @elseif($child['active'])
                                <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endforeach
        </div>
    </header>

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
        @yield('content')
    </main>

    @include('frontend.simpel.partials._mobile-upload-picker')

    @stack('scripts')
</body>
</html>
