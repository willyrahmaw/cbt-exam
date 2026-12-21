<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class DatabaseBackupService
{
    private const EXCLUDED_TABLES = [
        'sessions',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
        'migrations',
        'audit_logs',
    ];

    public function backupDirectory(): string
    {
        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return $dir;
    }

    /**
     * @return array<int, array{filename: string, path: string, size: int, created_at: string, driver: string, table_count: int, row_count: int, note: string}>
     */
    public function listBackups(): array
    {
        $dir = $this->backupDirectory();
        $files = glob($dir.'/*.{json,json.gz}', GLOB_BRACE) ?: [];
        $items = [];

        foreach ($files as $file) {
            if (! is_file($file)) {
                continue;
            }
            $filename = basename($file);
            if (! $this->isValidFilename($filename)) {
                continue;
            }

            $meta = $this->readMetadata($file);
            $items[] = [
                'filename' => $filename,
                'path' => $file,
                'size' => (int) filesize($file),
                'created_at' => $meta['created_at'] ?? date('Y-m-d H:i:s', (int) filemtime($file)),
                'driver' => $meta['driver'] ?? '-',
                'table_count' => (int) ($meta['table_count'] ?? 0),
                'row_count' => (int) ($meta['row_count'] ?? 0),
                'note' => (string) ($meta['note'] ?? ''),
            ];
        }

        usort($items, fn (array $a, array $b) => strcmp($b['filename'], $a['filename']));

        return $items;
    }

    /**
     * @return array{filename: string, path: string, size: int, table_count: int, row_count: int}
     */
    public function createBackup(string $note = '', string $prefix = 'backup'): array
    {
        $driver = DB::getDriverName();
        $tables = $this->getAllTables();
        $data = [];
        $totalRows = 0;

        foreach ($tables as $table) {
            if (in_array($table, self::EXCLUDED_TABLES, true)) {
                continue;
            }

            $rows = [];
            foreach (DB::table($table)->get() as $row) {
                $rows[] = (array) $row;
                $totalRows++;
            }
            $data[$table] = $rows;
        }

        $safePrefix = preg_replace('/[^a-zA-Z0-9_-]/', '', $prefix) ?: 'backup';
        $timestamp = now()->format('Ymd_His');
        $useGzip = function_exists('gzencode');
        $filename = "{$safePrefix}_{$timestamp}.json".($useGzip ? '.gz' : '');
        $path = $this->backupDirectory().DIRECTORY_SEPARATOR.$filename;

        $payload = [
            'app' => 'cbtv3',
            'version' => '1.0',
            'driver' => $driver,
            'created_at' => now()->toIso8601String(),
            'note' => trim($note),
            'table_count' => count($data),
            'row_count' => $totalRows,
            'tables' => $data,
        ];

        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false) {
            throw new RuntimeException('Gagal mengodekan data backup ke JSON.');
        }

        $content = $useGzip ? gzencode($json, 6) : $json;
        if ($content === false) {
            throw new RuntimeException('Gagal mengompres file backup.');
        }

        file_put_contents($path, $content);

        return [
            'filename' => $filename,
            'path' => $path,
            'size' => (int) filesize($path),
            'table_count' => count($data),
            'row_count' => $totalRows,
        ];
    }

    /**
     * @return array{table_count: int, row_count: int, safety_backup: string}
     */
    public function restoreFromFile(string $filePath): array
    {
        $payload = $this->decodeBackupFile($filePath);

        if (($payload['app'] ?? null) !== 'cbtv3' || ! isset($payload['tables']) || ! is_array($payload['tables'])) {
            throw new RuntimeException('Format file backup tidak valid atau bukan file backup CBTv3.');
        }

        // Buat backup pengaman otomatis sebelum restore
        $safety = $this->createBackup('Backup pengaman otomatis sebelum restore', 'pre_restore');

        $driver = DB::getDriverName();
        $existingTables = array_flip($this->getAllTables());
        $restoredTables = 0;
        $restoredRows = 0;

        $this->setForeignKeyChecks($driver, false);
        try {
            foreach ($payload['tables'] as $table => $rows) {
                if (! is_string($table) || in_array($table, self::EXCLUDED_TABLES, true) || ! isset($existingTables[$table]) || ! is_array($rows)) {
                    continue;
                }

                $columns = array_flip(Schema::getColumnListing($table));
                DB::table($table)->delete();

                $buffer = [];
                foreach ($rows as $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    $filtered = array_intersect_key($row, $columns);
                    if ($filtered === []) {
                        continue;
                    }
                    $buffer[] = $filtered;
                    $restoredRows++;

                    if (count($buffer) >= 200) {
                        DB::table($table)->insert($buffer);
                        $buffer = [];
                    }
                }

                if ($buffer !== []) {
                    DB::table($table)->insert($buffer);
                }

                $restoredTables++;
            }
        } finally {
            $this->setForeignKeyChecks($driver, true);
        }

        return [
            'table_count' => $restoredTables,
            'row_count' => $restoredRows,
            'safety_backup' => $safety['filename'],
        ];
    }

    public function resolveSafePath(string $filename): string
    {
        $clean = basename($filename);
        if (! $this->isValidFilename($clean)) {
            throw new RuntimeException('Nama file backup tidak valid.');
        }

        $path = $this->backupDirectory().DIRECTORY_SEPARATOR.$clean;
        if (! is_file($path)) {
            throw new RuntimeException('File backup tidak ditemukan.');
        }

        return $path;
    }

    public function deleteBackup(string $filename): void
    {
        $path = $this->resolveSafePath($filename);
        unlink($path);
    }

    public function isValidFilename(string $filename): bool
    {
        return (bool) preg_match('/^[a-zA-Z0-9._-]+\.(json|json\.gz)$/', $filename);
    }

    /**
     * @return array<int, string>
     */
    public function getAllTables(): array
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            $rows = DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name");

            return array_values(array_map(fn ($r) => (string) $r->name, $rows));
        }

        $dbName = DB::getDatabaseName();
        $rows = DB::select('SHOW TABLES');
        $key = 'Tables_in_'.$dbName;

        $tables = [];
        foreach ($rows as $row) {
            $arr = (array) $row;
            $name = $arr[$key] ?? reset($arr);
            if (is_string($name)) {
                $tables[] = $name;
            }
        }
        sort($tables);

        return $tables;
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeBackupFile(string $filePath): array
    {
        $raw = file_get_contents($filePath);
        if ($raw === false) {
            throw new RuntimeException('Gagal membaca file backup.');
        }

        // Cek header magic gzip (1f 8b) atau ekstensi .gz
        $isGzip = str_starts_with($raw, "\x1f\x8b") || str_ends_with(strtolower($filePath), '.gz');
        if ($isGzip) {
            if (! function_exists('gzdecode')) {
                throw new RuntimeException('Ekstensi zlib/gzdecode tidak tersedia di server.');
            }
            $decoded = @gzdecode($raw);
            if ($decoded === false) {
                throw new RuntimeException('File backup terkompresi (.gz) rusak atau tidak valid.');
            }
            $raw = $decoded;
        }

        $payload = json_decode($raw, true);
        if (! is_array($payload)) {
            throw new RuntimeException('Isi file backup bukan JSON yang valid.');
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function readMetadata(string $filePath): array
    {
        try {
            $payload = $this->decodeBackupFile($filePath);

            return [
                'created_at' => $payload['created_at'] ?? null,
                'driver' => $payload['driver'] ?? '-',
                'table_count' => $payload['table_count'] ?? (is_array($payload['tables'] ?? null) ? count($payload['tables']) : 0),
                'row_count' => $payload['row_count'] ?? 0,
                'note' => $payload['note'] ?? '',
            ];
        } catch (\Throwable) {
            return [];
        }
    }

    private function setForeignKeyChecks(string $driver, bool $enabled): void
    {
        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = '.($enabled ? 'ON' : 'OFF'));

            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS = '.($enabled ? '1' : '0'));
    }
}
