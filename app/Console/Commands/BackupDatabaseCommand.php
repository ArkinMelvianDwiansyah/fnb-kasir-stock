<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;

class BackupDatabaseCommand extends Command
{
    protected $signature = 'db:backup {--keep=7 : Jumlah file backup terbaru yang dipertahankan}';

    protected $description = 'Backup database ke folder privat storage/app/backups dan bersihkan backup lama';

    public function handle(): int
    {
        $backupDir = storage_path('app/backups');
        if (!File::isDirectory($backupDir)) {
            File::makeDirectory($backupDir, 0755, true);
        }

        $connectionName = config('database.default');
        $driver = DB::connection($connectionName)->getDriverName();
        $timestamp = now()->format('Ymd_His');

        try {
            if ($driver === 'sqlite') {
                $filename = "backup_{$timestamp}.sql";
                $filePath = $backupDir . DIRECTORY_SEPARATOR . $filename;
                $this->dumpSqliteToSql($filePath);
            } else {
                $useGzip = function_exists('gzopen');
                $filename = "backup_{$timestamp}." . ($useGzip ? 'sql.gz' : 'sql');
                $filePath = $backupDir . DIRECTORY_SEPARATOR . $filename;
                $this->dumpMysqlViaPdo($filePath, $useGzip);
            }
        } catch (\Throwable $e) {
            $this->error('Backup gagal: ' . $e->getMessage());

            return self::FAILURE;
        }

        $keep = max(1, (int) $this->option('keep'));
        $this->pruneOldBackups($backupDir, $keep);

        $sizeKb = round(filesize($filePath) / 1024, 2);
        $this->info("Backup berhasil dibuat: {$filename} ({$sizeKb} KB)");

        return self::SUCCESS;
    }

    private function dumpMysqlViaPdo(string $filePath, bool $useGzip): void
    {
        $pdo = DB::connection()->getPdo();
        $dbName = DB::connection()->getDatabaseName();

        $handle = $useGzip ? gzopen($filePath, 'wb6') : fopen($filePath, 'wb');
        if ($handle === false) {
            throw new \RuntimeException("Tidak dapat membuat file backup: {$filePath}");
        }

        $write = static fn (string $chunk) => $useGzip ? gzwrite($handle, $chunk) : fwrite($handle, $chunk);

        try {
            $write("-- Nusa Indah POS Database Backup\n");
            $write("-- Database: {$dbName}\n");
            $write("-- Generated: " . now()->toIso8601String() . "\n\n");
            $write("SET FOREIGN_KEY_CHECKS=0;\n");
            $write("SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");

            $tables = $pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(PDO::FETCH_NUM);

            foreach ($tables as [$table]) {
                $escapedTable = str_replace('`', '``', $table);
                $createRow = $pdo->query("SHOW CREATE TABLE `{$escapedTable}`")->fetch(PDO::FETCH_NUM);
                $createSql = $createRow[1] ?? '';

                $write("DROP TABLE IF EXISTS `{$escapedTable}`;\n");
                $write($createSql . ";\n\n");

                $stmt = $pdo->query("SELECT * FROM `{$escapedTable}`", PDO::FETCH_ASSOC);
                $batch = [];
                $columnsHeader = null;

                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    if ($columnsHeader === null) {
                        $cols = array_map(fn ($c) => '`' . str_replace('`', '``', $c) . '`', array_keys($row));
                        $columnsHeader = 'INSERT INTO `' . $escapedTable . '` (' . implode(', ', $cols) . ') VALUES ';
                    }

                    $vals = [];
                    foreach ($row as $val) {
                        if ($val === null) {
                            $vals[] = 'NULL';
                        } else {
                            $vals[] = $pdo->quote((string) $val);
                        }
                    }
                    $batch[] = '(' . implode(', ', $vals) . ')';

                    if (count($batch) >= 200) {
                        $write($columnsHeader . implode(",\n", $batch) . ";\n");
                        $batch = [];
                    }
                }

                if (!empty($batch) && $columnsHeader !== null) {
                    $write($columnsHeader . implode(",\n", $batch) . ";\n");
                }
                $write("\n");
            }

            $write("SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            $useGzip ? gzclose($handle) : fclose($handle);
        }
    }

    private function dumpSqliteToSql(string $filePath): void
    {
        $pdo = DB::connection()->getPdo();
        $handle = fopen($filePath, 'wb');
        if ($handle === false) {
            throw new \RuntimeException("Tidak dapat membuat file backup: {$filePath}");
        }

        try {
            fwrite($handle, "-- Nusa Indah POS SQLite Backup (" . now()->toIso8601String() . ")\n\n");
            $tables = $pdo->query("SELECT name, sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchAll(PDO::FETCH_ASSOC);

            foreach ($tables as $t) {
                $table = $t['name'];
                fwrite($handle, "DROP TABLE IF EXISTS \"{$table}\";\n");
                fwrite($handle, $t['sql'] . ";\n\n");

                $rows = $pdo->query("SELECT * FROM \"{$table}\"")->fetchAll(PDO::FETCH_ASSOC);
                foreach ($rows as $row) {
                    $cols = array_map(fn ($c) => '"' . str_replace('"', '""', $c) . '"', array_keys($row));
                    $vals = array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($row));
                    fwrite($handle, 'INSERT INTO "' . $table . '" (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $vals) . ");\n");
                }
                fwrite($handle, "\n");
            }
        } finally {
            fclose($handle);
        }
    }

    private function pruneOldBackups(string $backupDir, int $keep): void
    {
        $files = collect(File::files($backupDir))
            ->filter(fn ($f) => preg_match('/^backup_[A-Za-z0-9_.-]+\.(sql|sql\.gz|sqlite)$/', $f->getFilename()))
            ->sortByDesc(fn ($f) => $f->getMTime())
            ->values();

        foreach ($files->slice($keep) as $oldFile) {
            @unlink($oldFile->getPathname());
        }
    }
}
