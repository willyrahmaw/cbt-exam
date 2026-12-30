<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CbtSetting;
use App\Models\Gradebook;
use App\Models\Ujian;
use App\Services\ExamRekapSyncService;
use App\Services\GradebookPackageSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SyncExportController extends Controller
{
    public function ping(Request $request): JsonResponse
    {
        if ($error = $this->authorizeSyncToken($request)) {
            return $error;
        }

        return response()->json([
            'ok' => true,
            'school_name' => (string) CbtSetting::get('school_name', 'CBT Sekolah'),
            'version' => 1,
            'counts' => [
                'ujians' => Ujian::whereHas('attempts', fn ($q) => $q->whereIn('status', ['selesai', 'waktu_habis']))->count(),
                'gradebooks' => Gradebook::count(),
            ],
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function rekap(Request $request, ExamRekapSyncService $syncService): JsonResponse
    {
        if ($error = $this->authorizeSyncToken($request)) {
            return $error;
        }

        $ujianId = $request->filled('ujian_id') ? (int) $request->input('ujian_id') : null;
        $mapelId = $request->filled('mapel_id') ? (int) $request->input('mapel_id') : null;
        $kelasId = $request->filled('kelas_id') ? (int) $request->input('kelas_id') : null;
        $search = $request->filled('search') ? (string) $request->input('search') : null;

        return response()->json(
            $syncService->exportPackage($ujianId, $mapelId, $kelasId, $search)
        );
    }

    public function gradebooks(Request $request, GradebookPackageSyncService $syncService): JsonResponse
    {
        if ($error = $this->authorizeSyncToken($request)) {
            return $error;
        }

        $semester = $request->filled('semester') ? (string) $request->input('semester') : null;
        $tahun = $request->filled('tahun_pelajaran') ? (string) $request->input('tahun_pelajaran') : null;
        $kelasId = $request->filled('kelas_id') ? (int) $request->input('kelas_id') : null;
        $mapelId = $request->filled('mata_pelajaran_id') ? (int) $request->input('mata_pelajaran_id') : null;

        return response()->json(
            $syncService->exportPackage($semester, $tahun, $kelasId, $mapelId)
        );
    }

    protected function authorizeSyncToken(Request $request): ?JsonResponse
    {
        $configured = trim((string) (CbtSetting::get('sync_api_token', '') ?: config('cbt.sync_api_token', '')));
        if ($configured === '') {
            return response()->json([
                'ok' => false,
                'message' => 'API Sinkronisasi belum diaktifkan di server ini.',
            ], 403);
        }

        $provided = trim((string) $request->header('X-Sync-Token', ''));
        if ($provided === '') {
            $provided = trim((string) $request->bearerToken());
        }

        if ($provided === '' || ! hash_equals($configured, $provided)) {
            return response()->json([
                'ok' => false,
                'message' => 'Token sinkronisasi tidak valid.',
            ], 401);
        }

        return null;
    }
}
