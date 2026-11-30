<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_layanan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama', 150);
            $table->text('deskripsi')->nullable();
            $table->string('unit_pelaksana', 100)->default('Seksi Pelayanan Masyarakat');
            $table->unsignedInteger('standar_waktu_menit');
            $table->decimal('biaya', 12, 2)->default(0.00);
            $table->string('produk_layanan', 255);
            $table->boolean('perlu_paraf_kasi')->default(true);
            $table->boolean('perlu_ttd_camat')->default(false);
            $table->boolean('perlu_ttd_dukcapil')->default(false);
            $table->string('rujukan_spp', 200)->nullable();
            $table->boolean('aktif')->default(true);
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('persyaratan_layanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_layanan_id')->constrained('jenis_layanan')->cascadeOnDelete();
            $table->string('kode', 20)->unique();
            $table->string('nama', 200);
            $table->string('kelompok', 30)->default('umum');
            $table->enum('tipe', ['dokumen', 'data'])->default('dokumen');
            $table->boolean('wajib')->default(true);
            $table->string('kondisi_wajib', 255)->nullable();
            $table->boolean('perlu_asli_di_loket')->default(false);
            $table->enum('dasar', ['spp', 'usulan'])->default('spp');
            $table->string('format_file', 60)->default('pdf,jpg,jpeg,png');
            $table->unsignedInteger('maks_ukuran_kb')->default(2048);
            $table->string('keterangan', 255)->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->index(['jenis_layanan_id', 'urutan'], 'idx_persyaratan_layanan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('persyaratan_layanan');
        Schema::dropIfExists('jenis_layanan');
    }
};

