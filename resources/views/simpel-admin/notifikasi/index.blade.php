@extends('layouts.simpel-admin')

@section('title', 'Tracker Pengiriman Pesan WhatsApp (WARA)')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-900 text-[10px] font-extrabold uppercase">
                <i class="fa-solid fa-satellite-dish"></i> Menu Tracker Pengiriman Pesan WA
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight mt-1">Tracker Status Pengiriman WhatsApp Pemohon</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                Pantau apakah notifikasi WhatsApp (Diterima/Selesai, Data Tidak Lengkap, Data Ditolak) berhasil dikirim atau gagal melalui REST API WARA Ponorogo.
            </p>
        </div>

        <a href="{{ route('simpel.admin.template-wa.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-sm transition self-start">
            <i class="fa-solid fa-file-lines"></i> Kelola Master Template WA
        </a>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold flex items-center gap-2">
            <i class="fa-solid fa-triangle-exclamation text-rose-600 text-base"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    <!-- KPI Cards Tracker -->
    @if(isset($stats))
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5">
            <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
                <span class="text-[11px] font-bold uppercase text-slate-400 block">Total Log Pesan</span>
                <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $stats['total'] }}</p>
                <span class="text-[10px] text-slate-400">{{ $stats['wara_total'] }} via API WARA</span>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-emerald-200 shadow-sm">
                <span class="text-[11px] font-bold uppercase text-emerald-600 block">Berhasil Terkirim</span>
                <p class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $stats['terkirim'] }}</p>
                <span class="text-[10px] text-emerald-600 font-semibold">HTTP 2xx Sukses</span>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-rose-200 shadow-sm">
                <span class="text-[11px] font-bold uppercase text-rose-600 block">Gagal Terkirim</span>
                <p class="text-2xl font-extrabold text-rose-700 mt-1">{{ $stats['gagal'] }}</p>
                <span class="text-[10px] text-rose-500 font-semibold">Dapat dikirim ulang</span>
            </div>
            <div class="bg-white rounded-2xl p-4 border border-amber-200 shadow-sm">
                <span class="text-[11px] font-bold uppercase text-amber-600 block">Dalam Antrean</span>
                <p class="text-2xl font-extrabold text-amber-700 mt-1">{{ $stats['antri'] }}</p>
                <span class="text-[10px] text-slate-400">Menunggu respons</span>
            </div>
        </div>
    @endif

    <!-- Filter Bar -->
    <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm space-y-3">
        <div class="flex flex-wrap items-center gap-1.5 text-xs font-bold">
            @php $currSt = request('status', 'semua'); @endphp
            @foreach(['semua' => 'Semua Status', 'terkirim' => 'Berhasil Terkirim', 'gagal' => 'Gagal Kirim', 'antri' => 'Antrean'] as $stKey => $stLbl)
                <a href="{{ route('simpel.admin.notifikasi.index', array_merge(request()->except('page'), ['status' => $stKey])) }}"
                   class="px-3 py-1.5 rounded-xl border transition {{ $currSt === $stKey ? 'bg-indigo-950 text-white border-indigo-950' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                    {{ $stLbl }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('simpel.admin.notifikasi.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 text-xs">
            @if(request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif

            <select name="jenis" onchange="this.form.submit()" class="rounded-xl border-slate-200 text-xs py-2 px-3 bg-slate-50 font-semibold">
                <option value="semua">Semua Jenis Notifikasi</option>
                <option value="selesai" {{ request('jenis') === 'selesai' ? 'selected' : '' }}>Diterima / Selesai</option>
                <option value="perlu_perbaikan" {{ request('jenis') === 'perlu_perbaikan' ? 'selected' : '' }}>Data Tidak Lengkap</option>
                <option value="ditolak" {{ request('jenis') === 'ditolak' ? 'selected' : '' }}>Data Ditolak</option>
                <option value="registrasi" {{ request('jenis') === 'registrasi' ? 'selected' : '' }}>Registrasi Awal</option>
                <option value="pengaduan" {{ request('jenis') === 'pengaduan' ? 'selected' : '' }}>Pengaduan</option>
                <option value="uji_coba" {{ request('jenis') === 'uji_coba' ? 'selected' : '' }}>Uji Coba API</option>
            </select>

            <select name="provider" onchange="this.form.submit()" class="rounded-xl border-slate-200 text-xs py-2 px-3 bg-slate-50 font-semibold">
                <option value="semua">Semua Gateway</option>
                <option value="wara" {{ request('provider') === 'wara' ? 'selected' : '' }}>WARA Ponorogo API</option>
                <option value="sistem" {{ request('provider') === 'sistem' ? 'selected' : '' }}>Log Internal Sistem</option>
            </select>

            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari No. Reg / No. WA / Pesan..." class="rounded-xl border-slate-200 text-xs py-2 px-3">

            <button type="submit" class="py-2 px-4 rounded-xl bg-indigo-950 text-white font-bold cursor-pointer">Cari Log</button>
        </form>
    </div>

    <!-- Tabel Log Pengiriman Pesan -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-slate-700 uppercase font-bold text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="py-3.5 px-4">Waktu &amp; Pengirim</th>
                        <th class="py-3.5 px-4">Berkas &amp; Tujuan WA</th>
                        <th class="py-3.5 px-4">Jenis Notifikasi</th>
                        <th class="py-3.5 px-4">Isi Pesan Terkirim / Keterangan Galat</th>
                        <th class="py-3.5 px-4 text-center">Status Pengiriman</th>
                        <th class="py-3.5 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($notifikasiList as $n)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3.5 px-4">
                                <span class="font-mono font-bold text-slate-800 block">{{ ($n->dikirim_at ?? $n->created_at)?->format('d/m/Y H:i:s') }}</span>
                                <span class="text-[10px] text-slate-400">
                                    {{ $n->pengirim?->name ?? 'Otomatis Sistem' }} &bull; {{ strtoupper($n->provider ?? 'wara') }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="font-mono font-extrabold text-emerald-700 block">
                                    <i class="fa-brands fa-whatsapp mr-0.5"></i> {{ $n->tujuan }}
                                </span>
                                @if($n->permohonan)
                                    <a href="{{ route('simpel.admin.permohonan.show', $n->permohonan) }}" class="font-mono text-[11px] text-indigo-700 font-bold hover:underline">
                                        {{ $n->permohonan->nomor_registrasi }}
                                    </a>
                                    <span class="text-[10px] text-slate-400 block">{{ $n->permohonan->pemohon?->nama }}</span>
                                @else
                                    <span class="text-[10px] text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-800 font-bold text-[11px]">
                                    {{ $n->jenis_label }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 max-w-md space-y-1">
                                <p class="text-slate-800 leading-relaxed whitespace-pre-line">{{ $n->isi }}</p>
                                @if($n->status === 'gagal' && $n->pesan_galat)
                                    <div class="p-2 rounded-xl bg-rose-50 border border-rose-200 text-[11px] text-rose-800 font-semibold">
                                        <i class="fa-solid fa-circle-exclamation mr-1"></i> Galat: {{ $n->pesan_galat }}
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if($n->status === 'terkirim')
                                    <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold inline-flex items-center gap-1">
                                        <i class="fa-solid fa-check-double"></i> TERKIRIM {{ $n->http_status ? '(' . $n->http_status . ')' : '' }}
                                    </span>
                                @elseif($n->status === 'gagal')
                                    <span class="px-2.5 py-1 rounded-full bg-rose-100 text-rose-800 text-[10px] font-extrabold inline-flex items-center gap-1">
                                        <i class="fa-solid fa-xmark"></i> GAGAL {{ $n->http_status ? '(' . $n->http_status . ')' : '' }}
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 text-[10px] font-extrabold">
                                        ANTRI
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if($n->status !== 'terkirim' && Auth::user()->hasSimpelRole('admin', 'kasi_pelayanan', 'petugas_loket'))
                                    <form method="POST" action="{{ route('simpel.admin.notifikasi.retry', $n) }}">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-indigo-950 hover:bg-indigo-800 text-white text-[11px] font-bold cursor-pointer inline-flex items-center gap-1">
                                            <i class="fa-solid fa-rotate-right"></i> Kirim Ulang
                                        </button>
                                    </form>
                                @else
                                    <span class="text-slate-300">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <i class="fa-brands fa-whatsapp text-4xl mb-2 block text-slate-300"></i>
                                Belum ada riwayat pengiriman pesan WhatsApp yang tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($notifikasiList->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">{{ $notifikasiList->links() }}</div>
        @endif
    </div>
</div>
@endsection
