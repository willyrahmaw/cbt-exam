<?php

namespace App\Http\Controllers\Admin;

use App\Exports\AdminRekapNilaiExport;
use App\Http\Controllers\Controller;
use App\Models\ExamAttempt;
use App\Models\User;
use App\Services\ExamRekapSyncService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class RekapNilaiExportController extends Controller
{
    public function exportPdf(Request $request)
    {
        abort_if(! Auth::check() || Auth::user()->role !== 'admin', 403);

        $ujianId = $request->input('ujian_id') ? (int) $request->input('ujian_id') : null;
        $mapelId = $request->input('mapel_id') ? (int) $request->input('mapel_id') : null;
        $kelasId = $request->input('kelas_id') ? (int) $request->input('kelas_id') : null;
        $search = $request->input('search');

        $query = ExamAttempt::with(['user.kelas', 'ujian.mataPelajaran', 'ujian.guru'])
            ->whereIn('status', ['selesai', 'waktu_habis'])
            ->when($search, function ($q) use ($search) {
                $q->whereHas('user', function ($u) use ($search) {
                    $u->where('name', 'like', '%'.$search.'%')
                        ->orWhere('nomor_induk', 'like', '%'.$search.'%');
                });
            })
            ->when($ujianId, fn ($q) => $q->where('ujian_id', $ujianId))
            ->when($mapelId, function ($q) use ($mapelId) {
                $q->whereHas('ujian', fn ($u) => $u->where('mata_pelajaran_id', $mapelId));
            })
            ->when($kelasId, function ($q) use ($kelasId) {
                $q->whereHas('user', fn ($u) => $u->where('kelas_id', $kelasId));
            })
            ->orderBy('finished_at', 'desc');

        $attempts = $query->get();

        $pdf = Pdf::loadView('exports.admin-rekap-pdf', compact('attempts'))
            ->setPaper('a4', 'landscape');

        $fileName = 'rekap-nilai-cbt-'.date('YmdHis').'.pdf';

        return $pdf->download($fileName);
    }

    public function exportExcel(Request $request)
    {
        abort_if(! Auth::check() || Auth::user()->role !== 'admin', 403);

        $ujianId = $request->input('ujian_id') ? (int) $request->input('ujian_id') : null;
        $mapelId = $request->input('mapel_id') ? (int) $request->input('mapel_id') : null;
        $kelasId = $request->input('kelas_id') ? (int) $request->input('kelas_id') : null;
        $search = $request->input('search');

        $fileName = 'rekap-nilai-cbt-'.date('YmdHis').'.xlsx';

        return Excel::download(new AdminRekapNilaiExport($ujianId, $mapelId, $kelasId, $search), $fileName);
    }

    public function exportPackage(Request $request, ExamRekapSyncService $syncService)
    {
        abort_if(! Auth::check() || Auth::user()->role !== 'admin', 403);

        $ujianId = $request->filled('ujian_id') ? (int) $request->input('ujian_id') : null;
        $mapelId = $request->filled('mapel_id') ? (int) $request->input('mapel_id') : null;
        $kelasId = $request->filled('kelas_id') ? (int) $request->input('kelas_id') : null;
        $search = $request->filled('search') ? (string) $request->input('search') : null;

        $package = $syncService->exportPackage($ujianId, $mapelId, $kelasId, $search);
        $fileName = 'paket-rekap-ujian-cbtv3-'.date('Ymd-His').'.json';

        return response()->streamDownload(function () use ($package): void {
            echo json_encode($package, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, $fileName, [
            'Content-Type' => 'application/json; charset=UTF-8',
        ]);
    }

    public function exportSiswaPdf(Request $request, User $siswa)
    {
        abort_if(! Auth::check() || Auth::user()->role !== 'admin', 403);

        $attempts = ExamAttempt::with(['ujian.mataPelajaran', 'ujian.guru'])
            ->where('user_id', $siswa->id)
            ->whereIn('status', ['selesai', 'waktu_habis', 'dilanggar'])
            ->orderBy('finished_at', 'desc')
            ->get();

        $totalSelesai = $attempts->count();
        $avgScore = $totalSelesai > 0 ? (float) $attempts->avg('score_total') : 0;
        $maxScore = $totalSelesai > 0 ? (float) $attempts->max('score_total') : 0;

        $tuntasCount = $attempts->filter(function ($att) {
            $kkm = (float) ($att->ujian->kkm ?? 75);

            return $att->score_total >= $kkm && ! $att->needs_grading && $att->status !== 'dilanggar';
        })->count();

        $tuntasPercent = $totalSelesai > 0 ? round(($tuntasCount / $totalSelesai) * 100) : 0;

        $stats = [
            'total_selesai' => $totalSelesai,
            'avg_score' => $avgScore,
            'max_score' => $maxScore,
            'tuntas_percent' => $tuntasPercent,
        ];

        $pdf = Pdf::loadView('exports.siswa-riwayat-pdf', compact('siswa', 'attempts', 'stats'))
            ->setPaper('a4', 'portrait');

        $fileName = 'transkrip-nilai-'.Str::slug($siswa->name).'-'.date('YmdHis').'.pdf';

        return $pdf->download($fileName);
    }
}
