@extends('layouts.simpel-pwa')

@section('title', 'Pengajuan Pencatatan Kelahiran (KLH)')

@section('content')
<div x-data="kelahiranForm"
     class="min-h-screen flex flex-col bg-slate-100 pb-28 sm:pb-32">

    @include('frontend.simpel.partials._app-header', [
        'kode' => 'KLH',
        'judul' => 'Pencatatan Kelahiran',
        'meta' => '24 Jam &bull; TTE Dukcapil',
        'isWizard' => true,
        'stepsCount' => 5,
    ])

    <main class="max-w-3xl mx-auto w-full px-4 sm:px-6 pt-4 sm:pt-6 space-y-4">

        <!-- WIZARD STEPPER HEADER -->
        <div class="bg-white rounded-2xl p-3.5 sm:p-4 border border-slate-200/90 shadow-sm space-y-3">
            <div class="grid grid-cols-5 gap-1.5">
                <template x-for="item in wizardSteps" :key="item.no">
                    <button type="button"
                            @click="goToStep(item.no)"
                            class="flex flex-col items-center text-center gap-1 group cursor-pointer focus:outline-none">
                        <span :class="step === item.no
                                ? 'bg-[#5c0c16] text-amber-300 ring-4 ring-rose-100'
                                : (step > item.no ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-500')"
                              class="w-8 h-8 rounded-full text-xs font-extrabold flex items-center justify-center transition-all">
                            <i x-show="step > item.no" class="fa-solid fa-check text-[11px]"></i>
                            <span x-show="step <= item.no" x-text="item.no"></span>
                        </span>
                        <span :class="step === item.no ? 'text-[#5c0c16] font-extrabold' : (step > item.no ? 'text-emerald-700 font-bold' : 'text-slate-400 font-medium')"
                              class="text-[10px] sm:text-[11px] leading-tight truncate max-w-full"
                              x-text="item.label"></span>
                    </button>
                </template>
            </div>
            <!-- Progress Bar -->
            <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                <div class="h-full bg-gradient-to-r from-[#5c0c16] to-emerald-600 rounded-full transition-all duration-300"
                     :style="'width: ' + (step * 20) + '%'"></div>
            </div>
        </div>

        <form action="{{ route('simpel.kelahiran.store') }}"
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
                    <p class="text-xs text-slate-500">Identitas warga yang mengajukan permohonan</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">NIK Pemohon (16 Digit) *</label>
                        <input type="text" name="nik" x-model="form.nik" maxlength="16" minlength="16" pattern="[0-9]{16}" inputmode="numeric" required
                               placeholder="3502xxxxxxxxxxxx"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 font-mono focus:border-emerald-500 focus:ring-emerald-500">
                        <p x-show="fieldError('nik')" x-text="fieldError('nik')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap Sesuai KTP *</label>
                        <input type="text" name="nama" x-model="form.nama" maxlength="120" required
                               placeholder="Nama lengkap sesuai KTP"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                        <p x-show="fieldError('nama')" x-text="fieldError('nama')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nomor HP / WhatsApp Aktif *</label>
                        <input type="tel" name="no_hp" x-model="form.no_hp" maxlength="20" required
                               placeholder="0812xxxxxxxx"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                        <p x-show="fieldError('no_hp')" x-text="fieldError('no_hp')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Email (Opsional)</label>
                        <input type="email" name="email" maxlength="120"
                               placeholder="nama@email.com"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Desa Domisili *</label>
                        <select name="desa_pilihan" x-model="desaPilihan" required
                                class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">-- Pilih Desa di Kecamatan Mlarak --</option>
                            @foreach($villages as $village)
                                <option value="{{ $village->id }}">{{ $village->nama }}</option>
                            @endforeach
                            <option value="luar_mlarak">Di luar Kecamatan Mlarak</option>
                        </select>
                        <p x-show="fieldError('desa_pilihan')" x-text="fieldError('desa_pilihan')" class="text-rose-600 text-[11px] mt-1"></p>
                    </div>

                    <div x-show="desaPilihan === 'luar_mlarak'" x-cloak>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Desa / Kecamatan Asal *</label>
                        <input type="text" name="desa_lain" maxlength="100" :required="desaPilihan === 'luar_mlarak'"
                               placeholder="Contoh: Desa Pulung, Kec. Pulung"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Hubungan dengan Subjek Layanan *</label>
                        <select name="hubungan_pemohon" required
                                class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="keluarga">Keluarga (Orang Tua / Wali)</option>
                            <option value="diri_sendiri">Diri Sendiri</option>
                            <option value="kuasa">Kuasa</option>
                            <option value="perangkat_desa">Perangkat Desa</option>
                        </select>
                    </div>

                    <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-6 gap-3">
                        <div class="sm:col-span-4">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Alamat (Jalan / Dusun / Dukuh) *</label>
                            <input type="text" name="alamat" maxlength="255" required
                                   placeholder="Jl. Raya / Dusun..."
                                   class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">RT</label>
                            <input type="text" name="rt" maxlength="3" inputmode="numeric" placeholder="001"
                                   class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">RW</label>
                            <input type="text" name="rw" maxlength="3" inputmode="numeric" placeholder="002"
                                   class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Desa Penerbit Pengantar (Opsional)</label>
                        <select name="desa_pengantar_id"
                                class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">-- Pilih Desa --</option>
                            @foreach($villages as $village)
                                <option value="{{ $village->id }}">{{ $village->nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">No. Surat Pengantar</label>
                            <input type="text" name="no_surat_pengantar_desa" maxlength="60" placeholder="Opsional"
                                   class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tgl. Pengantar</label>
                            <input type="date" name="tanggal_surat_pengantar" max="{{ date('Y-m-d') }}"
                                   class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                    </div>
                </div>
            </section>

            <!-- STEP 2: DATA KELAHIRAN BAYI -->
            <section x-show="step === 2" x-cloak x-ref="step2" x-transition.opacity.duration.150ms
                     class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-4">
                <div class="pb-3 border-b border-slate-100">
                    <h2 class="font-extrabold text-slate-900 text-base">2. Data Kelahiran Bayi</h2>
                    <p class="text-xs text-slate-500">Isi sesuai surat keterangan kelahiran dari bidan / rumah sakit</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap Bayi *</label>
                        <input type="text" name="nama_bayi" x-model="form.nama_bayi" maxlength="120" required
                               placeholder="Nama lengkap bayi"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Kelamin *</label>
                        <select name="jenis_kelamin" required
                                class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">-- Pilih --</option>
                            <option value="L">Laki-laki (L)</option>
                            <option value="P">Perempuan (P)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tempat Lahir (Kabupaten/Kota) *</label>
                        <input type="text" name="tempat_lahir" maxlength="80" required
                               placeholder="Contoh: Ponorogo"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Lahir *</label>
                            <input type="date" name="tanggal_lahir" x-model="tanggalLahir" max="{{ date('Y-m-d') }}" required
                                   class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Jam Lahir</label>
                            <input type="time" name="jam_lahir"
                                   class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                    </div>

                    <!-- Alert Batas Usia 12 Bulan -->
                    <div x-show="isOverAge" x-cloak class="sm:col-span-2 rounded-2xl bg-amber-50 border border-amber-200 p-3 text-xs text-amber-900 flex items-start gap-2.5">
                        <i class="fa-solid fa-triangle-exclamation text-amber-600 mt-0.5"></i>
                        <span>Usia bayi melebihi batas standar SPP 0–1 tahun (12 bulan). Pengajuan tetap dapat dikirim dan ditandai <strong>Perlu Keputusan Petugas</strong>.</span>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Anak Ke- *</label>
                            <input type="number" name="anak_ke" min="1" max="30" required value="1"
                                   class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Berat (gr)</label>
                            <input type="number" name="berat_gram" min="300" max="8000" placeholder="3200"
                                   class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Panjang (cm)</label>
                            <input type="number" name="panjang_cm" min="20" max="80" placeholder="49"
                                   class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tempat Dilahirkan *</label>
                            <select name="tempat_dilahirkan" required
                                    class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="rumah_sakit">Rumah Sakit</option>
                                <option value="puskesmas">Puskesmas</option>
                                <option value="praktik_bidan">Praktik Bidan</option>
                                <option value="rumah">Rumah</option>
                                <option value="lainnya">Lainnya</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Penolong *</label>
                            <select name="penolong_kelahiran" required
                                    class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                                <option value="dokter">Dokter</option>
                                <option value="bidan">Bidan</option>
                                <option value="dukun">Dukun</option>
                                <option value="lainnya">Lainnya</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">No. Surat Bidan/RS (Opsional)</label>
                        <input type="text" name="no_surat_nakes" maxlength="60" placeholder="Nomor surat kelahiran nakes"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tgl. Surat Bidan/RS (Opsional)</label>
                        <input type="date" name="tanggal_surat_nakes" max="{{ date('Y-m-d') }}"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                    </div>
                </div>
            </section>

            <!-- STEP 3: DATA ORANG TUA & 2 SAKSI -->
            <section x-show="step === 3" x-cloak x-ref="step3" x-transition.opacity.duration.150ms
                     class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-4">
                <div class="pb-3 border-b border-slate-100">
                    <h2 class="font-extrabold text-slate-900 text-base">3. Data Orang Tua &amp; 2 Saksi</h2>
                    <p class="text-xs text-slate-500">Nomor KK orang tua, identitas ibu/ayah, serta 2 saksi berbeda</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nomor KK Orang Tua (16 Digit) *</label>
                        <input type="text" name="no_kk" maxlength="16" minlength="16" pattern="[0-9]{16}" inputmode="numeric" required
                               placeholder="3502xxxxxxxxxxxx"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 font-mono focus:border-emerald-500 focus:ring-emerald-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Status Perkawinan Orang Tua *</label>
                        <select name="status_perkawinan_ortu" x-model="statusPerkawinan" required
                                class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="tercatat">Tercatat (Memiliki Buku/Akta Nikah)</option>
                            <option value="belum_tercatat">Belum Tercatat</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Ibu Kandung *</label>
                        <input type="text" name="nama_ibu" x-model="form.nama_ibu" maxlength="120" required
                               placeholder="Nama lengkap ibu sesuai KTP/KK"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">NIK Ibu (16 Digit) *</label>
                        <input type="text" name="nik_ibu" maxlength="16" minlength="16" pattern="[0-9]{16}" inputmode="numeric" required
                               placeholder="3502xxxxxxxxxxxx"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 font-mono focus:border-emerald-500 focus:ring-emerald-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            Nama Ayah <span x-show="statusPerkawinan === 'tercatat'">*</span>
                        </label>
                        <input type="text" name="nama_ayah" x-model="form.nama_ayah" maxlength="120" :required="statusPerkawinan === 'tercatat'"
                               placeholder="Nama lengkap ayah sesuai KTP/KK"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">
                            NIK Ayah (16 Digit) <span x-show="statusPerkawinan === 'tercatat'">*</span>
                        </label>
                        <input type="text" name="nik_ayah" maxlength="16" minlength="16" pattern="[0-9]{16}" inputmode="numeric" :required="statusPerkawinan === 'tercatat'"
                               placeholder="3502xxxxxxxxxxxx"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 font-mono focus:border-emerald-500 focus:ring-emerald-500">
                    </div>

                    <div x-show="statusPerkawinan === 'tercatat'" class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Akta / Buku Nikah *</label>
                        <input type="text" name="no_akta_perkawinan" maxlength="60" :required="statusPerkawinan === 'tercatat'"
                               placeholder="Nomor buku nikah / akta perkawinan orang tua"
                               class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                    </div>

                    <div class="sm:col-span-2 pt-3 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Saksi 1 *</label>
                            <input type="text" name="saksi1_nama" maxlength="120" required placeholder="Nama saksi pertama"
                                   class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">NIK Saksi 1 (16 Digit) *</label>
                            <input type="text" name="saksi1_nik" x-model="form.saksi1_nik" maxlength="16" minlength="16" pattern="[0-9]{16}" inputmode="numeric" required placeholder="3502xxxxxxxxxxxx"
                                   class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 font-mono focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Saksi 2 *</label>
                            <input type="text" name="saksi2_nama" maxlength="120" required placeholder="Nama saksi kedua"
                                   class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">NIK Saksi 2 (16 Digit, Berbeda) *</label>
                            <input type="text" name="saksi2_nik" x-model="form.saksi2_nik" maxlength="16" minlength="16" pattern="[0-9]{16}" inputmode="numeric" required placeholder="3502xxxxxxxxxxxx"
                                   class="w-full rounded-xl border-slate-200 text-xs sm:text-sm py-2.5 px-3.5 font-mono focus:border-emerald-500 focus:ring-emerald-500">
                        </div>
                    </div>
                </div>
            </section>

            <!-- STEP 4: UNGGAH BERKAS PERSYARATAN -->
            <section x-show="step === 4" x-cloak x-ref="step4" x-transition.opacity.duration.150ms
                     class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-4">
                <div class="pb-3 border-b border-slate-100">
                    <h2 class="font-extrabold text-slate-900 text-base">4. Unggah Berkas Persyaratan</h2>
                    <p class="text-xs text-slate-500">Format PDF / JPG / PNG • Maksimal 2 MB per berkas</p>
                </div>

                <div class="space-y-3">
                    @foreach($layanan->persyaratan as $syarat)
                        @php
                            $isConditionallyRequired = $syarat->kode === 'KLH-05';
                        @endphp
                        <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-2">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div class="flex items-start gap-2">
                                    <span class="px-2 py-0.5 rounded-md bg-white border border-slate-200 text-slate-700 font-mono text-[10px] font-extrabold mt-0.5">
                                        {{ $syarat->kode }}
                                    </span>
                                    <div>
                                        <p class="text-xs sm:text-sm font-bold text-slate-900">{{ $syarat->nama }}</p>
                                        @if($syarat->keterangan)
                                            <p class="text-[11px] text-slate-500 mt-0.5">{{ $syarat->keterangan }}</p>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex items-center gap-1.5 flex-shrink-0">
                                    @if($syarat->perlu_asli_di_loket)
                                        <span class="px-2 py-0.5 rounded-full bg-sky-100 text-sky-800 text-[10px] font-bold">Asli di Loket</span>
                                    @endif

                                    @if($syarat->wajib)
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">Wajib</span>
                                    @elseif($isConditionallyRequired)
                                        <span :class="statusPerkawinan === 'tercatat' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-600'"
                                              class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                              x-text="statusPerkawinan === 'tercatat' ? 'Wajib (Tercatat)' : 'Opsional'"></span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">Opsional / Cetak Sistem</span>
                                    @endif
                                </div>
                            </div>

                            <input type="file"
                                   name="dokumen[{{ $syarat->kode }}]"
                                   accept=".pdf,.jpg,.jpeg,.png"
                                   @if($syarat->wajib) required
                                   @elseif($isConditionallyRequired) :required="statusPerkawinan === 'tercatat'"
                                   @endif
                                   @change="onFileChange('{{ $syarat->kode }}', $event)"
                                   class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-600 file:text-white hover:file:bg-emerald-700 cursor-pointer">

                            <p x-show="fileNames['{{ $syarat->kode }}']" x-cloak class="text-[11px] font-semibold text-emerald-700">
                                <i class="fa-solid fa-file-circle-check mr-1"></i>
                                <span x-text="fileNames['{{ $syarat->kode }}']"></span>
                            </p>
                        </div>
                    @endforeach
                </div>
            </section>

            <!-- STEP 5: RINGKASAN & PERSETUJUAN KIRIM -->
            <section x-show="step === 5" x-cloak x-ref="step5" x-transition.opacity.duration.150ms
                     class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/90 shadow-sm space-y-4">
                <div class="pb-3 border-b border-slate-100">
                    <h2 class="font-extrabold text-slate-900 text-base">5. Ringkasan &amp; Konfirmasi Pengajuan</h2>
                    <p class="text-xs text-slate-500">Periksa ringkasan isian sebelum mengirim permohonan</p>
                </div>

                <!-- Ringkasan Singkat -->
                <div class="rounded-2xl bg-slate-50 border border-slate-200/80 p-4 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div>
                        <span class="text-slate-400 block">Pemohon</span>
                        <strong class="text-slate-900" x-text="form.nama || '-'"></strong>
                        <span class="text-slate-500 block font-mono" x-text="form.no_hp || '-'"></span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Nama Bayi &amp; Tgl. Lahir</span>
                        <strong class="text-slate-900" x-text="form.nama_bayi || '-'"></strong>
                        <span class="text-slate-500 block" x-text="tanggalLahir || '-'"></span>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Orang Tua</span>
                        <strong class="text-slate-900" x-text="(form.nama_ibu || '-') + (form.nama_ayah ? ' / ' + form.nama_ayah : '')"></strong>
                    </div>
                    <div>
                        <span class="text-slate-400 block">Berkas Diunggah</span>
                        <strong class="text-emerald-700" x-text="Object.keys(fileNames).length + ' berkas siap unggah'"></strong>
                    </div>
                </div>

                <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-3.5 text-xs text-emerald-900 flex items-start gap-2.5">
                    <i class="fa-solid fa-print text-emerald-600 mt-0.5"></i>
                    <span>Setelah dikirim, sistem otomatis membuatkan <strong>Formulir F2-01 siap cetak</strong> dan menerbitkan Nomor Registrasi serta Kode Lacak.</span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Tambahan untuk Petugas (Opsional)</label>
                    <textarea name="catatan_pemohon" rows="2" maxlength="1000"
                              placeholder="Tulis catatan tambahan bila diperlukan..."
                              class="w-full rounded-xl border-slate-200 text-xs sm:text-sm p-3 focus:border-emerald-500 focus:ring-emerald-500"></textarea>
                </div>

                <label class="flex items-start gap-3 p-4 rounded-2xl bg-slate-50 border border-slate-200 cursor-pointer">
                    <input type="checkbox" name="setuju_data_pribadi" value="1" required
                           class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span class="text-xs text-slate-700 leading-relaxed">
                        Saya menyatakan data yang diisikan benar dan <strong>menyetujui pemrosesan data pribadi</strong> untuk keperluan layanan Pencatatan Kelahiran di Kecamatan Mlarak sesuai ketentuan pelindungan data pribadi. *
                    </span>
                </label>
            </section>
        </form>
    </main>

    @include('frontend.simpel.partials._wizard-footer')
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
    Alpine.data('kelahiranForm', () => ({
        step: 1,
        totalSteps: 5,
        wizardSteps: [
            { no: 1, label: 'Pemohon' },
            { no: 2, label: 'Data Bayi' },
            { no: 3, label: 'Ortu & Saksi' },
            { no: 4, label: 'Berkas' },
            { no: 5, label: 'Kirim' },
        ],
        desaPilihan: @json(old('desa_pilihan', '')),
        statusPerkawinan: @json(old('status_perkawinan_ortu', 'tercatat')),
        tanggalLahir: @json(old('tanggal_lahir', '')),
        form: {
            nik: @json(old('nik', '')),
            nama: @json(old('nama', '')),
            no_hp: @json(old('no_hp', '')),
            nama_bayi: @json(old('nama_bayi', '')),
            nama_ibu: @json(old('nama_ibu', '')),
            nama_ayah: @json(old('nama_ayah', '')),
            saksi1_nik: @json(old('saksi1_nik', '')),
            saksi2_nik: @json(old('saksi2_nik', '')),
        },
        submitting: false,
        errors: {},
        fileNames: {},
        get isOverAge() {
            if (!this.tanggalLahir) return false;
            const birth = new Date(this.tanggalLahir);
            const now = new Date();
            const months = (now.getFullYear() - birth.getFullYear()) * 12 + (now.getMonth() - birth.getMonth());
            return months > 12;
        },
        onFileChange(kode, event) {
            const file = event.target.files[0];
            if (!file) {
                delete this.fileNames[kode];
                return;
            }
            const sizeKb = Math.round(file.size / 1024);
            if (sizeKb > 2048) {
                event.target.value = '';
                delete this.fileNames[kode];
                Swal.fire({
                    title: 'Ukuran Berkas Terlalu Besar',
                    text: 'Maksimal ukuran per berkas adalah 2 MB (2048 KB).',
                    icon: 'warning',
                    confirmButtonColor: '#5c0c16',
                });
                return;
            }
            this.fileNames[kode] = file.name + ' (' + (sizeKb >= 1024 ? (sizeKb / 1024).toFixed(2) + ' MB' : sizeKb + ' KB') + ')';
        },
        fieldError(name) {
            return this.errors[name] ? this.errors[name][0] : null;
        },
        validateStep(targetStep) {
            const container = this.$refs['step' + targetStep];
            if (!container) return true;

            const controls = container.querySelectorAll('input, select, textarea');
            for (const el of controls) {
                if (el.offsetParent === null) continue;
                if (!el.checkValidity()) {
                    el.reportValidity();
                    return false;
                }
            }

            if (targetStep === 3 && this.form.saksi1_nik && this.form.saksi1_nik === this.form.saksi2_nik) {
                Swal.fire({
                    title: 'NIK Saksi Tidak Boleh Sama',
                    text: 'Saksi 1 dan Saksi 2 harus dua orang yang berbeda.',
                    icon: 'warning',
                    confirmButtonColor: '#5c0c16',
                });
                return false;
            }

            return true;
        },
        nextStep() {
            if (!this.validateStep(this.step)) return;
            if (this.step < 5) {
                this.step++;
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },
        prevStep() {
            if (this.step > 1) {
                this.step--;
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },
        goToStep(target) {
            if (target === this.step) return;
            if (target < this.step) {
                this.step = target;
                window.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }
            for (let s = this.step; s < target; s++) {
                this.step = s;
                if (!this.validateStep(s)) return;
            }
            this.step = target;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        stepForField(field) {
            if (['nik', 'nama', 'no_hp', 'email', 'desa_pilihan', 'desa_lain', 'alamat', 'rt', 'rw', 'hubungan_pemohon', 'desa_pengantar_id', 'no_surat_pengantar_desa', 'tanggal_surat_pengantar'].includes(field)) return 1;
            if (['nama_bayi', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'jam_lahir', 'anak_ke', 'berat_gram', 'panjang_cm', 'tempat_dilahirkan', 'penolong_kelahiran', 'no_surat_nakes', 'tanggal_surat_nakes'].includes(field)) return 2;
            if (['no_kk', 'status_perkawinan_ortu', 'nama_ibu', 'nik_ibu', 'nama_ayah', 'nik_ayah', 'no_akta_perkawinan', 'saksi1_nama', 'saksi1_nik', 'saksi2_nama', 'saksi2_nik'].includes(field)) return 3;
            if (field.startsWith('dokumen')) return 4;
            return 5;
        },
        async submitForm(event) {
            const formEl = event.target;

            for (let s = 1; s <= 5; s++) {
                this.step = s;
                await this.$nextTick();
                if (!this.validateStep(s)) return;
            }

            const confirm = await Swal.fire({
                title: 'Kirim Pengajuan Kelahiran?',
                html: '<p class="text-sm text-slate-600">Pastikan data identitas pemohon, bayi, orang tua, saksi, dan berkas unggahan sudah benar. Dokumen asli wajib dibawa saat verifikasi di loket.</p>',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#059669',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Ya, Kirim Pengajuan',
                cancelButtonText: 'Periksa Kembali',
                reverseButtons: true,
            });

            if (!confirm.isConfirmed) return;

            this.submitting = true;
            this.errors = {};

            Swal.fire({
                title: 'Mengirim Pengajuan...',
                text: 'Mohon tunggu, berkas sedang diunggah.',
                allowOutsideClick: false,
                allowEscapeKey: false,
                didOpen: () => Swal.showLoading(),
            });

            try {
                const formData = new FormData(formEl);
                const res = await fetch(formEl.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                    body: formData,
                });

                const json = await res.json();

                if (!res.ok) {
                    this.errors = json.errors || {};
                    const firstKey = Object.keys(this.errors)[0];
                    if (firstKey) {
                        this.step = this.stepForField(firstKey);
                    }
                    const firstErr = Object.values(this.errors).flat()[0] || json.message || 'Gagal mengirim pengajuan.';
                    await Swal.fire({
                        title: 'Periksa Isian Formulir',
                        text: firstErr,
                        icon: 'error',
                        confirmButtonColor: '#5c0c16',
                    });
                    return;
                }

                const data = json.data;
                const extraNote = data.melewati_batas_usia
                    ? '<p class="mt-2 text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg p-2">Catatan: Usia anak melebihi 12 bulan. Berkas tetap diterima dan ditandai untuk keputusan petugas.</p>'
                    : '';

                const result = await Swal.fire({
                    title: 'Pengajuan Berhasil Dikirim!',
                    icon: 'success',
                    html: `
                        <div class="text-left space-y-2 text-sm">
                            <p class="text-slate-600">Simpan nomor registrasi dan kode lacak berikut untuk memantau progres berkas Anda:</p>
                            <div class="bg-slate-100 rounded-xl p-3 font-mono text-xs space-y-1">
                                <div><span class="text-slate-500">No. Registrasi:</span> <strong class="text-slate-900">${data.nomor_registrasi}</strong></div>
                                <div><span class="text-slate-500">Kode Lacak:</span> <strong class="text-emerald-700">${data.kode_lacak}</strong></div>
                            </div>
                            ${extraNote}
                        </div>
                    `,
                    showDenyButton: true,
                    showCancelButton: true,
                    confirmButtonColor: '#059669',
                    denyButtonColor: '#5c0c16',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Cetak Formulir F2-01',
                    denyButtonText: 'Lacak Berkas',
                    cancelButtonText: 'Kembali ke Simpel',
                });

                if (result.isConfirmed) {
                    window.open(data.print_url, '_blank');
                    window.location.href = data.track_url;
                } else if (result.isDenied) {
                    window.location.href = data.track_url;
                } else {
                    window.location.href = @json(route('simpel.index'));
                }
            } catch (err) {
                await Swal.fire({
                    title: 'Terjadi Kesalahan Jaringan',
                    text: 'Tidak dapat terhubung ke server. Silakan coba beberapa saat lagi.',
                    icon: 'error',
                    confirmButtonColor: '#5c0c16',
                });
            } finally {
                this.submitting = false;
            }
        },
    }));
});
</script>
@endpush
