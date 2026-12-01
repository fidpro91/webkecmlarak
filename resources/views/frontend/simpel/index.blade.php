@extends('layouts.simpel-pwa')

@section('title', 'Aplikasi Pelayanan Simpel (SILAYAN Mlarak)')
@section('meta_description', 'Aplikasi Pelayanan Simpel (SILAYAN MLARAK) Kecamatan Mlarak: 7 shortcut layanan administrasi kependudukan dan rekomendasi camat.')

@php
$themeClasses = [
    'emerald' => [
        'squircle' => 'bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-lg shadow-emerald-500/25',
        'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'ring' => 'group-hover:border-emerald-300',
    ],
    'sky' => [
        'squircle' => 'bg-gradient-to-br from-sky-500 to-blue-600 text-white shadow-lg shadow-sky-500/25',
        'badge' => 'bg-sky-50 text-sky-700 border-sky-200',
        'ring' => 'group-hover:border-sky-300',
    ],
    'teal' => [
        'squircle' => 'bg-gradient-to-br from-teal-500 to-cyan-600 text-white shadow-lg shadow-teal-500/25',
        'badge' => 'bg-teal-50 text-teal-700 border-teal-200',
        'ring' => 'group-hover:border-teal-300',
    ],
    'slate' => [
        'squircle' => 'bg-gradient-to-br from-slate-700 to-slate-900 text-white shadow-lg shadow-slate-500/25',
        'badge' => 'bg-slate-100 text-slate-700 border-slate-200',
        'ring' => 'group-hover:border-slate-300',
    ],
    'rose' => [
        'squircle' => 'bg-gradient-to-br from-[#7a1220] to-rose-600 text-white shadow-lg shadow-rose-500/25',
        'badge' => 'bg-rose-50 text-rose-700 border-rose-200',
        'ring' => 'group-hover:border-rose-300',
    ],
    'amber' => [
        'squircle' => 'bg-gradient-to-br from-amber-500 to-orange-600 text-white shadow-lg shadow-amber-500/25',
        'badge' => 'bg-amber-50 text-amber-700 border-amber-200',
        'ring' => 'group-hover:border-amber-300',
    ],
    'indigo' => [
        'squircle' => 'bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-lg shadow-indigo-500/25',
        'badge' => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        'ring' => 'group-hover:border-indigo-300',
    ],
];

$statusLifecycle = [
    ['kode' => 'diajukan', 'label' => 'Diajukan', 'ket' => 'Nomor registrasi & kode lacak terbit'],
    ['kode' => 'diperiksa', 'label' => 'Diperiksa', 'ket' => 'Petugas memverifikasi kelengkapan berkas'],
    ['kode' => 'lengkap', 'label' => 'Lengkap', 'ket' => 'Dokumen asli sesuai; hitungan waktu SPP dimulai'],
    ['kode' => 'diparaf', 'label' => 'Diparaf Kasi', 'ket' => 'Berkas diparaf Kasi Pelayanan Masyarakat'],
    ['kode' => 'diproses', 'label' => 'Diproses', 'ket' => 'Proses TTD Camat/Sekcam atau TTE Dukcapil'],
    ['kode' => 'selesai', 'label' => 'Selesai', 'ket' => 'Dokumen siap diambil di loket'],
];
@endphp

