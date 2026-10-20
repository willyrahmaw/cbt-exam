<?php

namespace App\Http\Controllers\Guru;

use App\Exports\NilaiUjianExport;
use App\Http\Controllers\Controller;
use App\Models\ExamAttempt;
use App\Models\Ujian;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class NilaiExportController extends Controller
{
    use AuthorizesRequests;

    public function export(Request $request, Ujian $ujian)
    {
        $this->authorize('manage', $ujian);

        $kelasId = $request->input('kelas_id') ? (int) $request->input('kelas_id') : null;
        $format = strtolower($request->input('format', 'xlsx'));
        $ext = in_array($format, ['csv', 'xlsx']) ? $format : 'xlsx';

        $fileName = 'rekap-nilai-'.Str::slug($ujian->judul).'-'.date('YmdHis').'.'.$ext;

        return Excel::download(new NilaiUjianExport($ujian->id, $kelasId), $fileName);
    }

    public function exportPdf(Request $request, Ujian $ujian)
    {
        $this->authorize('manage', $ujian);

        $kelasId = $request->input('kelas_id') ? (int) $request->input('kelas_id') : null;

        $attempts = ExamAttempt::with(['user.kelas', 'ujian.mataPelajaran'])
            ->where('ujian_id', $ujian->id)
            ->whereIn('status', ['selesai', 'waktu_habis', 'dilanggar'])
            ->when($kelasId, function ($q) use ($kelasId) {
                $q->whereHas('user', fn ($u) => $u->where('kelas_id', $kelasId));
            })
            ->latest('id')
            ->get();

        $pdf = Pdf::loadView('exports.admin-rekap-pdf', compact('attempts'))
            ->setPaper('a4', 'landscape');

        $fileName = 'rekap-nilai-'.Str::slug($ujian->judul).'-'.date('YmdHis').'.pdf';

        return $pdf->download($fileName);
    }
}
