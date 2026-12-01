@extends('layouts.simpel-pwa')

@section('title', 'Pengajuan Pindah Antar Kecamatan (PND)')

@section('content')
<div x-data="pindahForm" class="min-h-screen flex flex-col bg-slate-100 pb-28 sm:pb-32">

    @include('frontend.simpel.partials._app-header', [
        'kode' => 'PND',
        'judul' => 'Pindah Antar Kecamatan',
        'meta' => 'Dalam Kab. Ponorogo &bull; 24 Jam',
        'isWizard' => true,
        'stepsCount' => 5,
    ])

    <main class="max-w-3xl mx-auto w-full px-4 sm:px-6 pt-4 sm:pt-6 space-y-4">

        @include('frontend.simpel.partials._wizard-stepper', ['stepsCount' => 5])

        <form action="{{ route('simpel.pindah.store') }}"
              method="POST"
              enctype="multipart/form-data"
              novalidate
              x-ref="mainForm"
              @submit.prevent="submitForm($event)"
              class="space-y-4">
            @csrf

            <!-- STEP 1: DATA UMUM PEMOHON -->
            <section x-show="step === 1" x-ref="step1" x-transition.opacity.duration.150ms
                     class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-4">
                <div class="flex items-center justify-between gap-3 pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="font-extrabold text-slate-900 text-base">1. Data Umum Pemohon</h2>
                        <p class="text-xs text-slate-500">Identitas warga yang mengajukan perpindahan penduduk</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full bg-teal-50 text-teal-700 text-[10px] font-bold border border-teal-200">
                        <i class="fa-solid fa-print mr-1"></i> Otomatis F.1.03
                    </span>
                </div>

                @include('frontend.simpel.partials._pemohon-fields', [
                    'villages' => $villages,
                    'pengantarWajib' => false,
                ])
            </section>

            <!-- STEP 2: ALAMAT ASAL & TUJUAN -->
            <section x-show="step === 2" x-cloak x-ref="step2" x-transition.opacity.duration.150ms
                     class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-4">
                <div class="pb-3 border-b border-slate-100">
                    <h2 class="font-extrabold text-slate-900 text-base">2. Daerah Asal &amp; Tujuan Pindah</h2>
                    <p class="text-xs text-slate-500">Khusus perpindahan dari Kecamatan Mlarak ke kecamatan lain dalam Kabupaten Ponorogo</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nomor KK (16 Digit) *</label>
                        <input type="text" name="no_kk" x-model="form.no_kk" maxlength="16" minlength="16" pattern="[0-9]{16}" inputmode="numeric" required
                               placeholder="3502xxxxxxxxxxxx"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 font-mono focus:border-emerald-500 focus:ring-emerald-500">
                        <p x-show="fieldError('no_kk')" x-text="fieldError('no_kk')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Kepala Keluarga *</label>
                        <input type="text" name="nama_kepala_keluarga" x-model="form.nama_kepala_keluarga" maxlength="120" required
                               placeholder="Sesuai Kartu Keluarga"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                        <p x-show="fieldError('nama_kepala_keluarga')" x-text="fieldError('nama_kepala_keluarga')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>
                </div>

                <!-- Daerah Asal -->
                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 space-y-3">
                    <p class="text-xs font-extrabold text-slate-800">Daerah Asal (Kecamatan Mlarak)</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Desa Asal *</label>
                            <select name="desa_asal_id" x-model="form.desa_asal_id" required
                                    class="w-full rounded-xl border-slate-200 text-xs py-2.5 px-3 bg-white">
                                <option value="">-- Pilih Desa Asal --</option>
                                @foreach($villages as $village)
                                    <option value="{{ $village->id }}">Desa {{ $village->nama }}</option>
                                @endforeach
                            </select>
                            <p x-show="fieldError('desa_asal_id')" x-text="fieldError('desa_asal_id')" class="text-rose-600 text-[11px] mt-1"></p>
                        </div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">RT Asal</label>
                                <input type="text" name="rt_asal" maxlength="3" inputmode="numeric" placeholder="001"
                                       class="w-full rounded-xl border-slate-200 text-xs py-2.5 px-3 bg-white">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">RW Asal</label>
                                <input type="text" name="rw_asal" maxlength="3" inputmode="numeric" placeholder="001"
                                       class="w-full rounded-xl border-slate-200 text-xs py-2.5 px-3 bg-white">
                            </div>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Alamat Lengkap Asal *</label>
                            <input type="text" name="alamat_asal" maxlength="255" required placeholder="Dukuh / Jalan / No. Rumah asal"
                                   class="w-full rounded-xl border-slate-200 text-xs py-2.5 px-3 bg-white">
                            <p x-show="fieldError('alamat_asal')" x-text="fieldError('alamat_asal')" class="text-rose-600 text-[11px] mt-1"></p>
                        </div>
                    </div>
                </div>

                <!-- Daerah Tujuan -->
                <div class="rounded-2xl bg-teal-50/60 border border-teal-200 p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-extrabold text-teal-950">Daerah Tujuan (Dalam Kab. Ponorogo)</p>
                        <span class="text-[10px] font-bold text-teal-800 bg-teal-100 px-2 py-0.5 rounded-full">Antar Kecamatan</span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Kabupaten Tujuan *</label>
                            <input type="text" name="kabupaten_tujuan" x-model="form.kabupaten_tujuan" maxlength="80" required
                                   class="w-full rounded-xl border-slate-200 text-xs py-2.5 px-3 bg-white">
                            <p x-show="fieldError('kabupaten_tujuan')" x-text="fieldError('kabupaten_tujuan')" class="text-rose-600 text-[11px] mt-1"></p>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Kecamatan Tujuan *</label>
                            <input type="text" name="kecamatan_tujuan" x-model="form.kecamatan_tujuan" maxlength="80" required
                                   placeholder="Mis. Siman / Jetis / Ponorogo"
                                   class="w-full rounded-xl border-slate-200 text-xs py-2.5 px-3 bg-white">
                            <p x-show="fieldError('kecamatan_tujuan')" x-text="fieldError('kecamatan_tujuan')" class="text-rose-600 text-[11px] mt-1"></p>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Desa / Kelurahan Tujuan *</label>
                            <input type="text" name="desa_tujuan" x-model="form.desa_tujuan" maxlength="80" required
                                   placeholder="Nama desa / kelurahan tujuan"
                                   class="w-full rounded-xl border-slate-200 text-xs py-2.5 px-3 bg-white">
                            <p x-show="fieldError('desa_tujuan')" x-text="fieldError('desa_tujuan')" class="text-rose-600 text-[11px] mt-1"></p>
                        </div>
                        <div class="grid grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">RT Tujuan</label>
                                <input type="text" name="rt_tujuan" maxlength="3" inputmode="numeric" placeholder="001"
                                       class="w-full rounded-xl border-slate-200 text-xs py-2.5 px-3 bg-white">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">RW Tujuan</label>
                                <input type="text" name="rw_tujuan" maxlength="3" inputmode="numeric" placeholder="001"
                                       class="w-full rounded-xl border-slate-200 text-xs py-2.5 px-3 bg-white">
                            </div>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Alamat Lengkap Tujuan *</label>
                            <input type="text" name="alamat_tujuan" maxlength="255" required placeholder="Dukuh / Jalan / No. Rumah tujuan"
                                   class="w-full rounded-xl border-slate-200 text-xs py-2.5 px-3 bg-white">
                            <p x-show="fieldError('alamat_tujuan')" x-text="fieldError('alamat_tujuan')" class="text-rose-600 text-[11px] mt-1"></p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- STEP 3: DETAIL KEPINDAHAN & ANGGOTA -->
            <section x-show="step === 3" x-cloak x-ref="step3" x-transition.opacity.duration.150ms
                     class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-4">
                <div class="pb-3 border-b border-slate-100">
                    <h2 class="font-extrabold text-slate-900 text-base">3. Detail Kepindahan &amp; Anggota Pindah</h2>
                    <p class="text-xs text-slate-500">Data ini diisikan ke dalam Formulir F.1.03 secara otomatis</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alasan Pindah *</label>
                        <select name="alasan_pindah" required class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                            <option value="pekerjaan">Pekerjaan</option>
                            <option value="pendidikan">Pendidikan</option>
                            <option value="keamanan">Keamanan</option>
                            <option value="kesehatan">Kesehatan</option>
                            <option value="perumahan">Perumahan</option>
                            <option value="keluarga">Keluarga</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                        <p x-show="fieldError('alasan_pindah')" x-text="fieldError('alasan_pindah')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Kepindahan *</label>
                        <select name="jenis_kepindahan" x-model="form.jenis_kepindahan" required
                                class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                            <option value="kepala_keluarga">Kepala Keluarga</option>
                            <option value="kepala_keluarga_dan_seluruh_anggota">Kepala Keluarga &amp; Seluruh Anggota</option>
                            <option value="kepala_keluarga_dan_sebagian_anggota">Kepala Keluarga &amp; Sebagian Anggota</option>
                            <option value="anggota_keluarga">Anggota Keluarga</option>
                        </select>
                        <p x-show="fieldError('jenis_kepindahan')" x-text="fieldError('jenis_kepindahan')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>

                    <div x-show="['kepala_keluarga_dan_sebagian_anggota', 'anggota_keluarga'].includes(form.jenis_kepindahan)" x-cloak>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Status KK Bagi yang Tidak Pindah *</label>
                        <select name="status_kk_tidak_pindah"
                                :required="['kepala_keluarga_dan_sebagian_anggota', 'anggota_keluarga'].includes(form.jenis_kepindahan)"
                                class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                            <option value="">-- Pilih Status KK --</option>
                            <option value="numpang_kk">Numpang KK</option>
                            <option value="membuat_kk_baru">Membuat KK Baru</option>
                            <option value="nomor_kk_tetap">Nomor KK Tetap</option>
                        </select>
                        <p x-show="fieldError('status_kk_tidak_pindah')" x-text="fieldError('status_kk_tidak_pindah')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Rencana Tanggal Pindah *</label>
                        <input type="date" name="rencana_tanggal_pindah" required
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5">
                        <p x-show="fieldError('rencana_tanggal_pindah')" x-text="fieldError('rencana_tanggal_pindah')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>
                </div>

                <label class="flex items-start gap-2.5 p-3.5 rounded-2xl bg-amber-50/70 border border-amber-200 cursor-pointer text-xs">
                    <input type="checkbox" name="ada_perubahan_perkawinan" value="1" x-model="form.ada_perubahan_perkawinan"
                           class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span>Terdapat perubahan status perkawinan dalam kepindahan ini <em class="block text-[11px] text-amber-800">Jika dicentang, dokumen PND-04 (Buku Nikah/Akta Cerai) wajib diunggah.</em></span>
                </label>

                <!-- Repeater Anggota Pindah -->
                <div class="space-y-3 pt-2 border-t border-slate-100">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h3 class="text-xs font-extrabold text-slate-900">Daftar Anggota Keluarga yang Ikut Pindah *</h3>
                            <p class="text-[11px] text-slate-500">Minimal 1 orang anggota pindah wajib dicatat</p>
                        </div>
                        <button type="button" @click="addAnggota()"
                                class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer inline-flex items-center gap-1">
                            <i class="fa-solid fa-plus text-[10px]"></i> Tambah
                        </button>
                    </div>

                    <div class="space-y-2.5">
                        <template x-for="(row, idx) in anggota" :key="idx">
                            <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-3.5 grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">NIK (16 Digit) *</label>
                                    <input type="text" :name="'anggota[' + idx + '][nik]'" x-model="row.nik" maxlength="16" minlength="16" pattern="[0-9]{16}" inputmode="numeric" required
                                           placeholder="3502xxxxxxxxxxxx"
                                           class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 font-mono bg-white">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Lengkap *</label>
                                    <input type="text" :name="'anggota[' + idx + '][nama]'" x-model="row.nama" maxlength="120" required
                                           placeholder="Nama anggota"
                                           class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 bg-white">
                                </div>
                                <div class="flex items-center gap-2">
                                    <div class="flex-1">
                                        <label class="block text-[11px] font-bold text-slate-700 mb-1">Hubungan *</label>
                                        <select :name="'anggota[' + idx + '][hubungan_keluarga]'" x-model="row.hubungan_keluarga" required
                                                class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 bg-white">
                                            <option value="">-- Pilih --</option>
                                            <option value="kepala_keluarga">Kepala Keluarga</option>
                                            <option value="istri">Istri</option>
                                            <option value="suami">Suami</option>
                                            <option value="anak">Anak</option>
                                            <option value="orang_tua">Orang Tua</option>
                                            <option value="mertua">Mertua</option>
                                            <option value="famili_lain">Famili Lain</option>
                                            <option value="lainnya">Lainnya</option>
                                        </select>
                                    </div>
                                    <button type="button" x-show="anggota.length > 1" @click="removeAnggota(idx)"
                                            class="p-2 rounded-lg text-rose-600 hover:bg-rose-50 cursor-pointer" title="Hapus baris">
                                        <i class="fa-solid fa-trash-can text-xs"></i>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </section>

            <!-- STEP 4: UNGGAH BERKAS -->
            <section x-show="step === 4" x-cloak x-ref="step4" x-transition.opacity.duration.150ms
                     class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-4">
                <div class="pb-3 border-b border-slate-100">
                    <h2 class="font-extrabold text-slate-900 text-base">4. Unggah Berkas Persyaratan</h2>
                    <p class="text-xs text-slate-500">Formulir F.1.03 akan tersedia siap cetak otomatis setelah pengajuan dikirim</p>
                </div>

                <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-3.5 text-xs text-emerald-900 flex items-start gap-2.5">
                    <i class="fa-solid fa-file-invoice text-emerald-600 mt-0.5"></i>
                    <span>Berkas <strong>PND-03 (Formulir F.1.03)</strong> bersifat opsional di sini karena sistem otomatis menghasilkan F.1.03 siap cetak dari data langkah sebelumnya.</span>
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
                            <span :class="isDocRequired('{{ $syarat->kode }}') ? 'bg-rose-100 text-rose-700' : 'bg-slate-200 text-slate-600'"
                                  class="px-2 py-0.5 rounded-full text-[10px] font-bold flex-shrink-0"
                                  x-text="isDocRequired('{{ $syarat->kode }}') ? 'Wajib Diunggah' : 'Opsional / Auto'"></span>
                        </div>
                        <input type="file"
                               name="dokumen[{{ $syarat->kode }}]"
                               accept="image/*,application/pdf"
                               :required="isDocRequired('{{ $syarat->kode }}')"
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
                    <p class="text-xs text-slate-500">Periksa tujuan pindah &amp; jumlah anggota sebelum mengirim</p>
                </div>

                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div>
                        <span class="text-slate-400 block text-[11px]">Pemohon</span>
                        <strong class="text-slate-900" x-text="form.nama || '-'"></strong>
                        <p class="text-slate-500 font-mono text-[11px]" x-text="form.no_hp || '-'"></p>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Nomor KK &amp; Kepala Keluarga</span>
                        <strong class="text-slate-900 font-mono" x-text="form.no_kk || '-'"></strong>
                        <p class="text-slate-600 text-[11px]" x-text="form.nama_kepala_keluarga || '-'"></p>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Tujuan Pindah</span>
                        <strong class="text-slate-900" x-text="(form.desa_tujuan || '-') + ', Kec. ' + (form.kecamatan_tujuan || '-')"></strong>
                        <p class="text-slate-500 text-[11px]" x-text="form.kabupaten_tujuan"></p>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Anggota Pindah</span>
                        <strong class="text-emerald-700" x-text="anggota.length + ' orang anggota'"></strong>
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
    Alpine.data('pindahForm', () => window.simpelFormMixin({
        totalSteps: 5,
        wizardSteps: [
            { no: 1, label: 'Pemohon' },
            { no: 2, label: 'Asal/Tujuan' },
            { no: 3, label: 'Anggota' },
            { no: 4, label: 'Berkas' },
            { no: 5, label: 'Kirim' },
        ],
        initialForm: {
            no_kk: '',
            nama_kepala_keluarga: '',
            desa_asal_id: '',
            kabupaten_tujuan: 'Kabupaten Ponorogo',
            kecamatan_tujuan: '',
            desa_tujuan: '',
            jenis_kepindahan: 'kepala_keluarga_dan_seluruh_anggota',
            ada_perubahan_perkawinan: false,
        },
        extraData: {
            anggota: [
                { nik: '', nama: '', hubungan_keluarga: 'kepala_keluarga' },
            ],
            addAnggota() {
                this.anggota.push({ nik: '', nama: '', hubungan_keluarga: '' });
            },
            removeAnggota(idx) {
                if (this.anggota.length > 1) this.anggota.splice(idx, 1);
            },
            isDocRequired(kode) {
                if (kode === 'PND-01' || kode === 'PND-02') return true;
                if (kode === 'PND-04') return Boolean(this.form.ada_perubahan_perkawinan);
                return false;
            },
        },
        validateStep(stepNo, ctx) {
            if (stepNo === 2) {
                const kab = (ctx.form.kabupaten_tujuan || '').toLowerCase();
                const kec = (ctx.form.kecamatan_tujuan || '').trim().toLowerCase();
                if (!kab.includes('ponorogo')) {
                    return 'Layanan ini khusus pindah antar kecamatan dalam Kabupaten Ponorogo.';
                }
                if (kec === 'mlarak' || kec === 'kecamatan mlarak') {
                    return 'Kecamatan tujuan harus kecamatan lain selain Kecamatan Mlarak.';
                }
            }
            return null;
        },
        stepForField(key) {
            if (key.startsWith('dokumen.')) return 4;
            if (['alasan_pindah', 'jenis_kepindahan', 'status_kk_tidak_pindah', 'rencana_tanggal_pindah'].includes(key) || key.startsWith('anggota')) return 3;
            if (['no_kk', 'nama_kepala_keluarga', 'desa_asal_id', 'alamat_asal', 'kabupaten_tujuan', 'kecamatan_tujuan', 'desa_tujuan', 'alamat_tujuan'].includes(key)) return 2;
            if (['catatan_pemohon', 'setuju_data_pribadi'].includes(key)) return 5;
            return 1;
        },
        confirmTitle: 'Kirim Pengajuan Pindah?',
        confirmText: 'Setelah dikirim, sistem otomatis membuat Formulir F.1.03 siap cetak dari data yang Anda isi.',
        printLabel: 'Cetak Formulir F.1.03',
        indexUrl: @json(route('simpel.index')),
    }));
});
</script>
@endpush

