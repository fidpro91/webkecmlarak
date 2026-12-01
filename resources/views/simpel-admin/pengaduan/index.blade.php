@extends('layouts.simpel-admin')

@section('title', 'Register Pengaduan & Masukan Warga')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Register Pengaduan &amp; Masukan Warga</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Satu kanal terpadu untuk pengaduan Web, WhatsApp, QR Loket, Kotak Saran, dan Tatap Muka selaras SPP &amp; SKM.</p>
        </div>
        <div class="flex items-center gap-2">
            @if(Auth::user()->hasSimpelRole('pengelola_pengaduan', 'kasi_pelayanan', 'petugas_loket'))
                <details class="relative">
                    <summary class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold cursor-pointer list-none inline-flex items-center gap-1.5 shadow-sm">
                        <i class="fa-solid fa-plus"></i> Catat Tiket Multi-Kanal
                    </summary>
                    <div class="absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-3xl shadow-2xl border border-slate-200 p-5 z-30 space-y-3 text-xs">
                        <h3 class="font-extrabold text-slate-900 text-sm">Catat Pengaduan Non-Web / Loket</h3>
                        <p class="text-[11px] text-slate-500">Satukan pengaduan dari WhatsApp, QR, Kotak Saran, Telepon, Email, atau Tatap Muka ke nomor tiket resmi.</p>
                        <form method="POST" action="{{ route('simpel.admin.pengaduan.store') }}" enctype="multipart/form-data" class="space-y-2.5">
                            @csrf
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">Kanal Masuk *</label>
                                    <select name="kanal" required class="w-full rounded-xl border-slate-200 text-xs py-1.5 px-2.5 font-semibold">
                                        @foreach(\App\Models\Pengaduan::KANAL_LABELS as $kKey => $kLbl)
                                            <option value="{{ $kKey }}" {{ $kKey === 'tatap_muka' ? 'selected' : '' }}>{{ $kLbl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block font-bold text-slate-700 mb-1">Unsur SKM *</label>
                                    <select name="kategori" required class="w-full rounded-xl border-slate-200 text-xs py-1.5 px-2.5 font-semibold">
                                        @foreach(\App\Models\Pengaduan::KATEGORI_LABELS as $katK => $katL)
                                            <option value="{{ $katK }}">{{ $katL }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <label class="inline-flex items-center gap-1.5 font-semibold text-slate-700">
                                <input type="checkbox" name="anonim" value="1" class="rounded border-slate-300"> Pengadu Anonim (Kotak Saran/Tanpa Nama)
                            </label>
                            <div class="grid grid-cols-2 gap-2">
                                <input type="text" name="nama_pengadu" placeholder="Nama Pengadu" class="w-full rounded-xl border-slate-200 text-xs py-1.5 px-2.5">
                                <input type="text" name="no_hp" placeholder="No. HP / WA" class="w-full rounded-xl border-slate-200 text-xs py-1.5 px-2.5 font-mono">
                            </div>
                            <input type="text" name="nomor_registrasi" placeholder="No. Reg Terkait (SLY-... opsional)" class="w-full rounded-xl border-slate-200 text-xs py-1.5 px-2.5 font-mono">
                            <textarea name="isi" rows="3" required placeholder="Ringkasan pengaduan / saran warga..." class="w-full rounded-xl border-slate-200 text-xs p-2.5"></textarea>
                            <input type="file" name="lampiran" accept="image/*,application/pdf" class="w-full text-[11px]">
                            <button type="submit" class="w-full py-2 rounded-xl bg-indigo-950 hover:bg-indigo-900 text-white font-extrabold text-xs cursor-pointer">
                                Terbitkan Tiket Pengaduan
                            </button>
                        </form>
                    </div>
                </details>
            @endif
            <span class="px-3 py-1.5 rounded-xl bg-indigo-50 text-indigo-900 border border-indigo-200 text-xs font-bold">
                <i class="fa-solid fa-clock-rotate-left mr-1 text-indigo-600"></i> Target Respons: 3 Hari Kerja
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
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3.5">
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm">
            <span class="text-[11px] font-bold uppercase text-slate-400 block">Total Tiket</span>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $stats['total'] }}</p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-rose-200 shadow-sm">
            <span class="text-[11px] font-bold uppercase text-rose-600 block">Baru Masuk</span>
            <p class="text-2xl font-extrabold text-rose-700 mt-1">{{ $stats['baru'] }}</p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-sky-200 shadow-sm">
            <span class="text-[11px] font-bold uppercase text-sky-600 block">Diproses</span>
            <p class="text-2xl font-extrabold text-sky-700 mt-1">{{ $stats['diproses'] }}</p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-emerald-200 shadow-sm">
            <span class="text-[11px] font-bold uppercase text-emerald-600 block">Selesai / Dijawab</span>
            <p class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $stats['selesai'] }}</p>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm col-span-2 sm:col-span-1">
            <span class="text-[11px] font-bold uppercase text-slate-500 block">Ditutup</span>
            <p class="text-2xl font-extrabold text-slate-700 mt-1">{{ $stats['ditutup'] }}</p>
        </div>
    </div>

    <!-- Filter & Search -->
    <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5">
            @php
                $statusTabs = [
                    'semua' => 'Semua Status',
                    'baru' => 'Baru',
                    'diproses' => 'Diproses',
                    'selesai' => 'Selesai',
                    'ditutup' => 'Ditutup',
                ];
                $currStatus = request('status', 'semua');
            @endphp
            @foreach($statusTabs as $k => $lbl)
                <a href="{{ route('simpel.admin.pengaduan.index', array_merge(request()->except('page'), ['status' => $k])) }}"
                   class="px-3 py-1.5 rounded-xl text-xs font-bold border transition {{ $currStatus === $k ? 'bg-indigo-950 text-white border-indigo-950' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                    {{ $lbl }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('simpel.admin.pengaduan.index') }}" class="flex flex-wrap sm:flex-nowrap items-center gap-2 w-full lg:w-auto">
            @if(request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <select name="kategori" onchange="this.form.submit()"
                    class="py-2 pl-3 pr-8 text-xs rounded-xl border-slate-200 focus:border-indigo-600 focus:ring-indigo-600 bg-slate-50 font-semibold text-slate-700">
                <option value="semua">Semua Kategori</option>
                @foreach(\App\Models\Pengaduan::KATEGORI_LABELS as $katKey => $katLabel)
                    <option value="{{ $katKey }}" {{ request('kategori') === $katKey ? 'selected' : '' }}>
                        {{ $katLabel }}
                    </option>
                @endforeach
            </select>
            <select name="kanal" onchange="this.form.submit()"
                    class="py-2 pl-3 pr-8 text-xs rounded-xl border-slate-200 focus:border-indigo-600 focus:ring-indigo-600 bg-slate-50 font-semibold text-slate-700">
                <option value="semua">Semua Kanal</option>
                @foreach(\App\Models\Pengaduan::KANAL_LABELS as $kanalKey => $kanalLabel)
                    <option value="{{ $kanalKey }}" {{ request('kanal') === $kanalKey ? 'selected' : '' }}>
                        {{ $kanalLabel }}
                    </option>
                @endforeach
            </select>
            <div class="relative flex-1 sm:w-56">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari No. Tiket / Pengadu / Isi..."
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
                        <th class="py-3.5 px-4">No. Tiket &amp; Tanggal</th>
                        <th class="py-3.5 px-4">Pengadu &amp; Kanal</th>
                        <th class="py-3.5 px-4">Kategori &amp; Uraian Pengaduan</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4">Batas Tanggapan</th>
                        <th class="py-3.5 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($pengaduanList as $p)
                        @php
                            $badgeClass = match($p->status) {
                                'baru' => 'bg-rose-100 text-rose-800',
                                'diproses' => 'bg-sky-100 text-sky-800',
                                'selesai' => 'bg-emerald-100 text-emerald-800',
                                'ditutup' => 'bg-slate-100 text-slate-700',
                                default => 'bg-slate-100 text-slate-700',
                            };
                            $isOverdue = $p->status === 'baru' && $p->target_tanggapan_at && now()->greaterThan($p->target_tanggapan_at);
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3.5 px-4">
                                <span class="font-mono font-extrabold text-slate-900 block">{{ $p->nomor_pengaduan }}</span>
                                <span class="text-[11px] text-slate-400">{{ $p->created_at->format('d/m/Y H:i') }} WIB</span>
                                @if($p->permohonan)
                                    <span class="block text-[10px] text-indigo-700 font-bold mt-0.5">
                                        Ref: {{ $p->permohonan->nomor_registrasi }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-1.5">
                                    <strong class="text-slate-800">{{ $p->anonim ? 'Anonim (Warga)' : ($p->nama_pengadu ?: 'Tidak disebutkan') }}</strong>
                                </div>
                                <div class="text-[11px] text-slate-400 mt-0.5 flex items-center gap-1">
                                    <span class="px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 font-bold text-[9px] uppercase">{{ $p->kanal_label }}</span>
                                    @if(!$p->anonim && $p->no_hp)
                                        <span>• {{ $p->no_hp }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3.5 px-4 max-w-xs">
                                <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-bold block w-fit mb-1">
                                    {{ $p->kategori_label }}
                                </span>
                                <p class="text-slate-700 line-clamp-2">{{ $p->isi }}</p>
                                @if($p->lampiran_path)
                                    <span class="inline-flex items-center gap-1 text-[10px] text-indigo-600 font-semibold mt-1">
                                        <i class="fa-solid fa-paperclip"></i> Ada lampiran berkas
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold {{ $badgeClass }}">
                                    {{ $p->status_label }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($p->target_tanggapan_at)
                                    <span class="font-bold text-[11px] block {{ $isOverdue ? 'text-rose-600 font-extrabold' : 'text-slate-700' }}">
                                        {{ $p->target_tanggapan_at->format('d/m/Y') }}
                                    </span>
                                    @if($isOverdue)
                                        <span class="text-[10px] text-rose-500 font-bold block">Melewati Target!</span>
                                    @elseif($p->status === 'selesai' && $p->ditanggapi_at)
                                        <span class="text-[10px] text-emerald-600 block">Dijawab: {{ $p->ditanggapi_at->format('d/m H:i') }}</span>
                                    @endif
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <a href="{{ route('simpel.admin.pengaduan.show', $p) }}"
                                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-indigo-950 hover:bg-indigo-800 text-white text-xs font-bold transition">
                                    <i class="fa-solid fa-reply"></i> Tanggapi
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400">
                                <i class="fa-solid fa-bullhorn text-4xl mb-2 block text-slate-300"></i>
                                Belum ada pengaduan atau masukan warga pada filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($pengaduanList->hasPages())
            <div class="px-4 py-3 border-t border-slate-100">
                {{ $pengaduanList->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
