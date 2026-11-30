@extends('layouts.simpel-admin')

@section('title', 'Survei Kepuasan Masyarakat (SKM)')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Survei Kepuasan Masyarakat (SKM)</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Pemantauan 9 unsur penilaian standar PermenPAN-RB No. 14 Tahun 2017 untuk evaluasi mutu pelayanan Kecamatan Mlarak.</p>
        </div>
        <form method="GET" action="{{ route('simpel.admin.skm.index') }}" class="flex items-center gap-2">
            <label class="text-xs font-bold text-slate-600">Pilih Periode:</label>
            <select name="periode" onchange="this.form.submit()"
                    class="py-2 pl-3 pr-8 text-xs font-bold rounded-xl border-slate-200 bg-white shadow-sm">
                @foreach($periodeList as $p)
                    <option value="{{ $p }}" {{ $selectedPeriode === $p ? 'selected' : '' }}>{{ $p }}</option>
                @endforeach
            </select>
        </form>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- Score Card Overview -->
    <div class="bg-gradient-to-br from-indigo-950 via-slate-900 to-indigo-900 rounded-3xl p-6 sm:p-8 text-white shadow-md relative overflow-hidden">
        <div class="absolute -right-8 -bottom-8 w-48 h-48 bg-emerald-500/10 rounded-full blur-2xl pointer-events-none"></div>
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 relative z-10">
            <div class="space-y-2">
                <span class="px-3 py-1 rounded-full bg-amber-400 text-slate-950 text-xs font-extrabold uppercase tracking-wider">
                    Periode: {{ $selectedPeriode }}
                </span>
                <h2 class="text-xl sm:text-2xl font-extrabold tracking-tight">Indeks Kepuasan Masyarakat (IKM) Kecamatan Mlarak</h2>
                <p class="text-xs sm:text-sm text-indigo-200 max-w-xl">
                    Nilai IKM dihitung dari agregasi 9 unsur pelayanan publik dengan total responden <strong>{{ $totalResponden }} warga</strong>.
                </p>
            </div>

            <div class="flex items-center gap-4 bg-white/10 rounded-3xl p-4 sm:p-5 border border-white/10 self-start md:self-auto">
                <div class="text-right">
                    <span class="text-[10px] font-bold uppercase text-indigo-200 block">Nilai Rata-Rata IKM</span>
                    <span class="text-3xl sm:text-4xl font-extrabold text-amber-300 font-mono block">{{ number_format($rataRata, 2) }}</span>
                    <span class="text-xs font-bold text-emerald-300">{{ $predikat }}</span>
                </div>
                <div class="w-14 h-14 rounded-2xl bg-amber-400 text-indigo-950 flex items-center justify-center text-2xl font-extrabold flex-shrink-0">
                    <i class="fa-solid fa-award"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Grafik Tren Nilai IKM Antar-Periode (Modul E.4) -->
    @if(isset($trenIkm) && $trenIkm->isNotEmpty())
        <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center font-bold text-sm">
                        <i class="fa-solid fa-chart-line"></i>
                    </div>
                    <div>
                        <h3 class="font-extrabold text-slate-900 text-sm sm:text-base">Grafik Tren Nilai IKM Antar-Periode</h3>
                        <p class="text-[11px] text-slate-500">Perbandingan perkembangan Indeks Kepuasan Masyarakat Kecamatan Mlarak</p>
                    </div>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                @foreach($trenIkm as $tr)
                    <div class="p-4 rounded-2xl border {{ $tr->periode === $selectedPeriode ? 'border-indigo-600 bg-indigo-50/40' : 'border-slate-200 bg-slate-50' }} space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-mono font-extrabold text-slate-800">{{ $tr->periode }}</span>
                            <span class="text-[10px] text-slate-500">{{ $tr->responden ?? 0 }} responden</span>
                        </div>
                        <p class="text-2xl font-mono font-extrabold text-emerald-700">{{ number_format((float) $tr->rata_nilai, 2) }}</p>
                        <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden">
                            <div class="h-full bg-emerald-600 rounded-full" style="width: {{ min(100, (float) $tr->rata_nilai) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Grid 9 Unsur & Form Input -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- 9 Unsur SKM Bars & Table -->
        <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm lg:col-span-2 space-y-4">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-800 flex items-center justify-center font-bold text-sm">
                    <i class="fa-solid fa-chart-column"></i>
                </div>
                <h3 class="font-extrabold text-slate-900 text-sm sm:text-base">Nilai Capaian per Unsur Pelayanan</h3>
            </div>

            <div class="space-y-3.5 pt-2">
                @forelse($unsurList as $u)
                    @php
                        $pct = min(100, max(0, (float) $u->nilai));
                        $barColor = $pct >= 88.31 ? 'bg-emerald-600' : ($pct >= 76.61 ? 'bg-indigo-600' : 'bg-amber-500');
                    @endphp
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2">
                        <div class="flex items-center justify-between text-xs">
                            <div class="flex items-center gap-2">
                                <span class="w-7 h-7 rounded-lg bg-indigo-950 text-white font-mono font-extrabold flex items-center justify-center text-xs">
                                    {{ $u->unsur_kode }}
                                </span>
                                <div>
                                    <strong class="text-slate-800 block text-xs">{{ $u->unsur_nama }}</strong>
                                    <span class="text-[10px] text-slate-400">Predikat: {{ $u->predikat }}</span>
                                </div>
                            </div>
                            <span class="font-mono font-extrabold text-sm text-slate-900">{{ number_format($u->nilai, 2) }}</span>
                        </div>
                        <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden">
                            <div class="h-full {{ $barColor }} rounded-full transition-all duration-500" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @empty
                    <div class="py-12 text-center text-slate-400">
                        <i class="fa-solid fa-chart-pie text-4xl mb-2 block text-slate-300"></i>
                        Belum ada data nilai survei untuk periode {{ $selectedPeriode }}.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Form Tambah / Update Nilai Unsur -->
        <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-800 flex items-center justify-center font-bold text-sm">
                    <i class="fa-solid fa-pen-to-square"></i>
                </div>
                <h3 class="font-extrabold text-slate-900 text-sm sm:text-base">Input Nilai Unsur SKM</h3>
            </div>

            <form method="POST" action="{{ route('simpel.admin.skm.store') }}" class="space-y-3.5 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Periode Survei</label>
                    <input type="text" name="periode" value="{{ $selectedPeriode }}" required
                           class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 font-mono">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Kode Unsur</label>
                    <select name="unsur_kode" id="skm_unsur_kode" required onchange="setUnsurNama(this.value)"
                            class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 font-semibold">
                        <option value="U1">U1 - Persyaratan Pelayanan</option>
                        <option value="U2">U2 - Kemudahan Prosedur</option>
                        <option value="U3">U3 - Kecepatan Waktu Pelayanan</option>
                        <option value="U4">U4 - Kewajaran Biaya / Tarif</option>
                        <option value="U5">U5 - Kesesuaian Produk Pelayanan</option>
                        <option value="U6">U6 - Kompetensi Pelaksana</option>
                        <option value="U7">U7 - Perilaku Pelaksana / Etika</option>
                        <option value="U8">U8 - Kualitas Sarana & Prasarana</option>
                        <option value="U9">U9 - Penanganan Pengaduan</option>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nama Unsur</label>
                    <input type="text" name="unsur_nama" id="skm_unsur_nama" value="Kesesuaian Persyaratan Pelayanan" required
                           class="w-full rounded-xl border-slate-200 text-xs py-2 px-3">
                </div>

                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nilai (Skala 0-100)</label>
                        <input type="number" step="0.01" min="0" max="100" name="nilai" value="85.00" required
                               class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Responden</label>
                        <input type="number" min="1" name="jumlah_responden" value="{{ $totalResponden ?: 100 }}"
                               class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 font-mono">
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Sumber Dokumen Laporan</label>
                    <input type="text" name="sumber_dokumen" value="Laporan SKM Kecamatan Mlarak {{ $selectedPeriode }}"
                           class="w-full rounded-xl border-slate-200 text-xs py-2 px-3">
                </div>

                <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-950 hover:bg-indigo-900 text-white font-extrabold text-xs shadow-sm transition cursor-pointer">
                    Simpan Nilai SKM
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function setUnsurNama(code) {
    const map = {
        'U1': 'Kesesuaian Persyaratan Pelayanan',
        'U2': 'Kemudahan Alur & Prosedur',
        'U3': 'Kecepatan Waktu Penyelesaian',
        'U4': 'Kewajaran Biaya dan Tarif Pelayanan',
        'U5': 'Kesesuaian Produk Spesifikasi Layanan',
        'U6': 'Kompetensi & Kemampuan Petugas',
        'U7': 'Perilaku, Keramahan, & Kesopanan Petugas',
        'U8': 'Kualitas Sarana & Prasarana Ruang Layanan',
        'U9': 'Penanganan Pengaduan, Saran, & Masukan'
    };
    if (map[code]) {
        document.getElementById('skm_unsur_nama').value = map[code];
    }
}
</script>
@endsection