@section('content')
<div x-data="simpelPwaApp"
    @keydown.escape.window="if (selectedService) closeService(); showWhyOriginal = false;"
    class="min-h-screen flex flex-col bg-slate-100">

    <!-- =========================================================
         MAIN PWA WORKSPACE (TANPA SIDEBAR)
         ========================================================= -->
    <div class="flex-1 min-w-0 flex flex-col pb-24 sm:pb-28">

        <!-- Sticky Compact App Top Bar (Header Versi Sebelumnya) -->
        <header class="sticky top-0 z-30 bg-[#5c0c16]/95 text-white backdrop-blur-md border-b border-[#7a1220] shadow-sm">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 h-14 sm:h-16 flex items-center justify-between gap-3">
                <!-- Left: App Brand & Back Button -->
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <a href="{{ route('services.index') }}"
                        class="w-9 h-9 rounded-xl bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition flex-shrink-0"
                        title="Kembali ke Menu Layanan">
                        <i class="fa-solid fa-arrow-left text-sm"></i>
                    </a>
                    <img src="{{ asset('images/logoponorogo.png') }}" alt="Logo Ponorogo" class="w-9 h-9 object-contain flex-shrink-0">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="font-extrabold text-base sm:text-lg tracking-tight truncate">Simpel Mlarak</span>
                        </div>
                        <p class="hidden sm:block text-[11px] text-rose-100/80 truncate leading-none mt-0.5">Sistem Informasi Manajemen Pelayanan Kec. Mlarak</p>
                    </div>
                </div>

                <!-- Right: App Utility Actions -->
                <div class="flex items-center gap-2 flex-shrink-0">
                    <a href="{{ route('home') }}"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition"
                        title="Kembali ke Website Portal Kecamatan">
                        <i class="fa-solid fa-globe text-[11px]"></i>
                        <span class="hidden sm:inline">Portal Web</span>
                    </a>
                </div>
            </div>
        </header>

        <!-- App Main Content Area -->
        <main class="max-w-4xl mx-auto w-full px-4 sm:px-6 pt-4 sm:pt-6 space-y-5 sm:space-y-6">

            <!-- =====================================================
                 TAB 1: BERANDA (7 SHORTCUTS PWA LAUNCHER)
                 ===================================================== -->
            <div x-show="activeTab === 'beranda'" x-transition.opacity.duration.150ms class="space-y-5 sm:space-y-6">

                <!-- Hero Banner (Sesuai simpelMlarak.md yang disukai pengguna) -->
                <section class="rounded-[24px] bg-gradient-to-br from-[#5c0c16] via-[#6e101c] to-[#3d0710] text-white p-5 sm:p-6 shadow-lg border border-[#7a1220] relative overflow-hidden space-y-4">
                    <div class="absolute -top-20 -right-16 w-56 h-56 rounded-full bg-amber-400/10 blur-3xl pointer-events-none"></div>
                    <div class="absolute -bottom-24 -left-16 w-52 h-52 rounded-full bg-emerald-400/10 blur-3xl pointer-events-none"></div>

                    <div class="relative z-10 space-y-3">
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/10 border border-white/15 text-amber-300 text-[10px] font-bold uppercase tracking-wider">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            <span>Pelayanan Kecamatan Digital</span>
                        </div>

                        <div class="space-y-1">
                            <h1 class="text-xl sm:text-2xl lg:text-[26px] font-extrabold tracking-tight leading-tight">
                                Urus layanan kecamatan tanpa antre berulang
                            </h1>
                            <p class="text-xs sm:text-sm text-rose-100/90 max-w-2xl leading-relaxed">
                                Ajukan dan unggah berkas dari ponsel. Di loket, cukup tunjukkan dokumen asli.
                            </p>
                        </div>

                        <!-- 3-Step Flow: Pilih layanan, Unggah berkas, Verifikasi di loket -->
                        <div class="flow" aria-label="Alur layanan">
                            <div class="st">
                                <span class="n">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="4" y="4" width="16" height="16" rx="3"/>
                                        <path d="M8 10h8M8 14h5"/>
                                    </svg>
                                </span>
                                Pilih<br>layanan
                            </div>
                            <div class="st">
                                <span class="n">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M12 16V4M7 9l5-5 5 5M5 20h14"/>
                                    </svg>
                                </span>
                                Unggah<br>berkas
                            </div>
                            <div class="st">
                                <span class="n">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M5 12l5 5 9-10"/>
                                    </svg>
                                </span>
                                Verifikasi<br>di loket
                            </div>
                        </div>

                        <details class="why">
                            <summary>Mengapa dokumen asli tetap dibawa?</summary>
                            <div>Pengajuan online adalah pra-verifikasi. Petugas memastikan keabsahan data saat Anda datang ke loket.</div>
                        </details>
                    </div>
                </section>

                <!-- Filter Chips + View Toggle (Tanpa Search Bar, Versi Sebelumnya) -->
                <section class="flex flex-wrap items-center justify-between gap-2.5">
                    <div class="flex items-center gap-2 overflow-x-auto no-scrollbar pb-0.5">
                        <button type="button"
                            @click="activeCategory = 'semua'"
                            :class="activeCategory === 'semua' ? 'bg-emerald-600 text-white border-emerald-600 shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'"
                            class="px-3.5 py-1.5 rounded-full text-xs font-bold border whitespace-nowrap transition cursor-pointer">
                            Semua (7)
                        </button>
                        <button type="button"
                            @click="activeCategory = 'adminduk'"
                            :class="activeCategory === 'adminduk' ? 'bg-emerald-600 text-white border-emerald-600 shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'"
                            class="px-3.5 py-1.5 rounded-full text-xs font-bold border whitespace-nowrap transition cursor-pointer">
                            Adminduk • Dukcapil (4)
                        </button>
                        <button type="button"
                            @click="activeCategory = 'kecamatan'"
                            :class="activeCategory === 'kecamatan' ? 'bg-emerald-600 text-white border-emerald-600 shadow-sm' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'"
                            class="px-3.5 py-1.5 rounded-full text-xs font-bold border whitespace-nowrap transition cursor-pointer">
                            Rekomendasi &amp; Legalisasi (3)
                        </button>
                    </div>

                    <div class="flex items-center gap-2.5 ml-auto flex-shrink-0">
                        <span class="hidden sm:inline text-[11px] font-semibold text-slate-400">
                            <span x-text="visibleCount">7</span>/7 layanan
                        </span>
                        <div class="inline-flex bg-white p-1 rounded-2xl border border-slate-200/90 shadow-sm">
                            <button type="button"
                                @click="viewMode = 'grid'"
                                :class="viewMode === 'grid' ? 'bg-[#5c0c16] text-white shadow-sm' : 'text-slate-500 hover:text-slate-800'"
                                class="w-8 h-8 rounded-xl flex items-center justify-center text-xs transition cursor-pointer"
                                title="Tampilan Ikon Shortcut">
                                <i class="fa-solid fa-grip"></i>
                            </button>
                            <button type="button"
                                @click="viewMode = 'list'"
                                :class="viewMode === 'list' ? 'bg-[#5c0c16] text-white shadow-sm' : 'text-slate-500 hover:text-slate-800'"
                                class="w-8 h-8 rounded-xl flex items-center justify-center text-xs transition cursor-pointer"
                                title="Tampilan Daftar Detail">
                                <i class="fa-solid fa-list"></i>
                            </button>
                        </div>
                    </div>
                </section>

                <!-- 7 SHORTCUT LAYANAN SIMPEL (Icon Short Menu Versi Sebelumnya) -->
                <section id="shortcut-layanan" aria-label="7 Shortcut Layanan Simpel" class="space-y-3">
                    <!-- MODE A: PWA SQUIRCLE ICON LAUNCHER GRID (Default) -->
                    <div x-show="viewMode === 'grid'" class="grid grid-cols-3 sm:grid-cols-4 gap-2.5 sm:gap-4">
                        @foreach($services as $srv)
                        @php
                        $tc = $themeClasses[$srv['theme']] ?? $themeClasses['emerald'];
                        @endphp
                        <button type="button"
                            x-show="matchesKode('{{ $srv['kode'] }}')"
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 scale-95"
                            x-transition:enter-end="opacity-100 scale-100"
                            @click="openService('{{ $srv['kode'] }}')"
                            class="group relative bg-white rounded-2xl sm:rounded-3xl p-3 sm:p-4 border border-slate-200/80 {{ $tc['ring'] }} shadow-sm hover:shadow-md active:scale-95 transition-all duration-200 flex flex-col items-center text-center focus:outline-none focus:ring-2 focus:ring-emerald-500 cursor-pointer">
                            <!-- Squircle App Icon -->
                            <div class="w-12 h-12 sm:w-16 sm:h-16 mt-2 sm:mt-1 rounded-[16px] sm:rounded-[22px] flex items-center justify-center text-xl sm:text-2xl transition-transform duration-200 group-hover:scale-105 {{ $tc['squircle'] }}">
                                <i class="{{ $srv['icon'] }}"></i>
                            </div>

                            <!-- Shortcut Label -->
                            <h3 class="mt-2.5 sm:mt-3 text-[11px] sm:text-sm font-extrabold text-slate-900 leading-tight line-clamp-2 group-hover:text-emerald-700 transition-colors">
                                {{ $srv['nama'] }}
                            </h3>
                        </button>
                        @endforeach
                    </div>

                    <!-- MODE B: MOBILE LIST VIEW -->
                    <div x-show="viewMode === 'list'" x-cloak class="bg-white rounded-3xl border border-slate-200/90 shadow-sm divide-y divide-slate-100 overflow-hidden">
                        @foreach($services as $srv)
                        @php
                        $tc = $themeClasses[$srv['theme']] ?? $themeClasses['emerald'];
                        @endphp
                        <button type="button"
                            x-show="matchesKode('{{ $srv['kode'] }}')"
                            @click="openService('{{ $srv['kode'] }}')"
                            class="w-full p-4 flex items-center justify-between gap-3.5 text-left hover:bg-slate-50 active:bg-slate-100 transition cursor-pointer group">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <div class="w-12 h-12 rounded-2xl flex items-center justify-center text-lg flex-shrink-0 {{ $tc['squircle'] }}">
                                    <i class="{{ $srv['icon'] }}"></i>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 mb-0.5">
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-extrabold border {{ $tc['badge'] }}">
                                            {{ $srv['kode'] }}
                                        </span>
                                        <span class="text-[11px] font-semibold text-slate-400 truncate">{{ $srv['kategori_label'] }}</span>
                                    </div>
                                    <h3 class="font-extrabold text-slate-900 text-sm truncate group-hover:text-emerald-700">
                                        {{ $srv['nama'] }}
                                    </h3>
                                    <p class="text-xs text-slate-500 truncate">{{ $srv['subnama'] }}</p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2.5 flex-shrink-0">
                                <div class="text-right hidden sm:block">
                                    <span class="block text-xs font-extrabold text-slate-800">{{ $srv['standar_waktu'] }}</span>
                                    <span class="block text-[10px] font-bold text-emerald-700">{{ count($srv['dokumen']) }} Syarat</span>
                                </div>
                                <span class="w-8 h-8 rounded-full bg-slate-100 group-hover:bg-emerald-50 text-slate-400 group-hover:text-emerald-700 flex items-center justify-center transition">
                                    <i class="fa-solid fa-chevron-right text-xs"></i>
                                </span>
                            </div>
                        </button>
                        @endforeach
                    </div>
                </section>

                @if(isset($petugasHariIni) && $petugasHariIni)
                <!-- Petugas Loket Hari Ini (Modul D) -->
                <section class="bg-gradient-to-r from-[#2a0509] via-[#450911] to-[#1e293b] rounded-2xl p-4 sm:p-5 text-white shadow-sm border border-rose-900/40 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <div class="w-11 h-11 rounded-2xl bg-amber-400 text-slate-950 flex items-center justify-center text-lg font-extrabold flex-shrink-0 shadow-sm">
                            <i class="fa-solid fa-id-badge"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-[10px] uppercase font-extrabold text-amber-300 tracking-wider">Petugas Loket Hari Ini</span>
                                <span class="px-2 py-0.2 rounded-full text-[9px] font-extrabold {{ $petugasHariIni->status === 'bertugas' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-400/40' : 'bg-rose-500/20 text-rose-300 border border-rose-400/40' }}">
                                    {{ $petugasHariIni->status_label }}
                                </span>
                            </div>
                            <h4 class="font-extrabold text-sm sm:text-base text-white mt-0.5">
                                {{ $petugasHariIni->effective_officer->name }}
                            </h4>
                            <p class="text-[11px] text-slate-300">
                                Loket PATEN Mlarak • <span class="font-mono text-amber-300 font-semibold">{{ substr($petugasHariIni->jam_mulai, 0, 5) }} - {{ substr($petugasHariIni->jam_selesai, 0, 5) }} WIB</span>
                                @if($petugasHariIni->status !== 'bertugas' && $petugasHariIni->pengganti)
                                    <span class="text-amber-300 font-bold ml-1">(Petugas Pengganti)</span>
                                @endif
                            </p>
                        </div>
                    </div>
                    <div class="sm:text-right sm:border-l sm:border-white/10 sm:pl-4 self-start sm:self-auto">
                        <span class="text-[10px] text-slate-300 block">Seksi Pelayanan Masyarakat</span>
                        <span class="text-xs font-bold text-amber-400">PATEN Terpadu</span>
                    </div>
                </section>
                @endif

                <!-- Quick Action App Widgets -->
                <section class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                    <button type="button"
                        @click="switchTab('lacak')"
                        class="text-left bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-sm hover:shadow-md active:scale-[0.99] transition flex items-center justify-between gap-4 cursor-pointer group">
                        <div class="flex items-center gap-3.5">
                            <div class="w-11 h-11 rounded-2xl bg-amber-50 text-amber-600 border border-amber-200/70 flex items-center justify-center text-lg flex-shrink-0">
                                <i class="fa-solid fa-magnifying-glass-location"></i>
                            </div>
                            <div>
                                <h3 class="font-extrabold text-slate-900 text-sm group-hover:text-emerald-700 transition">Lacak Progres Berkas</h3>
                                <p class="text-xs text-slate-500 mt-0.5">Pantau status lewat No. Registrasi SLY-...</p>
                            </div>
                        </div>
                        <i class="fa-solid fa-chevron-right text-xs text-slate-400 group-hover:translate-x-0.5 transition"></i>
                    </button>

                    <button type="button"
                        @click="switchTab('alur')"
                        class="text-left bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-sm hover:shadow-md active:scale-[0.99] transition flex items-center justify-between gap-4 cursor-pointer group">
                        <div class="flex items-center gap-3.5">
                            <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-700 border border-emerald-200/70 flex items-center justify-center text-lg flex-shrink-0">
                                <i class="fa-solid fa-clipboard-check"></i>
                            </div>
                            <div>
                                <h3 class="font-extrabold text-slate-900 text-sm group-hover:text-emerald-700 transition">Alur &amp; Dokumen Asli</h3>
                                <p class="text-xs text-slate-500 mt-0.5">5 tahap pengajuan hingga dokumen siap diambil</p>
                            </div>
                        </div>
                        <i class="fa-solid fa-chevron-right text-xs text-slate-400 group-hover:translate-x-0.5 transition"></i>
                    </button>
                </section>
            </div>

            <!-- =====================================================
                 TAB 2: LACAK BERKAS
                 ===================================================== -->
            <div x-show="activeTab === 'lacak'" x-cloak x-transition.opacity.duration.150ms class="space-y-5">
                <div class="bg-white rounded-3xl p-5 sm:p-7 border border-slate-200 shadow-sm space-y-5">
                    <div class="flex items-start gap-3.5">
                        <div class="w-12 h-12 rounded-2xl bg-[#5c0c16] text-amber-300 flex items-center justify-center text-xl flex-shrink-0">
                            <i class="fa-solid fa-magnifying-glass-location"></i>
                        </div>
                        <div>
                            <h2 class="text-lg sm:text-xl font-extrabold text-slate-900">Lacak Status Berkas</h2>
                            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                                Pelacakan terbuka tanpa menampilkan NIK atau data pribadi pemohon.
                            </p>
                        </div>
                    </div>

                    <form @submit.prevent="checkTracking()" class="space-y-3.5">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Nomor Registrasi</label>
                                <input type="text"
                                    x-model="trackCode"
                                    placeholder="Contoh: SLY-KLH-202611-0001"
                                    class="w-full rounded-2xl border-slate-200 text-xs sm:text-sm py-3 px-4 focus:border-emerald-500 focus:ring-emerald-500 font-mono">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">4 Digit Akhir HP</label>
                                <input type="text"
                                    maxlength="4"
                                    inputmode="numeric"
                                    x-model="trackPhone4"
                                    placeholder="Mis. 7890"
                                    class="w-full rounded-2xl border-slate-200 text-xs sm:text-sm py-3 px-4 focus:border-emerald-500 focus:ring-emerald-500 font-mono">
                            </div>
                        </div>
                        <button type="submit"
                            :disabled="trackingLoading"
                            class="w-full sm:w-auto px-6 py-3 rounded-2xl bg-[#5c0c16] hover:bg-[#7a1220] disabled:opacity-60 text-white text-xs sm:text-sm font-extrabold shadow-sm transition active:scale-95 cursor-pointer inline-flex items-center justify-center gap-2">
                            <i class="fa-solid fa-search"></i>
                            <span x-text="trackingLoading ? 'Mencari...' : 'Cek Posisi Berkas'"></span>
                        </button>
                    </form>

                    <!-- Hasil Pelacakan Live -->
                    <template x-if="trackResult">
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 sm:p-5 space-y-4">
                            <div class="flex flex-wrap items-start justify-between gap-3 pb-3 border-b border-slate-200">
                                <div>
                                    <span class="text-[10px] font-bold uppercase text-slate-400 block">Nomor Registrasi</span>
                                    <p class="font-mono font-extrabold text-slate-900 text-sm sm:text-base" x-text="trackResult.nomor_registrasi"></p>
                                    <p class="text-xs text-slate-600 mt-0.5" x-text="trackResult.layanan_nama"></p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-extrabold"
                                          x-text="trackResult.status_label"></span>
                                    <a x-show="trackResult.print_url"
                                       :href="trackResult.print_url"
                                       target="_blank"
                                       class="px-3 py-1 rounded-full bg-[#5c0c16] text-white text-xs font-bold hover:bg-[#7a1220] transition inline-flex items-center gap-1">
                                        <i class="fa-solid fa-print text-[10px]"></i>
                                        <span x-text="trackResult.print_label || 'Cetak Formulir'"></span>
                                    </a>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                                <div>
                                    <span class="text-slate-400 block text-[11px]">Diajukan</span>
                                    <strong class="text-slate-800" x-text="trackResult.diajukan_at || '-'"></strong>
                                </div>
                                <div>
                                    <span class="text-slate-400 block text-[11px]">Target Selesai</span>
                                    <strong class="text-slate-800" x-text="trackResult.target_selesai_at || 'Menunggu Verifikasi Lengkap'"></strong>
                                </div>
                                <div x-show="trackResult.nomor_dokumen_hasil">
                                    <span class="text-slate-400 block text-[11px]">No. Dokumen Hasil</span>
                                    <strong class="text-emerald-700" x-text="trackResult.nomor_dokumen_hasil"></strong>
                                </div>
                            </div>

                            <div x-show="trackResult.alasan_penolakan" class="rounded-xl bg-rose-50 border border-rose-200 p-3 text-xs text-rose-800">
                                <strong>Alasan Penolakan:</strong> <span x-text="trackResult.alasan_penolakan"></span>
                            </div>

                            <!-- Form Perbaikan Dokumen Jika status perlu_perbaikan -->
                            <template x-if="trackResult.status === 'perlu_perbaikan' && trackResult.dokumen_perbaikan && trackResult.dokumen_perbaikan.length">
                                <form @submit.prevent="submitResubmit($event)" enctype="multipart/form-data" class="rounded-2xl bg-amber-50 border border-amber-200 p-4 space-y-3">
                                    <p class="text-xs font-extrabold text-amber-900">
                                        <i class="fa-solid fa-triangle-exclamation text-amber-600 mr-1"></i>
                                        Berkas Perlu Perbaikan — Unggah Ulang Dokumen Berikut:
                                    </p>
                                    <template x-for="doc in trackResult.dokumen_perbaikan" :key="doc.kode">
                                        <div class="bg-white rounded-xl p-3 border border-amber-200 space-y-1.5">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="text-xs font-bold text-slate-800" x-text="doc.kode + ' — ' + doc.nama"></span>
                                                <span class="text-[10px] font-bold text-amber-700" x-text="'Versi ' + doc.versi"></span>
                                            </div>
                                            <p class="text-[11px] text-rose-700" x-text="'Catatan petugas: ' + (doc.catatan || '-')"></p>
                                            <input type="file" :name="'dokumen[' + doc.kode + ']'" accept="image/*,application/pdf" required
                                                   class="w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-amber-500 file:text-slate-950 file:font-bold">
                                        </div>
                                    </template>
                                    <button type="submit" :disabled="resubmitting"
                                            class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">
                                        Kirim Berkas Perbaikan
                                    </button>
                                </form>
                            </template>

                            <!-- Linimasa Status -->
                            <div class="space-y-2 pt-1">
                                <p class="text-xs font-extrabold text-slate-700">Linimasa Status</p>
                                <div class="space-y-2">
                                    <template x-for="(item, idx) in trackResult.timeline" :key="idx">
                                        <div class="flex items-start gap-2.5 text-xs bg-white rounded-xl p-3 border border-slate-200/80">
                                            <span class="w-2 h-2 rounded-full bg-emerald-500 mt-1.5 flex-shrink-0"></span>
                                            <div class="flex-1">
                                                <div class="flex items-center justify-between gap-2">
                                                    <strong class="text-slate-900" x-text="item.status"></strong>
                                                    <span class="text-[10px] text-slate-400" x-text="item.waktu"></span>
                                                </div>
                                                <p class="text-slate-600 mt-0.5" x-text="item.catatan"></p>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Referensi Linimasa Status -->
                <div class="bg-white rounded-3xl p-5 sm:p-7 border border-slate-200 shadow-sm space-y-4">
                    <h3 class="font-extrabold text-slate-900 text-sm sm:text-base">Tahapan Status Pelacakan Berkas</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                        @foreach($statusLifecycle as $idx => $st)
                        <div class="rounded-2xl bg-slate-50 border border-slate-200/80 p-3.5 flex items-start gap-3">
                            <span class="w-7 h-7 rounded-full bg-emerald-600 text-white text-xs font-extrabold flex items-center justify-center flex-shrink-0">
                                {{ $idx + 1 }}
                            </span>
                            <div>
                                <p class="text-xs font-extrabold text-slate-900">{{ $st['label'] }}</p>
                                <p class="text-[11px] text-slate-500 mt-0.5 leading-relaxed">{{ $st['ket'] }}</p>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- =====================================================
                 TAB 3: ALUR & STANDAR SPP
                 ===================================================== -->
            <div x-show="activeTab === 'alur'" x-cloak x-transition.opacity.duration.150ms class="space-y-5">
                <div class="bg-white rounded-3xl p-5 sm:p-7 border border-slate-200 shadow-sm space-y-5">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-widest text-emerald-700 block mb-1">Keputusan Camat Mlarak 2026</span>
                        <h2 class="text-lg sm:text-2xl font-extrabold text-slate-900">Alur Pengajuan Layanan Simpel</h2>
                        <p class="text-xs sm:text-sm text-slate-500 mt-1">
                            Hitungan standar waktu (10 menit hingga 24 jam) dimulai saat status berkas dinyatakan <strong>lengkap</strong> setelah verifikasi dokumen asli di loket.
                        </p>
                    </div>

                    <div class="space-y-3">
                        @foreach($steps as $step)
                        <div class="flex items-start gap-3.5 p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                            <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center text-sm flex-shrink-0 shadow-sm">
                                <i class="{{ $step['icon'] }}"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2">
                                    <h3 class="font-extrabold text-slate-900 text-sm">{{ $step['judul'] }}</h3>
                                    <span class="text-[11px] font-extrabold text-slate-400">#{{ $step['no'] }}</span>
                                </div>
                                <p class="text-xs text-slate-600 mt-1 leading-relaxed">{{ $step['deskripsi'] }}</p>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- =====================================================
                 TAB 4: BANTUAN & LOKET
                 ===================================================== -->
            <div x-show="activeTab === 'bantuan'" x-cloak x-transition.opacity.duration.150ms class="space-y-5">
                <div class="bg-white rounded-3xl p-5 sm:p-7 border border-slate-200 shadow-sm space-y-5">
                    <div class="flex items-start gap-3.5">
                        <div class="w-12 h-12 rounded-2xl bg-emerald-600 text-white flex items-center justify-center text-xl flex-shrink-0">
                            <i class="fa-solid fa-headset"></i>
                        </div>
                        <div>
                            <h2 class="text-lg sm:text-xl font-extrabold text-slate-900">Loket Pelayanan &amp; Pengaduan</h2>
                            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Seksi Pelayanan Masyarakat Kecamatan Mlarak</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 text-xs">
                        <div class="rounded-2xl bg-slate-50 border border-slate-200/80 p-4 space-y-1.5">
                            <p class="font-bold text-slate-400 uppercase tracking-wider text-[10px]">Jam Pelayanan</p>
                            <p class="font-bold text-slate-800 leading-relaxed">
                                {{ $siteSettings['jam_kerja'] ?? 'Senin - Kamis: 07.30 - 15.30 WIB | Jumat: 07.30 - 14.30 WIB' }}
                            </p>
                        </div>
                        <div class="rounded-2xl bg-slate-50 border border-slate-200/80 p-4 space-y-1.5">
                            <p class="font-bold text-slate-400 uppercase tracking-wider text-[10px]">Alamat Kantor</p>
                            <p class="font-bold text-slate-800 leading-relaxed">
                                {{ $siteSettings['alamat'] ?? 'Jl. Raya Mlarak - Sambit No. 12, Mlarak, Kabupaten Ponorogo' }}
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                        @if(!empty($siteSettings['whatsapp']))
                        <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $siteSettings['whatsapp']) }}" target="_blank"
                            class="py-3 px-4 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs sm:text-sm flex items-center justify-center gap-2 shadow-sm transition">
                            <i class="fa-brands fa-whatsapp text-lg"></i>
                            <span>Chat WhatsApp Loket</span>
                        </a>
                        @endif
                        <button type="button"
                            @click="complaintFormOpen = !complaintFormOpen"
                            class="py-3 px-4 rounded-2xl bg-[#5c0c16] hover:bg-[#7a1220] text-white font-extrabold text-xs sm:text-sm flex items-center justify-center gap-2 shadow-sm transition cursor-pointer">
                            <i class="fa-solid fa-bullhorn"></i>
                            <span x-text="complaintFormOpen ? 'Tutup Formulir Pengaduan' : 'Form Pengaduan &amp; Saran'"></span>
                        </button>
                        <a href="{{ route('services.index') }}"
                            class="py-3 px-4 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs sm:text-sm flex items-center justify-center gap-2 transition">
                            <i class="fa-solid fa-file-contract"></i>
                            <span>Standar Layanan PATEN</span>
                        </a>
                        <a href="{{ route('home') }}"
                            class="py-3 px-4 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs sm:text-sm flex items-center justify-center gap-2 transition">
                            <i class="fa-solid fa-globe"></i>
                            <span>Portal Resmi Kecamatan</span>
                        </a>
                    </div>

                    <!-- Interactive Form Pengaduan Warga (SPP & SKM Compliant) -->
                    <div x-show="complaintFormOpen" x-cloak x-transition class="p-5 sm:p-6 rounded-3xl bg-slate-50 border border-rose-200 space-y-4">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-xl bg-[#5c0c16] text-white flex items-center justify-center text-sm">
                                <i class="fa-solid fa-bullhorn"></i>
                            </div>
                            <div>
                                <h3 class="font-extrabold text-slate-900 text-sm sm:text-base">Kirim Pengaduan, Aspirasi &amp; Saran</h3>
                                <p class="text-[11px] text-slate-500">Tiket resmi diterbitkan otomatis dan ditindaklanjuti maksimal 3 hari kerja.</p>
                            </div>
                        </div>

                        <form @submit.prevent="submitComplaintForm($event)" enctype="multipart/form-data" class="space-y-3.5 text-xs">
                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Kategori Unsur Pelayanan <span class="text-rose-500">*</span></label>
                                <select name="kategori" x-model="complaintKategori" required class="w-full rounded-2xl border-slate-200 py-2.5 px-3 text-xs bg-white font-semibold">
                                    <option value="persyaratan">Persyaratan Pelayanan (Tidak Jelas / Membebani)</option>
                                    <option value="prosedur">Kemudahan Alur &amp; Prosedur</option>
                                    <option value="waktu_pelayanan">Kecepatan Waktu Pelayanan / Batas SPP</option>
                                    <option value="biaya_tarif">Kewajaran Biaya / Pungutan Liar (Bebas Biaya / Bebas Pungli)</option>
                                    <option value="produk_layanan">Kesesuaian Produk &amp; Hasil Dokumen</option>
                                    <option value="kompetensi_pelaksana">Kompetensi &amp; Kemampuan Petugas Loket</option>
                                    <option value="perilaku_pelaksana">Perilaku, Keramahan &amp; Kesopanan Petugas</option>
                                    <option value="sarana_prasarana">Kenyamanan Ruang Layanan &amp; Fasilitas Loket</option>
                                    <option value="penanganan_pengaduan">Penanganan Pengaduan &amp; Konsultasi</option>
                                </select>
                            </div>

                            <div>
                                <label class="block font-bold text-slate-700 mb-1">Isi Pengaduan / Masukan Anda <span class="text-rose-500">*</span></label>
                                <textarea name="isi" x-model="complaintIsi" rows="3" required placeholder="Tuliskan uraian pengaduan atau saran secara jelas dan objektif..."
                                          class="w-full rounded-2xl border-slate-200 p-3 text-xs bg-white"></textarea>
                            </div>

                            <!-- Opsi Anonim -->
                            <div class="p-3 rounded-2xl bg-white border border-slate-200/80 flex items-center justify-between">
                                <label for="complaint_anonim_toggle" class="cursor-pointer select-none">
                                    <strong class="text-slate-800 block text-xs">Kirim sebagai Pengadu Anonim</strong>
                                    <span class="text-[10px] text-slate-500">Nama dan nomor kontak Anda tidak dicatat dalam sistem.</span>
                                </label>
                                <input type="checkbox" id="complaint_anonim_toggle" name="anonim" value="1" x-model="complaintAnonim"
                                       class="w-4 h-4 text-[#5c0c16] rounded border-slate-300 focus:ring-[#5c0c16] cursor-pointer">
                            </div>

                            <div x-show="!complaintAnonim" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">Nama Lengkap Anda</label>
                                    <input type="text" name="nama_pengadu" x-model="complaintNama" placeholder="Nama Anda"
                                           class="w-full rounded-2xl border-slate-200 py-2.5 px-3 text-xs bg-white">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">Nomor WhatsApp / HP Aktif</label>
                                    <input type="text" name="no_hp" x-model="complaintHp" placeholder="Mis. 08123456789"
                                           class="w-full rounded-2xl border-slate-200 py-2.5 px-3 text-xs font-mono bg-white">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">No. Registrasi Berkas Terkait (Opsional)</label>
                                    <input type="text" name="nomor_registrasi" x-model="complaintRegRef" placeholder="Mis. SLY-KLH-202611-0001"
                                           class="w-full rounded-2xl border-slate-200 py-2 px-3 text-xs font-mono bg-white">
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">Lampiran Foto / PDF (Maks. 5 MB)</label>
                                    <input type="file" name="lampiran" accept="image/*,application/pdf" class="w-full text-[11px] text-slate-500 file:mr-2 file:py-1 file:px-2.5 file:rounded-xl file:border-0 file:bg-slate-200 file:text-slate-800 file:text-[10px] file:font-bold">
                                </div>
                            </div>

                            <button type="submit"
                                :disabled="complaintSubmitting"
                                class="w-full py-3 rounded-2xl bg-[#5c0c16] hover:bg-[#7a1220] disabled:opacity-60 text-white font-extrabold text-xs shadow-sm transition active:scale-95 cursor-pointer flex items-center justify-center gap-2">
                                <i class="fa-solid fa-paper-plane"></i>
                                <span x-text="complaintSubmitting ? 'Mengirim Tiket...' : 'Kirim Pengaduan Sekarang'"></span>
                            </button>
                        </form>
                    </div>

                    <!-- Lacak Tiket Pengaduan Warga -->
                    <div class="p-5 sm:p-6 rounded-3xl bg-slate-50 border border-slate-200 space-y-3.5">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 rounded-xl bg-indigo-950 text-white flex items-center justify-center text-sm">
                                <i class="fa-solid fa-ticket"></i>
                            </div>
                            <div>
                                <h3 class="font-extrabold text-slate-900 text-sm">Lacak Status Tanggapan Pengaduan</h3>
                                <p class="text-[11px] text-slate-500">Gunakan nomor tiket resmi (contoh: PGD-202611-0001) untuk memeriksa jawaban petugas.</p>
                            </div>
                        </div>

                        <div class="flex flex-wrap sm:flex-nowrap gap-2">
                            <input type="text" x-model="complaintTrackCode" placeholder="Masukkan Nomor Tiket (PGD-...)"
                                   class="flex-1 rounded-2xl border-slate-200 py-2.5 px-4 text-xs font-mono bg-white uppercase">
                            <button type="button" @click="checkComplaintTracking()" :disabled="complaintTrackLoading"
                                    class="px-5 py-2.5 rounded-2xl bg-indigo-950 hover:bg-indigo-900 text-white font-bold text-xs transition cursor-pointer">
                                <span x-text="complaintTrackLoading ? 'Mencari...' : 'Cek Jawaban'"></span>
                            </button>
                        </div>

                        <template x-if="complaintTrackResult">
                            <div class="p-4 rounded-2xl bg-white border border-slate-200 text-xs space-y-2.5">
                                <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                                    <div>
                                        <span class="text-[10px] text-slate-400 uppercase font-bold block">Nomor Tiket</span>
                                        <strong class="font-mono text-slate-900 text-sm" x-text="complaintTrackResult.nomor_pengaduan"></strong>
                                    </div>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold"
                                          :class="complaintTrackResult.status === 'selesai' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'"
                                          x-text="complaintTrackResult.status_label"></span>
                                </div>
                                <div class="space-y-1">
                                    <p class="text-slate-500 text-[11px]">Kategori: <strong class="text-slate-800" x-text="complaintTrackResult.kategori"></strong></p>
                                    <p class="text-slate-700 bg-slate-50 p-2.5 rounded-xl border border-slate-100 text-xs" x-text="complaintTrackResult.isi"></p>
                                </div>
                                <div class="pt-2 border-t border-slate-100">
                                    <span class="text-[10px] text-slate-400 uppercase font-bold block mb-1">Jawaban / Tanggapan Petugas:</span>
                                    <template x-if="complaintTrackResult.tanggapan">
                                        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-950 text-xs leading-relaxed">
                                            <p x-text="complaintTrackResult.tanggapan"></p>
                                            <p class="text-[10px] text-emerald-700 mt-2 font-semibold">
                                                Dijawab oleh: <span x-text="complaintTrackResult.petugas || 'Petugas Pelayanan'"></span> • <span x-text="complaintTrackResult.ditanggapi_at"></span>
                                            </p>
                                        </div>
                                    </template>
                                    <template x-if="!complaintTrackResult.tanggapan">
                                        <p class="text-slate-400 italic text-[11px]">Pengaduan masih dalam tahap investigasi/penanganan. Target tanggapan: <strong x-text="complaintTrackResult.target_tanggapan_at"></strong>.</p>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Transparansi Hasil SKM (9 Unsur Standar Pelayanan Publik) -->
                    @if(isset($skmList) && $skmList->isNotEmpty())
                    <div class="p-5 sm:p-6 rounded-3xl bg-slate-50 border border-slate-200 space-y-4">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-xl bg-amber-400 text-slate-950 flex items-center justify-center text-sm font-extrabold">
                                    <i class="fa-solid fa-award"></i>
                                </div>
                                <div>
                                    <h3 class="font-extrabold text-slate-900 text-sm">Indeks Kepuasan Masyarakat (IKM)</h3>
                                    <p class="text-[11px] text-slate-500">Transparansi 9 unsur standar mutu pelayanan publik</p>
                                </div>
                            </div>
                            <div class="text-right">
                                <span class="text-lg font-mono font-extrabold text-emerald-700">{{ number_format($ikmRataRata ?? 87.5, 2) }}</span>
                                <span class="text-[10px] font-bold text-slate-500 block">Sangat Baik (A)</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                            @foreach($skmList as $skm)
                                <div class="p-2.5 rounded-xl bg-white border border-slate-200/80 flex items-center justify-between">
                                    <div class="flex items-center gap-1.5 min-w-0">
                                        <span class="w-6 h-6 rounded-lg bg-indigo-950 text-white font-mono text-[10px] font-bold flex items-center justify-center flex-shrink-0">
                                            {{ $skm->unsur_kode }}
                                        </span>
                                        <span class="text-[11px] text-slate-700 font-semibold truncate">{{ $skm->unsur_nama }}</span>
                                    </div>
                                    <span class="font-mono font-bold text-slate-900 ml-2">{{ number_format($skm->nilai, 1) }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    @endif

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                        <span>Khusus Petugas Pelayanan Simpel:</span>
                        <a href="{{ route('simpel.admin.login') }}" class="font-bold text-[#5c0c16] hover:underline inline-flex items-center gap-1">
                            <i class="fa-solid fa-user-shield"></i> Login Verifikator Simpel
                        </a>
                    </div>
                </div>
            </div>

        </main>
    </div>

    <!-- =========================================================
         PWA BOTTOM NAVIGATION BAR / FLOATING DOCK (ALL SCREENS)
         ========================================================= -->
    <nav class="fixed bottom-0 inset-x-0 z-40 sm:bottom-5 sm:left-1/2 sm:-translate-x-1/2 sm:inset-x-auto sm:w-[440px] bg-white/95 backdrop-blur-lg border-t sm:border border-slate-200/90 sm:rounded-full shadow-[0_-4px_20px_rgba(15,23,42,0.08)] sm:shadow-2xl pb-[env(safe-area-inset-bottom)] sm:pb-0">
        <div class="grid grid-cols-4 h-16 max-w-lg mx-auto sm:px-2">
            <button type="button"
                @click="switchTab('beranda')"
                class="flex flex-col items-center justify-center gap-1 transition active:scale-95 cursor-pointer"
                :class="activeTab === 'beranda' ? 'text-[#5c0c16]' : 'text-slate-400 hover:text-slate-600'">
                <span class="px-3.5 py-1 rounded-full transition"
                    :class="activeTab === 'beranda' ? 'bg-rose-50 text-[#5c0c16]' : ''">
                    <i class="fa-solid fa-grip text-base"></i>
                </span>
                <span class="text-[10px] font-extrabold leading-none">Layanan</span>
            </button>

            <button type="button"
                @click="switchTab('lacak')"
                class="flex flex-col items-center justify-center gap-1 transition active:scale-95 cursor-pointer"
                :class="activeTab === 'lacak' ? 'text-[#5c0c16]' : 'text-slate-400 hover:text-slate-600'">
                <span class="px-3.5 py-1 rounded-full transition"
                    :class="activeTab === 'lacak' ? 'bg-rose-50 text-[#5c0c16]' : ''">
                    <i class="fa-solid fa-magnifying-glass-location text-base"></i>
                </span>
                <span class="text-[10px] font-extrabold leading-none">Lacak</span>
            </button>

            <button type="button"
                @click="switchTab('alur')"
                class="flex flex-col items-center justify-center gap-1 transition active:scale-95 cursor-pointer"
                :class="activeTab === 'alur' ? 'text-[#5c0c16]' : 'text-slate-400 hover:text-slate-600'">
                <span class="px-3.5 py-1 rounded-full transition"
                    :class="activeTab === 'alur' ? 'bg-rose-50 text-[#5c0c16]' : ''">
                    <i class="fa-solid fa-list-check text-base"></i>
                </span>
                <span class="text-[10px] font-extrabold leading-none">Alur SPP</span>
            </button>

            <button type="button"
                @click="switchTab('bantuan')"
                class="flex flex-col items-center justify-center gap-1 transition active:scale-95 cursor-pointer"
                :class="activeTab === 'bantuan' ? 'text-[#5c0c16]' : 'text-slate-400 hover:text-slate-600'">
                <span class="px-3.5 py-1 rounded-full transition"
                    :class="activeTab === 'bantuan' ? 'bg-rose-50 text-[#5c0c16]' : ''">
                    <i class="fa-solid fa-headset text-base"></i>
                </span>
                <span class="text-[10px] font-extrabold leading-none">Bantuan</span>
            </button>
        </div>
    </nav>

    <!-- =========================================================
         BOTTOM SHEET (MOBILE) / DIALOG (DESKTOP): DETAIL LAYANAN
         ========================================================= -->
    <div x-show="selectedService !== null"
        x-cloak
        @click.self="closeService()"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 bg-slate-900/70 backdrop-blur-sm flex items-end sm:items-center justify-center sm:p-6"
        role="dialog"
        aria-modal="true">

        <div x-show="selectedService !== null"
            x-transition:enter="transition ease-out duration-250"
            x-transition:enter-start="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95"
            class="relative w-full sm:max-w-2xl bg-white rounded-t-[28px] sm:rounded-3xl shadow-2xl border-t sm:border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]">

            <!-- Sheet Header -->
            <div class="bg-[#5c0c16] text-white px-5 sm:px-6 pt-3 pb-4 sm:py-5 border-b border-[#7a1220]">
                <!-- Mobile Drag Handle -->
                <div class="w-10 h-1 rounded-full bg-white/30 mx-auto mb-3 sm:hidden"></div>

                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3.5">
                        <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-white/15 border border-white/20 flex items-center justify-center text-lg sm:text-xl text-amber-300 flex-shrink-0">
                            <i :class="selectedService ? selectedService.icon : 'fa-solid fa-file'"></i>
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                <span class="px-2 py-0.5 rounded-full bg-amber-400 text-slate-950 text-[10px] font-extrabold"
                                    x-text="selectedService ? selectedService.kode : ''"></span>
                                <span class="text-[11px] font-semibold text-rose-200"
                                    x-text="selectedService ? selectedService.kategori_label : ''"></span>
                            </div>
                            <h3 class="text-base sm:text-lg font-extrabold leading-snug"
                                x-text="selectedService ? selectedService.nama : ''"></h3>
                            <p class="text-xs text-rose-100/80 mt-0.5"
                                x-text="selectedService ? selectedService.subnama : ''"></p>
                        </div>
                    </div>
                    <button type="button"
                        @click="closeService()"
                        class="p-2 rounded-xl text-rose-200 hover:text-white hover:bg-white/10 transition flex-shrink-0 cursor-pointer"
                        aria-label="Tutup">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>
            </div>

            <!-- Sheet Body -->
            <div class="p-5 sm:p-6 overflow-y-auto space-y-5">
                <!-- Persyaratan Dokumen -->
                <div class="space-y-2.5">
                    <h4 class="font-extrabold text-slate-900 text-xs sm:text-sm flex items-center gap-2">
                        <i class="fa-solid fa-folder-open text-emerald-600"></i>
                        <span>Persyaratan Dokumen (PDF/JPG/PNG, maks. 2 MB)</span>
                    </h4>
                    <template x-for="(docs, groupName) in groupedDocs(selectedService)" :key="groupName">
                        <div class="space-y-2">
                            <p x-show="Object.keys(groupedDocs(selectedService)).length > 1"
                                class="text-[11px] font-bold text-emerald-800 bg-emerald-50 px-3 py-1.5 rounded-xl border border-emerald-100"
                                x-text="groupName"></p>
                            <div class="divide-y divide-slate-100 border border-slate-200 rounded-2xl overflow-hidden bg-white">
                                <template x-for="doc in docs" :key="doc.kode">
                                    <div class="p-3 flex items-start justify-between gap-2.5">
                                        <div class="flex items-start gap-2">
                                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[10px] font-bold mt-0.5 flex-shrink-0"
                                                x-text="doc.kode"></span>
                                            <div>
                                                <p class="text-xs font-semibold text-slate-800" x-text="doc.nama"></p>
                                                <p x-show="doc.catatan" class="text-[11px] text-slate-500 mt-0.5" x-text="doc.catatan"></p>
                                            </div>
                                        </div>
                                        <span :class="doc.wajib ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'"
                                            class="px-2 py-0.5 rounded-full text-[10px] font-bold flex-shrink-0"
                                            x-text="doc.wajib ? 'Wajib' : 'Bersyarat'"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Data yang Disiapkan -->
                <div class="space-y-2">
                    <h4 class="font-extrabold text-slate-900 text-xs sm:text-sm flex items-center gap-2">
                        <i class="fa-solid fa-list-check text-emerald-600"></i>
                        <span>Data yang Disiapkan Pemohon</span>
                    </h4>
                    <div class="bg-slate-50 rounded-2xl p-3.5 border border-slate-200/80 space-y-1.5 text-xs text-slate-600">
                        <p class="font-semibold text-slate-700">Umum: NIK (16 digit), Nama KTP, No. HP/WA aktif, Alamat/RT/RW/Desa.</p>
                        <ul class="space-y-1 list-disc list-inside">
                            <template x-for="(item, idx) in (selectedService ? selectedService.data_disiapkan : [])" :key="idx">
                                <li x-text="item"></li>
                            </template>
                        </ul>
                    </div>
                </div>

                <!-- Catatan Khusus -->
                <template x-if="selectedService && selectedService.catatan_khusus && selectedService.catatan_khusus.length">
                    <div class="bg-amber-50 border border-amber-200 rounded-2xl p-3.5 space-y-1">
                        <p class="text-xs font-bold text-amber-900 flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-info text-amber-600"></i> Ketentuan Layanan
                        </p>
                        <ul class="text-xs text-amber-800 space-y-1 list-disc list-inside">
                            <template x-for="(note, idx) in selectedService.catatan_khusus" :key="idx">
                                <li x-text="note"></li>
                            </template>
                        </ul>
                    </div>
                </template>
            </div>

            <!-- Sheet Footer -->
            <div class="px-5 sm:px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between gap-2 pb-[calc(0.875rem+env(safe-area-inset-bottom))] sm:pb-3.5">
                <span class="text-[11px] text-slate-500 hidden sm:inline">
                    Formulir pengajuan online tersedia lengkap untuk layanan ini.
                </span>
                <div class="flex items-center gap-2 w-full sm:w-auto justify-end">
                    <a x-show="selectedService && selectedService.form_url"
                       :href="selectedService ? selectedService.form_url : '#'"
                       class="flex-1 sm:flex-initial py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold transition inline-flex items-center justify-center gap-1.5 shadow-sm">
                        <i class="fa-solid fa-file-pen"></i> Ajukan Layanan
                    </a>
                    <button type="button"
                        @click="closeService()"
                        class="py-2.5 px-4 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 text-xs font-bold transition cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('styles')
<style>
    [x-cloak] {
        display: none !important;
    }

    .no-scrollbar::-webkit-scrollbar {
        display: none;
    }

    .no-scrollbar {
        -ms-overflow-style: none;
        scrollbar-width: none;
    }

    /* 3-Step Flow in Banner */
    .flow {
        display: flex;
        align-items: flex-start;
        margin-top: 14px;
        background: rgba(0, 0, 0, 0.2);
        border-radius: 16px;
        padding: 12px 8px;
    }
    .st {
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 6px;
        text-align: center;
        font-size: 12.5px;
        font-weight: 600;
        line-height: 1.2;
        position: relative;
        padding: 0 4px;
    }
    .st .n {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        display: grid;
        place-items: center;
        background: rgba(255, 255, 255, 0.15);
        color: #fff;
        flex-shrink: 0;
    }
    .st:last-child .n {
        background: #0f9d6b;
    }
    .st .n svg {
        width: 16px;
        height: 16px;
    }
    .st:not(:last-child)::after {
        content: "";
        position: absolute;
        top: 16px;
        left: calc(50% + 20px);
        right: calc(-50% + 20px);
        height: 2px;
        background: rgba(255, 255, 255, 0.25);
    }
    .why {
        margin-top: 10px;
        font-size: 13px;
    }
    .why summary {
        cursor: pointer;
        list-style: none;
        display: inline-flex;
        gap: 6px;
        align-items: center;
        color: #ffe2a6;
        font-weight: 600;
    }
    .why summary::-webkit-details-marker {
        display: none;
    }
    .why summary::after {
        content: "▾";
        font-size: 11px;
        transition: transform .2s;
    }
    .why[open] summary::after {
        transform: rotate(180deg);
    }
    .why div {
        margin-top: 6px;
        color: rgba(255, 255, 255, 0.85);
        line-height: 1.4;
    }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('simpelPwaApp', () => ({
        activeTab: 'beranda',
        activeCategory: 'semua',
        viewMode: 'grid',
        showWhyOriginal: false,
        selectedService: null,
        trackCode: '',
        trackPhone4: '',
        trackResult: null,
        trackingLoading: false,
        resubmitting: false,
        complaintFormOpen: false,
        complaintKategori: 'persyaratan',
        complaintIsi: '',
        complaintAnonim: false,
        complaintNama: '',
        complaintHp: '',
        complaintRegRef: '',
        complaintSubmitting: false,
        complaintTrackCode: '',
        complaintTrackLoading: false,
        complaintTrackResult: null,
        services: @json($services),
        init() {
            const params = new URLSearchParams(window.location.search);
            const tab = params.get('tab');
            if (tab && ['beranda', 'lacak', 'alur', 'bantuan'].includes(tab)) {
                this.activeTab = tab;
            }
            const kode = params.get('kode');
            if (kode) {
                this.trackCode = kode;
            }
            const token = params.get('token') || params.get('kode_lacak');
            if (token) {
                this.activeTab = 'lacak';
                this.trackCode = token;
                this.$nextTick(() => this.checkTracking());
            }
            const layanan = params.get('layanan');
            if (layanan) {
                this.openService(layanan.toUpperCase());
            }
        },
        async checkTracking() {
            const codeVal = this.trackCode.trim();
            const phoneVal = this.trackPhone4.trim();
            const isDirectToken = codeVal.length >= 10 && !codeVal.toUpperCase().startsWith('SLY-') && !phoneVal;

            if (!codeVal || (!isDirectToken && !phoneVal)) {
                await Swal.fire({
                    title: 'Lengkapi Data Lacak',
                    text: 'Masukkan Nomor Registrasi beserta 4 digit akhir Nomor HP, atau masukkan 12 karakter Kode Lacak Anda.',
                    icon: 'warning',
                    confirmButtonColor: '#5c0c16',
                });
                return;
            }
            this.trackingLoading = true;
            this.trackResult = null;
            try {
                const payload = isDirectToken
                    ? { kode_lacak: codeVal }
                    : { nomor_registrasi: codeVal, last4_hp: phoneVal };

                const res = await fetch(@json(route('simpel.track')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                    body: JSON.stringify(payload),
                });
                const json = await res.json();
                if (!res.ok) {
                    await Swal.fire({
                        title: 'Berkas Tidak Ditemukan',
                        text: json.message || 'Pastikan Nomor Registrasi dan 4 digit akhir HP sesuai.',
                        icon: 'error',
                        confirmButtonColor: '#5c0c16',
                    });
                    return;
                }
                this.trackResult = json.data;
            } catch (err) {
                await Swal.fire({
                    title: 'Gagal Memuat',
                    text: 'Terjadi gangguan koneksi saat melacak berkas.',
                    icon: 'error',
                    confirmButtonColor: '#5c0c16',
                });
            } finally {
                this.trackingLoading = false;
            }
        },
        async submitResubmit(event) {
            const form = event.target;
            if (!this.trackResult || !this.trackResult.resubmit_url) return;
            const confirm = await Swal.fire({
                title: 'Kirim Berkas Perbaikan?',
                text: 'Berkas unggahan terbaru akan menggantikan berkas sebelumnya untuk diverifikasi petugas.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#059669',
                confirmButtonText: 'Ya, Kirim Ulang',
                cancelButtonText: 'Batal',
            });
            if (!confirm.isConfirmed) return;

            this.resubmitting = true;
            Swal.fire({
                title: 'Mengunggah Perbaikan...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading(),
            });
            try {
                const res = await fetch(this.trackResult.resubmit_url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                    body: new FormData(form),
                });
                const json = await res.json();
                if (!res.ok) {
                    await Swal.fire({
                        title: 'Gagal Mengunggah',
                        text: json.message || 'Periksa kembali berkas perbaikan Anda.',
                        icon: 'error',
                        confirmButtonColor: '#5c0c16',
                    });
                    return;
                }
                await Swal.fire({
                    title: 'Berkas Perbaikan Terkirim!',
                    text: json.message,
                    icon: 'success',
                    confirmButtonColor: '#059669',
                });
                await this.checkTracking();
            } finally {
                this.resubmitting = false;
            }
        },
        switchTab(tab) {
            this.activeTab = tab;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        matchesFilter(srv) {
            return this.activeCategory === 'semua' || srv.kategori === this.activeCategory;
        },
        matchesKode(kode) {
            const srv = this.services.find(s => s.kode === kode);
            return srv ? this.matchesFilter(srv) : false;
        },
        get visibleCount() {
            return this.services.filter(s => this.matchesFilter(s)).length;
        },
        openService(kode) {
            const found = this.services.find(s => s.kode === kode);
            if (found) {
                this.selectedService = found;
                document.body.classList.add('overflow-hidden');
            }
        },
        closeService() {
            this.selectedService = null;
            document.body.classList.remove('overflow-hidden');
        },
        groupedDocs(srv) {
            if (!srv || !srv.dokumen) return {};
            return srv.dokumen.reduce((acc, doc) => {
                const key = doc.kelompok || 'Umum';
                if (!acc[key]) acc[key] = [];
                acc[key].push(doc);
                return acc;
            }, {});
        },
        async submitComplaintForm(event) {
            const form = event.target;
            if (!this.complaintIsi.trim() || this.complaintIsi.trim().length < 10) {
                await Swal.fire({
                    title: 'Uraian Pengaduan Belum Cukup',
                    text: 'Tuliskan pengaduan atau saran minimal 10 karakter.',
                    icon: 'warning',
                    confirmButtonColor: '#5c0c16',
                });
                return;
            }
            if (!this.complaintAnonim && (!this.complaintNama.trim() || !this.complaintHp.trim())) {
                await Swal.fire({
                    title: 'Lengkapi Identitas',
                    text: 'Nama dan Nomor HP/WA wajib diisi (atau centang opsi Kirim sebagai Anonim).',
                    icon: 'warning',
                    confirmButtonColor: '#5c0c16',
                });
                return;
            }

            const confirm = await Swal.fire({
                title: 'Kirim Pengaduan / Masukan?',
                text: 'Pengaduan resmi akan diteruskan ke petugas loket untuk ditindaklanjuti dalam waktu maksimal 3 hari kerja.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#059669',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Kirim Tiket',
                cancelButtonText: 'Batal',
            });
            if (!confirm.isConfirmed) return;

            this.complaintSubmitting = true;
            Swal.fire({
                title: 'Mendaftarkan Tiket...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading(),
            });

            try {
                const formData = new FormData(form);
                const res = await fetch(@json(route('simpel.pengaduan.store')), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                    body: formData,
                });
                const json = await res.json();
                if (!res.ok) {
                    await Swal.fire({
                        title: 'Gagal Mengirim Tiket',
                        text: json.message || Object.values(json.errors || {}).flat()[0] || 'Terjadi kesalahan.',
                        icon: 'error',
                        confirmButtonColor: '#5c0c16',
                    });
                    return;
                }

                await Swal.fire({
                    title: 'Tiket Pengaduan Terbit!',
                    icon: 'success',
                    html: `
                        <div class="text-left space-y-2 text-xs">
                            <p class="text-slate-600">Simpan nomor tiket pengaduan berikut untuk memantau respons jawaban petugas:</p>
                            <div class="bg-slate-100 rounded-xl p-3 font-mono text-sm font-extrabold text-[#5c0c16] text-center border border-slate-200">
                                ${json.nomor_pengaduan}
                            </div>
                            <p class="text-[11px] text-slate-500">Estimasi tanggapan maksimal: <strong>${json.data ? json.data.target_tanggapan_at : '3 Hari Kerja'}</strong>.</p>
                        </div>
                    `,
                    confirmButtonColor: '#059669',
                    confirmButtonText: 'Tutup & Simpan',
                });

                this.complaintTrackCode = json.nomor_pengaduan;
                this.complaintIsi = '';
                this.complaintNama = '';
                this.complaintHp = '';
                this.complaintRegRef = '';
                this.complaintFormOpen = false;
                await this.checkComplaintTracking();
            } catch (err) {
                await Swal.fire({
                    title: 'Gangguan Jaringan',
                    text: 'Tidak dapat terhubung ke server saat mendaftarkan pengaduan.',
                    icon: 'error',
                    confirmButtonColor: '#5c0c16',
                });
            } finally {
                this.complaintSubmitting = false;
            }
        },
        async checkComplaintTracking() {
            if (!this.complaintTrackCode.trim()) {
                await Swal.fire({
                    title: 'Nomor Tiket Kosong',
                    text: 'Masukkan nomor tiket pengaduan (contoh: PGD-202611-0001).',
                    icon: 'warning',
                    confirmButtonColor: '#5c0c16',
                });
                return;
            }

            this.complaintTrackLoading = true;
            this.complaintTrackResult = null;
            try {
                const res = await fetch(@json(route('simpel.pengaduan.track')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                    body: JSON.stringify({ nomor_pengaduan: this.complaintTrackCode.trim() }),
                });
                const json = await res.json();
                if (!res.ok) {
                    await Swal.fire({
                        title: 'Tiket Tidak Ditemukan',
                        text: json.message || 'Periksa kembali nomor tiket yang Anda masukkan.',
                        icon: 'error',
                        confirmButtonColor: '#5c0c16',
                    });
                    return;
                }
                this.complaintTrackResult = json.data;
            } catch (err) {
                await Swal.fire({
                    title: 'Gangguan Jaringan',
                    text: 'Gagal melacak tiket pengaduan.',
                    icon: 'error',
                    confirmButtonColor: '#5c0c16',
                });
            } finally {
                this.complaintTrackLoading = false;
            }
        },
    }));
});
</script>
@endpush
