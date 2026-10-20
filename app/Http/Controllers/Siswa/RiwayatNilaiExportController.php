<?php

namespace App\Http\Controllers\Siswa;

use App\Exports\SiswaRiwayatNilaiExport;
use App\Http\Controllers\Controller;
use App\Models\ExamAttempt;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class RiwayatNilaiExportController extends Controller
{
    public function exportPdf(Request $request)
    {
        $siswa = Auth::user();
        abort_if(! $siswa || $siswa->role !== 'siswa', 403);

        $mapelId = $request->input('mapel_id') ? (int) $request->input('mapel_id') : null;

        $attempts = ExamAttempt::with(['ujian.mataPelajaran', 'ujian.guru'])
            ->where('user_id', $siswa->id)
            ->whereIn('status', ['selesai', 'waktu_habis', 'dilanggar'])
            ->when($mapelId, function ($q) use ($mapelId) {
                $q->whereHas('ujian', fn ($u) => $u->where('mata_pelajaran_id', $mapelId));
            })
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

    public function exportExcel(Request $request)
    {
        $siswa = Auth::user();
        abort_if(! $siswa || $siswa->role !== 'siswa', 403);

        $mapelId = $request->input('mapel_id') ? (int) $request->input('mapel_id') : null;

        $fileName = 'riwayat-nilai-'.Str::slug($siswa->name).'-'.date('YmdHis').'.xlsx';

        return Excel::download(new SiswaRiwayatNilaiExport($siswa->id, $mapelId), $fileName);
    }
}
