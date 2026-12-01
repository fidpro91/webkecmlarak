@extends('layouts.simpel-admin')

@section('title', 'Register Tindak Lanjut SKM, FKP & Pengaduan')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Register Tindak Lanjut (SKM, FKP &amp; Pengaduan)</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Dokumentasi rencana perbaikan dan realisasi tindak lanjut hasil evaluasi kepuasan masyarakat, forum konsultasi, dan pengaduan.</p>
        </div>
        <div class="flex items-center gap-2">
            <span class="px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-900 border border-emerald-200 text-xs font-bold">
                <i class="fa-solid fa-check-double mr-1 text-emerald-600"></i> Akuntabilitas Pelayanan Publik
            </span>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- KPI Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5">
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
            <span class="text-[11px] font-bold uppercase text-slate-400 block">Total Agenda</span>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $stats['total'] }}</p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
            <span class="text-[11px] font-bold uppercase text-slate-500 block">Belum Dimulai</span>
            <p class="text-2xl font-extrabold text-slate-700 mt-1">{{ $stats['belum_dimulai'] }}</p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-amber-200 shadow-sm">
            <span class="text-[11px] font-bold uppercase text-amber-600 block">Sedang Berjalan</span>
            <p class="text-2xl font-extrabold text-amber-700 mt-1">{{ $stats['berjalan'] }}</p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-emerald-200 shadow-sm">
            <span class="text-[11px] font-bold uppercase text-emerald-600 block">Selesai Realisasi</span>
            <p class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $stats['selesai'] }}</p>
        </div>
    </div>

    <!-- Grid: Form Pendaftaran & Tabel Register -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Form Tambah Rencana Tindak Lanjut -->
        <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-800 flex items-center justify-center font-bold text-sm">
                    <i class="fa-solid fa-plus"></i>
                </div>
                <h3 class="font-extrabold text-slate-900 text-sm sm:text-base">Daftarkan Tindak Lanjut</h3>
            </div>

            <form method="POST" action="{{ route('simpel.admin.tindak-lanjut.store') }}" class="space-y-3.5 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Sumber Temuan</label>
                    <select name="sumber" required class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 font-semibold">
                        <option value="skm">Survei Kepuasan Masyarakat (SKM)</option>
                        <option value="fkp">Forum Konsultasi Publik (FKP)</option>
                        <option value="pengaduan">Pengaduan Warga</option>
                        <option value="monev">Monitoring &amp; Evaluasi Internal</option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Periode</label>
                        <input type="text" name="periode" value="{{ date('Y') }}-TW{{ ceil(date('n')/3) }}" required placeholder="Mis. 2026-TW3"
                               class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Target Selesai</label>
                        <input type="date" name="target_tanggal" required value="{{ date('Y-m-d', strtotime('+30 days')) }}"
                               class="w-full rounded-xl border-slate-200 text-xs py-2 px-3">
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Unsur SKM / Masalah</label>
                    <input type="text" name="unsur_atau_masalah" required placeholder="Mis. U8 - Sarana Kursi Prioritas"
                           class="w-full rounded-xl border-slate-200 text-xs py-2 px-3">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Uraian Temuan Evaluasi</label>
                    <textarea name="temuan" rows="2" placeholder="Uraian temuan ketidaksesuaian..."
                              class="w-full rounded-xl border-slate-200 text-xs py-2 px-3"></textarea>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Rencana Tindak Lanjut Spesifik</label>
                    <textarea name="rencana_tindak_lanjut" rows="3" required placeholder="Langkah konkrit yang akan dilakukan..."
                              class="w-full rounded-xl border-slate-200 text-xs py-2 px-3"></textarea>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Penanggung Jawab</label>
                    <select name="penanggung_jawab_id" class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 font-semibold">
                        <option value="">-- Pilih Penanggung Jawab --</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->role_label }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Terkait Tiket Pengaduan (Opsional)</label>
                    <select name="pengaduan_id" class="w-full rounded-xl border-slate-200 text-xs py-2 px-3">
                        <option value="">-- Tidak Terkait --</option>
                        @foreach($pengaduanOptions as $po)
                            <option value="{{ $po->id }}">{{ $po->nomor_pengaduan }} - {{ $po->kategori_label }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-950 hover:bg-indigo-900 text-white font-extrabold text-xs shadow-sm transition cursor-pointer">
                    Daftarkan Tindak Lanjut
                </button>
            </form>
        </div>

        <!-- Tabel Register Tindak Lanjut -->
        <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm lg:col-span-2 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-800 flex items-center justify-center font-bold text-sm">
                        <i class="fa-solid fa-list-check"></i>
                    </div>
                    <h3 class="font-extrabold text-slate-900 text-sm sm:text-base">Register Rencana &amp; Realisasi</h3>
                </div>

                <form method="GET" action="{{ route('simpel.admin.tindak-lanjut.index') }}" class="flex items-center gap-2 text-xs">
                    <select name="sumber" onchange="this.form.submit()" class="py-1.5 px-3 rounded-xl border-slate-200 font-semibold bg-slate-50">
                        <option value="semua">Semua Sumber</option>
                        <option value="skm" {{ request('sumber') === 'skm' ? 'selected' : '' }}>SKM</option>
                        <option value="fkp" {{ request('sumber') === 'fkp' ? 'selected' : '' }}>FKP</option>
                        <option value="pengaduan" {{ request('sumber') === 'pengaduan' ? 'selected' : '' }}>Pengaduan</option>
                        <option value="monev" {{ request('sumber') === 'monev' ? 'selected' : '' }}>Monev</option>
                    </select>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 text-slate-700 uppercase font-bold tracking-wider text-[11px] border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-3">Sumber &amp; Periode</th>
                            <th class="py-3 px-3">Masalah &amp; Rencana</th>
                            <th class="py-3 px-3">Target &amp; PIC</th>
                            <th class="py-3 px-3 text-center">Status</th>
                            <th class="py-3 px-3 text-center">Update</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($tindakLanjutList as $item)
                            @php
                                $statusBadge = match($item->status) {
                                    'belum_dimulai' => 'bg-slate-100 text-slate-700',
                                    'berjalan' => 'bg-amber-100 text-amber-800',
                                    'selesai' => 'bg-emerald-100 text-emerald-800',
                                    default => 'bg-slate-100 text-slate-700',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50 transition">
                                <td class="py-3 px-3">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase bg-indigo-50 text-indigo-800 block w-fit mb-1">
                                        {{ $item->sumber }}
                                    </span>
                                    <span class="font-mono text-[11px] font-bold text-slate-800 block">{{ $item->periode }}</span>
                                </td>
                                <td class="py-3 px-3 max-w-xs">
                                    <strong class="text-slate-900 block mb-0.5">{{ $item->unsur_atau_masalah }}</strong>
                                    <p class="text-slate-600 text-[11px] line-clamp-2">{{ $item->rencana_tindak_lanjut }}</p>
                                    @if($item->realisasi)
                                        <div class="mt-1.5 p-2 rounded-xl bg-emerald-50/70 border border-emerald-100 text-[10px] text-emerald-900">
                                            <strong>Realisasi:</strong> {{ $item->realisasi }}
                                            @if($item->bukti_path)
                                                <a href="{{ route('simpel.admin.tindak-lanjut.bukti', $item) }}" target="_blank"
                                                   class="block text-indigo-700 font-bold hover:underline mt-0.5">
                                                    <i class="fa-solid fa-paperclip"></i> Bukti Dokumentasi
                                                </a>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3 px-3">
                                    <span class="font-bold text-slate-800 block">{{ $item->target_tanggal->translatedFormat('d M Y') }}</span>
                                    <span class="text-[10px] text-slate-500">{{ $item->penanggungJawab?->name ?? 'Belum ada PIC' }}</span>
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold {{ $statusBadge }}">
                                        {{ $item->status_label }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <details class="relative inline-block text-left">
                                        <summary class="px-2.5 py-1.5 rounded-xl bg-indigo-50 text-indigo-900 font-bold text-xs hover:bg-indigo-100 cursor-pointer list-none inline-flex items-center gap-1">
                                            <span>Realisasi</span> <i class="fa-solid fa-chevron-down text-[9px]"></i>
                                        </summary>
                                        <div class="absolute right-0 mt-2 w-72 bg-white rounded-2xl shadow-xl border border-slate-200 p-4 z-20 text-left space-y-3">
                                            <h4 class="font-extrabold text-slate-900 text-xs">Update Status Realisasi</h4>
                                            <form method="POST" action="{{ route('simpel.admin.tindak-lanjut.realisasi', $item) }}" enctype="multipart/form-data" class="space-y-2.5">
                                                @csrf
                                                <div>
                                                    <label class="block text-[10px] font-bold text-slate-600 mb-0.5">Status</label>
                                                    <select name="status" class="w-full text-xs rounded-xl border-slate-200 py-1.5 px-2">
                                                        <option value="belum_dimulai" {{ $item->status === 'belum_dimulai' ? 'selected' : '' }}>Belum Dimulai</option>
                                                        <option value="berjalan" {{ $item->status === 'berjalan' ? 'selected' : '' }}>Sedang Berjalan</option>
                                                        <option value="selesai" {{ $item->status === 'selesai' ? 'selected' : '' }}>Selesai Realisasi</option>
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] font-bold text-slate-600 mb-0.5">Uraian Realisasi</label>
                                                    <textarea name="realisasi" rows="2" placeholder="Uraian apa yang telah dilakukan..."
                                                              class="w-full text-xs rounded-xl border-slate-200 p-2">{{ $item->realisasi }}</textarea>
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] font-bold text-slate-600 mb-0.5">Tanggal Realisasi</label>
                                                    <input type="date" name="tanggal_realisasi" value="{{ $item->tanggal_realisasi?->format('Y-m-d') ?? date('Y-m-d') }}"
                                                           class="w-full text-xs rounded-xl border-slate-200 py-1.5 px-2">
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] font-bold text-slate-600 mb-0.5">Unggah Bukti (PDF/JPG/PNG)</label>
                                                    <input type="file" name="bukti" accept="image/*,application/pdf" class="w-full text-[10px]">
                                                </div>
                                                <button type="submit" class="w-full py-1.5 rounded-xl bg-indigo-950 text-white font-bold text-xs hover:bg-indigo-900 cursor-pointer">
                                                    Simpan Realisasi
                                                </button>
                                            </form>
                                        </div>
                                    </details>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-slate-400">
                                    Belum ada register tindak lanjut yang terdaftar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($tindakLanjutList->hasPages())
                <div class="px-4 py-3 border-t border-slate-100">
                    {{ $tindakLanjutList->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
