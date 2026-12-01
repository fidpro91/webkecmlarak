@extends('layouts.simpel-pwa')

@section('title', 'Pengajuan Rekomendasi Dispensasi Nikah (DSN)')

@section('content')
<div x-data="dispensasiForm" class="min-h-screen flex flex-col bg-slate-100 pb-28 sm:pb-32">

    @include('frontend.simpel.partials._app-header', [
        'kode' => 'DSN',
        'judul' => 'Dispensasi Nikah',
        'meta' => '20 Menit &bull; TTD Camat',
        'isWizard' => true,
        'stepsCount' => 5,
    ])

    <main class="max-w-3xl mx-auto w-full px-4 sm:px-6 pt-4 sm:pt-6 space-y-4">

        @include('frontend.simpel.partials._wizard-stepper', ['stepsCount' => 5])

        <form action="{{ route('simpel.dispensasi.store') }}"
              method="POST"
              enctype="multipart/form-data"
              novalidate
              x-ref="mainForm"
              @submit.prevent="submitForm($event)"
              class="space-y-4">
            @csrf

            <!-- STEP 1: DATA PEMOHON & KUA -->
            <section x-show="step === 1" x-ref="step1" x-transition.opacity.duration.150ms
                     class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-5">
                <div class="flex items-center justify-between gap-3 pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="font-extrabold text-slate-900 text-base">1. Data Pemohon &amp; Keterangan KUA</h2>
                        <p class="text-xs text-slate-500">Permohonan rekomendasi dispensasi nikah Kecamatan Mlarak</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 text-[10px] font-bold border border-rose-200">
                        <i class="fa-solid fa-ring mr-1"></i> UU 16/2019
                    </span>
                </div>

                @include('frontend.simpel.partials._pemohon-fields', [
                    'villages' => $villages,
                    'pengantarWajib' => false,
                ])

                <div class="pt-4 border-t border-slate-100 space-y-3">
                    <p class="text-xs font-extrabold text-slate-800">Rincian Dispensasi &amp; KUA Tujuan</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Alasan Permohonan Dispensasi *</label>
                            <input type="text" name="alasan_permohonan" maxlength="255" required
                                   placeholder="Mis. Rencana akad nikah kurang dari 10 hari kerja / salah satu calon di bawah 19 tahun"
                                   class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                            <p x-show="fieldError('alasan_permohonan')" x-text="fieldError('alasan_permohonan')" class="text-rose-600 text-[11px] mt-1"></p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">KUA Tujuan *</label>
                            <input type="text" name="kua_tujuan" x-model="form.kua_tujuan" maxlength="100" required
                                   placeholder="KUA Kecamatan Mlarak"
                                   class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                            <p x-show="fieldError('kua_tujuan')" x-text="fieldError('kua_tujuan')" class="text-rose-600 text-[11px] mt-1"></p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Rencana Tanggal Nikah</label>
                            <input type="date" name="rencana_tanggal_nikah"
                                   class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                            <p x-show="fieldError('rencana_tanggal_nikah')" x-text="fieldError('rencana_tanggal_nikah')" class="text-rose-600 text-[11px] mt-1"></p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Rekomendasi KUA</label>
                            <input type="text" name="no_rekomendasi_kua" maxlength="60" placeholder="Opsional jika sudah ada"
                                   class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                            <p x-show="fieldError('no_rekomendasi_kua')" x-text="fieldError('no_rekomendasi_kua')" class="text-rose-600 text-[11px] mt-1"></p>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Rekomendasi KUA</label>
                            <input type="date" name="tanggal_rekomendasi_kua" max="{{ date('Y-m-d') }}"
                                   class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                            <p x-show="fieldError('tanggal_rekomendasi_kua')" x-text="fieldError('tanggal_rekomendasi_kua')" class="text-rose-600 text-[11px] mt-1"></p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- STEP 2: CALON MEMPELAI PEREMPUAN -->
            <section x-show="step === 2" x-cloak x-ref="step2" x-transition.opacity.duration.150ms
                     class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-4">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="font-extrabold text-slate-900 text-base">2. Biodata Calon Mempelai Perempuan</h2>
                        <p class="text-xs text-slate-500">Sesuai akta kelahiran, KTP, dan Kartu Keluarga</p>
                    </div>
                    <span x-show="agePerempuan !== null"
                          class="px-2.5 py-1 rounded-full bg-rose-100 text-rose-800 text-xs font-extrabold"
                          x-text="'Usia: ' + agePerempuan + ' th'"></span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap *</label>
                        <input type="text" name="perempuan[nama]" x-model="form.perempuan_nama" maxlength="120" required
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                        <p x-show="fieldError('perempuan.nama')" x-text="fieldError('perempuan.nama')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">NIK (16 Digit) *</label>
                        <input type="text" name="perempuan[nik]" x-model="form.perempuan_nik" maxlength="16" minlength="16" pattern="[0-9]{16}" inputmode="numeric" required
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 font-mono">
                        <p x-show="fieldError('perempuan.nik')" x-text="fieldError('perempuan.nik')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tempat Lahir *</label>
                        <input type="text" name="perempuan[tempat_lahir]" maxlength="80" required
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                        <p x-show="fieldError('perempuan.tempat_lahir')" x-text="fieldError('perempuan.tempat_lahir')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Lahir *</label>
                        <input type="date" name="perempuan[tanggal_lahir]" x-model="form.perempuan_tgl" max="{{ date('Y-m-d', strtotime('-1 day')) }}" required
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                        <p x-show="fieldError('perempuan.tanggal_lahir')" x-text="fieldError('perempuan.tanggal_lahir')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nomor KK (16 Digit) *</label>
                        <input type="text" name="perempuan[no_kk]" maxlength="16" minlength="16" pattern="[0-9]{16}" inputmode="numeric" required
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 font-mono">
                        <p x-show="fieldError('perempuan.no_kk')" x-text="fieldError('perempuan.no_kk')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Status Perkawinan *</label>
                        <select name="perempuan[status_perkawinan]" required class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                            <option value="belum_kawin">Belum Kawin / Gadis</option>
                            <option value="cerai_hidup">Cerai Hidup</option>
                            <option value="cerai_mati">Cerai Mati</option>
                        </select>
                        <p x-show="fieldError('perempuan.status_perkawinan')" x-text="fieldError('perempuan.status_perkawinan')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Ayah / Wali</label>
                        <input type="text" name="perempuan[nama_ayah]" maxlength="120"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Ibu Kandung *</label>
                        <input type="text" name="perempuan[nama_ibu]" maxlength="120" required
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                        <p x-show="fieldError('perempuan.nama_ibu')" x-text="fieldError('perempuan.nama_ibu')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Lengkap *</label>
                        <input type="text" name="perempuan[alamat]" maxlength="255" required
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                        <p x-show="fieldError('perempuan.alamat')" x-text="fieldError('perempuan.alamat')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>
                </div>
            </section>

            <!-- STEP 3: CALON MEMPELAI LAKI-LAKI -->
            <section x-show="step === 3" x-cloak x-ref="step3" x-transition.opacity.duration.150ms
                     class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-4">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="font-extrabold text-slate-900 text-base">3. Biodata Calon Mempelai Laki-laki</h2>
                        <p class="text-xs text-slate-500">NIK tidak boleh sama dengan calon perempuan</p>
                    </div>
                    <span x-show="ageLaki !== null"
                          class="px-2.5 py-1 rounded-full bg-sky-100 text-sky-800 text-xs font-extrabold"
                          x-text="'Usia: ' + ageLaki + ' th'"></span>
                </div>

                <div x-show="bothAdult" x-cloak class="rounded-2xl bg-amber-50 border border-amber-300 p-3.5 text-xs text-amber-900 flex items-start gap-2.5">
                    <i class="fa-solid fa-triangle-exclamation text-amber-600 mt-0.5"></i>
                    <span>Kedua calon pengantin sudah berusia <strong>&ge; 19 tahun</strong> (usia perkawinan cukup menurut UU 16/2019). Pastikan pengajuan memang memerlukan surat dispensasi (mis. dispensasi waktu kurang dari 10 hari kerja di KUA).</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap *</label>
                        <input type="text" name="laki_laki[nama]" x-model="form.laki_nama" maxlength="120" required
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                        <p x-show="fieldError('laki_laki.nama')" x-text="fieldError('laki_laki.nama')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">NIK (16 Digit) *</label>
                        <input type="text" name="laki_laki[nik]" x-model="form.laki_nik" maxlength="16" minlength="16" pattern="[0-9]{16}" inputmode="numeric" required
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 font-mono">
                        <p x-show="fieldError('laki_laki.nik')" x-text="fieldError('laki_laki.nik')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tempat Lahir *</label>
                        <input type="text" name="laki_laki[tempat_lahir]" maxlength="80" required
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                        <p x-show="fieldError('laki_laki.tempat_lahir')" x-text="fieldError('laki_laki.tempat_lahir')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Lahir *</label>
                        <input type="date" name="laki_laki[tanggal_lahir]" x-model="form.laki_tgl" max="{{ date('Y-m-d', strtotime('-1 day')) }}" required
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                        <p x-show="fieldError('laki_laki.tanggal_lahir')" x-text="fieldError('laki_laki.tanggal_lahir')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nomor KK (16 Digit) *</label>
                        <input type="text" name="laki_laki[no_kk]" maxlength="16" minlength="16" pattern="[0-9]{16}" inputmode="numeric" required
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 font-mono">
                        <p x-show="fieldError('laki_laki.no_kk')" x-text="fieldError('laki_laki.no_kk')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Status Perkawinan *</label>
                        <select name="laki_laki[status_perkawinan]" required class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                            <option value="belum_kawin">Belum Kawin / Jejaka</option>
                            <option value="cerai_hidup">Cerai Hidup</option>
                            <option value="cerai_mati">Cerai Mati</option>
                        </select>
                        <p x-show="fieldError('laki_laki.status_perkawinan')" x-text="fieldError('laki_laki.status_perkawinan')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Ayah / Wali</label>
                        <input type="text" name="laki_laki[nama_ayah]" maxlength="120"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Ibu Kandung *</label>
                        <input type="text" name="laki_laki[nama_ibu]" maxlength="120" required
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                        <p x-show="fieldError('laki_laki.nama_ibu')" x-text="fieldError('laki_laki.nama_ibu')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Lengkap *</label>
                        <input type="text" name="laki_laki[alamat]" maxlength="255" required
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                        <p x-show="fieldError('laki_laki.alamat')" x-text="fieldError('laki_laki.alamat')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>
                </div>
            </section>

            <!-- STEP 4: 12 BERKAS PERSYARATAN DIKELOMPOKKAN -->
            <section x-show="step === 4" x-cloak x-ref="step4" x-transition.opacity.duration.150ms
                     class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-5">
                <div class="pb-3 border-b border-slate-100">
                    <h2 class="font-extrabold text-slate-900 text-base">4. Unggah 12 Berkas Persyaratan</h2>
                    <p class="text-xs text-slate-500">Dikelompokkan berdasarkan Calon Perempuan, Calon Laki-laki, dan Dokumen Umum KUA</p>
                </div>

                @php
                    $kelompokLabels = [
                        'calon_perempuan' => 'Calon Mempelai Perempuan',
                        'calon_laki_laki' => 'Calon Mempelai Laki-laki',
                        'umum' => 'Dokumen Umum (KUA)',
                    ];
                @endphp
                @foreach($layanan->persyaratan->groupBy('kelompok') as $kelompok => $items)
                <div class="space-y-3">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-1.5">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#5c0c16]">{{ $kelompokLabels[$kelompok] ?? ucwords(str_replace('_', ' ', $kelompok)) }}</h3>
                        <span class="text-[11px] text-slate-500">{{ $items->count() }} berkas</span>
                    </div>
                    @foreach($items as $syarat)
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
                            <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-bold flex-shrink-0">Wajib</span>
                        </div>
                        <input type="file"
                               name="dokumen[{{ $syarat->kode }}]"
                               accept="image/*,application/pdf"
                               required
                               class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:bg-[#5c0c16] file:text-white file:text-xs file:font-bold hover:file:bg-[#7a1220] cursor-pointer">
                        <p x-show="fieldError('dokumen.{{ $syarat->kode }}')" x-text="fieldError('dokumen.{{ $syarat->kode }}')" class="text-rose-600 text-[11px]"></p>
                    </div>
                    @endforeach
                </div>
                @endforeach
            </section>

            <!-- STEP 5: RINGKASAN & KIRIM -->
            <section x-show="step === 5" x-cloak x-ref="step5" x-transition.opacity.duration.150ms
                     class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-4">
                <div class="pb-3 border-b border-slate-100">
                    <h2 class="font-extrabold text-slate-900 text-base">5. Ringkasan &amp; Kirim Pengajuan</h2>
                    <p class="text-xs text-slate-500">Periksa kembali data kedua calon pengantin sebelum mengirim</p>
                </div>

                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div>
                        <span class="text-slate-400 block text-[11px]">Pemohon &amp; KUA</span>
                        <strong class="text-slate-900" x-text="form.nama || '-'"></strong>
                        <p class="text-slate-600 text-[11px]" x-text="form.kua_tujuan || '-'"></p>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Kontak Pemohon</span>
                        <strong class="text-slate-900" x-text="form.no_hp || '-'"></strong>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Calon Perempuan</span>
                        <strong class="text-slate-900" x-text="(form.perempuan_nama || '-') + (agePerempuan !== null ? ' (' + agePerempuan + ' th)' : '')"></strong>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Calon Laki-laki</span>
                        <strong class="text-slate-900" x-text="(form.laki_nama || '-') + (ageLaki !== null ? ' (' + ageLaki + ' th)' : '')"></strong>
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
    Alpine.data('dispensasiForm', () => window.simpelFormMixin({
        totalSteps: 5,
        wizardSteps: [
            { no: 1, label: 'Pemohon' },
            { no: 2, label: 'Perempuan' },
            { no: 3, label: 'Laki-laki' },
            { no: 4, label: '12 Berkas' },
            { no: 5, label: 'Kirim' },
        ],
        initialForm: {
            kua_tujuan: 'KUA Kecamatan Mlarak',
            perempuan_nama: '',
            perempuan_nik: '',
            perempuan_tgl: '',
            laki_nama: '',
            laki_nik: '',
            laki_tgl: '',
        },
        extraData: {
            calcAge(dateStr) {
                if (!dateStr || String(dateStr).length < 10) return null;
                const dob = new Date(dateStr);
                if (isNaN(dob.getTime())) return null;
                const today = new Date();
                let age = today.getFullYear() - dob.getFullYear();
                const m = today.getMonth() - dob.getMonth();
                if (m < 0 || (m === 0 && today.getDate() < dob.getDate())) age--;
                return (age >= 0 && age <= 120) ? age : null;
            },
            get agePerempuan() { return this.calcAge(this.form.perempuan_tgl); },
            get ageLaki() { return this.calcAge(this.form.laki_tgl); },
            get bothAdult() { return this.agePerempuan !== null && this.ageLaki !== null && this.agePerempuan >= 19 && this.ageLaki >= 19; },
        },
        validateStep(stepNo, ctx) {
            if (stepNo === 3 && ctx.form.perempuan_nik && ctx.form.perempuan_nik === ctx.form.laki_nik) {
                return 'NIK calon mempelai perempuan dan calon mempelai laki-laki tidak boleh sama.';
            }
            return null;
        },
        stepForField(key) {
            if (key.startsWith('dokumen.')) return 4;
            if (key.startsWith('perempuan.')) return 2;
            if (key.startsWith('laki_laki.')) return 3;
            if (['catatan_pemohon', 'setuju_data_pribadi'].includes(key)) return 5;
            return 1;
        },
        confirmTitle: 'Kirim Pengajuan Dispensasi Nikah?',
        confirmText: 'Pastikan data kedua calon pengantin dan 12 berkas persyaratan telah benar. Dokumen asli dibawa saat verifikasi di loket.',
        buildExtraNote(data) {
            return data.peringatan_usia_cukup
                ? '<p class="mt-2 text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg p-2">Catatan: Kedua calon sudah berusia &ge; 19 tahun. Berkas ditandai untuk verifikasi petugas loket.</p>'
                : '';
        },
        indexUrl: @json(route('simpel.index')),
    }));
});
</script>
@endpush

