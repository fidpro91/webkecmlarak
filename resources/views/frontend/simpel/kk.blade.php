@extends('layouts.simpel-pwa')

@section('title', 'Pengajuan Pencetakan Kartu Keluarga (KK)')

@section('content')
<div x-data="kkForm" class="min-h-screen flex flex-col bg-slate-100 pb-28 sm:pb-32">

    @include('frontend.simpel.partials._app-header', [
        'kode' => 'KK',
        'judul' => 'Pencetakan Kartu Keluarga',
        'meta' => '24 Jam &bull; TTE Dukcapil',
        'isWizard' => true,
        'stepsCount' => 4,
    ])

    <main class="max-w-3xl mx-auto w-full px-4 sm:px-6 pt-4 sm:pt-6 space-y-4">

        @include('frontend.simpel.partials._wizard-stepper', ['stepsCount' => 4])

        <form action="{{ route('simpel.kk.store') }}"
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
                <div class="pb-3 border-b border-slate-100">
                    <h2 class="font-extrabold text-slate-900 text-base">1. Data Umum Pemohon</h2>
                    <p class="text-xs text-slate-500">Identitas warga yang mengajukan pencetakan KK</p>
                </div>

                @include('frontend.simpel.partials._pemohon-fields', [
                    'villages' => $villages,
                    'pengantarWajib' => false,
                ])
            </section>

            <!-- STEP 2: DATA KK & ANGGOTA PERUBAHAN -->
            <section x-show="step === 2" x-cloak x-ref="step2" x-transition.opacity.duration.150ms
                     class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-4">
                <div class="pb-3 border-b border-slate-100">
                    <h2 class="font-extrabold text-slate-900 text-base">2. Data Kartu Keluarga &amp; Perubahan</h2>
                    <p class="text-xs text-slate-500">Daftar syarat di langkah berikutnya menyesuaikan elemen yang Anda centang</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Kartu Keluarga (16 Digit) *</label>
                        <input type="text" name="no_kk" x-model="form.no_kk" maxlength="16" minlength="16" pattern="[0-9]{16}" inputmode="numeric" required
                               placeholder="3502xxxxxxxxxxxx"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 font-mono focus:border-emerald-500 focus:ring-emerald-500">
                        <p x-show="fieldError('no_kk')" x-text="fieldError('no_kk')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Kepala Keluarga *</label>
                        <input type="text" name="nama_kepala_keluarga" x-model="form.nama_kepala_keluarga" maxlength="120" required
                               placeholder="Nama Kepala Keluarga di KK"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                        <p x-show="fieldError('nama_kepala_keluarga')" x-text="fieldError('nama_kepala_keluarga')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Permohonan KK *</label>
                        <select name="jenis_perubahan" x-model="form.jenis_perubahan"
                                @change="if(form.jenis_perubahan !== 'kk_hilang_rusak' && anggota.length === 0) addAnggota()"
                                required
                                class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="perubahan_data">Perubahan Elemen Data</option>
                            <option value="tambah_anggota">Tambah Anggota Keluarga</option>
                            <option value="kurang_anggota">Kurang Anggota Keluarga</option>
                            <option value="pecah_kk">Pecah KK / Pisah KK</option>
                            <option value="kk_hilang_rusak">Cetak Ulang (KK Hilang / Rusak)</option>
                        </select>
                        <p x-show="fieldError('jenis_perubahan')" x-text="fieldError('jenis_perubahan')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alasan Singkat Perubahan</label>
                        <input type="text" name="alasan_perubahan" maxlength="255"
                               placeholder="Mis. Penyesuaian ijazah S1 / perkawinan tercatat"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                    </div>
                </div>

                <!-- Checklist Elemen Berubah -->
                <div class="rounded-2xl bg-sky-50/70 border border-sky-200 p-4 space-y-2.5">
                    <p class="text-xs font-extrabold text-sky-950">Checklist Elemen yang Berubah (Menentukan Berkas Wajib):</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                        <label class="flex items-start gap-2.5 bg-white rounded-xl p-2.5 border border-sky-100 cursor-pointer">
                            <input type="checkbox" name="ada_perubahan_perkawinan" value="1" x-model="form.ada_perubahan_perkawinan"
                                   class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span>Perubahan perkawinan, perceraian, atau kematian <em class="block text-[10px] text-sky-700">Mewajibkan KK-02 &amp; KK-03</em></span>
                        </label>
                        <label class="flex items-start gap-2.5 bg-white rounded-xl p-2.5 border border-sky-100 cursor-pointer">
                            <input type="checkbox" name="ada_perubahan_pendidikan" value="1" x-model="form.ada_perubahan_pendidikan"
                                   class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span>Perubahan kelahiran / tingkat pendidikan <em class="block text-[10px] text-sky-700">Mewajibkan KK-04</em></span>
                        </label>
                        <label class="flex items-start gap-2.5 bg-white rounded-xl p-2.5 border border-sky-100 cursor-pointer">
                            <input type="checkbox" name="ada_perubahan_pekerjaan" value="1" x-model="form.ada_perubahan_pekerjaan"
                                   class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span>Perubahan jenis pekerjaan (PNS/TNI/Polri/BUMN/SIUP) <em class="block text-[10px] text-sky-700">Mewajibkan KK-05</em></span>
                        </label>
                        <label class="flex items-start gap-2.5 bg-white rounded-xl p-2.5 border border-sky-100 cursor-pointer">
                            <input type="checkbox" name="ada_pindah_antar_kecamatan" value="1" x-model="form.ada_pindah_antar_kecamatan"
                                   class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                            <span>Pindah datang / antar kecamatan <em class="block text-[10px] text-sky-700">Mewajibkan KK-06</em></span>
                        </label>
                    </div>
                </div>

                <!-- Dynamic Anggota Repeater -->
                <template x-if="form.jenis_perubahan !== 'kk_hilang_rusak'">
                    <div class="space-y-3 pt-2 border-t border-slate-100">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <h3 class="text-xs font-extrabold text-slate-900">Daftar Anggota Keluarga yang Berubah *</h3>
                                <p class="text-[11px] text-slate-500">Minimal 1 baris anggota keluarga wajib diisi</p>
                            </div>
                            <button type="button" @click="addAnggota()"
                                    class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer inline-flex items-center gap-1">
                                <i class="fa-solid fa-plus text-[10px]"></i> Tambah Anggota
                            </button>
                        </div>

                        <p x-show="fieldError('anggota')" x-text="fieldError('anggota')" class="text-rose-600 text-[11px]"></p>

                        <div class="space-y-3">
                            <template x-for="(row, idx) in anggota" :key="idx">
                                <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-3">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-extrabold text-[#5c0c16]" x-text="'Anggota #' + (idx + 1)"></span>
                                        <button type="button" x-show="anggota.length > 1" @click="removeAnggota(idx)"
                                                class="text-[11px] font-bold text-rose-600 hover:text-rose-800 cursor-pointer">
                                            <i class="fa-solid fa-trash-can mr-1"></i> Hapus
                                        </button>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-700 mb-1">NIK (16 Digit) *</label>
                                            <input type="text" :name="'anggota[' + idx + '][nik]'" x-model="row.nik" maxlength="16" minlength="16" pattern="[0-9]{16}" inputmode="numeric" required
                                                   placeholder="3502xxxxxxxxxxxx"
                                                   class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 font-mono bg-white">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Lengkap *</label>
                                            <input type="text" :name="'anggota[' + idx + '][nama]'" x-model="row.nama" maxlength="120" required
                                                   placeholder="Nama anggota sesuai KTP/Akta"
                                                   class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 bg-white">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Hubungan Keluarga *</label>
                                            <select :name="'anggota[' + idx + '][hubungan_keluarga]'" x-model="row.hubungan_keluarga" required
                                                    class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 bg-white">
                                                <option value="">-- Pilih Hubungan --</option>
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
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-700 mb-1">Elemen Berubah *</label>
                                            <select :name="'anggota[' + idx + '][elemen_berubah]'" x-model="row.elemen_berubah" required
                                                    class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 bg-white">
                                                <option value="">-- Pilih Elemen --</option>
                                                <option value="status_perkawinan">Status Perkawinan</option>
                                                <option value="pendidikan">Pendidikan Terakhir</option>
                                                <option value="pekerjaan">Jenis Pekerjaan</option>
                                                <option value="nama">Nama / Ejaan</option>
                                                <option value="tanggal_lahir">Tanggal Lahir</option>
                                                <option value="alamat">Alamat</option>
                                                <option value="lainnya">Lainnya</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-700 mb-1">
                                                Nilai Lama <span x-show="form.jenis_perubahan === 'perubahan_data'">*</span>
                                            </label>
                                            <input type="text" :name="'anggota[' + idx + '][nilai_lama]'" x-model="row.nilai_lama" maxlength="150"
                                                   :required="form.jenis_perubahan === 'perubahan_data'"
                                                   placeholder="Tercatat pada KK sebelumnya"
                                                   class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 bg-white">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold text-slate-700 mb-1">
                                                Nilai Baru <span x-show="form.jenis_perubahan === 'perubahan_data'">*</span>
                                            </label>
                                            <input type="text" :name="'anggota[' + idx + '][nilai_baru]'" x-model="row.nilai_baru" maxlength="150"
                                                   :required="form.jenis_perubahan === 'perubahan_data'"
                                                   placeholder="Data baru yang dimohonkan"
                                                   class="w-full rounded-xl border-slate-200 text-xs py-2 px-3 bg-white">
                                            <p x-show="fieldError('anggota.' + idx + '.nilai_baru')" x-text="fieldError('anggota.' + idx + '.nilai_baru')" class="text-rose-600 text-[11px] mt-1"></p>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </section>

            <!-- STEP 3: UNGGAH BERKAS PERSYARATAN -->
            <section x-show="step === 3" x-cloak x-ref="step3" x-transition.opacity.duration.150ms
                     class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-4">
                <div class="pb-3 border-b border-slate-100">
                    <h2 class="font-extrabold text-slate-900 text-base">3. Unggah Berkas Persyaratan</h2>
                    <p class="text-xs text-slate-500">Format PDF, JPG, atau PNG maks. 2 MB per berkas. Berkas wajib menyesuaikan pilihan Anda.</p>
                </div>

                <div class="space-y-3">
                    @foreach($layanan->persyaratan as $syarat)
                    <div class="p-3.5 rounded-2xl border bg-slate-50/60 space-y-2 transition"
                         :class="isDocRequired('{{ $syarat->kode }}') ? 'border-emerald-300 bg-emerald-50/30' : 'border-slate-200'">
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
                                  x-text="isDocRequired('{{ $syarat->kode }}') ? 'Wajib Diunggah' : 'Opsional'"></span>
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

            <!-- STEP 4: RINGKASAN & KIRIM -->
            <section x-show="step === 4" x-cloak x-ref="step4" x-transition.opacity.duration.150ms
                     class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-4">
                <div class="pb-3 border-b border-slate-100">
                    <h2 class="font-extrabold text-slate-900 text-base">4. Ringkasan &amp; Kirim Pengajuan</h2>
                    <p class="text-xs text-slate-500">Periksa kembali data sebelum mengirim permohonan pencetakan KK</p>
                </div>

                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div>
                        <span class="text-slate-400 block text-[11px]">Pemohon</span>
                        <strong class="text-slate-900" x-text="form.nama || '-'"></strong>
                        <p class="text-slate-500 font-mono text-[11px]" x-text="form.nik || '-'"></p>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">No. HP / WhatsApp</span>
                        <strong class="text-slate-900" x-text="form.no_hp || '-'"></strong>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Nomor KK &amp; Kepala Keluarga</span>
                        <strong class="text-slate-900 font-mono" x-text="form.no_kk || '-'"></strong>
                        <p class="text-slate-600 text-[11px]" x-text="form.nama_kepala_keluarga || '-'"></p>
                    </div>
                    <div>
                        <span class="text-slate-400 block text-[11px]">Jenis &amp; Jumlah Anggota</span>
                        <strong class="text-slate-900" x-text="form.jenis_perubahan.replaceAll('_', ' ')"></strong>
                        <p class="text-slate-500 text-[11px]" x-text="form.jenis_perubahan === 'kk_hilang_rusak' ? 'Cetak ulang tanpa rincian baris' : (anggota.length + ' anggota dicatat')"></p>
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
    Alpine.data('kkForm', () => window.simpelFormMixin({
        totalSteps: 4,
        wizardSteps: [
            { no: 1, label: 'Pemohon' },
            { no: 2, label: 'Data KK' },
            { no: 3, label: 'Berkas' },
            { no: 4, label: 'Kirim' },
        ],
        initialForm: {
            no_kk: '',
            nama_kepala_keluarga: '',
            jenis_perubahan: 'perubahan_data',
            ada_perubahan_perkawinan: false,
            ada_perubahan_pendidikan: false,
            ada_perubahan_pekerjaan: false,
            ada_pindah_antar_kecamatan: false,
        },
        extraData: {
            anggota: [
                { nik: '', nama: '', hubungan_keluarga: '', elemen_berubah: '', nilai_lama: '', nilai_baru: '' },
            ],
            addAnggota() {
                this.anggota.push({ nik: '', nama: '', hubungan_keluarga: '', elemen_berubah: '', nilai_lama: '', nilai_baru: '' });
            },
            removeAnggota(idx) {
                if (this.anggota.length > 1) this.anggota.splice(idx, 1);
            },
            isDocRequired(kode) {
                if (kode === 'KK-01') return true;
                if (kode === 'KK-02' || kode === 'KK-03') return Boolean(this.form.ada_perubahan_perkawinan);
                if (kode === 'KK-04') return Boolean(this.form.ada_perubahan_pendidikan);
                if (kode === 'KK-05') return Boolean(this.form.ada_perubahan_pekerjaan);
                if (kode === 'KK-06') return Boolean(this.form.ada_pindah_antar_kecamatan);
                return false;
            },
        },
        validateStep(stepNo, ctx) {
            if (stepNo === 2 && ctx.form.jenis_perubahan === 'perubahan_data') {
                for (let i = 0; i < ctx.anggota.length; i++) {
                    const lama = (ctx.anggota[i].nilai_lama || '').trim();
                    const baru = (ctx.anggota[i].nilai_baru || '').trim();
                    if (!lama || !baru || lama === baru) {
                        return 'Pada anggota #' + (i + 1) + ', nilai lama dan nilai baru wajib diisi dan harus berbeda.';
                    }
                }
            }
            return null;
        },
        stepForField(key) {
            if (key.startsWith('dokumen.')) return 3;
            if (['no_kk', 'nama_kepala_keluarga', 'jenis_perubahan', 'alasan_perubahan'].includes(key) || key.startsWith('anggota')) return 2;
            if (['catatan_pemohon', 'setuju_data_pribadi'].includes(key)) return 4;
            return 1;
        },
        confirmTitle: 'Kirim Pengajuan Kartu Keluarga?',
        confirmText: 'Pastikan data KK, anggota perubahan, dan berkas unggahan sudah sesuai. KK asli dibawa saat verifikasi di loket.',
        indexUrl: @json(route('simpel.index')),
    }));
});
</script>
@endpush
