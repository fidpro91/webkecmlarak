@extends('layouts.simpel-admin')

@section('title', 'Detail Pengaduan: ' . $pengaduan->nomor_pengaduan)

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('simpel.admin.pengaduan.index') }}"
               class="w-10 h-10 rounded-xl bg-white border border-slate-200 text-slate-600 hover:text-slate-900 flex items-center justify-center transition shadow-sm">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 tracking-tight font-mono">{{ $pengaduan->nomor_pengaduan }}</h1>
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold {{ $pengaduan->status === 'selesai' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                        {{ $pengaduan->status_label }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Diterima pada {{ $pengaduan->created_at->translatedFormat('d F Y, H:i') }} WIB via kanal {{ $pengaduan->kanal_label }}</p>
            </div>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2">
            <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Kolom Kiri: Uraian Pengaduan & Identitas -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm space-y-5">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Kategori Unsur SPP</span>
                        <span class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-900 border border-amber-200 font-extrabold text-xs inline-block mt-1">
                            {{ $pengaduan->kategori_label }}
                        </span>
                    </div>
                    @if($pengaduan->target_tanggapan_at)
                        <div class="text-right">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Batas Waktu Target</span>
                            <span class="text-xs font-bold text-slate-800 font-mono block mt-1">
                                {{ $pengaduan->target_tanggapan_at->translatedFormat('d F Y') }}
                            </span>
                        </div>
                    @endif
                </div>

                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Uraian Isi Pengaduan / Masukan</h3>
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 text-xs sm:text-sm text-slate-800 leading-relaxed whitespace-pre-line font-medium">
                        {{ $pengaduan->isi }}
                    </div>
                </div>

                @if($pengaduan->lampiran_path)
                    <div class="pt-2 border-t border-slate-100">
                        <h4 class="text-xs font-bold text-slate-700 mb-2">Lampiran Berkas Pendukung:</h4>
                        <a href="{{ route('simpel.admin.pengaduan.lampiran', $pengaduan) }}" target="_blank"
                           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs transition">
                            <i class="fa-solid fa-file-arrow-down text-indigo-600"></i>
                            <span>Unduh / Buka Lampiran Berkas</span>
                        </a>
                    </div>
                @endif
            </div>

            <!-- Formulir Tanggapan Resmi Petugas -->
            <div class="bg-white rounded-3xl p-6 border border-indigo-100 shadow-sm space-y-4 ring-1 ring-indigo-50">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-800 flex items-center justify-center font-bold text-sm">
                        <i class="fa-solid fa-reply"></i>
                    </div>
                    <h3 class="font-extrabold text-slate-900 text-base">Tanggapan Resmi Petugas Pelayanan</h3>
                </div>

                @if(Auth::user()->canManagePengaduanAndSkm())
                    <form method="POST" action="{{ route('simpel.admin.pengaduan.tanggapan', $pengaduan) }}" class="space-y-4 text-xs">
                        @csrf
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Status Pengaduan</label>
                            <select name="status" required class="w-full sm:w-64 rounded-xl border-slate-200 text-xs py-2.5 px-3 font-bold">
                                <option value="diproses" {{ $pengaduan->status === 'diproses' ? 'selected' : '' }}>Sedang Diproses (Investigasi/Koordinasi)</option>
                                <option value="selesai" {{ $pengaduan->status === 'selesai' ? 'selected' : '' }}>Selesai (Tanggapan Diberikan)</option>
                                <option value="ditutup" {{ $pengaduan->status === 'ditutup' ? 'selected' : '' }}>Ditutup (Tidak Dapat Ditindaklanjuti)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Isi Tanggapan Resmi</label>
                            <textarea name="tanggapan" rows="5" required
                                      placeholder="Tuliskan tanggapan resmi, klarifikasi prosedur SPP, atau solusi tindak lanjut bagi warga..."
                                      class="w-full rounded-2xl border-slate-200 text-xs sm:text-sm p-4 focus:border-indigo-600 focus:ring-indigo-600 leading-relaxed">{{ old('tanggapan', $pengaduan->tanggapan) }}</textarea>
                        </div>

                        <div class="flex items-center justify-between pt-2">
                            @if($pengaduan->ditanggapi_at)
                                <p class="text-[11px] text-slate-400">
                                    Terakhir ditanggapi oleh <strong>{{ $pengaduan->petugas?->name ?? 'Petugas' }}</strong> pada {{ $pengaduan->ditanggapi_at->translatedFormat('d F Y H:i') }} WIB.
                                </p>
                            @else
                                <span></span>
                            @endif

                            <button type="submit"
                                    class="px-5 py-2.5 rounded-xl bg-indigo-950 hover:bg-indigo-900 text-white font-extrabold text-xs shadow-sm transition cursor-pointer">
                                Simpan &amp; Kirim Tanggapan
                            </button>
                        </div>
                    </form>
                @else
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 text-xs text-slate-700">
                        {{ $pengaduan->tanggapan ?: 'Belum ada tanggapan resmi (Wewenang pengisian tanggapan pada Tim Pengelola Pengaduan / Kasi Pelayanan).' }}
                    </div>
                @endif
            </div>
        </div>

        <!-- Kolom Kanan: Identitas & Permohonan Terkait -->
        <div class="space-y-6">
            <!-- Kartu Identitas Pengadu -->
            <div class="bg-white rounded-3xl p-5 border border-slate-200 shadow-sm space-y-3.5">
                <h4 class="font-extrabold text-slate-900 text-xs uppercase tracking-wider text-slate-400">Identitas Pengadu</h4>
                @if($pengaduan->anonim)
                    <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 text-xs font-bold space-y-1">
                        <p class="flex items-center gap-1.5"><i class="fa-solid fa-user-secret"></i> Pengadu Memilih Anonim</p>
                        <p class="text-[11px] font-normal text-amber-800">Identitas nama dan nomor kontak dirahasiakan sesuai prinsip perlindungan data pengadu SPP.</p>
                    </div>
                @else
                    <div class="space-y-2 text-xs">
                        <div>
                            <span class="text-slate-400 block text-[10px] uppercase font-bold">Nama Lengkap</span>
                            <strong class="text-slate-800">{{ $pengaduan->nama_pengadu ?: '-' }}</strong>
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px] uppercase font-bold">Nomor HP / WhatsApp</span>
                            @if($pengaduan->no_hp)
                                <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $pengaduan->no_hp) }}" target="_blank"
                                   class="font-mono text-emerald-700 font-bold hover:underline inline-flex items-center gap-1">
                                    <i class="fa-brands fa-whatsapp"></i> {{ $pengaduan->no_hp }}
                                </a>
                            @else
                                <span class="text-slate-500">-</span>
                            @endif
                        </div>
                        <div>
                            <span class="text-slate-400 block text-[10px] uppercase font-bold">Email</span>
                            <span class="text-slate-700">{{ $pengaduan->email ?: '-' }}</span>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Kartu Berkas Terkait -->
            @if($pengaduan->permohonan)
                <div class="bg-white rounded-3xl p-5 border border-slate-200 shadow-sm space-y-3">
                    <h4 class="font-extrabold text-slate-900 text-xs uppercase tracking-wider text-slate-400">Berkas Permohonan Terkait</h4>
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 text-xs space-y-1">
                        <span class="font-mono font-extrabold text-slate-900 block">{{ $pengaduan->permohonan->nomor_registrasi }}</span>
                        <p class="text-slate-600 font-semibold">{{ $pengaduan->permohonan->jenisLayanan->nama }}</p>
                        <p class="text-[11px] text-slate-500">Status: <span class="font-bold text-slate-800">{{ $pengaduan->permohonan->status_label }}</span></p>
                        <div class="pt-2">
                            <a href="{{ route('simpel.admin.permohonan.show', $pengaduan->permohonan) }}"
                               class="text-indigo-600 font-bold hover:underline inline-flex items-center gap-1">
                                Buka Detail Berkas <i class="fa-solid fa-chevron-right text-[10px]"></i>
                            </a>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Buka Tindak Lanjut Terkait -->
            <div class="bg-slate-50 rounded-3xl p-5 border border-slate-200 space-y-2.5 text-xs">
                <h4 class="font-extrabold text-slate-900">Perlu Tindak Lanjut Jangka Panjang?</h4>
                <p class="text-slate-500 text-[11px]">Bila temuan pengaduan ini memerlukan perbaikan sarana atau SOP, daftarkan pada Register Tindak Lanjut.</p>
                <a href="{{ route('simpel.admin.tindak-lanjut.index') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-slate-800 font-bold hover:bg-slate-100 transition shadow-sm">
                    <i class="fa-solid fa-list-check text-indigo-600"></i> Buka Register Tindak Lanjut
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
