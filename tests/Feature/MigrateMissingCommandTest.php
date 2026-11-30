<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MigrateMissingCommandTest extends TestCase
{
    public function test_migrate_missing_skips_existing_tables_and_runs_only_uncreated_tables(): void
    {
        $relativeDir = 'storage/framework/testing/migrate_missing_suite';
        $fullDir = base_path($relativeDir);
        $tempTable = '_temp_uji_migrate_missing';

        File::deleteDirectory($fullDir);
        File::makeDirectory($fullDir, 0755, true);
        Schema::dropIfExists($tempTable);

        try {
            // File 1: Tabel 'users' SUDAH terbentuk di database -> wajib dilewati tanpa error
            File::put($fullDir . '/2026_11_30_000001_create_existing_users_again.php', <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
        });
    }
};
PHP);

            // File 2: Tabel '_temp_uji_migrate_missing' BELUM terbentuk -> wajib dijalankan
            File::put($fullDir . '/2026_11_30_000002_create_temp_uji_migrate_missing_table.php', <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('_temp_uji_migrate_missing', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30);
            $table->timestamps();
        });
    }
};
PHP);

            // File 3: Multi-tabel parsial ('villages' sudah ada, '_temp_uji_migrate_missing_2' belum ada)
            File::put($fullDir . '/2026_11_30_000003_create_partial_multi_tables.php', <<<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('villages', function (Blueprint $table) {
            $table->id();
        });

        Schema::create('_temp_uji_migrate_missing_2', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 60);
        });
    }
};
PHP);

            $this->assertFalse(Schema::hasTable($tempTable));
            $this->assertFalse(Schema::hasTable('_temp_uji_migrate_missing_2'));

            // Eksekusi pertama: File 1 dilewati, File 2 & tabel kedua pada File 3 berhasil dijalankan
            $exitCode = Artisan::call('migrate:missing', [
                '--path' => $relativeDir,
                '--no-sync' => true,
                '--force' => true,
            ]);
            $output1 = Artisan::output();

            $this->assertEquals(0, $exitCode, $output1);
            $this->assertTrue(Schema::hasTable($tempTable));
            $this->assertTrue(Schema::hasTable('_temp_uji_migrate_missing_2'));
            $this->assertStringContainsString('2 dijalankan, 1 dilewati, 0 gagal', $output1);

            // Eksekusi kedua: seluruh 3 file migrasi kini sudah terbentuk -> semua 3 dilewati
            $exitCode2 = Artisan::call('migrate:missing', [
                '--path' => $relativeDir,
                '--no-sync' => true,
                '--force' => true,
            ]);
            $output2 = Artisan::output();

            $this->assertEquals(0, $exitCode2, $output2);
            $this->assertStringContainsString('0 dijalankan, 3 dilewati, 0 gagal', $output2);
        } finally {
            Schema::dropIfExists('_temp_uji_migrate_missing_2');
            Schema::dropIfExists($tempTable);
            File::deleteDirectory($fullDir);
        }
    }
}
