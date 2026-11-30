@extends('layouts.simpel-admin')

@section('title', 'Pendaftaran Langsung di Loket PATEN')

@section('content')
<div x-data="{ selectedLayanan: {{ (int) old('jenis_layanan_id', $layananList->first()?->id ?? 1) }} }" class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('simpel.admin.dashboard') }}"
               class="w-10 h-10 rounded-xl bg-white border border-slate-200 text-slate-600 hover:text-slate-900 flex items-center justify-center transition shadow-sm">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Input Pendaftaran Berkas (Loket PATEN)</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">Khusus warga yang hadir tatap muka di loket tanpa mendaftar online mandiri.</p>
            </div>
        </div>
        <span class="px-3 py-1.5 rounded-full bg-emerald-100 text-emerald-800 text-xs font-extrabold uppercase">
            <i class="fa-solid fa-desktop mr-1"></i> Kanal: Loket Fisik
        </span>
    </div>

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
            <strong class="font-extrabold block">Harap periksa isian formulir loket:</strong>
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('simpel.admin.loket.store') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf

        <!-- Pilih Layanan -->
        <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm space-y-4">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-800 flex items-center justify-center font-bold text-sm">
                    1
                </div>
                <h3 class="font-extrabold text-slate-900 text-base">Pilih Jenis Pelayanan</h3>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($layananList as $lay)
                    <label class="relative rounded-2xl border-2 border-slate-200 p-3.5 flex items-start gap-3 cursor-pointer hover:border-indigo-400 has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50/40 transition">
                        <input type="radio" name="jenis_layanan_id" value="{{ $lay->id }}" x-model.number="selectedLayanan" {{ old('jenis_layanan_id', 1) == $lay->id ? 'checked' : '' }} class="mt-1 text-indigo-600 focus:ring-indigo-600">
                        <div>
                            <span class="px-2 py-0.5 rounded bg-indigo-950 text-amber-300 font-mono text-[10px] font-extrabold">{{ $lay->kode }}</span>
                            <strong class="text-xs text-slate-900 block mt-1">{{ $lay->nama }}</strong>
                            <p class="text-[11px] text-slate-500 mt-0.5">{{ $lay->standar_waktu_teks }} • {{ $lay->biaya_label }}</p>
                        </div>
                    </label>
                @endforeach
            </div>
        </div>

        <!-- Data Pemohon -->
        <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm space-y-4">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-800 flex items-center justify-center font-bold text-sm">
                    2
                </div>
                <h3 class="font-extrabold text-slate-900 text-base">Identitas Pemohon / Pembawa Berkas</h3>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">NIK Pemohon (16 Digit) <span class="text-rose-500">*</span></label>
                    <input type="text" maxlength="16" name="nik" value="{{ old('nik') }}" required placeholder="3502..."
                           class="w-full rounded-xl border-slate-200 py-2.5 px-3 font-mono text-sm focus:border-indigo-600 focus:ring-indigo-600">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nama Lengkap Pemohon <span class="text-rose-500">*</span></label>
                    <input type="text" name="nama" value="{{ old('nama') }}" required placeholder="Nama sesuai KTP"
                           class="w-full rounded-xl border-slate-200 py-2.5 px-3 text-sm focus:border-indigo-600 focus:ring-indigo-600">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Nomor Kontak WhatsApp / HP <span class="text-rose-500">*</span></label>
                    <input type="text" name="no_hp" value="{{ old('no_hp') }}" required placeholder="08..."
                           class="w-full rounded-xl border-slate-200 py-2.5 px-3 font-mono text-sm focus:border-indigo-600 focus:ring-indigo-600">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Email Pemohon (Opsional)</label>
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="email@contoh.com"
                           class="w-full rounded-xl border-slate-200 py-2.5 px-3 text-sm">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Asal Desa / Kelurahan <span class="text-rose-500">*</span></label>
                    <select name="desa_pilihan" required class="w-full rounded-xl border-slate-200 py-2.5 px-3 font-semibold text-xs">
                        <option value="">-- Pilih Desa di Kec. Mlarak --</option>
                        @foreach($villages as $vil)
                            <option value="{{ $vil->id }}" {{ old('desa_pilihan') == $vil->id ? 'selected' : '' }}>Desa {{ $vil->nama }}</option>
                        @endforeach
                        <option value="luar_mlarak" {{ old('desa_pilihan') === 'luar_mlarak' ? 'selected' : '' }}>Luar Kecamatan Mlarak</option>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Hubungan Pemohon dengan Dokumen <span class="text-rose-500">*</span></label>
                    <select name="hubungan_pemohon" required class="w-full rounded-xl border-slate-200 py-2.5 px-3 font-semibold text-xs">
                        <option value="diri_sendiri">Diri Sendiri (Yang Bersangkutan)</option>
                        <option value="keluarga">Anggota Keluarga Satu KK</option>
                        <option value="kuasa">Penerima Kuasa Sah</option>
                        <option value="perangkat_desa">Perangkat Desa Pembawa Berkas</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1">Alamat Domisili Lengkap <span class="text-rose-500">*</span></label>
                    <input type="text" name="alamat" value="{{ old('alamat') }}" required placeholder="Dukuh / Jalan, RT, RW, Desa"
                           class="w-full rounded-xl border-slate-200 py-2.5 px-3 text-sm">
                </div>
            </div>
        </div>

        <!-- Surat Pengantar & Catatan Loket -->
        <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm space-y-4">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-800 flex items-center justify-center font-bold text-sm">
                    3
                </div>
                <h3 class="font-extrabold text-slate-900 text-base">Surat Pengantar &amp; Catatan Petugas</h3>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Desa Penerbit Pengantar</label>
                    <select name="desa_pengantar_id" class="w-full rounded-xl border-slate-200 py-2 px-3">
                        <option value="">-- Pilih Desa Pengantar --</option>
                        @foreach($villages as $vil)
                            <option value="{{ $vil->id }}" {{ old('desa_pengantar_id') == $vil->id ? 'selected' : '' }}>Desa {{ $vil->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">No. Surat Pengantar</label>
                    <input type="text" name="no_surat_pengantar_desa" value="{{ old('no_surat_pengantar_desa') }}" placeholder="470/..."
                           class="w-full rounded-xl border-slate-200 py-2 px-3">
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1">Tanggal Surat Pengantar</label>
                    <input type="date" name="tanggal_surat_pengantar" value="{{ old('tanggal_surat_pengantar', date('Y-m-d')) }}"
                           class="w-full rounded-xl border-slate-200 py-2 px-3">
                </div>

                <div class="sm:col-span-3">
                    <label class="block font-bold text-slate-700 mb-1">Catatan Khusus Petugas Loket</label>
                    <input type="text" name="catatan_loket" value="{{ old('catatan_loket') }}" placeholder="Mis. Berkas fisik lengkap, warga menunggu di ruang loket"
                           class="w-full rounded-xl border-slate-200 py-2.5 px-3">
                </div>
            </div>

            <!-- Unggah Scan Berkas Persyaratan di Loket (Opsional) -->
            <div class="pt-4 border-t border-slate-100 space-y-3">
                <h4 class="font-extrabold text-slate-800 text-xs flex items-center gap-2">
                    <i class="fa-solid fa-file-arrow-up text-indigo-600"></i> Lampirkan Scan/Foto Berkas Persyaratan di Loket (Opsional, PDF/JPG/PNG maks 2 MB)
                </h4>
                @foreach($layananList as $lay)
                    <div x-show="selectedLayanan === {{ $lay->id }}" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                        @foreach($lay->persyaratan as $sy)
                            <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200 space-y-1">
                                <span class="font-mono text-[10px] font-bold text-indigo-800">{{ $sy->kode }}</span>
                                <span class="font-semibold text-slate-800 block text-[11px]">{{ $sy->nama }}</span>
                                <input type="file" name="dokumen[{{ $sy->kode }}]" :disabled="selectedLayanan !== {{ $lay->id }}" accept=".pdf,.jpg,.jpeg,.png" class="w-full text-[10px] text-slate-500">
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                <p class="text-xs text-slate-500">
                    Petugas Loket: <strong class="text-slate-800">{{ Auth::user()->name }}</strong>
                </p>

                <button type="submit"
                        class="px-6 py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs sm:text-sm shadow-md transition active:scale-95 cursor-pointer flex items-center gap-2">
                    <i class="fa-solid fa-check"></i> Daftarkan Berkas Langsung
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
