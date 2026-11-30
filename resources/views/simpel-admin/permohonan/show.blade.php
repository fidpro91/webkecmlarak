@extends('layouts.simpel-admin')

@section('title', 'Verifikasi ' . $permohonan->nomor_registrasi)

@section('content')
@php
    $layanan = $permohonan->jenisLayanan;
    $kode = $layanan->kode;
    $d = $permohonan->detailKelahiran;
    $p = $permohonan->pemohon;
@endphp

<div x-data="verifikasiDetail"
     @keydown.escape.window="closeDocPreview()"
     class="space-y-6">

    <!-- Top Breadcrumb & Action Bar -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="space-y-1">
            <a href="{{ route('simpel.admin.dashboard') }}" class="text-xs font-bold text-indigo-700 hover:underline inline-flex items-center gap-1">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Antrean
            </a>
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="px-2.5 py-0.5 rounded-lg bg-indigo-950 text-amber-300 text-xs font-extrabold">{{ $kode }}</span>
                <h1 class="text-2xl font-extrabold text-slate-900 font-mono">{{ $permohonan->nomor_registrasi }}</h1>
                <span class="px-3 py-1 rounded-full bg-indigo-100 text-indigo-800 text-xs font-extrabold">
                    {{ $permohonan->status_label }}
                </span>
                @if($d?->melewati_batas_usia)
                    <span class="px-3 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-extrabold border border-amber-300">
                        <i class="fa-solid fa-triangle-exclamation mr-1"></i> Usia Bayi &gt; 12 Bulan (Perlu Keputusan Petugas)
                    </span>
                @endif
            </div>
            <p class="text-xs text-slate-500">
                Layanan: <strong class="text-slate-700">{{ $layanan->nama }}</strong> &bull;
                Kode Lacak: <strong class="font-mono text-slate-700">{{ $permohonan->kode_lacak }}</strong> &bull;
                Diajukan: {{ $permohonan->diajukan_at?->format('d/m/Y H:i') }}
                @if($permohonan->target_selesai_at)
                    &bull; Target SPP: <strong class="text-emerald-700">{{ $permohonan->target_selesai_at->format('d/m/Y H:i') }}</strong>
                @endif
            </p>
        </div>

        @if($kode === 'KLH')
            <a href="{{ route('simpel.admin.permohonan.f201', $permohonan) }}" target="_blank"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-sm transition self-start">
                <i class="fa-solid fa-print"></i> Cetak Formulir F2-01
            </a>
        @elseif($kode === 'PND')
            <a href="{{ route('simpel.admin.permohonan.f103', $permohonan) }}" target="_blank"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold shadow-sm transition self-start">
                <i class="fa-solid fa-print"></i> Cetak Formulir F.1.03
            </a>
        @endif
    </div>

    <!-- Panel Aksi Verifikasi & Alur Status Berbasis Peran (SweetAlert2) -->
    <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-extrabold text-slate-900 text-sm flex items-center gap-2">
                <i class="fa-solid fa-sliders text-indigo-600"></i> Tindakan Status Permohonan
            </h2>
            <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[11px] font-bold">
                Wewenang Aktif: {{ Auth::user()->role_label }}
            </span>
        </div>

        <div class="flex flex-wrap gap-2">
            @if(Auth::user()->canVerifyLoketDocuments())
                <button type="button"
                        @click="changeStatus('diperiksa', 'Mulai Periksa Berkas?', 'Status permohonan akan diubah menjadi Diperiksa Petugas.')"
                        class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold transition cursor-pointer">
                    <i class="fa-solid fa-eye mr-1"></i> Tandai Diperiksa
                </button>

                <button type="button"
                        @click="changeStatus('perlu_perbaikan', 'Tandai Data Tidak Lengkap?', 'Masukkan alasan ketidaklengkapan untuk digabungkan dengan Master Template dan dikirimkan ke WhatsApp pemohon.', 'perbaikan')"
                        class="px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-extrabold transition cursor-pointer">
                    <i class="fa-solid fa-rotate-left mr-1"></i> Data Tidak Lengkap
                </button>

                <button type="button"
                        @click="changeStatus('lengkap', 'Nyatakan Berkas Lengkap?', 'Pastikan seluruh berkas wajib telah diverifikasi Sesuai dan dokumen asli telah diperiksa. Hitungan waktu SPP ({{ $layanan->standar_waktu_teks }}) dimulai sekarang.')"
                        class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold transition cursor-pointer">
                    <i class="fa-solid fa-check-double mr-1"></i> Lengkap &amp; Mulai SLA
                </button>
            @endif

            @if($layanan->perlu_paraf_kasi && Auth::user()->canParafKasi())
                <button type="button"
                        @click="changeStatus('diparaf', 'Paraf Kepala Seksi?', 'Tandai berkas sudah diparaf oleh Kepala Seksi Pelayanan Masyarakat.')"
                        class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold transition cursor-pointer">
                    <i class="fa-solid fa-signature mr-1"></i> Paraf Kasi Pelayanan
                </button>
            @endif

            @if(Auth::user()->canVerifyLoketDocuments())
                @if($layanan->perlu_ttd_camat)
                    <button type="button"
                            @click="changeStatus('diproses', 'Teruskan ke Meja TTD Camat/Sekcam?', 'Berkas diteruskan untuk penandatanganan Camat / Sekretaris Kecamatan.')"
                            class="px-3.5 py-2 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-xs font-bold transition cursor-pointer">
                        <i class="fa-solid fa-paper-plane mr-1"></i> Teruskan TTD Camat
                    </button>
                @endif

                <button type="button"
                        @click="changeStatus('selesai', 'Selesaikan Permohonan?', 'Dokumen siap diambil oleh pemohon.', 'selesai')"
                        class="px-3.5 py-2 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-extrabold transition cursor-pointer">
                    <i class="fa-solid fa-circle-check mr-1"></i> Selesai (Siap Diambil)
                </button>

                <button type="button"
                        @click="changeStatus('diambil', 'Konfirmasi Pengambilan?', 'Tandai dokumen sudah diserahkan dan diterima oleh pemohon.')"
                        class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition cursor-pointer">
                    <i class="fa-solid fa-handshake mr-1"></i> Sudah Diambil
                </button>
            @endif

            @if(Auth::user()->canSignCamat() && $layanan->perlu_ttd_camat)
                <button type="button"
                        @click="changeStatus('selesai', 'Tandatangani & Selesaikan Dokumen?', 'Dokumen resmi ditandatangani oleh {{ Auth::user()->role_label }} dan siap diserahkan ke pemohon.', 'selesai')"
                        class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold shadow-sm transition cursor-pointer">
                    <i class="fa-solid fa-file-signature mr-1"></i> Tandatangani Dokumen (TTD {{ Auth::user()->simpelRoleCode() === 'sekcam' ? 'Sekcam' : 'Camat' }})
                </button>
            @endif

            <button type="button"
                    @click="changeStatus('ditolak', 'Tolak Permohonan?', 'Permohonan yang ditolak tidak dilanjutkan.', 'ditolak')"
                    class="px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition cursor-pointer ml-auto">
                <i class="fa-solid fa-ban mr-1"></i> Tolak
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left 7 cols: Verifikasi Berkas & Detail Kelahiran -->
        <div class="lg:col-span-7 space-y-6">
            <!-- Verifikasi Berkas -->
            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
                <h2 class="font-extrabold text-slate-900 text-base flex items-center gap-2">
                    <i class="fa-solid fa-folder-open text-indigo-600"></i> Verifikasi Berkas Persyaratan
                </h2>

                <div class="space-y-3">
                    @foreach($permohonan->jenisLayanan->persyaratan as $syarat)
                        @php
                            $versions = $dokumenBySyarat->get($syarat->id, collect());
                            $latestDoc = $versions->first();
                        @endphp
                        <div class="rounded-2xl border border-slate-200 p-4 space-y-3 bg-slate-50/70">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded bg-white border border-slate-200 font-mono text-[10px] font-extrabold text-slate-700">
                                            {{ $syarat->kode }}
                                        </span>
                                        @if($syarat->perlu_asli_di_loket)
                                            <span class="px-2 py-0.5 rounded-full bg-sky-100 text-sky-800 text-[10px] font-bold">Cek Asli di Loket</span>
                                        @endif
                                    </div>
                                    <h3 class="text-xs sm:text-sm font-bold text-slate-900 mt-1">{{ $syarat->nama }}</h3>
                                </div>

                                @if($latestDoc)
                                    @php
                                        $docBadge = match($latestDoc->status_verifikasi) {
                                            'sesuai' => 'bg-emerald-100 text-emerald-800',
                                            'tidak_sesuai' => 'bg-rose-100 text-rose-800',
                                            default => 'bg-amber-100 text-amber-800',
                                        };
                                    @endphp
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold {{ $docBadge }}">
                                        v{{ $latestDoc->versi }} • {{ strtoupper(str_replace('_', ' ', $latestDoc->status_verifikasi)) }}
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-slate-200 text-slate-600 text-[10px] font-bold">
                                        Tidak Diunggah
                                    </span>
                                @endif
                            </div>

                            @if($latestDoc)
                                <div class="bg-white rounded-xl p-3 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="min-w-0 text-xs">
                                        <p class="font-semibold text-slate-800 truncate">{{ $latestDoc->nama_file_asli }}</p>
                                        <p class="text-[11px] text-slate-400">{{ $latestDoc->ukuran_kb }} KB • {{ $latestDoc->mime_type }}</p>
                                        @if($latestDoc->catatan_verifikasi)
                                            <p class="text-[11px] text-rose-700 font-semibold mt-1">Catatan: {{ $latestDoc->catatan_verifikasi }}</p>
                                        @endif
                                    </div>

                                    <div class="flex flex-wrap items-center gap-1.5 flex-shrink-0">
                                        <button type="button"
                                                @click="openDocPreview('{{ route('simpel.admin.dokumen.preview', $latestDoc) }}', '{{ $syarat->kode }} - {{ addslashes($syarat->nama) }}', {{ $latestDoc->isPdf() ? 'true' : 'false' }})"
                                                class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition cursor-pointer">
                                            <i class="fa-solid fa-eye mr-1"></i> Pratinjau
                                        </button>

                                        @if(Auth::user()->canVerifyLoketDocuments())
                                            <button type="button"
                                                    @click="verifyDoc('{{ route('simpel.admin.dokumen.verify', $latestDoc) }}', 'sesuai', '{{ $syarat->kode }} - {{ addslashes($syarat->nama) }}')"
                                                    class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition cursor-pointer">
                                                <i class="fa-solid fa-check mr-1"></i> Sesuai
                                            </button>

                                            <button type="button"
                                                    @click="verifyDoc('{{ route('simpel.admin.dokumen.verify', $latestDoc) }}', 'tidak_sesuai', '{{ $syarat->kode }} - {{ addslashes($syarat->nama) }}')"
                                                    class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition cursor-pointer">
                                                <i class="fa-solid fa-xmark mr-1"></i> Tidak Sesuai
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Detail Kelahiran -->
            @if($d)
            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
                <h2 class="font-extrabold text-slate-900 text-base flex items-center gap-2">
                    <i class="fa-solid fa-baby text-emerald-600"></i> Data Pencatatan Kelahiran (KLH)
                </h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Nama Bayi</span>
                        <strong class="text-slate-900 text-sm">{{ $d->nama_bayi }}</strong>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Jenis Kelamin / Anak Ke-</span>
                        <strong class="text-slate-900">{{ $d->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }} &bull; Anak ke-{{ $d->anak_ke }}</strong>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Tempat &amp; Tanggal Lahir</span>
                        <strong class="text-slate-900">{{ $d->tempat_lahir }}, {{ $d->tanggal_lahir?->format('d-m-Y') }} {{ $d->jam_lahir ? '(' . $d->jam_lahir . ')' : '' }}</strong>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Tempat &amp; Penolong</span>
                        <strong class="text-slate-900">{{ ucwords(str_replace('_', ' ', $d->tempat_dilahirkan)) }} &bull; {{ ucfirst($d->penolong_kelahiran) }}</strong>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Nomor KK Orang Tua</span>
                        <strong class="font-mono text-slate-900">{{ $d->no_kk }}</strong>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Status Perkawinan Orang Tua</span>
                        <strong class="text-slate-900">{{ $d->status_perkawinan_ortu === 'tercatat' ? 'Tercatat' : 'Belum Tercatat' }} {{ $d->no_akta_perkawinan ? '(' . $d->no_akta_perkawinan . ')' : '' }}</strong>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Ibu Kandung</span>
                        <strong class="text-slate-900">{{ $d->nama_ibu }}</strong>
                        <span class="font-mono text-slate-500 block">NIK: {{ $d->nik_ibu }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Ayah</span>
                        <strong class="text-slate-900">{{ $d->nama_ayah ?? '-' }}</strong>
                        @if($d->nik_ayah)
                            <span class="font-mono text-slate-500 block">NIK: {{ $d->nik_ayah }}</span>
                        @endif
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Saksi 1</span>
                        <strong class="text-slate-900">{{ $d->saksi1_nama }}</strong>
                        <span class="font-mono text-slate-500 block">NIK: {{ $d->saksi1_nik }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Saksi 2</span>
                        <strong class="text-slate-900">{{ $d->saksi2_nama }}</strong>
                        <span class="font-mono text-slate-500 block">NIK: {{ $d->saksi2_nik }}</span>
                    </div>
                </div>
            </div>
            @endif

            <!-- Detail Kartu Keluarga (KK) -->
            @if($permohonan->detailKk)
            @php $dkk = $permohonan->detailKk; @endphp
            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
                <h2 class="font-extrabold text-slate-900 text-base flex items-center gap-2">
                    <i class="fa-solid fa-people-roof text-sky-600"></i> Data Pencetakan Kartu Keluarga (KK)
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Nomor KK</span>
                        <strong class="font-mono text-slate-900">{{ $dkk->no_kk }}</strong>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Nama Kepala Keluarga</span>
                        <strong class="text-slate-900">{{ $dkk->nama_kepala_keluarga }}</strong>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Jenis Perubahan</span>
                        <strong class="text-slate-900">{{ ucwords(str_replace('_', ' ', $dkk->jenis_perubahan)) }}</strong>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Alasan Perubahan</span>
                        <strong class="text-slate-900">{{ $dkk->alasan_perubahan ?? '-' }}</strong>
                    </div>
                </div>
                @if($permohonan->anggotaKkPerubahan->isNotEmpty())
                <div class="overflow-x-auto border border-slate-200 rounded-2xl">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-[11px] text-slate-600 uppercase">
                            <tr>
                                <th class="py-2 px-3">NIK</th>
                                <th class="py-2 px-3">Nama</th>
                                <th class="py-2 px-3">Elemen</th>
                                <th class="py-2 px-3">Lama &rarr; Baru</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($permohonan->anggotaKkPerubahan as $ag)
                            <tr>
                                <td class="py-2 px-3 font-mono">{{ $ag->nik }}</td>
                                <td class="py-2 px-3 font-bold">{{ $ag->nama }} <span class="text-[10px] font-normal text-slate-500 block">{{ ucwords(str_replace('_', ' ', $ag->hubungan_keluarga)) }}</span></td>
                                <td class="py-2 px-3">{{ ucwords(str_replace('_', ' ', $ag->elemen_berubah)) }}</td>
                                <td class="py-2 px-3">{{ $ag->nilai_lama ?? '-' }} &rarr; <strong>{{ $ag->nilai_baru ?? '-' }}</strong></td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>
            @endif

            <!-- Detail Pindah (PND) -->
            @if($permohonan->detailPindah)
            @php $dpnd = $permohonan->detailPindah; @endphp
            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
                <h2 class="font-extrabold text-slate-900 text-base flex items-center gap-2">
                    <i class="fa-solid fa-route text-teal-600"></i> Data Pindah Antar Kecamatan (PND)
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Nomor KK &amp; Kepala Keluarga</span>
                        <strong class="font-mono text-slate-900 block">{{ $dpnd->no_kk }}</strong>
                        <span class="text-slate-700">{{ $dpnd->nama_kepala_keluarga }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Asal (Kec. Mlarak)</span>
                        <strong class="text-slate-900">Desa {{ $dpnd->desaAsal->nama ?? '-' }}</strong>
                        <span class="text-slate-600 block">{{ $dpnd->alamat_asal }} RT {{ $dpnd->rt_asal ?? '-' }}/RW {{ $dpnd->rw_asal ?? '-' }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Tujuan</span>
                        <strong class="text-slate-900">{{ $dpnd->desa_tujuan }}, Kec. {{ $dpnd->kecamatan_tujuan }}</strong>
                        <span class="text-slate-600 block">{{ $dpnd->alamat_tujuan }} ({{ $dpnd->kabupaten_tujuan }})</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Jenis &amp; Alasan Pindah</span>
                        <strong class="text-slate-900">{{ ucwords(str_replace('_', ' ', $dpnd->jenis_kepindahan)) }}</strong>
                        <span class="text-slate-600 block">Alasan: {{ ucwords(str_replace('_', ' ', $dpnd->alasan_pindah)) }} &bull; Tgl: {{ $dpnd->rencana_tanggal_pindah?->format('d-m-Y') }}</span>
                    </div>
                </div>
                @if($permohonan->anggotaPindah->isNotEmpty())
                <div class="overflow-x-auto border border-slate-200 rounded-2xl">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-[11px] text-slate-600 uppercase">
                            <tr>
                                <th class="py-2 px-3">NIK</th>
                                <th class="py-2 px-3">Nama Anggota Pindah</th>
                                <th class="py-2 px-3">Hubungan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($permohonan->anggotaPindah as $ag)
                            <tr>
                                <td class="py-2 px-3 font-mono">{{ $ag->nik }}</td>
                                <td class="py-2 px-3 font-bold">{{ $ag->nama }}</td>
                                <td class="py-2 px-3">{{ ucwords(str_replace('_', ' ', $ag->hubungan_keluarga)) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>
            @endif

            <!-- Detail Kematian (KMT) -->
            @if($permohonan->detailKematian)
            @php $dkmt = $permohonan->detailKematian; @endphp
            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
                <h2 class="font-extrabold text-slate-900 text-base flex items-center gap-2">
                    <i class="fa-solid fa-ribbon text-slate-700"></i> Data Pencatatan Kematian (KMT)
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Almarhum / Almarhumah</span>
                        <strong class="text-slate-900">{{ $dkmt->nama_almarhum }} ({{ $dkmt->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }})</strong>
                        <span class="font-mono text-slate-500 block">NIK: {{ $dkmt->nik_almarhum }} &bull; KK: {{ $dkmt->no_kk }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Waktu &amp; Tempat Meninggal</span>
                        <strong class="text-slate-900">{{ $dkmt->tanggal_meninggal?->format('d-m-Y') }} {{ $dkmt->jam_meninggal ? '(' . $dkmt->jam_meninggal . ')' : '' }}</strong>
                        <span class="text-slate-600 block">{{ ucwords(str_replace('_', ' ', $dkmt->tempat_meninggal)) }} {{ $dkmt->alamat_tempat_meninggal ? '- ' . $dkmt->alamat_tempat_meninggal : '' }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Surat Kematian</span>
                        <strong class="text-slate-900">{{ ucwords(str_replace('_', ' ', $dkmt->penerbit_surat_kematian)) }}</strong>
                        <span class="text-slate-600 block">No: {{ $dkmt->no_surat_kematian ?? '-' }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Pelapor</span>
                        <strong class="text-slate-900">{{ $dkmt->nama_pelapor }} ({{ $dkmt->hubungan_pelapor }})</strong>
                        <span class="font-mono text-slate-500 block">NIK: {{ $dkmt->nik_pelapor }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Saksi 1</span>
                        <strong class="text-slate-900">{{ $dkmt->saksi1_nama }}</strong>
                        <span class="font-mono text-slate-500 block">NIK: {{ $dkmt->saksi1_nik }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Saksi 2</span>
                        <strong class="text-slate-900">{{ $dkmt->saksi2_nama }}</strong>
                        <span class="font-mono text-slate-500 block">NIK: {{ $dkmt->saksi2_nik }}</span>
                    </div>
                </div>
            </div>
            @endif

            <!-- Detail Dispensasi Nikah (DSN) -->
            @if($permohonan->detailDispensasiNikah)
            @php $ddsn = $permohonan->detailDispensasiNikah; @endphp
            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
                <h2 class="font-extrabold text-slate-900 text-base flex items-center gap-2">
                    <i class="fa-solid fa-ring text-rose-600"></i> Data Rekomendasi Dispensasi Nikah (DSN)
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">KUA Tujuan &amp; Rencana Nikah</span>
                        <strong class="text-slate-900">{{ $ddsn->kua_tujuan }}</strong>
                        <span class="text-slate-600 block">Rencana: {{ $ddsn->rencana_tanggal_nikah?->format('d-m-Y') ?? '-' }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Alasan Permohonan</span>
                        <strong class="text-slate-900">{{ $ddsn->alasan_permohonan }}</strong>
                        <span class="text-slate-600 block">Rekomendasi KUA: {{ $ddsn->no_rekomendasi_kua ?? '-' }}</span>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    @foreach($permohonan->calonPengantin as $cp)
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 space-y-1">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $cp->peran === 'perempuan' ? 'bg-rose-100 text-rose-700' : 'bg-sky-100 text-sky-700' }}">
                            Calon {{ $cp->peran === 'perempuan' ? 'Perempuan' : 'Laki-laki' }} ({{ $cp->tanggal_lahir?->age }} th)
                        </span>
                        <p class="font-extrabold text-slate-900 text-sm">{{ $cp->nama }}</p>
                        <p class="font-mono text-slate-600">NIK: {{ $cp->nik }}</p>
                        <p class="font-mono text-slate-600">KK: {{ $cp->no_kk }}</p>
                        <p class="text-slate-600">TTL: {{ $cp->tempat_lahir }}, {{ $cp->tanggal_lahir?->format('d-m-Y') }}</p>
                        <p class="text-slate-600">Ortu: {{ $cp->nama_ayah ?? '-' }} / {{ $cp->nama_ibu }}</p>
                        <p class="text-slate-600">{{ $cp->alamat }}</p>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Detail SKTM -->
            @if($permohonan->detailSktm)
            @php $dsktm = $permohonan->detailSktm; @endphp
            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
                <h2 class="font-extrabold text-slate-900 text-base flex items-center gap-2">
                    <i class="fa-solid fa-hand-holding-heart text-amber-600"></i> Data Rekomendasi SKTM
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Pihak yang Dimohonkan</span>
                        <strong class="text-slate-900">{{ $dsktm->nama_subjek }}</strong>
                        <span class="font-mono text-slate-500 block">NIK: {{ $dsktm->nik_subjek }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Hubungan &amp; Alamat</span>
                        <strong class="text-slate-900">{{ ucwords(str_replace('_', ' ', $dsktm->hubungan_dengan_pemohon)) }}</strong>
                        <span class="text-slate-600 block">{{ $dsktm->alamat_subjek }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Tujuan Penggunaan</span>
                        <strong class="text-slate-900">{{ ucwords(str_replace('_', ' ', $dsktm->tujuan_penggunaan)) }}</strong>
                        <span class="text-slate-600 block">{{ $dsktm->instansi_tujuan ?? '-' }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Keterangan</span>
                        <strong class="text-slate-900">{{ $dsktm->keterangan_tujuan ?? '-' }}</strong>
                    </div>
                </div>
            </div>
            @endif

            <!-- Detail Legalisasi (LGS) -->
            @if($permohonan->detailLegalisasi)
            @php $dlgs = $permohonan->detailLegalisasi; @endphp
            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
                <h2 class="font-extrabold text-slate-900 text-base flex items-center gap-2">
                    <i class="fa-solid fa-stamp text-indigo-600"></i> Data Legalisasi Model C PNS (LGS)
                </h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Nama PNS</span>
                        <strong class="text-slate-900">{{ $dlgs->nama_pns }}</strong>
                        <span class="font-mono text-slate-500 block">NIP: {{ $dlgs->nip }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Instansi &amp; Nomor KK</span>
                        <strong class="text-slate-900">{{ $dlgs->instansi_pns }}</strong>
                        <span class="font-mono text-slate-500 block">KK: {{ $dlgs->no_kk }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Tujuan &amp; Jenis Dokumen</span>
                        <strong class="text-slate-900">{{ ucwords(str_replace('_', ' ', $dlgs->tujuan_legalisasi)) }}</strong>
                        <span class="text-slate-600 block">{{ ucwords(str_replace('_', ' ', $dlgs->jenis_dokumen)) }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80">
                        <span class="text-slate-400 block">Jumlah Lembar</span>
                        <strong class="text-slate-900">{{ $dlgs->jumlah_lembar }} lembar</strong>
                        <span class="text-slate-600 block">{{ $dlgs->keterangan_dokumen ?? '-' }}</span>
                    </div>
                </div>
            </div>
            @endif
        </div>

        <!-- Right 5 cols: Data Pemohon & Riwayat Status -->
        <div class="lg:col-span-5 space-y-6">
            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-3 text-xs">
                <h2 class="font-extrabold text-slate-900 text-base flex items-center gap-2">
                    <i class="fa-solid fa-user-check text-indigo-600"></i> Identitas Pemohon
                </h2>
                <div class="space-y-2 pt-1">
                    <div class="flex justify-between gap-2 py-1.5 border-b border-slate-100">
                        <span class="text-slate-400">Nama</span>
                        <strong class="text-slate-900 text-right">{{ $p->nama }}</strong>
                    </div>
                    <div class="flex justify-between gap-2 py-1.5 border-b border-slate-100">
                        <span class="text-slate-400">NIK</span>
                        <strong class="font-mono text-slate-900 text-right">{{ $p->nik }}</strong>
                    </div>
                    <div class="flex justify-between gap-2 py-1.5 border-b border-slate-100">
                        <span class="text-slate-400">No. HP/WA</span>
                        <strong class="text-emerald-700 text-right">{{ $p->no_hp }}</strong>
                    </div>
                    <div class="flex justify-between gap-2 py-1.5 border-b border-slate-100">
                        <span class="text-slate-400">Alamat &amp; Desa</span>
                        <strong class="text-slate-800 text-right">{{ $p->alamat }} RT {{ $p->rt ?? '-' }}/RW {{ $p->rw ?? '-' }}, {{ $p->nama_desa }}</strong>
                    </div>
                    <div class="flex justify-between gap-2 py-1.5">
                        <span class="text-slate-400">Hubungan</span>
                        <strong class="text-slate-800 text-right">{{ ucfirst(str_replace('_', ' ', $permohonan->hubungan_pemohon)) }}</strong>
                    </div>
                    @if($permohonan->desaPengantar || $permohonan->no_surat_pengantar_desa)
                        <div class="p-3 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-950 space-y-0.5">
                            <span class="text-[10px] font-bold uppercase text-indigo-600 block">Surat Pengantar Desa</span>
                            <p class="font-bold">Desa {{ $permohonan->desaPengantar->nama ?? '-' }}</p>
                            <p class="font-mono text-[11px]">No: {{ $permohonan->no_surat_pengantar_desa ?? '-' }} ({{ $permohonan->tanggal_surat_pengantar?->format('d-m-Y') ?? '-' }})</p>
                        </div>
                    @endif
                    @if($permohonan->catatan_pemohon)
                        <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900">
                            <strong>Catatan Pemohon:</strong> {{ $permohonan->catatan_pemohon }}
                        </div>
                    @endif
                </div>
            </div>

            <!-- Riwayat Status -->
            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-4">
                <h2 class="font-extrabold text-slate-900 text-base flex items-center gap-2">
                    <i class="fa-solid fa-clock-rotate-left text-indigo-600"></i> Riwayat Status Berkas
                </h2>

                <div class="space-y-3">
                    @foreach($permohonan->riwayatStatus as $rw)
                        <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200/80 text-xs space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-extrabold text-indigo-900">{{ \App\Models\Permohonan::STATUS_LABELS[$rw->status_ke] ?? ucfirst($rw->status_ke) }}</span>
                                <span class="text-[10px] text-slate-400">{{ $rw->created_at?->format('d/m/Y H:i') }}</span>
                            </div>
                            <p class="text-slate-600">{{ $rw->catatan }}</p>
                            @if($rw->user)
                                <p class="text-[10px] font-semibold text-slate-400">Oleh: {{ $rw->user->name }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Tracker Status Pengiriman WA Pemohon (WARA API) -->
            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200 shadow-sm space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="font-extrabold text-slate-900 text-sm flex items-center gap-2">
                        <i class="fa-brands fa-whatsapp text-emerald-600 text-base"></i> Tracker Pesan WA Pemohon
                    </h2>
                    <a href="{{ route('simpel.admin.notifikasi.index', ['q' => $permohonan->nomor_registrasi]) }}"
                       class="text-[11px] font-bold text-indigo-700 hover:underline">Lihat Semua &rarr;</a>
                </div>

                <div class="space-y-2.5 text-xs">
                    @forelse($permohonan->notifikasiLogs->take(5) as $nlog)
                        <div class="p-3 rounded-2xl border {{ $nlog->status === 'terkirim' ? 'bg-emerald-50/50 border-emerald-200' : 'bg-rose-50/50 border-rose-200' }} space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-slate-800">{{ $nlog->jenis_label }} ({{ strtoupper($nlog->provider ?? 'wara') }})</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $nlog->status === 'terkirim' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                    {{ strtoupper($nlog->status) }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-600 line-clamp-2">{{ $nlog->isi }}</p>
                            @if($nlog->status === 'gagal' && $nlog->pesan_galat)
                                <p class="text-[10px] text-rose-700 font-semibold">Galat: {{ $nlog->pesan_galat }}</p>
                            @endif
                            <p class="text-[10px] text-slate-400 font-mono">Tujuan: {{ $nlog->tujuan }} &bull; {{ ($nlog->dikirim_at ?? $nlog->created_at)?->format('d/m/Y H:i') }}</p>
                        </div>
                    @empty
                        <p class="text-slate-400 text-center py-2">Belum ada log pengiriman WA.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Pratinjau Berkas Aman (Disk Privat) -->
    <div x-show="previewUrl !== null"
         x-cloak
         @click.self="closeDocPreview()"
         class="fixed inset-0 z-50 bg-slate-900/80 backdrop-blur-sm flex items-center justify-center p-4"
         role="dialog"
         aria-modal="true">
        <div class="w-full max-w-4xl bg-white rounded-3xl shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
            <div class="px-5 py-4 bg-indigo-950 text-white flex items-center justify-between gap-3">
                <h3 class="font-bold text-sm truncate" x-text="previewTitle"></h3>
                <button type="button" @click="closeDocPreview()" class="p-2 text-indigo-200 hover:text-white cursor-pointer">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>
            <div class="flex-1 bg-slate-100 p-4 overflow-auto flex items-center justify-center min-h-[60vh]">
                <template x-if="previewUrl && previewIsPdf">
                    <iframe :src="previewUrl" class="w-full h-[70vh] rounded-xl border-0 bg-white"></iframe>
                </template>
                <template x-if="previewUrl && !previewIsPdf">
                    <img :src="previewUrl" :alt="previewTitle" class="max-w-full max-h-[72vh] object-contain rounded-xl shadow">
                </template>
            </div>
        </div>
    </div>

</div>
@endsection

@push('styles')
<style>
    [x-cloak] { display: none !important; }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('verifikasiDetail', () => ({
        previewUrl: null,
        previewTitle: '',
        previewIsPdf: false,
        waTemplates: @json($waTemplates ?? ['diterima' => '', 'tidak_lengkap' => '', 'ditolak' => '']),
        pemohonWa: @json($p->no_hp),
        mergeTemplatePreview(kode, alasan = '') {
            const raw = (this.waTemplates[kode] || '').trim();
            if (kode === 'diterima') return raw;
            const reasonText = (alasan || '').trim() || '[Alasan verifikator...]';
            const doubleTag = '{' + '{alasan}' + '}';
            const singleTag = '{' + 'alasan' + '}';
            if (raw.includes(doubleTag)) return raw.replaceAll(doubleTag, reasonText);
            if (raw.includes(singleTag)) return raw.replaceAll(singleTag, reasonText);
            return raw + '\nAlasan: ' + reasonText;
        },
        openDocPreview(url, title, isPdf) {
            this.previewUrl = url;
            this.previewTitle = title;
            this.previewIsPdf = isPdf;
        },
        closeDocPreview() {
            this.previewUrl = null;
        },
        async verifyDoc(url, status, namaDokumen) {
            let catatan = null;
            if (status === 'tidak_sesuai') {
                const res = await Swal.fire({
                    title: 'Tandai Berkas Tidak Sesuai',
                    html: `<p class="text-xs text-slate-600 mb-2"><strong>${namaDokumen}</strong></p>`,
                    input: 'textarea',
                    inputLabel: 'Catatan perbaikan untuk pemohon *',
                    inputPlaceholder: 'Mis. Foto buram / halaman tidak lengkap / bukan dokumen asli...',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Simpan Tidak Sesuai',
                    cancelButtonText: 'Batal',
                    inputValidator: (value) => {
                        if (!value || !value.trim()) {
                            return 'Catatan alasan wajib diisi!';
                        }
                    }
                });
                if (!res.isConfirmed) return;
                catatan = res.value.trim();
            } else {
                const res = await Swal.fire({
                    title: 'Verifikasi Berkas Sesuai?',
                    text: namaDokumen,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#059669',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Ya, Sesuai',
                    cancelButtonText: 'Batal',
                });
                if (!res.isConfirmed) return;
            }

            Swal.fire({ title: 'Menyimpan Verifikasi...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

            try {
                const resp = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                    body: JSON.stringify({
                        status_verifikasi: status,
                        catatan_verifikasi: catatan,
                    }),
                });
                const json = await resp.json();
                if (!resp.ok) {
                    await Swal.fire({ title: 'Gagal', text: json.message || 'Terjadi kesalahan.', icon: 'error' });
                    return;
                }
                await Swal.fire({
                    title: 'Berhasil',
                    text: json.message,
                    icon: 'success',
                    confirmButtonColor: '#059669',
                });
                window.location.reload();
            } catch (e) {
                await Swal.fire({ title: 'Gagal', text: 'Gangguan koneksi ke server.', icon: 'error' });
            }
        },
        async changeStatus(status, titleText, descText, mode = 'confirm') {
            let payload = { status };

            if (mode === 'perbaikan') {
                const self = this;
                const res = await Swal.fire({
                    title: titleText,
                    html: `
                        <p class="text-xs text-slate-600 mb-2">${descText}</p>
                        <div class="text-left p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-950 mb-1">
                            <strong class="block mb-1"><i class="fa-brands fa-whatsapp text-emerald-600"></i> Pratinjau Pesan WA ke ${self.pemohonWa}:</strong>
                            <p id="swal-wa-preview" class="whitespace-pre-line leading-relaxed"></p>
                        </div>
                    `,
                    input: 'textarea',
                    inputLabel: 'Alasan kenapa data/berkas tidak lengkap *',
                    inputPlaceholder: 'Tuliskan alasan ketidaklengkapan data atau berkas yang harus diperbaiki...',
                    showCancelButton: true,
                    confirmButtonColor: '#d97706',
                    confirmButtonText: 'Simpan & Kirim WA ke Pemohon',
                    cancelButtonText: 'Batal',
                    didOpen: () => {
                        const previewEl = document.getElementById('swal-wa-preview');
                        const inputEl = Swal.getInput();
                        if (previewEl) previewEl.textContent = self.mergeTemplatePreview('tidak_lengkap', '');
                        if (inputEl && previewEl) {
                            inputEl.addEventListener('input', () => {
                                previewEl.textContent = self.mergeTemplatePreview('tidak_lengkap', inputEl.value);
                            });
                        }
                    },
                    inputValidator: (v) => (!v || !v.trim()) ? 'Alasan data tidak lengkap wajib diisi!' : null,
                });
                if (!res.isConfirmed) return;
                payload.catatan = res.value.trim();
            } else if (mode === 'ditolak') {
                const self = this;
                const res = await Swal.fire({
                    title: titleText,
                    html: `
                        <p class="text-xs text-slate-600 mb-2">${descText}</p>
                        <div class="text-left p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-[11px] text-rose-950 mb-1">
                            <strong class="block mb-1"><i class="fa-brands fa-whatsapp text-emerald-600"></i> Pratinjau Pesan WA ke ${self.pemohonWa}:</strong>
                            <p id="swal-wa-preview" class="whitespace-pre-line leading-relaxed"></p>
                        </div>
                    `,
                    input: 'textarea',
                    inputLabel: 'Alasan Penolakan *',
                    inputPlaceholder: 'Tuliskan alasan penolakan permohonan...',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    confirmButtonText: 'Tolak & Kirim WA ke Pemohon',
                    cancelButtonText: 'Batal',
                    didOpen: () => {
                        const previewEl = document.getElementById('swal-wa-preview');
                        const inputEl = Swal.getInput();
                        if (previewEl) previewEl.textContent = self.mergeTemplatePreview('ditolak', '');
                        if (inputEl && previewEl) {
                            inputEl.addEventListener('input', () => {
                                previewEl.textContent = self.mergeTemplatePreview('ditolak', inputEl.value);
                            });
                        }
                    },
                    inputValidator: (v) => (!v || !v.trim()) ? 'Alasan penolakan wajib diisi!' : null,
                });
                if (!res.isConfirmed) return;
                payload.alasan_penolakan = res.value.trim();
            } else if (mode === 'selesai') {
                const previewText = this.mergeTemplatePreview('diterima');
                const res = await Swal.fire({
                    title: titleText,
                    html: `
                        <p class="text-xs text-slate-600 mb-2">${descText}</p>
                        <div class="text-left p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-[11px] text-emerald-950 mb-1">
                            <strong class="block mb-1"><i class="fa-brands fa-whatsapp text-emerald-600"></i> Pesan WA Diterima ke ${this.pemohonWa}:</strong>
                            <p class="whitespace-pre-line leading-relaxed">${previewText}</p>
                        </div>
                    `,
                    input: 'text',
                    inputLabel: 'Nomor Dokumen / Surat Hasil (Opsional)',
                    inputPlaceholder: 'Contoh: 3502-LU-xxxxxxxx atau 470/xx/2026',
                    showCancelButton: true,
                    confirmButtonColor: '#059669',
                    confirmButtonText: 'Tandai Selesai & Kirim WA',
                    cancelButtonText: 'Batal',
                });
                if (!res.isConfirmed) return;
                payload.nomor_dokumen_hasil = res.value ? res.value.trim() : null;
            } else {
                const res = await Swal.fire({
                    title: titleText,
                    text: descText,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#312e81',
                    confirmButtonText: 'Ya, Lanjutkan',
                    cancelButtonText: 'Batal',
                });
                if (!res.isConfirmed) return;
            }

            Swal.fire({ title: 'Memperbarui Status...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

            try {
                const resp = await fetch(@json(route('simpel.admin.permohonan.status', $permohonan)), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                    body: JSON.stringify(payload),
                });
                const json = await resp.json();
                if (!resp.ok) {
                    await Swal.fire({ title: 'Tidak Dapat Diproses', text: json.message || 'Periksa kelengkapan verifikasi berkas.', icon: 'error' });
                    return;
                }
                let waInfoHtml = '';
                if (json.wa_notification) {
                    if (json.wa_notification.status === 'terkirim') {
                        waInfoHtml = `<div class="mt-2 p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-800 font-semibold"><i class="fa-brands fa-whatsapp"></i> Notifikasi WA berhasil dikirim ke ${json.wa_notification.tujuan}</div>`;
                    } else {
                        waInfoHtml = `<div class="mt-2 p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900"><i class="fa-solid fa-triangle-exclamation"></i> Status berkas tersimpan, namun pengiriman WA belum berhasil (${json.wa_notification.pesan_galat || 'Cek menu Tracker WA'}).</div>`;
                    }
                }
                await Swal.fire({
                    title: 'Status Diperbarui!',
                    html: `<p class="text-sm text-slate-700">${json.message}</p>${waInfoHtml}`,
                    icon: 'success',
                    confirmButtonColor: '#059669',
                });
                window.location.reload();
            } catch (e) {
                await Swal.fire({ title: 'Gagal', text: 'Gangguan koneksi ke server.', icon: 'error' });
            }
        },
    }));
});
</script>
@endpush

