<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Throwable;

class MigrateMissingCommand extends Command
{
    /**
     * Nama dan signature command Artisan.
     *
     * @var string
     */
    protected $signature = 'migrate:missing
                            {--path= : Path khusus folder migrasi (relatif terhadap base_path)}
                            {--pretend : Simulasikan pengecekan tanpa mengeksekusi perubahan ke database}
                            {--no-sync : Jangan mencatat migrasi yang dilewati ke tabel migrations}
                            {--seed : Jalankan database seeder setelah migrasi selesai}
                            {--force : Jalankan tanpa konfirmasi pada environment production}';

    /**
     * Deskripsi command Artisan.
     *
     * @var string
     */
    protected $description = 'Menjalankan file migrasi untuk tabel/kolom yang belum terbentuk di database dan melewati yang sudah ada';

    /**
     * Daftar method Blueprint yang bukan deklarasi nama kolom baru.
     *
     * @var array<int, string>
     */
    protected array $nonColumnMethods = [
        'index',
        'unique',
        'primary',
        'fullText',
        'spatialIndex',
        'foreign',
        'dropColumn',
        'dropForeign',
        'dropConstrainedForeignId',
        'dropIndex',
        'dropUnique',
        'dropPrimary',
        'dropTimestamps',
        'dropSoftDeletes',
        'renameColumn',
        'renameIndex',
        'timestamps',
        'Timestamps',
        'nullableTimestamps',
        'softDeletes',
        'softDeletesTz',
        'rememberToken',
        'id',
        'morphs',
        'nullableMorphs',
        'uuidMorphs',
        'nullableUuidMorphs',
    ];

