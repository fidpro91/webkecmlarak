<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 6.4.20 jadwal_petugas
        Schema::create('jadwal_petugas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('tanggal');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->enum('peran_loket', ['utama', 'pengganti'])->default('utama');
            $table->enum('status', ['bertugas', 'berhalangan', 'tugas_luar', 'cuti'])->default('bertugas');
            $table->foreignId('pengganti_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('catatan', 255)->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'tanggal', 'jam_mulai'], 'uq_jadwal');
        });

        // 6.4.21 pengaduan
        Schema::create('pengaduan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pengaduan', 30)->unique();
            $table->foreignId('permohonan_id')->nullable()->constrained('permohonan')->nullOnDelete();
            $table->string('nama_pengadu', 120)->nullable();
            $table->string('no_hp', 20)->nullable();
            $table->string('email', 120)->nullable();
            $table->boolean('anonim')->default(false);
            $table->enum('kanal', ['web', 'whatsapp', 'qr', 'kotak_saran', 'telepon', 'email', 'tatap_muka'])->default('web');
            $table->enum('kategori', [
                'persyaratan',
                'prosedur',
                'waktu_pelayanan',
                'biaya_tarif',
                'produk_layanan',
                'kompetensi_pelaksana',
                'perilaku_pelaksana',
                'sarana_prasarana',
                'penanganan_pengaduan'
            ]);
            $table->text('isi');
            $table->string('lampiran_path', 300)->nullable();
            $table->enum('status', ['baru', 'diproses', 'selesai', 'ditutup'])->default('baru');
            $table->foreignId('ditangani_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->text('tanggapan')->nullable();
            $table->dateTime('ditanggapi_at')->nullable();
            $table->dateTime('target_tanggapan_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'kategori'], 'idx_pengaduan_status');
        });

        // 6.4.22 tindak_lanjut
        Schema::create('tindak_lanjut', function (Blueprint $table) {
            $table->id();
            $table->enum('sumber', ['skm', 'fkp', 'pengaduan', 'monev']);
            $table->string('periode', 20);
            $table->string('unsur_atau_masalah', 200);
            $table->text('temuan')->nullable();
            $table->text('rencana_tindak_lanjut');
            $table->foreignId('penanggung_jawab_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('target_tanggal');
            $table->enum('status', ['belum_dimulai', 'berjalan', 'selesai'])->default('belum_dimulai');
            $table->text('realisasi')->nullable();
            $table->date('tanggal_realisasi')->nullable();
            $table->string('bukti_path', 300)->nullable();
            $table->foreignId('pengaduan_id')->nullable()->constrained('pengaduan')->nullOnDelete();
            $table->timestamps();

            $table->index(['sumber', 'periode'], 'idx_tindak_lanjut');
        });

        // 6.4.23 hasil_skm
        Schema::create('hasil_skm', function (Blueprint $table) {
            $table->id();
            $table->string('periode', 20);
            $table->foreignId('jenis_layanan_id')->nullable()->constrained('jenis_layanan')->nullOnDelete();
            $table->string('unsur_kode', 5);
            $table->string('unsur_nama', 100);
            $table->decimal('nilai', 6, 2);
            $table->unsignedInteger('jumlah_responden')->nullable();
            $table->string('sumber_dokumen', 200)->nullable();
            $table->timestamps();

            $table->unique(['periode', 'jenis_layanan_id', 'unsur_kode'], 'uq_hasil_skm');
        });

        // 6.4.24 notifikasi_log
        Schema::create('notifikasi_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_id')->nullable()->constrained('permohonan')->nullOnDelete();
            $table->string('tujuan', 30);
            $table->enum('kanal', ['whatsapp', 'sms', 'email']);
            $table->enum('jenis', ['registrasi', 'perlu_perbaikan', 'lengkap', 'diproses', 'selesai', 'pengaduan']);
            $table->string('isi', 500);
            $table->enum('status', ['antri', 'terkirim', 'gagal'])->default('antri');
            $table->string('pesan_galat', 255)->nullable();
            $table->dateTime('dikirim_at')->nullable();
            $table->timestamps();
        });

        // 6.4.25 audit_log
        Schema::create('audit_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi', 50);
            $table->string('objek_tipe', 60);
            $table->unsignedBigInteger('objek_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->json('data_sebelum')->nullable();
            $table->json('data_sesudah')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['objek_tipe', 'objek_id'], 'idx_audit_objek');
            $table->index(['user_id', 'created_at'], 'idx_audit_user');
        });

        // 6.4.26 hari_libur
        Schema::create('hari_libur', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->unique();
            $table->string('keterangan', 120);
            $table->timestamps();
        });

        // 6.4.27 pengaturan
        Schema::create('pengaturan', function (Blueprint $table) {
            $table->string('kunci', 60)->primary();
            $table->string('nilai', 500);
            $table->string('keterangan', 255)->nullable();
            $table->timestamp('updated_at')->nullable()->useCurrentOnUpdate();
        });

        // 6.4.28 otp_verifikasi
        Schema::create('otp_verifikasi', function (Blueprint $table) {
            $table->id();
            $table->string('no_hp', 20);
            $table->char('kode_hash', 64);
            $table->unsignedTinyInteger('percobaan')->default(0);
            $table->dateTime('kedaluwarsa_at');
            $table->dateTime('dipakai_at')->nullable();
            $table->timestamps();

            $table->index('no_hp', 'idx_otp_hp');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('otp_verifikasi');
        Schema::dropIfExists('pengaturan');
        Schema::dropIfExists('hari_libur');
        Schema::dropIfExists('audit_log');
        Schema::dropIfExists('notifikasi_log');
        Schema::dropIfExists('hasil_skm');
        Schema::dropIfExists('tindak_lanjut');
        Schema::dropIfExists('pengaduan');
        Schema::dropIfExists('jadwal_petugas');
    }
};
