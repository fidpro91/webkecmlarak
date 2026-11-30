@extends('layouts.simpel-admin')

@section('title', 'Antrean Verifikasi Simpel')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Antrean Pengajuan &amp; Verifikasi Berkas</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Kelola pemeriksaan kelengkapan syarat, penomoran registrasi, dan progres standar waktu SPP 2026.</p>
        </div>
        <div class="flex items-center gap-2 self-start sm:self-auto">
            @if(Auth::user()->canViewExecutiveDashboard())
                <a href="{{ route('simpel.admin.eksekutif') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 text-xs font-extrabold shadow-sm transition">
                    <i class="fa-solid fa-chart-line"></i> Dasbor Pimpinan
                </a>
            @endif
            @if(Auth::user()->canVerifyLoketDocuments())
                <a href="{{ route('simpel.admin.loket.create') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-sm transition">
                    <i class="fa-solid fa-user-plus"></i> Input Berkas Loket
                </a>
            @endif
            <a href="{{ route('simpel.index') }}" target="_blank"
               class="inline-flex items-center gap-2 px-3.5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                <i class="fa-solid fa-arrow-up-right-from-square"></i> Portal Warga
            </a>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5">
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
            <span class="text-[11px] font-bold uppercase text-slate-400 block">Total Pengajuan</span>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $stats['total'] }}</p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-sky-200 shadow-sm">
            <span class="text-[11px] font-bold uppercase text-sky-600 block">Antrean Periksa</span>
            <p class="text-2xl font-extrabold text-sky-700 mt-1">{{ $stats['antrean'] }}</p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-amber-200 shadow-sm">
            <span class="text-[11px] font-bold uppercase text-amber-600 block">Perlu Perbaikan</span>
            <p class="text-2xl font-extrabold text-amber-700 mt-1">{{ $stats['perbaikan'] }}</p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-indigo-200 shadow-sm">
            <span class="text-[11px] font-bold uppercase text-indigo-600 block">Dalam Proses</span>
            <p class="text-2xl font-extrabold text-indigo-700 mt-1">{{ $stats['proses'] }}</p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-emerald-200 shadow-sm col-span-2 sm:col-span-1">
            <span class="text-[11px] font-bold uppercase text-emerald-600 block">Selesai / Diambil</span>
            <p class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $stats['selesai'] }}</p>
        </div>
    </div>

    <!-- Workflow Queue Special Tabs (Modul C & SPP SLA) -->
    <div class="bg-white rounded-2xl p-2.5 border border-slate-200 shadow-sm flex flex-wrap items-center gap-1.5 text-xs font-bold">
        <span class="text-slate-400 uppercase text-[10px] tracking-wider px-2 font-extrabold">Antrean Khusus:</span>
        <a href="{{ route('simpel.admin.dashboard') }}"
           class="px-3 py-1.5 rounded-xl transition {{ !request('antrean') ? 'bg-indigo-950 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            Semua Alur
        </a>
        <a href="{{ route('simpel.admin.dashboard', ['antrean' => 'paraf_kasi']) }}"
           class="px-3 py-1.5 rounded-xl transition flex items-center gap-1.5 {{ request('antrean') === 'paraf_kasi' ? 'bg-amber-500 text-white' : 'text-slate-600 hover:bg-amber-50 hover:text-amber-700' }}">
            <i class="fa-solid fa-pen-fancy text-[10px]"></i>
            <span>Menunggu Paraf Kasi</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ request('antrean') === 'paraf_kasi' ? 'bg-amber-700 text-white' : 'bg-amber-100 text-amber-800' }}">{{ $stats['paraf_kasi'] }}</span>
        </a>
        <a href="{{ route('simpel.admin.dashboard', ['antrean' => 'ttd_camat']) }}"
           class="px-3 py-1.5 rounded-xl transition flex items-center gap-1.5 {{ request('antrean') === 'ttd_camat' ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-indigo-50 hover:text-indigo-700' }}">
            <i class="fa-solid fa-signature text-[10px]"></i>
            <span>Menunggu TTD Camat/Sekcam</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ request('antrean') === 'ttd_camat' ? 'bg-indigo-800 text-white' : 'bg-indigo-100 text-indigo-800' }}">{{ $stats['ttd_camat'] }}</span>
        </a>
        <a href="{{ route('simpel.admin.dashboard', ['antrean' => 'sla_terlewati']) }}"
           class="px-3 py-1.5 rounded-xl transition flex items-center gap-1.5 {{ request('antrean') === 'sla_terlewati' ? 'bg-rose-600 text-white' : 'text-slate-600 hover:bg-rose-50 hover:text-rose-700' }}">
            <i class="fa-solid fa-triangle-exclamation text-[10px]"></i>
            <span>Melewati SLA SPP</span>
            <span class="px-1.5 py-0.2 rounded-full text-[10px] {{ request('antrean') === 'sla_terlewati' ? 'bg-rose-800 text-white' : 'bg-rose-100 text-rose-800' }}">{{ $stats['sla_terlewati'] }}</span>
        </a>
    </div>

    <!-- Filter & Search -->
    <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5">
            @php
                $statuses = [
                    'semua' => 'Semua',
                    'diajukan' => 'Diajukan',
                    'diperiksa' => 'Diperiksa',
                    'perlu_perbaikan' => 'Perlu Perbaikan',
                    'lengkap' => 'Lengkap',
                    'diparaf' => 'Diparaf',
                    'diproses' => 'Diproses',
                    'selesai' => 'Selesai',
                    'diambil' => 'Diambil',
                    'ditolak' => 'Ditolak',
                ];
                $currentStatus = request('status', 'semua');
            @endphp
            @foreach($statuses as $key => $label)
                <a href="{{ route('simpel.admin.dashboard', array_merge(request()->except('page'), ['status' => $key])) }}"
                   class="px-3 py-1.5 rounded-xl text-xs font-bold border transition {{ $currentStatus === $key ? 'bg-indigo-950 text-white border-indigo-950' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('simpel.admin.dashboard') }}" class="flex flex-wrap sm:flex-nowrap items-center gap-2 w-full lg:w-auto">
            @if(request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <select name="layanan" onchange="this.form.submit()"
                    class="py-2 pl-3 pr-8 text-xs rounded-xl border-slate-200 focus:border-indigo-600 focus:ring-indigo-600 bg-slate-50 font-semibold text-slate-700">
                <option value="semua">Semua Layanan</option>
                @foreach($layananList as $lay)
                    <option value="{{ $lay->kode }}" {{ request('layanan') === $lay->kode ? 'selected' : '' }}>
                        {{ $lay->kode }} — {{ $lay->nama }}
                    </option>
                @endforeach
            </select>
            <div class="relative flex-1 sm:w-56">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari No. Reg / Pemohon / Subjek..."
                       class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border-slate-200 focus:border-indigo-600 focus:ring-indigo-600">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
            </div>
            <button type="submit" class="px-3.5 py-2 rounded-xl bg-indigo-950 text-white text-xs font-bold cursor-pointer">
                Cari
            </button>
        </form>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-slate-700 uppercase font-bold tracking-wider text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="py-3.5 px-4">No. Registrasi &amp; Waktu</th>
                        <th class="py-3.5 px-4">Layanan &amp; Subjek</th>
                        <th class="py-3.5 px-4">Pemohon</th>
                        <th class="py-3.5 px-4 text-center">Berkas</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($permohonanList as $item)
                        @php
                            $statusBadge = match($item->status) {
                                'diajukan' => 'bg-sky-100 text-sky-800',
                                'diperiksa' => 'bg-blue-100 text-blue-800',
                                'perlu_perbaikan' => 'bg-amber-100 text-amber-800',
                                'lengkap', 'diparaf', 'diproses' => 'bg-indigo-100 text-indigo-800',
                                'selesai', 'diambil' => 'bg-emerald-100 text-emerald-800',
                                'ditolak', 'dibatalkan' => 'bg-rose-100 text-rose-800',
                                default => 'bg-slate-100 text-slate-700',
                            };
                            $latestDocs = $item->dokumen->groupBy('persyaratan_id')->map(fn ($g) => $g->sortByDesc('versi')->first());
                            $verifiedCount = $latestDocs->where('status_verifikasi', 'sesuai')->count();
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-mono font-extrabold text-slate-900 block">{{ $item->nomor_registrasi }}</span>
                                    @if($item->kanal_pengajuan === 'loket')
                                        <span class="px-1.5 py-0.2 rounded bg-emerald-100 text-emerald-800 font-extrabold text-[9px] uppercase">Loket</span>
                                    @endif
                                </div>
                                <span class="text-[11px] text-slate-400">
                                    {{ $item->diajukan_at?->format('d/m/Y H:i') ?? $item->created_at->format('d/m/Y H:i') }}
                                </span>
                                @if($item->target_selesai_at)
                                    <span class="block text-[10px] font-semibold mt-0.5 {{ now()->greaterThan($item->target_selesai_at) && !in_array($item->status, ['selesai', 'diambil', 'ditolak']) ? 'text-rose-600 font-extrabold' : 'text-emerald-700' }}">
                                        @if(now()->greaterThan($item->target_selesai_at) && !in_array($item->status, ['selesai', 'diambil', 'ditolak']))
                                            <i class="fa-solid fa-clock-rotate-left mr-0.5"></i> Lewat Batas: {{ $item->target_selesai_at->format('d/m H:i') }}
                                        @else
                                            Target SLA: {{ $item->target_selesai_at->format('d/m H:i') }}
                                        @endif
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-1.5 mb-0.5">
                                    <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-800 font-extrabold text-[10px]">{{ $item->jenisLayanan->kode }}</span>
                                    <span class="text-[11px] font-semibold text-slate-500">{{ $item->jenisLayanan->nama }}</span>
                                    @if($item->detailKelahiran?->melewati_batas_usia)
                                        <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[10px]">Usia &gt; 12 Bln</span>
                                    @endif
                                </div>
                                <p class="font-bold text-slate-900">
                                    {{ $item->subjek_ringkas }}
                                </p>
                            </td>
                            <td class="py-3.5 px-4">
                                <p class="font-bold text-slate-800">{{ $item->pemohon->nama }}</p>
                                <p class="text-[11px] text-slate-500">{{ $item->pemohon->no_hp }} • {{ $item->pemohon->nama_desa }}</p>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 font-bold text-[11px]">
                                    {{ $verifiedCount }}/{{ $latestDocs->count() }} Sesuai
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold {{ $statusBadge }}">
                                    {{ $item->status_label }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <a href="{{ route('simpel.admin.permohonan.show', $item) }}"
                                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-indigo-950 hover:bg-indigo-800 text-white text-xs font-bold transition">
                                    <i class="fa-solid fa-clipboard-check"></i> Verifikasi
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <i class="fa-solid fa-inbox text-4xl mb-2 block text-slate-300"></i>
                                Belum ada pengajuan layanan Simpel pada filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($permohonanList->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">
                {{ $permohonanList->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

