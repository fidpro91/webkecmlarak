<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Master Template Notifikasi WhatsApp (diterima, tidak_lengkap, ditolak)
        if (!Schema::hasTable('wa_notification_templates')) {
            Schema::create('wa_notification_templates', function (Blueprint $table) {
                $table->id();
                $table->string('kode', 40)->unique(); // diterima, tidak_lengkap, ditolak
                $table->string('nama', 120);
                $table->text('isi_template');
                $table->boolean('ada_alasan')->default(false);
                $table->boolean('aktif')->default(true);
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        // 2. Perluas notifikasi_log untuk menu tracker pengiriman pesan WA WARA
        if (Schema::hasTable('notifikasi_log')) {
            DB::statement("ALTER TABLE `notifikasi_log` MODIFY COLUMN `jenis` VARCHAR(40) NOT NULL");
            DB::statement("ALTER TABLE `notifikasi_log` MODIFY COLUMN `tujuan` VARCHAR(120) NOT NULL");
            DB::statement("ALTER TABLE `notifikasi_log` MODIFY COLUMN `isi` TEXT NOT NULL");

            Schema::table('notifikasi_log', function (Blueprint $table) {
                if (!Schema::hasColumn('notifikasi_log', 'provider')) {
                    $table->string('provider', 30)->default('wara')->after('kanal');
                }
                if (!Schema::hasColumn('notifikasi_log', 'http_status')) {
                    $table->unsignedSmallInteger('http_status')->nullable()->after('status');
                }
                if (!Schema::hasColumn('notifikasi_log', 'response_body')) {
                    $table->text('response_body')->nullable()->after('pesan_galat');
                }
                if (!Schema::hasColumn('notifikasi_log', 'dikirim_oleh')) {
                    $table->foreignId('dikirim_oleh')->nullable()->after('dikirim_at')->constrained('users')->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('notifikasi_log')) {
            Schema::table('notifikasi_log', function (Blueprint $table) {
                if (Schema::hasColumn('notifikasi_log', 'dikirim_oleh')) {
                    $table->dropConstrainedForeignId('dikirim_oleh');
                }
                $dropCols = array_filter(
                    ['provider', 'http_status', 'response_body'],
                    fn ($c) => Schema::hasColumn('notifikasi_log', $c)
                );
                if (!empty($dropCols)) {
                    $table->dropColumn($dropCols);
                }
            });
        }

        Schema::dropIfExists('wa_notification_templates');
    }
};
