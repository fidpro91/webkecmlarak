@extends('layouts.simpel-pwa')

@section('title', 'Pengajuan Legalisasi Model C PNS (LGS)')

@section('content')
<div x-data="legalisasiForm" class="min-h-screen flex flex-col bg-slate-100 pb-28 sm:pb-32">

    @include('frontend.simpel.partials._app-header', [
        'kode' => 'LGS',
        'judul' => 'Legalisasi Model C PNS',
        'meta' => '15 Menit &bull; Paraf Kasi &amp; TTD Camat',
        'isWizard' => true,
        'stepsCount' => 4,
    ])

    <main class="max-w-3xl mx-auto w-full px-4 sm:px-6 pt-4 sm:pt-6 space-y-4">

        @include('frontend.simpel.partials._wizard-stepper', ['stepsCount' => 4])

        <form action="{{ route('simpel.legalisasi.store') }}"
              method="POST"
              enctype="multipart/form-data"
              novalidate
              x-ref="mainForm"
              @submit.prevent="submitForm($event)"
              class="space-y-4">
            @csrf

            <!-- STEP 1: DATA PEMOHON & PENGANTAR DESA -->
            <section x-show="step === 1" x-ref="step1" x-transition.opacity.duration.150ms
                     class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-4">
                <div class="flex items-center justify-between gap-3 pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="font-extrabold text-slate-900 text-base">1. Data Pemohon &amp; Pengantar Desa</h2>
                        <p class="text-xs text-slate-500">Identitas pemohon dan rujukan surat pengantar desa (wajib)</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 text-[10px] font-bold border border-indigo-200">
                        <i class="fa-solid fa-stamp mr-1"></i> 15 Menit
                    </span>
                </div>

                <div class="rounded-2xl bg-indigo-50 border border-indigo-200 p-3.5 text-xs text-indigo-950 flex items-start gap-2.5">
                    <i class="fa-solid fa-circle-info text-indigo-600 mt-0.5"></i>
                    <span>Surat pengantar desa wajib diisi. KTP asli wajib diperlihatkan di loket saat pencocokan berkas fisik.</span>
                </div>

                @include('frontend.simpel.partials._pemohon-fields', [
                    'villages' => $villages,
                    'pengantarWajib' => true,
                    'pengantarNote' => 'Wajib diisi sesuai Surat Pengantar dari Desa.',
                ])
            </section>

            <!-- STEP 2: DATA PNS & DOKUMEN MODEL C -->
            <section x-show="step === 2" x-cloak x-ref="step2" x-transition.opacity.duration.150ms
                     class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-4">
                <div class="pb-3 border-b border-slate-100">
                    <h2 class="font-extrabold text-slate-900 text-base">2. Data PNS &amp; Dokumen Model C</h2>
                    <p class="text-xs text-slate-500">NIP dan Nomor KK disimpan terenkripsi oleh sistem</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Dokumen *</label>
                        <select name="jenis_dokumen" required class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                            <option value="daftar_susunan_keluarga_model_c">Daftar Susunan Keluarga (Model C) PNS</option>
                            <option value="lainnya">Dokumen Kepegawaian Lainnya</option>
                        </select>
                        <p x-show="fieldError('jenis_dokumen')" x-text="fieldError('jenis_dokumen')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tujuan Legalisasi *</label>
                        <select name="tujuan_legalisasi" x-model="form.tujuan_legalisasi" required class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                            <option value="pengajuan_pensiun">Pengajuan Pensiun</option>
                            <option value="tunjangan_keluarga">Tunjangan Keluarga / Gaji</option>
                            <option value="administrasi_kepegawaian">Administrasi Kepegawaian</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                        <p x-show="fieldError('tujuan_legalisasi')" x-text="fieldError('tujuan_legalisasi')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap PNS *</label>
                        <input type="text" name="nama_pns" x-model="form.nama_pns" maxlength="120" required
                               placeholder="Nama lengkap beserta gelar jika ada"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                        <p x-show="fieldError('nama_pns')" x-text="fieldError('nama_pns')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">NIP (8–20 Digit Angka) *</label>
                        <input type="text" name="nip" x-model="form.nip" maxlength="20" minlength="8" pattern="[0-9]{8,20}" inputmode="numeric" required
                               placeholder="1985xxxxxxxxxxxxxx"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 font-mono">
                        <p x-show="fieldError('nip')" x-text="fieldError('nip')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Instansi / OPD Tempat Bekerja *</label>
                        <input type="text" name="instansi_pns" x-model="form.instansi_pns" maxlength="150" required
                               placeholder="Mis. SDN 1 Mlarak / Dinas Pendidikan Kab. Ponorogo"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                        <p x-show="fieldError('instansi_pns')" x-text="fieldError('instansi_pns')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Kartu Keluarga (16 Digit) *</label>
                        <input type="text" name="no_kk" maxlength="16" minlength="16" pattern="[0-9]{16}" inputmode="numeric" required
                               placeholder="3502xxxxxxxxxxxx"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 font-mono">
                        <p x-show="fieldError('no_kk')" x-text="fieldError('no_kk')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jumlah Lembar Dilegalisasi *</label>
                        <input type="number" name="jumlah_lembar" x-model="form.jumlah_lembar" min="1" max="50" required
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                        <p x-show="fieldError('jumlah_lembar')" x-text="fieldError('jumlah_lembar')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan Dokumen <span class="text-slate-400 font-normal">(Opsional)</span></label>
                        <input type="text" name="keterangan_dokumen" maxlength="255"
                               placeholder="Mis. Kelengkapan pemberkasan pensiun TMT Oktober 2026"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                    </div>
                </div>
            </section>

            <!-- STEP 3: UNGGAH BERKAS -->
            <section x-show="step === 3" x-cloak x-ref="step3" x-transition.opacity.duration.150ms
                     class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-4">
                <div class="pb-3 border-b border-slate-100">
                    <h2 class="font-extrabold text-slate-900 text-base">3. Unggah Berkas Persyaratan</h2>
                    <p class="text-xs text-slate-500">Format PDF, JPG, atau PNG maks. 2 MB per berkas</p>
                </div>

                <div class="space-y-3">
                    @foreach($layanan->persyaratan as $syarat)
                    <div class="p-3.5 rounded-2xl border border-slate-200 bg-slate-50/60 space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2 py-0.5 rounded bg-slate-800 text-white text-[10px] font-mono font-bold">{{ $syarat->kode }}</span>
                                    <p class="text-xs font-bold text-slate-900">{{ $syarat->nama }}</p>
                                </div>
                                @if($syarat->keterangan)
                                    <p class="text-[11px] text-slate-500 mt-1">{{ $syarat->keterangan }}</p>
                                @endif
                            </div>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold flex-shrink-0 {{ $syarat->wajib ? 'bg-rose-100 text-rose-700' : 'bg-slate-200 text-slate-600' }}">
                                {{ $syarat->wajib ? 'Wajib' : 'Opsional' }}
                            </span>
                        </div>
                        <input type="file"
                               name="dokumen[{{ $syarat->kode }}]"
                               accept="image/*,application/pdf"
                               {{ $syarat->wajib ? 'required' : '' }}
                               class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:bg-[#5c0c16] file:text-white file:text-xs file:font-bold hover:file:bg-[#7a1220] cursor-pointer">
                        <p x-show="fieldError('dokumen.{{ $syarat->kode }}')" x-text="fieldError('dokumen.{{ $syarat->kode }}')" class="text-rose-600 text-[11px]"></p>
                    </div>
                    @endforeach
                </div>
            </section>

            <!-- STEP 4: RINGKASAN & KIRIM -->
            <section x-show="step === 4" x-cloak x-ref="step4" x-transition.opacity.duration.150ms
                     class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-4">
                <div class="pb-3 border-b border-slate-100">
                    <h2 class="font-extrabold text-slate-900 text-base">4. Ringkasan &amp; Kirim Pengajuan</h2>
                    <p class="text-xs text-slate-500">Periksa kembali data sebelum mengirim permohonan legalisasi</p>
                </div>

                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div>
                        <span class="text-slate-400 block text-[11px]">Pemohon</span>
                        <strong class="text-slate-900" x-text="form.nama || '-'"></strong>
                        <p class="text-slate-500 font-mono text-[11px]" x-text="form.no_hp || '-'"></p>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Nama &amp; NIP PNS</span>
                        <strong class="text-slate-900" x-text="form.nama_pns || '-'"></strong>
                        <p class="text-slate-500 font-mono text-[11px]" x-text="form.nip || '-'"></p>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Instansi / OPD</span>
                        <strong class="text-slate-900" x-text="form.instansi_pns || '-'"></strong>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Tujuan &amp; Lembar</span>
                        <strong class="text-slate-900 capitalize" x-text="(form.tujuan_legalisasi || '-').replaceAll('_', ' ') + ' (' + (form.jumlah_lembar || 1) + ' lbr)'"></strong>
                    </div>
                </div>

                @include('frontend.simpel.partials._consent-card')
            </section>
        </form>
    </main>

    @include('frontend.simpel.partials._wizard-footer')
</div>
@endsection

@push('scripts')
@include('frontend.simpel.partials._simpel-form-js')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('legalisasiForm', () => window.simpelFormMixin({
        totalSteps: 4,
        wizardSteps: [
            { no: 1, label: 'Pemohon' },
            { no: 2, label: 'Data PNS' },
            { no: 3, label: 'Berkas' },
            { no: 4, label: 'Kirim' },
        ],
        initialForm: {
            tujuan_legalisasi: 'pengajuan_pensiun',
            nama_pns: '',
            nip: '',
            instansi_pns: '',
            jumlah_lembar: 1,
        },
        stepForField(key) {
            if (key.startsWith('dokumen.')) return 3;
            if (['jenis_dokumen', 'nama_pns', 'nip', 'instansi_pns', 'no_kk', 'tujuan_legalisasi', 'jumlah_lembar', 'keterangan_dokumen'].includes(key)) return 2;
            if (['catatan_pemohon', 'setuju_data_pribadi'].includes(key)) return 4;
            return 1;
        },
        confirmTitle: 'Kirim Pengajuan Legalisasi Model C PNS?',
        confirmText: 'Pastikan data surat pengantar desa, identitas PNS, dan berkas unggahan sudah benar. KTP asli diperlihatkan di loket.',
        indexUrl: @json(route('simpel.index')),
    }));
});
</script>
@endpush
