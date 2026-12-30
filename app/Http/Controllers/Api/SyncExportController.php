<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CbtSetting;
use App\Models\Gradebook;
use App\Models\PemilosEvent;
use App\Models\Ujian;
use App\Services\ExamRekapSyncService;
use App\Services\GradebookPackageSyncService;
use App\Services\PemilosBackupService;
use App\Services\SyncJwtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SyncExportController extends Controller
{
    public function issueToken(Request $request, SyncJwtService $jwtService): JsonResponse
    {
        if ($ipError = $this->checkIpAllowlist($request)) {
            return $ipError;
        }

        $secret = $this->configuredSecret();
        if ($secret === '') {
            return response()->json([
                'ok' => false,
                'message' => 'API Sinkronisasi belum diaktifkan di server ini.',
            ], 403);
        }

        $providedKey = trim((string) $request->header('X-Sync-Key', ''));
        if ($providedKey === '') {
            $providedKey = trim((string) $request->input('client_secret', ''));
        }

        if ($providedKey === '' || ! hash_equals($secret, $providedKey)) {
            return response()->json([
                'ok' => false,
                'message' => 'API Key / Client Secret tidak valid.',
            ], 401);
        }

        $issued = $jwtService->issueToken($secret, (string) url('/'));

        AuditLog::record(
            'api.sync_token_issued',
            'Menerbitkan JWT HS256 (15 menit, read-only) untuk sinkronisasi nilai dari IP '.$request->ip(),
            'sync_api',
            null,
            ['jti' => $issued['jti'], 'ip' => $request->ip(), 'scope' => $issued['scope']]
        );

        return response()->json(array_merge(['ok' => true], $issued));
    }

    public function ping(Request $request, SyncJwtService $jwtService): JsonResponse
    {
        if ($error = $this->authorizeJwt($request, $jwtService)) {
            return $error;
        }

        return response()->json([
            'ok' => true,
            'auth' => 'JWT-HS256',
            'school_name' => (string) CbtSetting::get('school_name', 'CBT Sekolah'),
            'version' => 1,
            'counts' => [
                'ujians' => Ujian::whereHas('attempts', fn ($q) => $q->whereIn('status', ['selesai', 'waktu_habis']))->count(),
                'gradebooks' => Gradebook::count(),
                'pemilos' => PemilosEvent::count(),
            ],
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function rekap(Request $request, SyncJwtService $jwtService, ExamRekapSyncService $syncService): JsonResponse
    {
        if ($error = $this->authorizeJwt($request, $jwtService)) {
            return $error;
        }

        $ujianId = $request->filled('ujian_id') ? (int) $request->input('ujian_id') : null;
        $mapelId = $request->filled('mapel_id') ? (int) $request->input('mapel_id') : null;
        $kelasId = $request->filled('kelas_id') ? (int) $request->input('kelas_id') : null;
        $search = $request->filled('search') ? (string) $request->input('search') : null;

        $package = $syncService->exportPackage($ujianId, $mapelId, $kelasId, $search);

        AuditLog::record(
            'api.sync_rekap_exported',
            'Akses API JWT read-only /api/v1/sync/rekap dari IP '.$request->ip().' ('.count($package['ujians'] ?? []).' ujian)',
            'sync_api',
            null,
            ['ip' => $request->ip(), 'ujian_count' => count($package['ujians'] ?? [])]
        );

        return response()->json($package);
    }

    public function gradebooks(Request $request, SyncJwtService $jwtService, GradebookPackageSyncService $syncService): JsonResponse
    {
        if ($error = $this->authorizeJwt($request, $jwtService)) {
            return $error;
        }

        $semester = $request->filled('semester') ? (string) $request->input('semester') : null;
        $tahun = $request->filled('tahun_pelajaran') ? (string) $request->input('tahun_pelajaran') : null;
        $kelasId = $request->filled('kelas_id') ? (int) $request->input('kelas_id') : null;
        $mapelId = $request->filled('mata_pelajaran_id') ? (int) $request->input('mata_pelajaran_id') : null;

        $package = $syncService->exportPackage($semester, $tahun, $kelasId, $mapelId);

        AuditLog::record(
            'api.sync_gradebooks_exported',
            'Akses API JWT read-only /api/v1/sync/gradebooks dari IP '.$request->ip().' ('.count($package['gradebooks'] ?? []).' buku nilai)',
            'sync_api',
            null,
            ['ip' => $request->ip(), 'gradebook_count' => count($package['gradebooks'] ?? [])]
        );

        return response()->json($package);
    }

    public function pemilos(Request $request, SyncJwtService $jwtService, PemilosBackupService $backupService): JsonResponse
    {
        if ($error = $this->authorizeJwt($request, $jwtService)) {
            return $error;
        }

        $eventId = $request->filled('event_id') ? (int) $request->input('event_id') : null;
        $events = PemilosEvent::query()
            ->when($eventId !== null, fn ($q) => $q->where('id', $eventId))
            ->orderByDesc('id')
            ->get();

        $packages = $events->map(function ($e) use ($backupService): array {
            /** @var PemilosEvent $e */
            return $backupService->exportEvent($e);
        })->values()->all();

        AuditLog::record(
            'api.sync_pemilos_exported',
            'Akses API JWT read-only /api/v1/sync/pemilos dari IP '.$request->ip().' ('.count($packages).' event)',
            'sync_api',
            null,
            ['ip' => $request->ip(), 'event_count' => count($packages)]
        );

        return response()->json([
            'ok' => true,
            'schema' => 'cbtv3.pemilos_bundle',
            'version' => 1,
            'exported_at' => now()->toIso8601String(),
            'events' => $packages,
        ]);
    }

    protected function authorizeJwt(Request $request, SyncJwtService $jwtService): ?JsonResponse
    {
        if ($ipError = $this->checkIpAllowlist($request)) {
            return $ipError;
        }

        $secret = $this->configuredSecret();
        if ($secret === '') {
            return response()->json([
                'ok' => false,
                'message' => 'API Sinkronisasi belum diaktifkan di server ini.',
            ], 403);
        }

        $bearer = trim((string) $request->bearerToken());
        if ($bearer === '') {
            return response()->json([
                'ok' => false,
                'message' => 'Header Authorization: Bearer <JWT> wajib disertakan.',
            ], 401);
        }

        $payload = $jwtService->verifyToken($bearer, $secret, SyncJwtService::SCOPE_READ);
        if ($payload === null) {
            return response()->json([
                'ok' => false,
                'message' => 'JWT tidak valid atau sudah kedaluwarsa.',
            ], 401);
        }

        return null;
    }

    protected function checkIpAllowlist(Request $request): ?JsonResponse
    {
        $rawAllowed = trim((string) (CbtSetting::get('sync_allowed_ips', '') ?: config('cbt.sync_allowed_ips', '')));
        if ($rawAllowed === '') {
            return null;
        }

        $allowedIps = array_values(array_filter(array_map('trim', explode(',', $rawAllowed))));
        if (! empty($allowedIps) && ! in_array((string) $request->ip(), $allowedIps, true)) {
            return response()->json([
                'ok' => false,
                'message' => 'Alamat IP tidak diizinkan mengakses API sinkronisasi.',
            ], 403);
        }

        return null;
    }

    protected function configuredSecret(): string
    {
        return trim((string) (CbtSetting::get('sync_api_token', '') ?: config('cbt.sync_api_token', '')));
    }
}
