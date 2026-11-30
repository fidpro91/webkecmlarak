<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_kelahiran', function (Blueprint $table) {
            $table->foreignId('permohonan_id')->primary()->constrained('permohonan')->cascadeOnDelete();
            $table->string('nama_bayi', 120);
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->string('tempat_lahir', 80);
            $table->date('tanggal_lahir');
            $table->time('jam_lahir')->nullable();
            $table->unsignedTinyInteger('anak_ke');
            $table->unsignedSmallInteger('berat_gram')->nullable();
            $table->unsignedTinyInteger('panjang_cm')->nullable();
            $table->enum('tempat_dilahirkan', ['rumah_sakit', 'puskesmas', 'praktik_bidan', 'rumah', 'lainnya']);
            $table->enum('penolong_kelahiran', ['dokter', 'bidan', 'dukun', 'lainnya']);
            $table->string('no_kk', 512);
            $table->string('nama_ibu', 120);
            $table->string('nik_ibu', 512);
            $table->string('nama_ayah', 120)->nullable();
            $table->string('nik_ayah', 512)->nullable();
            $table->enum('status_perkawinan_ortu', ['tercatat', 'belum_tercatat']);
            $table->string('no_akta_perkawinan', 60)->nullable();
            $table->string('no_surat_nakes', 60)->nullable();
            $table->date('tanggal_surat_nakes')->nullable();
            $table->string('saksi1_nama', 120);
            $table->string('saksi1_nik', 512);
            $table->string('saksi2_nama', 120);
            $table->string('saksi2_nik', 512);
            $table->boolean('melewati_batas_usia')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_kelahiran');
    }
};

