<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemohon', function (Blueprint $table) {
            $table->id();
            $table->string('nik', 512);
            $table->char('nik_hash', 64)->unique();
            $table->string('nama', 120);
            $table->string('no_hp', 20);
            $table->string('email', 120)->nullable();
            $table->string('alamat', 255);
            $table->char('rt', 3)->nullable();
            $table->char('rw', 3)->nullable();
            $table->foreignId('village_id')->nullable()->constrained('villages')->nullOnDelete();
            $table->string('desa_lain', 100)->nullable();
            $table->dateTime('setuju_data_pribadi_at')->nullable();
            $table->timestamps();
        });

        Schema::create('permohonan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_registrasi', 30)->unique();
            $table->char('kode_lacak', 12)->unique();
            $table->char('periode', 6);
            $table->unsignedInteger('no_urut');
            $table->foreignId('jenis_layanan_id')->constrained('jenis_layanan')->restrictOnDelete();
            $table->foreignId('pemohon_id')->constrained('pemohon')->restrictOnDelete();
            $table->enum('hubungan_pemohon', ['diri_sendiri', 'keluarga', 'kuasa', 'perangkat_desa'])->default('diri_sendiri');
            $table->enum('kanal_pengajuan', ['online', 'loket', 'desa'])->default('online');
            $table->enum('status', [
                'draft',
                'diajukan',
                'diperiksa',
                'perlu_perbaikan',
                'lengkap',
                'diparaf',
                'diproses',
                'selesai',
                'diambil',
                'ditolak',
                'dibatalkan',
            ])->default('diajukan');
            $table->foreignId('desa_pengantar_id')->nullable()->constrained('villages')->nullOnDelete();
            $table->string('no_surat_pengantar_desa', 60)->nullable();
            $table->date('tanggal_surat_pengantar')->nullable();
            $table->text('catatan_pemohon')->nullable();
            $table->dateTime('diajukan_at')->nullable();
            $table->dateTime('lengkap_at')->nullable();
            $table->dateTime('target_selesai_at')->nullable();
            $table->dateTime('selesai_at')->nullable();
            $table->dateTime('diambil_at')->nullable();
            $table->foreignId('petugas_pemeriksa_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('petugas_proses_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nomor_dokumen_hasil', 80)->nullable();
            $table->string('alasan_penolakan', 255)->nullable();
            $table->json('data_tambahan')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['jenis_layanan_id', 'periode', 'no_urut'], 'uq_permohonan_urut');
            $table->index(['status', 'jenis_layanan_id'], 'idx_permohonan_status');
            $table->index('target_selesai_at', 'idx_permohonan_target');
        });

        Schema::create('dokumen_permohonan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_id')->constrained('permohonan')->cascadeOnDelete();
            $table->foreignId('persyaratan_id')->constrained('persyaratan_layanan')->restrictOnDelete();
            $table->unsignedSmallInteger('versi')->default(1);
            $table->string('nama_file_asli', 200);
            $table->string('path_file', 300);
            $table->string('mime_type', 80);
            $table->unsignedInteger('ukuran_kb');
            $table->char('checksum_sha256', 64)->nullable();
            $table->enum('status_verifikasi', ['menunggu', 'sesuai', 'tidak_sesuai'])->default('menunggu');
            $table->string('catatan_verifikasi', 255)->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('diverifikasi_at')->nullable();
            $table->timestamps();

            $table->unique(['permohonan_id', 'persyaratan_id', 'versi'], 'uq_dokumen_versi');
        });

        Schema::create('riwayat_status', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_id')->constrained('permohonan')->cascadeOnDelete();
            $table->string('status_dari', 30)->nullable();
            $table->string('status_ke', 30);
            $table->string('catatan', 255)->nullable();
            $table->enum('pelaku_tipe', ['pemohon', 'petugas', 'sistem'])->default('sistem');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('tampil_ke_pemohon')->default(true);
            $table->dateTime('created_at');

            $table->index(['permohonan_id', 'created_at'], 'idx_riwayat_permohonan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_status');
        Schema::dropIfExists('dokumen_permohonan');
        Schema::dropIfExists('permohonan');
        Schema::dropIfExists('pemohon');
    }
};