    public function handle(): int
    {
        if (app()->environment('production') && !$this->option('force') && !$this->option('pretend')) {
            if (!$this->confirm('Aplikasi berada di environment production. Lanjutkan menjalankan migrate:missing?')) {
                $this->warn('Eksekusi dibatalkan.');
                return self::SUCCESS;
            }
        }

        $pretend = (bool) $this->option('pretend');
        $syncLog = !$this->option('no-sync') && !$pretend;

        $customPath = $this->option('path');
        $migrationDir = $customPath
            ? base_path($customPath)
            : database_path('migrations');

        if (!File::isDirectory($migrationDir)) {
            $this->error("Direktori migrasi tidak ditemukan: {$migrationDir}");
            return self::FAILURE;
        }

        $files = collect(File::files($migrationDir))
            ->filter(fn ($f) => strtolower($f->getExtension()) === 'php')
            ->sortBy(fn ($f) => $f->getFilename())
            ->values();

        if ($files->isEmpty()) {
            $this->info('Tidak ada file migrasi yang ditemukan.');
            return self::SUCCESS;
        }

        /** @var \Illuminate\Database\Migrations\Migrator $migrator */
        $migrator = app('migrator');
        $repository = $migrator->getRepository();

        if (!$pretend && !$repository->repositoryExists()) {
            $repository->createRepository();
            $this->info('Tabel repository `migrations` berhasil dibuat.');
        }

        $ranMigrations = $repository->repositoryExists() ? $repository->getRan() : [];
        $nextBatch = $repository->repositoryExists() ? $repository->getNextBatchNumber() : 1;

        $executedCount = 0;
        $skippedCount = 0;
        $failedCount = 0;
        $summaryRows = [];

        $this->info('Memeriksa ' . $files->count() . ' file migrasi pada: ' . $migrationDir);
        $this->newLine();

        foreach ($files as $file) {
            $filePath = $file->getPathname();
            $migrationName = pathinfo($file->getFilename(), PATHINFO_FILENAME);
            $alreadyLogged = in_array($migrationName, $ranMigrations, true);

            $meta = $this->inspectMigrationSource($filePath);
            $createdTables = $meta['created_tables'];
            $alteredColumns = $meta['altered_columns'];

            // 1. Cek tabel yang belum terbentuk dari Schema::create(...)
            $missingTables = array_values(array_filter(
                $createdTables,
                fn (string $table) => !Schema::hasTable($table)
            ));
            $existingTables = array_values(array_diff($createdTables, $missingTables));

            // 2. Cek kolom yang belum terbentuk dari Schema::table(...)
            $missingColumns = [];
            foreach ($alteredColumns as $tbl => $cols) {
                if (!Schema::hasTable($tbl)) {
                    // Tabel target belum ada (mungkin akan dibuat atau memang belum tersedia)
                    if (in_array($tbl, $missingTables, true)) {
                        continue;
                    }
                } else {
                    foreach ($cols as $col) {
                        if (!Schema::hasColumn($tbl, $col)) {
                            $missingColumns[$tbl][] = $col;
                        }
                    }
                }
            }

            // Keputusan: apakah file migrasi ini sudah terbentuk sepenuhnya?
            $hasKnownTargets = !empty($createdTables) || !empty($alteredColumns);
            $allTargetsAlreadyExist = $hasKnownTargets && empty($missingTables) && empty($missingColumns);

            if ($allTargetsAlreadyExist || (!$hasKnownTargets && $alreadyLogged)) {
                $skippedCount++;
                $syncNote = '';
                if (!$alreadyLogged && $syncLog) {
                    $repository->log($migrationName, $nextBatch);
                    $ranMigrations[] = $migrationName;
                    $syncNote = ' (dicatat ke tabel migrations)';
                }

                $targetLabel = !empty($createdTables)
                    ? 'tabel [' . implode(', ', $createdTables) . '] sudah ada'
                    : 'kolom/perubahan sudah ada';

                $this->line("  <fg=yellow>[DILEWATI]</> {$migrationName} — {$targetLabel}{$syncNote}");
                $summaryRows[] = [$migrationName, 'DILEWATI', $targetLabel];
                continue;
            }

            // Jika mode simulasi (--pretend), tampilkan rencana eksekusi saja
            if ($pretend) {
                $planParts = [];
                if (!empty($missingTables)) {
                    $planParts[] = 'buat tabel: ' . implode(', ', $missingTables);
                }
                if (!empty($missingColumns)) {
                    foreach ($missingColumns as $t => $cList) {
                        $planParts[] = "tambah kolom {$t}: " . implode(', ', $cList);
                    }
                }
                $planDesc = !empty($planParts) ? implode(' | ', $planParts) : 'jalankan up()';
                $this->line("  <fg=cyan>[AKAN DIJALANKAN]</> {$migrationName} — {$planDesc}");
                $summaryRows[] = [$migrationName, 'AKAN DIJALANKAN', $planDesc];
                $executedCount++;
                continue;
            }

            // Eksekusi migrasi untuk tabel/kolom yang belum terbentuk
            try {
                $migrationInstance = $this->resolveMigrationInstance($filePath, $migrator);

                if (!empty($existingTables) && !empty($missingTables)) {
                    // Kasus parsial: sebagian tabel dalam 1 file sudah ada, sebagian belum ada
                    $this->executeOnlyMissingTableQueries($migrationInstance, $missingTables);
                } else {
                    $migrationInstance->up();
                }

                if (!$alreadyLogged && !$this->option('no-sync')) {
                    $repository->log($migrationName, $nextBatch);
                    $ranMigrations[] = $migrationName;
                }

                $executedCount++;
                $doneDesc = !empty($missingTables)
                    ? 'membentuk tabel: ' . implode(', ', $missingTables)
                    : 'menerapkan pembaruan skema';

                $this->line("  <fg=green>[DIJALANKAN]</> {$migrationName} — {$doneDesc}");
                $summaryRows[] = [$migrationName, 'DIJALANKAN', $doneDesc];
            } catch (QueryException $e) {
                // Tangani jika MySQL melaporkan tabel/kolom sudah ada (SQLSTATE 42S01 / 42S21 / 1050 / 1060)
                if ($this->isAlreadyExistsError($e)) {
                    $skippedCount++;
                    if (!$alreadyLogged && $syncLog) {
                        $repository->log($migrationName, $nextBatch);
                        $ranMigrations[] = $migrationName;
                    }
                    $this->line("  <fg=yellow>[DILEWATI]</> {$migrationName} — objek database sudah terbentuk");
                    $summaryRows[] = [$migrationName, 'DILEWATI', 'objek database sudah terbentuk'];
                    continue;
                }

                $failedCount++;
                $errMsg = $e->getMessage();
                $this->error("  [GAGAL] {$migrationName} — {$errMsg}");
                $summaryRows[] = [$migrationName, 'GAGAL', mb_strimwidth($errMsg, 0, 80, '...')];
            } catch (Throwable $e) {
                $failedCount++;
                $errMsg = $e->getMessage();
                $this->error("  [GAGAL] {$migrationName} — {$errMsg}");
                $summaryRows[] = [$migrationName, 'GAGAL', mb_strimwidth($errMsg, 0, 80, '...')];
            }
        }

        $this->newLine();
        $this->table(['File Migrasi', 'Status', 'Keterangan'], $summaryRows);
        $this->info("Ringkasan: {$executedCount} dijalankan, {$skippedCount} dilewati, {$failedCount} gagal.");

        if ($failedCount === 0 && !$pretend && $this->option('seed')) {
            $this->call('db:seed', ['--force' => (bool) $this->option('force')]);
        }

        return $failedCount > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Analisis kode sumber method up() pada file migrasi untuk mendeteksi Schema::create dan Schema::table.
     *
     * @return array{created_tables: array<int, string>, altered_columns: array<string, array<int, string>>}
     */
    protected function inspectMigrationSource(string $filePath): array
    {
        $code = File::get($filePath);

        // Ambil hanya bagian method up() agar tidak membaca dropIfExists/dropColumn pada down()
        $upCode = $code;
        if (preg_match('/function\s+up\s*\([^)]*\)(?:\s*:\s*\w+)?\s*\{/i', $code, $upStart, PREG_OFFSET_CAPTURE)) {
            $startOffset = $upStart[0][1];
            $rest = substr($code, $startOffset);
            if (preg_match('/(?:public|protected|private)?\s*function\s+down\s*\(/i', $rest, $downStart, PREG_OFFSET_CAPTURE)) {
                $upCode = substr($rest, 0, $downStart[0][1]);
            } else {
                $upCode = $rest;
            }
        }

        // Deteksi seluruh Schema::create('nama_tabel', ...)
        preg_match_all(
            '/Schema\s*::\s*(?:connection\s*\([^)]*\)\s*->\s*)?create\s*\(\s*[\'"]([a-zA-Z0-9_]+)[\'"]/',
            $upCode,
            $createMatches
        );
        $createdTables = array_values(array_unique($createMatches[1] ?? []));

        // Deteksi kolom yang ditambahkan pada Schema::table('nama_tabel', function (...) { ... })
        $alteredColumns = [];
        if (preg_match_all(
            '/Schema\s*::\s*table\s*\(\s*[\'"]([a-zA-Z0-9_]+)[\'"]\s*,\s*function\s*\([^)]*\)\s*(?:use\s*\([^)]*\)\s*)?\{(.*?)\}\s*\)\s*;/s',
            $upCode,
            $tableBlocks,
            PREG_SET_ORDER
        )) {
            foreach ($tableBlocks as $block) {
                $tableName = $block[1];
                $body = $block[2];

                // Abaikan baris yang memiliki ->change() (modifikasi tipe kolom lama, bukan tambah kolom baru)
                $lines = preg_split('/\r\n|\r|\n/', $body) ?: [];
                foreach ($lines as $line) {
                    if (str_contains($line, '->change(')) {
                        continue;
                    }
                    if (preg_match('/\$table\s*->\s*([a-zA-Z0-9_]+)\s*\(\s*[\'"]([a-zA-Z0-9_]+)[\'"]/', $line, $colMatch)) {
                        $method = $colMatch[1];
                        $colName = $colMatch[2];
                        if (!in_array($method, $this->nonColumnMethods, true)) {
                            $alteredColumns[$tableName][] = $colName;
                        }
                    }
                }

                if (isset($alteredColumns[$tableName])) {
                    $alteredColumns[$tableName] = array_values(array_unique($alteredColumns[$tableName]));
                }
            }
        }

        return [
            'created_tables' => $createdTables,
            'altered_columns' => $alteredColumns,
        ];
    }

    /**
     * Resolve instance objek Migration dari path file.
     */
    protected function resolveMigrationInstance(string $filePath, object $migrator): object
    {
        $instance = require $filePath;
        if (is_object($instance)) {
            return $instance;
        }

        return $migrator->resolvePath($filePath);
    }

    /**
     * Jalankan hanya statement SQL untuk tabel-tabel yang belum terbentuk dalam migrasi multi-tabel.
     *
     * @param  array<int, string>  $missingTables
     */
    protected function executeOnlyMissingTableQueries(object $migrationInstance, array $missingTables): void
    {
        $pretendQueries = DB::pretend(function () use ($migrationInstance) {
            if (method_exists($migrationInstance, 'up')) {
                $migrationInstance->up();
            }
        });

        foreach ($pretendQueries as $item) {
            $sql = $item['query'] ?? '';
            $bindings = $item['bindings'] ?? [];

            foreach ($missingTables as $missingTable) {
                $quotedBacktick = '`' . $missingTable . '`';
                $quotedDouble = '"' . $missingTable . '"';
                if (
                    stripos($sql, $quotedBacktick) !== false
                    || stripos($sql, $quotedDouble) !== false
                    || preg_match('/\b(?:table|into)\s+' . preg_quote($missingTable, '/') . '\b/i', $sql)
                ) {
                    DB::statement($sql, $bindings);
                    break;
                }
            }
        }
    }

    /**
     * Periksa apakah exception SQL disebabkan tabel atau kolom sudah terbentuk sebelumnya.
     */
    protected function isAlreadyExistsError(QueryException $e): bool
    {
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        $driverCode = (int) ($e->errorInfo[1] ?? 0);
        $msg = strtolower($e->getMessage());

        return in_array($sqlState, ['42S01', '42S21'], true)
            || in_array($driverCode, [1050, 1060, 1061], true)
            || str_contains($msg, 'already exists')
            || str_contains($msg, 'duplicate column name');
    }
}
