@extends('layouts.simpel-admin')

@section('title', 'Dasbor Eksekutif Camat & Kasi Pelayanan')

@section('content')
@php
    $formatDuration = function (?int $minutes): string {
        if ($minutes === null || $minutes <= 0) {
            return '0 mnt';
        }
        if ($minutes >= 60) {
            $jam = intdiv($minutes, 60);
            $sisa = $minutes % 60;
            return $sisa > 0 ? "{$jam} jam {$sisa} mnt" : "{$jam} jam";
        }
        return "{$minutes} mnt";
    };
@endphp

<div class="space-y-6">
    <!-- Executive Banner -->
    <div class="bg-gradient-to-br from-indigo-950 via-slate-900 to-[#4a0b13] rounded-3xl p-6 sm:p-7 text-white shadow-md relative overflow-hidden">
        <div class="absolute -right-10 -top-10 w-52 h-52 bg-amber-400/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5 relative z-10">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-400/20 text-amber-300 text-[11px] font-extrabold uppercase tracking-wider">
                    <i class="fa-solid fa-building-columns"></i>
                    <span>Modul F &bull; Dasbor Eksekutif Pimpinan &amp; Pengawasan SPP</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight mt-2">Monitoring Kinerja Pelayanan &amp; Akuntabilitas</h1>
                <p class="text-xs sm:text-sm text-indigo-200 mt-1">
                    Selamat bertugas, <strong class="text-white">{{ Auth::user()->name }}</strong> ({{ Auth::user()->role_label }}). Pantau ketepatan standar waktu SPP 2026, antrean TTD, pengaduan, dan tren IKM.
                </p>
            </div>

            <!-- Petugas Loket Hari Ini Pill -->
            <div class="bg-white/10 border border-white/15 rounded-2xl p-4 min-w-[260px]">
                <span class="text-[10px] font-extrabold uppercase tracking-wider text-amber-300 block">Petugas Loket Bertugas Hari Ini</span>
                @if($jadwalHariIni)
                    <p class="font-extrabold text-base text-white mt-0.5">{{ $jadwalHariIni->effective_officer?->name ?? '-' }}</p>
                    <p class="text-[11px] text-indigo-200 mt-0.5">
                        {{ substr($jadwalHariIni->jam_mulai, 0, 5) }} - {{ substr($jadwalHariIni->jam_selesai, 0, 5) }} WIB &bull;
                        <span class="font-bold text-emerald-300">{{ $jadwalHariIni->status_label }}</span>
                    </p>
                @else
                    <p class="text-xs text-indigo-200 mt-1">Belum ada jadwal petugas aktif hari ini.</p>
                @endif
            </div>
        </div>
    </div>

    <!-- Top KPI Cards (Modul F) -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5">
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
            <span class="text-[11px] font-bold uppercase text-slate-400 block">Total Berkas Masuk</span>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $kpi['total_berkas'] }}</p>
            <span class="text-[11px] text-slate-500">{{ $kpi['berkas_aktif'] }} sedang diproses</span>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-emerald-200 shadow-sm">
            <span class="text-[11px] font-bold uppercase text-emerald-600 block">Tepat Waktu SPP</span>
            <p class="text-2xl font-extrabold text-emerald-700 mt-1">{{ number_format($kpi['persen_tepat_waktu'], 1) }}%</p>
            <span class="text-[11px] text-slate-500">{{ $kpi['on_time_count'] }}/{{ $kpi['completed_with_target'] }} berkas selesai</span>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-sky-200 shadow-sm">
            <span class="text-[11px] font-bold uppercase text-sky-600 block">Rata-Rata Selesai</span>
            <p class="text-2xl font-extrabold text-sky-700 mt-1">{{ $formatDuration($kpi['rata_menit_total']) }}</p>
            <span class="text-[11px] text-slate-500">Sejak berkas lengkap</span>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-indigo-200 shadow-sm">
            <span class="text-[11px] font-bold uppercase text-indigo-600 block">Menunggu TTD Camat</span>
            <p class="text-2xl font-extrabold text-indigo-700 mt-1">{{ $kpi['menunggu_ttd_count'] }}</p>
            <a href="{{ route('simpel.admin.dashboard', ['antrean' => 'ttd_camat']) }}" class="text-[11px] font-bold text-indigo-700 hover:underline">Buka antrean TTD &rarr;</a>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-rose-200 shadow-sm col-span-2 sm:col-span-1">
            <span class="text-[11px] font-bold uppercase text-rose-600 block">Melewati / Dekat SLA</span>
            <p class="text-2xl font-extrabold text-rose-700 mt-1">{{ $kpi['melewati_sla_count'] }} <span class="text-sm font-bold text-amber-600">/ {{ $kpi['mendekati_sla_count'] }}</span></p>
            <span class="text-[11px] text-slate-500">Lewat batas / &le; 4 jam</span>
        </div>
    </div>

    <!-- Main Grid: Rekap 7 Layanan & Antrean TTD / Peringatan SLA -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Rekap 7 Layanan SPP -->
        <div class="lg:col-span-8 bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="font-extrabold text-slate-900 text-base">Rekapitulasi Berkas &amp; Ketepatan Waktu per Layanan</h2>
                    <p class="text-xs text-slate-500">Berdasarkan 7 layanan Standar Pelayanan Publik (SPP) Kecamatan Mlarak 2026</p>
                </div>
                <a href="{{ route('simpel.admin.dashboard') }}" class="text-xs font-bold text-indigo-700 hover:underline">Lihat Semua Berkas &rarr;</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 text-slate-700 uppercase font-bold text-[10px] border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-3">Layanan &amp; SLA</th>
                            <th class="py-3 px-2 text-center">Menunggu</th>
                            <th class="py-3 px-2 text-center">Proses</th>
                            <th class="py-3 px-2 text-center">Selesai</th>
                            <th class="py-3 px-2 text-center">Rata-Rata</th>
                            <th class="py-3 px-2 text-center">Tepat SPP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($rekapPerLayanan as $row)
                            <tr class="hover:bg-slate-50 transition">
                                <td class="py-3 px-3">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded bg-indigo-950 text-amber-300 font-mono text-[10px] font-extrabold">{{ $row['kode'] }}</span>
                                        <strong class="text-slate-800">{{ $row['nama'] }}</strong>
                                    </div>
                                    <span class="text-[10px] text-slate-400">Standar SPP: {{ $row['standar_waktu'] }} &bull; Total: {{ $row['total'] }}</span>
                                </td>
                                <td class="py-3 px-2 text-center font-bold text-amber-700">{{ $row['menunggu'] }}</td>
                                <td class="py-3 px-2 text-center font-bold text-indigo-700">{{ $row['proses'] }}</td>
                                <td class="py-3 px-2 text-center font-bold text-emerald-700">{{ $row['selesai'] }}</td>
                                <td class="py-3 px-2 text-center font-mono text-[11px]">
                                    {{ $row['rata_menit'] !== null ? $formatDuration($row['rata_menit']) : '-' }}
                                </td>
                                <td class="py-3 px-2 text-center">
                                    @if($row['tepat_waktu_pct'] !== null)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $row['tepat_waktu_pct'] >= 90 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $row['tepat_waktu_pct'] }}%
                                        </span>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Antrean TTD Camat/Sekcam & Peringatan Batas SLA -->
        <div class="lg:col-span-4 space-y-6">
            <div class="bg-white rounded-3xl p-5 border border-indigo-200 shadow-sm space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="font-extrabold text-slate-900 text-sm flex items-center gap-2">
                        <i class="fa-solid fa-file-signature text-indigo-600"></i> Menunggu TTD Camat/Sekcam
                    </h3>
                    <span class="px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-800 text-xs font-extrabold">{{ $berkasMenungguTtd->count() }}</span>
                </div>

                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($berkasMenungguTtd as $b)
                        <div class="py-2.5 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-mono font-extrabold text-slate-900 truncate">{{ $b->nomor_registrasi }}</p>
                                <p class="text-[11px] text-slate-500 truncate">{{ $b->jenisLayanan->kode }} &bull; {{ $b->pemohon?->nama }}</p>
                            </div>
                            <a href="{{ route('simpel.admin.permohonan.show', $b) }}"
                               class="px-3 py-1.5 rounded-xl bg-indigo-950 hover:bg-indigo-800 text-white text-[11px] font-bold flex-shrink-0">
                                Tinjau &amp; TTD
                            </a>
                        </div>
                    @empty
                        <p class="py-4 text-center text-slate-400 text-xs">Tidak ada berkas yang sedang menunggu TTD pimpinan.</p>
                    @endforelse
                </div>
            </div>

            <div class="bg-white rounded-3xl p-5 border border-rose-200 shadow-sm space-y-3">
                <h3 class="font-extrabold text-slate-900 text-sm flex items-center gap-2">
                    <i class="fa-solid fa-triangle-exclamation text-rose-600"></i> Berkas Mendekati / Melewati SLA
                </h3>

                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($berkasMelewatiBatas->concat($berkasMendekatiBatas) as $b)
                        @php $isLate = $b->target_selesai_at && now()->gt($b->target_selesai_at); @endphp
                        <div class="py-2.5 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-mono font-bold text-slate-900 truncate">{{ $b->nomor_registrasi }}</p>
                                <p class="text-[11px] {{ $isLate ? 'text-rose-600 font-bold' : 'text-amber-700 font-semibold' }}">
                                    {{ $isLate ? 'Lewat SLA:' : 'Batas:' }} {{ $b->target_selesai_at?->format('d/m H:i') }}
                                </p>
                            </div>
                            <a href="{{ route('simpel.admin.permohonan.show', $b) }}" class="text-indigo-700 font-bold hover:underline">Buka</a>
                        </div>
                    @empty
                        <p class="py-4 text-center text-emerald-700 font-semibold text-xs">
                            <i class="fa-solid fa-circle-check mr-1"></i> Seluruh berkas aktif berada dalam batas aman SLA SPP.
                        </p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Grid: Pengaduan Terbuka, Status Tindak Lanjut SKM/FKP, & Grafik Tren IKM -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Pengaduan Terbuka -->
        <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="font-extrabold text-slate-900 text-sm flex items-center gap-2">
                    <i class="fa-solid fa-bullhorn text-rose-600"></i> Pengaduan Terbuka
                </h3>
                <a href="{{ route('simpel.admin.pengaduan.index') }}" class="text-xs font-bold text-indigo-700 hover:underline">Detail &rarr;</a>
            </div>
            <div class="grid grid-cols-3 gap-2 text-center text-xs">
                <div class="p-3 rounded-2xl bg-rose-50 border border-rose-100">
                    <span class="text-[10px] text-rose-600 font-bold uppercase block">Terbuka</span>
                    <strong class="text-lg font-extrabold text-rose-800">{{ $pengaduanStats['terbuka'] }}</strong>
                </div>
                <div class="p-3 rounded-2xl bg-amber-50 border border-amber-100">
                    <span class="text-[10px] text-amber-700 font-bold uppercase block">Lewat Target</span>
                    <strong class="text-lg font-extrabold text-amber-900">{{ $pengaduanStats['melewati_target'] }}</strong>
                </div>
                <div class="p-3 rounded-2xl bg-emerald-50 border border-emerald-100">
                    <span class="text-[10px] text-emerald-700 font-bold uppercase block">Selesai</span>
                    <strong class="text-lg font-extrabold text-emerald-800">{{ $pengaduanStats['selesai'] }}</strong>
                </div>
            </div>
            <div class="divide-y divide-slate-100 text-xs">
                @forelse($pengaduanTerbukaList as $pg)
                    <a href="{{ route('simpel.admin.pengaduan.show', $pg) }}" class="py-2 block hover:bg-slate-50 rounded-lg px-1">
                        <div class="flex justify-between font-mono font-bold text-slate-800">
                            <span>{{ $pg->nomor_pengaduan }}</span>
                            <span class="text-[10px] text-slate-400">{{ $pg->kanal_label }}</span>
                        </div>
                        <p class="text-[11px] text-slate-500 truncate">{{ $pg->kategori_label }}: {{ $pg->isi }}</p>
                    </a>
                @empty
                    <p class="text-xs text-slate-400 text-center py-3">Tidak ada pengaduan terbuka saat ini.</p>
                @endforelse
            </div>
        </div>

        <!-- Status Tindak Lanjut SKM / FKP -->
        <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="font-extrabold text-slate-900 text-sm flex items-center gap-2">
                    <i class="fa-solid fa-list-check text-emerald-600"></i> Tindak Lanjut SKM &amp; FKP
                </h3>
                <a href="{{ route('simpel.admin.tindak-lanjut.index') }}" class="text-xs font-bold text-indigo-700 hover:underline">Register &rarr;</a>
            </div>
            @php
                $tlTotal = max(1, $tindakLanjutStats['total']);
                $tlPct = round(($tindakLanjutStats['selesai'] / $tlTotal) * 100);
            @endphp
            <div class="space-y-2">
                <div class="flex justify-between text-xs font-bold">
                    <span class="text-slate-600">Tingkat Realisasi Tindak Lanjut</span>
                    <span class="text-emerald-700">{{ $tlPct }}% Selesai</span>
                </div>
                <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                    <div class="h-full bg-emerald-600 rounded-full" style="width: {{ $tlPct }}%"></div>
                </div>
            </div>
            <div class="grid grid-cols-3 gap-2 text-center text-xs pt-1">
                <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200">
                    <span class="text-[10px] text-slate-500 font-bold block">Belum Mulai</span>
                    <strong class="text-lg font-extrabold text-slate-800">{{ $tindakLanjutStats['belum_dimulai'] }}</strong>
                </div>
                <div class="p-3 rounded-2xl bg-amber-50 border border-amber-200">
                    <span class="text-[10px] text-amber-700 font-bold block">Berjalan</span>
                    <strong class="text-lg font-extrabold text-amber-800">{{ $tindakLanjutStats['berjalan'] }}</strong>
                </div>
                <div class="p-3 rounded-2xl bg-emerald-50 border border-emerald-200">
                    <span class="text-[10px] text-emerald-700 font-bold block">Selesai</span>
                    <strong class="text-lg font-extrabold text-emerald-800">{{ $tindakLanjutStats['selesai'] }}</strong>
                </div>
            </div>
        </div>

        <!-- Grafik Tren Nilai IKM -->
        <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="font-extrabold text-slate-900 text-sm flex items-center gap-2">
                    <i class="fa-solid fa-chart-column text-amber-500"></i> Tren Nilai IKM (SKM)
                </h3>
                <a href="{{ route('simpel.admin.skm.index') }}" class="text-xs font-bold text-indigo-700 hover:underline">Detail SKM &rarr;</a>
            </div>
            <div class="space-y-3">
                @forelse($trenIkm as $tr)
                    <div class="space-y-1">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-mono font-bold text-slate-700">{{ $tr->periode }} <span class="text-[10px] font-sans text-slate-400">({{ $tr->responden ?? 0 }} resp)</span></span>
                            <strong class="font-mono text-emerald-700">{{ number_format((float) $tr->rata_nilai, 2) }}</strong>
                        </div>
                        <div class="w-full h-3 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full bg-gradient-to-r from-indigo-700 to-emerald-500 rounded-full" style="width: {{ min(100, (float) $tr->rata_nilai) }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 text-center py-4">Belum ada data periode SKM.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
