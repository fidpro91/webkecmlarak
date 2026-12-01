@extends('layouts.simpel-pwa')

@section('title', 'Pengajuan Rekomendasi SKTM')

@section('content')
<div x-data="sktmForm" class="min-h-screen flex flex-col bg-slate-100 pb-28 sm:pb-32">

    @include('frontend.simpel.partials._app-header', [
        'kode' => 'SKTM',
        'judul' => 'Rekomendasi SKTM',
        'meta' => '10 Menit &bull; TTD Camat / Sekcam',
        'isWizard' => true,
        'stepsCount' => 4,
    ])

    <main class="max-w-3xl mx-auto w-full px-4 sm:px-6 pt-4 sm:pt-6 space-y-4">

        @include('frontend.simpel.partials._wizard-stepper', ['stepsCount' => 4])

        <form action="{{ route('simpel.sktm.store') }}"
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
                        <p class="text-xs text-slate-500">NIK dan data pengantar desa wajib diisi dengan benar</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-800 text-[10px] font-bold border border-amber-200">
                        <i class="fa-solid fa-bolt mr-1"></i> 10 Menit
                    </span>
                </div>

                <div class="rounded-2xl bg-amber-50 border border-amber-200 p-3.5 text-xs text-amber-950 flex items-start gap-2.5">
                    <i class="fa-solid fa-shield-halved text-amber-600 mt-0.5"></i>
                    <span>Data penghasilan, pekerjaan, dan aset tidak ditanyakan karena penilaian mengacu pada surat pengantar resmi dari desa.</span>
                </div>

                @include('frontend.simpel.partials._pemohon-fields', [
                    'villages' => $villages,
                    'pengantarWajib' => true,
                    'pengantarNote' => 'Wajib diisi sesuai Surat Pengantar / Keterangan Tidak Mampu dari Desa.',
                ])
            </section>

            <!-- STEP 2: SUBJEK & KEPERLUAN SKTM -->
            <section x-show="step === 2" x-cloak x-ref="step2" x-transition.opacity.duration.150ms
                     class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="font-extrabold text-slate-900 text-base">2. Pihak yang Dimohonkan &amp; Keperluan SKTM</h2>
                        <p class="text-xs text-slate-500">Isi data warga yang tercantum pada surat pengantar desa</p>
                    </div>
                    <button type="button" @click="copyPemohonToSubjek()"
                            class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                        <i class="fa-solid fa-copy mr-1"></i> Sama dengan Pemohon
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Pihak yang Dimohonkan *</label>
                        <input type="text" name="nama_subjek" x-model="form.nama_subjek" maxlength="120" required
                               placeholder="Nama sesuai KTP / KK"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                        <p x-show="fieldError('nama_subjek')" x-text="fieldError('nama_subjek')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">NIK Subjek (16 Digit) *</label>
                        <input type="text" name="nik_subjek" x-model="form.nik_subjek" maxlength="16" minlength="16" pattern="[0-9]{16}" inputmode="numeric" required
                               placeholder="3502xxxxxxxxxxxx"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 font-mono">
                        <p x-show="fieldError('nik_subjek')" x-text="fieldError('nik_subjek')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Hubungan dengan Pemohon *</label>
                        <select name="hubungan_dengan_pemohon" x-model="form.hubungan_dengan_pemohon" required
                                class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                            <option value="diri_sendiri">Diri Sendiri</option>
                            <option value="anak">Anak</option>
                            <option value="orang_tua">Orang Tua</option>
                            <option value="pasangan">Suami / Istri</option>
                            <option value="lainnya">Keluarga Lainnya</option>
                        </select>
                        <p x-show="fieldError('hubungan_dengan_pemohon')" x-text="fieldError('hubungan_dengan_pemohon')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tujuan Penggunaan SKTM *</label>
                        <select name="tujuan_penggunaan" x-model="form.tujuan_penggunaan" required
                                class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                            <option value="pendidikan">Pendidikan / Beasiswa / Sekolah</option>
                            <option value="kesehatan">Kesehatan / KIS / Rumah Sakit</option>
                            <option value="bantuan_sosial">Bantuan Sosial</option>
                            <option value="bantuan_hukum">Bantuan Hukum</option>
                            <option value="administrasi_lain">Administrasi Lain</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                        <p x-show="fieldError('tujuan_penggunaan')" x-text="fieldError('tujuan_penggunaan')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Subjek *</label>
                        <input type="text" name="alamat_subjek" x-model="form.alamat_subjek" maxlength="255" required
                               placeholder="Alamat domisili sesuai KTP / KK"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                        <p x-show="fieldError('alamat_subjek')" x-text="fieldError('alamat_subjek')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Instansi Tujuan <span class="text-slate-400 font-normal">(Opsional)</span></label>
                        <input type="text" name="instansi_tujuan" x-model="form.instansi_tujuan" maxlength="150"
                               placeholder="Mis. SMAN 1 Mlarak / RSUD dr. Harjono"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan Keperluan <span class="text-slate-400 font-normal">(Opsional)</span></label>
                        <input type="text" name="keterangan_tujuan" maxlength="255"
                               placeholder="Mis. Pengajuan KIP Kuliah / keringanan biaya"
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
                    <p class="text-xs text-slate-500">Periksa kembali data sebelum mengirim permohonan rekomendasi SKTM</p>
                </div>

                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div>
                        <span class="text-slate-400 block text-[11px]">Pemohon</span>
                        <strong class="text-slate-900" x-text="form.nama || '-'"></strong>
                        <p class="text-slate-500 font-mono text-[11px]" x-text="form.no_hp || '-'"></p>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Pihak yang Dimohonkan</span>
                        <strong class="text-slate-900" x-text="form.nama_subjek || '-'"></strong>
                        <p class="text-slate-500 font-mono text-[11px]" x-text="form.nik_subjek || '-'"></p>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Tujuan Penggunaan</span>
                        <strong class="text-slate-900 capitalize" x-text="(form.tujuan_penggunaan || '-').replaceAll('_', ' ')"></strong>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Instansi Tujuan</span>
                        <strong class="text-slate-900" x-text="form.instansi_tujuan || '-'"></strong>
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
    Alpine.data('sktmForm', () => window.simpelFormMixin({
        totalSteps: 4,
        wizardSteps: [
            { no: 1, label: 'Pemohon' },
            { no: 2, label: 'Data SKTM' },
            { no: 3, label: 'Berkas' },
            { no: 4, label: 'Kirim' },
        ],
        initialForm: {
            nama_subjek: '',
            nik_subjek: '',
            hubungan_dengan_pemohon: 'diri_sendiri',
            alamat_subjek: '',
            tujuan_penggunaan: 'pendidikan',
            instansi_tujuan: '',
        },
        extraData: {
            copyPemohonToSubjek() {
                this.form.nama_subjek = this.form.nama || '';
                this.form.nik_subjek = this.form.nik || '';
                this.form.alamat_subjek = this.form.alamat || '';
                this.form.hubungan_dengan_pemohon = 'diri_sendiri';
            },
        },
        stepForField(key) {
            if (key.startsWith('dokumen.')) return 3;
            if (['nama_subjek', 'nik_subjek', 'hubungan_dengan_pemohon', 'alamat_subjek', 'tujuan_penggunaan', 'instansi_tujuan', 'keterangan_tujuan'].includes(key)) return 2;
            if (['catatan_pemohon', 'setuju_data_pribadi'].includes(key)) return 4;
            return 1;
        },
        confirmTitle: 'Kirim Pengajuan Rekomendasi SKTM?',
        confirmText: 'Pastikan data surat pengantar desa, subjek SKTM, dan berkas unggahan sudah benar.',
        indexUrl: @json(route('simpel.index')),
    }));
});
</script>
@endpush
