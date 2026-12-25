<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExamAttempt;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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

    /**
     * @return array<string, mixed>
     */
    private function collectMetrics(): array
    {
        $dbOk = true;
        $dbLatencyMs = null;
        $dbSizeMb = 0.0;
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
        } catch (\Throwable) {
            $dbOk = false;
        }

        $rootPath = base_path();
        $diskTotal = @disk_total_space($rootPath) ?: 0;
        $diskFree = @disk_free_space($rootPath) ?: 0;
        $diskUsed = max(0, $diskTotal - $diskFree);
        $diskPercent = $diskTotal > 0 ? round(($diskUsed / $diskTotal) * 100, 1) : 0.0;

        $memUsedMb = round(memory_get_usage(true) / 1024 / 1024, 2);
        $memPeakMb = round(memory_get_peak_usage(true) / 1024 / 1024, 2);

        $activeAttempts = 0;
        $violatedAttempts = 0;
        $totalUsers = 0;
        try {
            $activeAttempts = ExamAttempt::where('status', 'berlangsung')->count();
            $violatedAttempts = ExamAttempt::where('status', 'dilanggar')->count();
            $totalUsers = User::where('is_active', true)->count();
        } catch (\Throwable) {
            // Abaikan jika tabel belum tersedia
        }

        $loadAvg = function_exists('sys_getloadavg') ? sys_getloadavg() : null;

        return [
            'checked_at' => now()->format('d/m/Y H:i:s'),
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'app_env' => (string) config('app.env'),
            'app_debug' => (bool) config('app.debug'),
            'cache_driver' => (string) config('cache.default'),
            'session_driver' => (string) config('session.driver'),
            'queue_driver' => (string) config('queue.default'),
            'db_ok' => $dbOk,
            'db_name' => $dbName,
            'db_latency_ms' => $dbLatencyMs,
            'db_size_mb' => $dbSizeMb,
            'disk_total_gb' => round($diskTotal / 1024 / 1024 / 1024, 2),
            'disk_used_gb' => round($diskUsed / 1024 / 1024 / 1024, 2),
            'disk_free_gb' => round($diskFree / 1024 / 1024 / 1024, 2),
            'disk_percent' => $diskPercent,
            'mem_used_mb' => $memUsedMb,
            'mem_peak_mb' => $memPeakMb,
            'mem_limit' => (string) ini_get('memory_limit'),
            'load_avg' => $loadAvg ? round((float) $loadAvg[0], 2) : null,
            'active_attempts' => $activeAttempts,
            'violated_attempts' => $violatedAttempts,
            'total_users' => $totalUsers,
        ];
    }
}
