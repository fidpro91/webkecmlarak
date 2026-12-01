@extends('layouts.simpel-pwa')

@section('title', 'Pengajuan Pencatatan Kematian (KMT)')

@section('content')
<div x-data="kematianForm" class="min-h-screen flex flex-col bg-slate-100 pb-28 sm:pb-32">

    @include('frontend.simpel.partials._app-header', [
        'kode' => 'KMT',
        'judul' => 'Pencatatan Kematian',
        'meta' => '24 Jam &bull; TTE Dukcapil',
        'isWizard' => true,
        'stepsCount' => 5,
    ])

    <main class="max-w-3xl mx-auto w-full px-4 sm:px-6 pt-4 sm:pt-6 space-y-4">

        @include('frontend.simpel.partials._wizard-stepper', ['stepsCount' => 5])

        <form action="{{ route('simpel.kematian.store') }}"
              method="POST"
              enctype="multipart/form-data"
              novalidate
              x-ref="mainForm"
              @submit.prevent="submitForm($event)"
              class="space-y-4">
            @csrf

            <!-- STEP 1: DATA PEMOHON -->
            <section x-show="step === 1" x-ref="step1" x-transition.opacity.duration.150ms
                     class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-4">
                <div class="flex items-center justify-between gap-3 pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="font-extrabold text-slate-900 text-base">1. Data Umum Pemohon</h2>
                        <p class="text-xs text-slate-500">Identitas warga yang mengajukan pencatatan kematian</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 text-[10px] font-bold border border-slate-200">
                        <i class="fa-solid fa-shield-halved mr-1"></i> Minimisasi Data
                    </span>
                </div>

                @include('frontend.simpel.partials._pemohon-fields', [
                    'villages' => $villages,
                    'pengantarWajib' => false,
                ])
            </section>

            <!-- STEP 2: DATA ALMARHUM / ALMARHUMAH -->
            <section x-show="step === 2" x-cloak x-ref="step2" x-transition.opacity.duration.150ms
                     class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-4">
                <div class="pb-3 border-b border-slate-100">
                    <h2 class="font-extrabold text-slate-900 text-base">2. Data Almarhum &amp; Peristiwa Kematian</h2>
                    <p class="text-xs text-slate-500">Sebab kematian tidak dikumpulkan demi perlindungan data kesehatan</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Almarhum / Almarhumah *</label>
                        <input type="text" name="nama_almarhum" x-model="form.nama_almarhum" maxlength="120" required
                               placeholder="Nama sesuai KTP / KK"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                        <p x-show="fieldError('nama_almarhum')" x-text="fieldError('nama_almarhum')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">NIK Almarhum (16 Digit) *</label>
                        <input type="text" name="nik_almarhum" x-model="form.nik_almarhum" maxlength="16" minlength="16" pattern="[0-9]{16}" inputmode="numeric" required
                               placeholder="3502xxxxxxxxxxxx"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 font-mono">
                        <p x-show="fieldError('nik_almarhum')" x-text="fieldError('nik_almarhum')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nomor KK (16 Digit) *</label>
                        <input type="text" name="no_kk" x-model="form.no_kk" maxlength="16" minlength="16" pattern="[0-9]{16}" inputmode="numeric" required
                               placeholder="3502xxxxxxxxxxxx"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 font-mono">
                        <p x-show="fieldError('no_kk')" x-text="fieldError('no_kk')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Kelamin *</label>
                        <select name="jenis_kelamin" required class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tempat Lahir <span class="text-slate-400 font-normal">(Opsional)</span></label>
                        <input type="text" name="tempat_lahir" maxlength="80" placeholder="Kabupaten / Kota"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Lahir <span class="text-slate-400 font-normal">(Opsional)</span></label>
                        <input type="date" name="tanggal_lahir" x-model="form.tanggal_lahir" max="{{ date('Y-m-d') }}"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Meninggal *</label>
                        <input type="date" name="tanggal_meninggal" x-model="form.tanggal_meninggal"
                               max="{{ date('Y-m-d') }}" :min="form.tanggal_lahir || ''" required
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                        <p x-show="fieldError('tanggal_meninggal')" x-text="fieldError('tanggal_meninggal')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jam Meninggal <span class="text-slate-400 font-normal">(Opsional)</span></label>
                        <input type="time" name="jam_meninggal" class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tempat Meninggal *</label>
                        <select name="tempat_meninggal" required class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                            <option value="rumah">Rumah</option>
                            <option value="rumah_sakit">Rumah Sakit</option>
                            <option value="puskesmas">Puskesmas</option>
                            <option value="tempat_kerja">Tempat Kerja</option>
                            <option value="jalan">Jalan Raya</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Penerbit Surat Kematian *</label>
                        <select name="penerbit_surat_kematian" required class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                            <option value="kepala_desa">Kepala Desa</option>
                            <option value="rumah_sakit">Rumah Sakit</option>
                            <option value="puskesmas">Puskesmas</option>
                            <option value="dokter">Dokter</option>
                            <option value="paramedis">Paramedis / Bidan</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Tempat Meninggal</label>
                        <input type="text" name="alamat_tempat_meninggal" maxlength="255" placeholder="Nama RS / Alamat dukuh"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Surat Kematian</label>
                        <input type="text" name="no_surat_kematian" maxlength="60" placeholder="Mis. 474.3/14/2026"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Surat Kematian</label>
                        <input type="date" name="tanggal_surat_kematian" max="{{ date('Y-m-d') }}"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                    </div>
                </div>
            </section>

            <!-- STEP 3: PELAPOR & 2 SAKSI -->
            <section x-show="step === 3" x-cloak x-ref="step3" x-transition.opacity.duration.150ms
                     class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="font-extrabold text-slate-900 text-base">3. Data Pelapor &amp; 2 Orang Saksi</h2>
                        <p class="text-xs text-slate-500">NIK Saksi 1 dan Saksi 2 wajib berbeda</p>
                    </div>
                    <button type="button" @click="copyPemohonToPelapor()"
                            class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold cursor-pointer">
                        <i class="fa-solid fa-copy mr-1"></i> Salin dari Pemohon
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Pelapor *</label>
                        <input type="text" name="nama_pelapor" x-model="form.nama_pelapor" maxlength="120" required
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                        <p x-show="fieldError('nama_pelapor')" x-text="fieldError('nama_pelapor')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">NIK Pelapor (16 Digit) *</label>
                        <input type="text" name="nik_pelapor" x-model="form.nik_pelapor" maxlength="16" minlength="16" pattern="[0-9]{16}" inputmode="numeric" required
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 font-mono">
                        <p x-show="fieldError('nik_pelapor')" x-text="fieldError('nik_pelapor')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Hubungan Pelapor dengan Almarhum *</label>
                        <input type="text" name="hubungan_pelapor" maxlength="60" required placeholder="Mis. Anak kandung / Istri / Suami / Perangkat Desa"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                        <p x-show="fieldError('hubungan_pelapor')" x-text="fieldError('hubungan_pelapor')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Saksi 1 *</label>
                        <input type="text" name="saksi1_nama" maxlength="120" required
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">NIK Saksi 1 (16 Digit) *</label>
                        <input type="text" name="saksi1_nik" x-model="form.saksi1_nik" maxlength="16" minlength="16" pattern="[0-9]{16}" inputmode="numeric" required
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 font-mono">
                        <p x-show="fieldError('saksi1_nik')" x-text="fieldError('saksi1_nik')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Saksi 2 *</label>
                        <input type="text" name="saksi2_nama" maxlength="120" required
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">NIK Saksi 2 (16 Digit) *</label>
                        <input type="text" name="saksi2_nik" x-model="form.saksi2_nik" maxlength="16" minlength="16" pattern="[0-9]{16}" inputmode="numeric" required
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 font-mono">
                        <p x-show="fieldError('saksi2_nik')" x-text="fieldError('saksi2_nik')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>
                </div>
            </section>

            <!-- STEP 4: BERKAS PERSYARATAN -->
            <section x-show="step === 4" x-cloak x-ref="step4" x-transition.opacity.duration.150ms
                     class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-4">
                <div class="pb-3 border-b border-slate-100">
                    <h2 class="font-extrabold text-slate-900 text-base">4. Unggah Berkas Persyaratan</h2>
                    <p class="text-xs text-slate-500">KTP almarhum/almarhumah (KMT-03) bersifat opsional bila KTP sudah tidak ada</p>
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

            <!-- STEP 5: RINGKASAN & KIRIM -->
            <section x-show="step === 5" x-cloak x-ref="step5" x-transition.opacity.duration.150ms
                     class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-4">
                <div class="pb-3 border-b border-slate-100">
                    <h2 class="font-extrabold text-slate-900 text-base">5. Ringkasan &amp; Kirim Pengajuan</h2>
                    <p class="text-xs text-slate-500">Pastikan seluruh data pencatatan kematian telah benar</p>
                </div>

                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div>
                        <span class="text-slate-400 block text-[11px]">Pemohon</span>
                        <strong class="text-slate-900" x-text="form.nama || '-'"></strong>
                        <p class="text-slate-500 font-mono text-[11px]" x-text="form.no_hp || '-'"></p>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Almarhum / Almarhumah</span>
                        <strong class="text-slate-900" x-text="form.nama_almarhum || '-'"></strong>
                        <p class="text-slate-500 font-mono text-[11px]" x-text="form.nik_almarhum || '-'"></p>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Tanggal Meninggal</span>
                        <strong class="text-slate-900" x-text="form.tanggal_meninggal || '-'"></strong>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Pelapor</span>
                        <strong class="text-slate-900" x-text="form.nama_pelapor || '-'"></strong>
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
    Alpine.data('kematianForm', () => window.simpelFormMixin({
        totalSteps: 5,
        wizardSteps: [
            { no: 1, label: 'Pemohon' },
            { no: 2, label: 'Almarhum' },
            { no: 3, label: 'Saksi' },
            { no: 4, label: 'Berkas' },
            { no: 5, label: 'Kirim' },
        ],
        initialForm: {
            nama_almarhum: '',
            nik_almarhum: '',
            no_kk: '',
            tanggal_lahir: '',
            tanggal_meninggal: '',
            nama_pelapor: '',
            nik_pelapor: '',
            saksi1_nik: '',
            saksi2_nik: '',
        },
        extraData: {
            copyPemohonToPelapor() {
                this.form.nama_pelapor = this.form.nama || '';
                this.form.nik_pelapor = this.form.nik || '';
            },
        },
        validateStep(stepNo, ctx) {
            if (stepNo === 2 && ctx.form.tanggal_lahir && ctx.form.tanggal_meninggal) {
                if (ctx.form.tanggal_meninggal < ctx.form.tanggal_lahir) {
                    return 'Tanggal meninggal tidak boleh sebelum tanggal lahir.';
                }
            }
            if (stepNo === 3 && ctx.form.saksi1_nik && ctx.form.saksi1_nik === ctx.form.saksi2_nik) {
                return 'NIK Saksi 1 dan Saksi 2 tidak boleh sama.';
            }
            return null;
        },
        stepForField(key) {
            if (key.startsWith('dokumen.')) return 4;
            if (['nama_pelapor', 'nik_pelapor', 'hubungan_pelapor', 'saksi1_nama', 'saksi1_nik', 'saksi2_nama', 'saksi2_nik'].includes(key)) return 3;
            if (['nama_almarhum', 'nik_almarhum', 'no_kk', 'jenis_kelamin', 'tanggal_meninggal', 'tempat_meninggal', 'penerbit_surat_kematian'].includes(key)) return 2;
            if (['catatan_pemohon', 'setuju_data_pribadi'].includes(key)) return 5;
            return 1;
        },
        confirmTitle: 'Kirim Pengajuan Pencatatan Kematian?',
        confirmText: 'Pastikan data almarhum, pelapor, 2 orang saksi, dan berkas unggahan sudah sesuai.',
        indexUrl: @json(route('simpel.index')),
    }));
});
</script>
@endpush

