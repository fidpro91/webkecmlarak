<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Detail KK & Anggota KK Perubahan
        Schema::create('detail_kk', function (Blueprint $table) {
            $table->foreignId('permohonan_id')->primary()->constrained('permohonan')->cascadeOnDelete();
            $table->string('no_kk', 512);
            $table->string('nama_kepala_keluarga', 120);
            $table->enum('jenis_perubahan', ['perubahan_data', 'tambah_anggota', 'kurang_anggota', 'pecah_kk', 'kk_hilang_rusak']);
            $table->string('alasan_perubahan', 255)->nullable();
            $table->boolean('ada_perubahan_perkawinan')->default(false);
            $table->boolean('ada_perubahan_pendidikan')->default(false);
            $table->boolean('ada_perubahan_pekerjaan')->default(false);
            $table->boolean('ada_pindah_antar_kecamatan')->default(false);
            $table->timestamps();
        });

        Schema::create('anggota_kk_perubahan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_id')->constrained('permohonan')->cascadeOnDelete();
            $table->string('nik', 512);
            $table->string('nama', 120);
            $table->enum('hubungan_keluarga', ['kepala_keluarga', 'istri', 'suami', 'anak', 'orang_tua', 'mertua', 'famili_lain', 'lainnya']);
            $table->enum('elemen_berubah', ['status_perkawinan', 'pendidikan', 'pekerjaan', 'nama', 'tanggal_lahir', 'alamat', 'lainnya']);
            $table->string('nilai_lama', 150)->nullable();
            $table->string('nilai_baru', 150)->nullable();
            $table->timestamps();

            $table->index('permohonan_id', 'idx_anggota_kk');
        });

        // 2. Detail Pindah Antar Kecamatan & Anggota Pindah
        Schema::create('detail_pindah', function (Blueprint $table) {
            $table->foreignId('permohonan_id')->primary()->constrained('permohonan')->cascadeOnDelete();
            $table->string('no_kk', 512);
            $table->string('nama_kepala_keluarga', 120);
            $table->foreignId('desa_asal_id')->constrained('villages')->restrictOnDelete();
            $table->string('alamat_asal', 255);
            $table->char('rt_asal', 3)->nullable();
            $table->char('rw_asal', 3)->nullable();
            $table->string('kabupaten_tujuan', 80)->default('Ponorogo');
            $table->string('kecamatan_tujuan', 80);
            $table->string('desa_tujuan', 80);
            $table->string('alamat_tujuan', 255);
            $table->char('rt_tujuan', 3)->nullable();
            $table->char('rw_tujuan', 3)->nullable();
            $table->enum('alasan_pindah', ['pekerjaan', 'pendidikan', 'keamanan', 'kesehatan', 'perumahan', 'keluarga', 'lainnya']);
            $table->enum('jenis_kepindahan', ['kepala_keluarga', 'kepala_keluarga_dan_seluruh_anggota', 'kepala_keluarga_dan_sebagian_anggota', 'anggota_keluarga']);
            $table->enum('status_kk_tidak_pindah', ['numpang_kk', 'membuat_kk_baru', 'nomor_kk_tetap'])->nullable();
            $table->date('rencana_tanggal_pindah');
            $table->boolean('ada_perubahan_perkawinan')->default(false);
            $table->timestamps();
        });

        Schema::create('anggota_pindah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_id')->constrained('permohonan')->cascadeOnDelete();
            $table->string('nik', 512);
            $table->string('nama', 120);
            $table->enum('hubungan_keluarga', ['kepala_keluarga', 'istri', 'suami', 'anak', 'orang_tua', 'mertua', 'famili_lain', 'lainnya']);
            $table->timestamps();

            $table->index('permohonan_id', 'idx_anggota_pindah');
        });

        // 3. Detail Pencatatan Kematian
        Schema::create('detail_kematian', function (Blueprint $table) {
            $table->foreignId('permohonan_id')->primary()->constrained('permohonan')->cascadeOnDelete();
            $table->string('nama_almarhum', 120);
            $table->string('nik_almarhum', 512);
            $table->string('no_kk', 512);
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->string('tempat_lahir', 80)->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->date('tanggal_meninggal');
            $table->time('jam_meninggal')->nullable();
            $table->enum('tempat_meninggal', ['rumah_sakit', 'puskesmas', 'rumah', 'tempat_kerja', 'jalan', 'lainnya']);
            $table->string('alamat_tempat_meninggal', 255)->nullable();
            $table->enum('penerbit_surat_kematian', ['rumah_sakit', 'puskesmas', 'dokter', 'paramedis', 'kepala_desa', 'lainnya']);
            $table->string('no_surat_kematian', 60)->nullable();
            $table->date('tanggal_surat_kematian')->nullable();
            $table->string('nama_pelapor', 120);
            $table->string('nik_pelapor', 512);
            $table->string('hubungan_pelapor', 60);
            $table->string('saksi1_nama', 120);
            $table->string('saksi1_nik', 512);
            $table->string('saksi2_nama', 120);
            $table->string('saksi2_nik', 512);
            $table->timestamps();
        });

        // 4. Detail Dispensasi Nikah & Calon Pengantin
        Schema::create('detail_dispensasi_nikah', function (Blueprint $table) {
            $table->foreignId('permohonan_id')->primary()->constrained('permohonan')->cascadeOnDelete();
            $table->string('alasan_permohonan', 255);
            $table->string('kua_tujuan', 100);
            $table->date('rencana_tanggal_nikah')->nullable();
            $table->string('no_rekomendasi_kua', 60)->nullable();
            $table->date('tanggal_rekomendasi_kua')->nullable();
            $table->timestamps();
        });

        Schema::create('calon_pengantin', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_id')->constrained('permohonan')->cascadeOnDelete();
            $table->enum('peran', ['perempuan', 'laki_laki']);
            $table->string('nama', 120);
            $table->string('nik', 512);
            $table->string('tempat_lahir', 80);
            $table->date('tanggal_lahir');
            $table->string('alamat', 255);
            $table->string('nama_ayah', 120)->nullable();
            $table->string('nama_ibu', 120);
            $table->string('no_kk', 512);
            $table->enum('status_perkawinan', ['belum_kawin', 'cerai_hidup', 'cerai_mati']);
            $table->timestamps();

            $table->unique(['permohonan_id', 'peran'], 'uq_calon_peran');
        });

        // 5. Detail SKTM
        Schema::create('detail_sktm', function (Blueprint $table) {
            $table->foreignId('permohonan_id')->primary()->constrained('permohonan')->cascadeOnDelete();
            $table->string('nama_subjek', 120);
            $table->string('nik_subjek', 512);
            $table->enum('hubungan_dengan_pemohon', ['diri_sendiri', 'anak', 'orang_tua', 'pasangan', 'lainnya'])->default('diri_sendiri');
            $table->string('alamat_subjek', 255);
            $table->enum('tujuan_penggunaan', ['pendidikan', 'kesehatan', 'bantuan_sosial', 'bantuan_hukum', 'administrasi_lain', 'lainnya']);
            $table->string('instansi_tujuan', 150)->nullable();
            $table->string('keterangan_tujuan', 255)->nullable();
            $table->timestamps();
        });

        // 6. Detail Legalisasi Model C PNS
        Schema::create('detail_legalisasi', function (Blueprint $table) {
            $table->foreignId('permohonan_id')->primary()->constrained('permohonan')->cascadeOnDelete();
            $table->enum('jenis_dokumen', ['daftar_susunan_keluarga_model_c', 'lainnya'])->default('daftar_susunan_keluarga_model_c');
            $table->string('nama_pns', 120);
            $table->string('nip', 512);
            $table->string('instansi_pns', 150);
            $table->string('no_kk', 512);
            $table->enum('tujuan_legalisasi', ['pengajuan_pensiun', 'tunjangan_keluarga', 'administrasi_kepegawaian', 'lainnya']);
            $table->unsignedTinyInteger('jumlah_lembar')->default(1);
            $table->string('keterangan_dokumen', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_legalisasi');
        Schema::dropIfExists('detail_sktm');
        Schema::dropIfExists('calon_pengantin');
        Schema::dropIfExists('detail_dispensasi_nikah');
        Schema::dropIfExists('detail_kematian');
        Schema::dropIfExists('anggota_pindah');
        Schema::dropIfExists('detail_pindah');
        Schema::dropIfExists('anggota_kk_perubahan');
        Schema::dropIfExists('detail_kk');
    }
};

