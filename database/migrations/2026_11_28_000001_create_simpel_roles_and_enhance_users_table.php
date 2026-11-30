<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 6.4.1 roles - Peran pengguna internal SIMPEL MLARAK
        if (!Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->id();
                $table->string('kode', 30)->unique();
                $table->string('nama', 80);
                $table->string('deskripsi', 255)->nullable();
                $table->timestamps();
            });
        }

        // 6.4.2 users - Tambahan atribut petugas & pimpinan kecamatan
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'role_id')) {
                $table->foreignId('role_id')->nullable()->after('role')->constrained('roles')->nullOnDelete();
            }
            if (!Schema::hasColumn('users', 'nip')) {
                $table->string('nip', 512)->nullable()->after('name');
            }
            if (!Schema::hasColumn('users', 'jabatan')) {
                $table->string('jabatan', 120)->nullable()->after('nip');
            }
            if (!Schema::hasColumn('users', 'username')) {
                $table->string('username', 50)->nullable()->unique()->after('jabatan');
            }
            if (!Schema::hasColumn('users', 'no_hp')) {
                $table->string('no_hp', 20)->nullable()->after('email');
            }
            if (!Schema::hasColumn('users', 'aktif')) {
                $table->boolean('aktif')->default(true)->after('photo');
            }
            if (!Schema::hasColumn('users', 'last_login_at')) {
                $table->dateTime('last_login_at')->nullable()->after('aktif');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'role_id')) {
                $table->dropConstrainedForeignId('role_id');
            }
            $dropCols = array_filter(
                ['nip', 'jabatan', 'username', 'no_hp', 'aktif', 'last_login_at'],
                fn ($col) => Schema::hasColumn('users', $col)
            );
            if (!empty($dropCols)) {
                $table->dropColumn($dropCols);
            }
        });

        Schema::dropIfExists('roles');
    }
};
