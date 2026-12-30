<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ExamAttempt;
use App\Models\User;
use App\Support\MediaHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class ServerMonitorController extends Controller
{
    public function index(): View
    {
        abort_if(! Auth::check() || Auth::user()->role !== 'admin', 403);

        return view('admin.server-monitor.index', [
            'metrics' => $this->collectMetrics(),
        ]);
    }

    public function stats(): JsonResponse
    {
        abort_if(! Auth::check() || Auth::user()->role !== 'admin', 403);

        return response()->json($this->collectMetrics());
    }

    public function action(Request $request): JsonResponse
    {
        abort_if(! Auth::check() || Auth::user()->role !== 'admin', 403);

        if (config('cbt.demo_mode')) {
            return response()->json([
                'ok' => false,
                'message' => 'Tindakan maintenance dinonaktifkan pada Mode Demo.',
            ], 403);
        }

        $action = (string) $request->input('action', '');

        try {
            $message = match ($action) {
                'cache_clear' => $this->runArtisan('cache:clear', 'Cache aplikasi berhasil dibersihkan.'),
                'view_clear' => $this->runArtisan('view:clear', 'Cache view Blade berhasil dibersihkan.'),
                'config_route_clear' => $this->clearConfigAndRoutes(),
                'optimize' => $this->runArtisan('optimize', 'Optimasi konfigurasi, route, dan view berhasil.'),
                'clear_log' => $this->clearLaravelLog(),
                'flush_failed_jobs' => $this->runArtisan('queue:flush', 'Daftar failed jobs berhasil dikosongkan.'),
                default => null,
            };
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Gagal menjalankan tindakan: '.$e->getMessage(),
            ], 500);
        }

        if ($message === null) {
            return response()->json([
                'ok' => false,
                'message' => 'Tindakan maintenance tidak dikenali.',
            ], 422);
        }

        try {
            AuditLog::record(
                action: 'server.'.$action,
                description: "Admin menjalankan tindakan server: {$action} ({$message})",
                targetType: 'system',
                targetId: null
            );
        } catch (\Throwable) {
            // Jangan gagal hanya karena audit log
        }

        return response()->json([
            'ok' => true,
            'message' => $message,
            'metrics' => $this->collectMetrics(),
        ]);
    }

    private function runArtisan(string $command, string $successMessage): string
    {
        Artisan::call($command);

        return $successMessage;
    }

    private function clearConfigAndRoutes(): string
    {
        Artisan::call('config:clear');
        Artisan::call('route:clear');

        return 'Cache config & route berhasil dibersihkan.';
    }

    private function clearLaravelLog(): string
    {
        $logPath = storage_path('logs/laravel.log');
        if (File::exists($logPath)) {
            File::put($logPath, '');
        }

        return 'File storage/logs/laravel.log berhasil dikosongkan.';
    }

    /**
     * @return array<string, mixed>
     */
    private function collectMetrics(): array
    {
        $isDemo = (bool) config('cbt.demo_mode');
        $dbOk = true;
        $dbLatencyMs = null;
        $dbSizeMb = 0.0;
        $dbVersion = '-';
        $dbConnections = null;
        $topTables = [];
        $dbName = (string) config('database.connections.'.config('database.default').'.database');

        try {
            $start = microtime(true);
            DB::select('SELECT 1');
            $dbLatencyMs = round((microtime(true) - $start) * 1000, 2);

            $sizeRow = DB::selectOne(
                'SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb
                 FROM information_schema.tables
                 WHERE table_schema = ?',
                [$dbName]
            );
            $dbSizeMb = (float) ($sizeRow->size_mb ?? 0);

            if (! $isDemo) {
                $verRow = DB::selectOne('SELECT VERSION() AS ver');
                $dbVersion = (string) ($verRow->ver ?? '-');

                $connRow = DB::selectOne("SHOW STATUS LIKE 'Threads_connected'");
                $dbConnections = isset($connRow->Value) ? (int) $connRow->Value : null;

                $tableRows = DB::select(
                    'SELECT table_name AS name,
                            COALESCE(table_rows, 0) AS row_count,
                            ROUND((data_length + index_length) / 1024 / 1024, 2) AS size_mb
                     FROM information_schema.tables
                     WHERE table_schema = ?
                     ORDER BY (data_length + index_length) DESC
                     LIMIT 6',
                    [$dbName]
                );
                $topTables = array_map(fn ($r): array => [
                    'name' => (string) $r->name,
                    'rows' => (int) $r->row_count,
                    'size_mb' => (float) $r->size_mb,
                ], $tableRows);
            }
        } catch (\Throwable) {
            $dbOk = false;
        }

        $rootPath = base_path();
        $diskTotal = 0.0;
        $diskFree = 0.0;
        try {
            $diskTotal = (float) (@disk_total_space($rootPath) ?: 0);
            $diskFree = (float) (@disk_free_space($rootPath) ?: 0);
        } catch (\Throwable) {
            $diskTotal = 0.0;
            $diskFree = 0.0;
        }
        $diskUsed = max(0.0, $diskTotal - $diskFree);
        $diskPercent = $diskTotal > 0 ? round(($diskUsed / $diskTotal) * 100, 1) : 0.0;

        $memUsedMb = round(memory_get_usage(true) / 1024 / 1024, 2);
        $memPeakMb = round(memory_get_peak_usage(true) / 1024 / 1024, 2);

        $activeAttempts = 0;
        $violatedAttempts = 0;
        $totalUsers = 0;
        $pendingJobs = 0;
        $failedJobs = 0;
        try {
            $activeAttempts = ExamAttempt::where('status', 'berlangsung')->count();
            $violatedAttempts = ExamAttempt::where('status', 'dilanggar')->count();
            $totalUsers = User::where('is_active', true)->count();
            $pendingJobs = DB::table('jobs')->count();
            $failedJobs = DB::table('failed_jobs')->count();
        } catch (\Throwable) {
            // Abaikan jika tabel opsional belum tersedia
        }

        $logPath = storage_path('logs/laravel.log');
        $logSizeKb = 0.0;
        $logTail = [];
        try {
            $logSizeKb = File::exists($logPath) ? round(File::size($logPath) / 1024, 1) : 0.0;
            $logTail = $isDemo ? [] : $this->readLogTail($logPath, 25);
        } catch (\Throwable) {
            $logSizeKb = 0.0;
            $logTail = [];
        }

        $extensions = [];
        foreach (['pdo_mysql', 'mbstring', 'openssl', 'gd', 'zip', 'curl', 'intl', 'fileinfo', 'redis'] as $ext) {
            $extensions[] = ['name' => $ext, 'loaded' => extension_loaded($ext)];
        }
        $ffmpegAvailable = MediaHelper::ffmpegAvailable();
        $ffmpegVersion = $isDemo ? null : MediaHelper::ffmpegVersion();

        $loadAvg = null;
        try {
            $la = function_exists('sys_getloadavg') ? @sys_getloadavg() : null;
            if (is_array($la) && isset($la[0])) {
                $loadAvg = round((float) $la[0], 2);
            }
        } catch (\Throwable) {
            $loadAvg = null;
        }
        $sysRam = $this->getSystemRam();

        return [
            'is_demo' => $isDemo,
            'checked_at' => now()->format('d/m/Y H:i:s'),
            'php_version' => $isDemo ? 'Disembunyikan' : PHP_VERSION,
            'laravel_version' => $isDemo ? 'Disembunyikan' : app()->version(),
            'os_family' => $isDemo ? 'Server' : PHP_OS_FAMILY,
            'app_env' => $isDemo ? 'demo' : (string) config('app.env'),
            'app_debug' => $isDemo ? false : (bool) config('app.debug'),
            'timezone' => (string) config('app.timezone'),
            'cache_driver' => $isDemo ? 'Disembunyikan' : (string) config('cache.default'),
            'session_driver' => $isDemo ? 'Disembunyikan' : (string) config('session.driver'),
            'queue_driver' => $isDemo ? 'Disembunyikan' : (string) config('queue.default'),
            'upload_max' => (string) ini_get('upload_max_filesize'),
            'post_max' => (string) ini_get('post_max_size'),
            'max_exec' => (string) ini_get('max_execution_time').'s',
            'db_ok' => $dbOk,
            'db_name' => $isDemo ? '•••• (disembunyikan)' : $dbName,
            'db_version' => $isDemo ? 'Disembunyikan' : $dbVersion,
            'db_connections' => $isDemo ? null : $dbConnections,
            'db_latency_ms' => $dbLatencyMs,
            'db_size_mb' => $dbSizeMb,
            'top_tables' => $topTables,
            'disk_total_gb' => round($diskTotal / 1024 / 1024 / 1024, 2),
            'disk_used_gb' => round($diskUsed / 1024 / 1024 / 1024, 2),
            'disk_free_gb' => round($diskFree / 1024 / 1024 / 1024, 2),
            'disk_percent' => $diskPercent,
            'mem_used_mb' => $memUsedMb,
            'mem_peak_mb' => $memPeakMb,
            'mem_limit' => (string) ini_get('memory_limit'),
            'ram_supported' => $sysRam['supported'],
            'ram_total_gb' => $sysRam['total_gb'],
            'ram_used_gb' => $sysRam['used_gb'],
            'ram_free_gb' => $sysRam['free_gb'],
            'ram_percent' => $sysRam['percent'],
            'load_avg' => $loadAvg,
            'active_attempts' => $activeAttempts,
            'violated_attempts' => $violatedAttempts,
            'total_users' => $totalUsers,
            'pending_jobs' => $pendingJobs,
            'failed_jobs' => $failedJobs,
            'log_size_kb' => $logSizeKb,
            'log_tail' => $logTail,
            'extensions' => $extensions,
            'ffmpeg_available' => $ffmpegAvailable,
            'ffmpeg_version' => $ffmpegVersion,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function readLogTail(string $path, int $lines = 25): array
    {
        if (! File::exists($path) || File::size($path) === 0) {
            return [];
        }

        $maxBytes = 32768;
        $size = File::size($path);
        $fh = @fopen($path, 'rb');
        if (! $fh) {
            return [];
        }

        if ($size > $maxBytes) {
            fseek($fh, -$maxBytes, SEEK_END);
        }
        $chunk = (string) fread($fh, $maxBytes);
        fclose($fh);

        $all = array_values(array_filter(preg_split('/\r?\n/', trim($chunk)) ?: [], fn ($l) => $l !== ''));

        return array_slice($all, -$lines);
    }

    /**
     * @return array{supported: bool, total_gb: float, used_gb: float, free_gb: float, percent: float}
     */
    private function getSystemRam(): array
    {
        $totalKb = 0.0;
        $freeKb = 0.0;

        try {
            if (PHP_OS_FAMILY === 'Linux' && @is_readable('/proc/meminfo')) {
                $meminfo = (string) @file_get_contents('/proc/meminfo');
                if (preg_match('/MemTotal:\s+(\d+)\s+kB/i', $meminfo, $mTotal)) {
                    $totalKb = (float) $mTotal[1];
                }
                if (preg_match('/MemAvailable:\s+(\d+)\s+kB/i', $meminfo, $mAvail)) {
                    $freeKb = (float) $mAvail[1];
                } elseif (preg_match('/MemFree:\s+(\d+)\s+kB/i', $meminfo, $mFree)) {
                    $freeKb = (float) $mFree[1];
                }
            } elseif (PHP_OS_FAMILY === 'Windows' && function_exists('shell_exec')) {
                $out = @shell_exec('powershell -NoProfile -Command "$os = Get-CimInstance Win32_OperatingSystem; Write-Output ($os.TotalVisibleMemorySize.ToString() + \',\' + $os.FreePhysicalMemory.ToString())"');
                if (is_string($out) && str_contains($out, ',')) {
                    $parts = explode(',', trim($out));
                    $totalKb = (float) ($parts[0] ?? 0);
                    $freeKb = (float) ($parts[1] ?? 0);
                }
            }
        } catch (\Throwable) {
            return [
                'supported' => false,
                'total_gb' => 0.0,
                'used_gb' => 0.0,
                'free_gb' => 0.0,
                'percent' => 0.0,
            ];
        }

        if ($totalKb <= 0) {
            return [
                'supported' => false,
                'total_gb' => 0.0,
                'used_gb' => 0.0,
                'free_gb' => 0.0,
                'percent' => 0.0,
            ];
        }

        $usedKb = max(0.0, $totalKb - $freeKb);

        return [
            'supported' => true,
            'total_gb' => round($totalKb / 1024 / 1024, 2),
            'used_gb' => round($usedKb / 1024 / 1024, 2),
            'free_gb' => round($freeKb / 1024 / 1024, 2),
            'percent' => round(($usedKb / $totalKb) * 100, 1),
        ];
    }
}
