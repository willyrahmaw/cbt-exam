<?php

namespace App\Http\Controllers\Guru;

use App\Exports\AnalisisButirSoalExport;
use App\Exports\EbantuBukuNilaiExport;
use App\Exports\EraporSiapPasteExport;
use App\Exports\NilaiUjianExport;
use App\Http\Controllers\Controller;
use App\Models\ExamAttempt;
use App\Models\Gradebook;
use App\Models\Ujian;
use App\Services\GradebookCalculatorService;
use App\Services\ItemAnalysisService;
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
        abort_unless($request->user()?->canModule('koreksi_nilai', 'read'), 403, 'Peran Anda tidak memiliki izin mengekspor nilai.');
        $this->authorize('view', $ujian);

        $kelasId = $request->input('kelas_id') ? (int) $request->input('kelas_id') : null;
        $allowedKelasIds = $ujian->assignedKelasIdsForGuru($request->user());
        if ($allowedKelasIds !== null && $kelasId && ! in_array($kelasId, $allowedKelasIds, true)) {
            abort(403, 'Anda tidak mengampu kelas tersebut.');
        }
        $format = strtolower($request->input('format', 'xlsx'));
        $ext = in_array($format, ['csv', 'xlsx']) ? $format : 'xlsx';

        $fileName = 'rekap-nilai-'.Str::slug($ujian->judul).'-'.date('YmdHis').'.'.$ext;

        return Excel::download(new NilaiUjianExport($ujian->id, $kelasId, $allowedKelasIds), $fileName);
    }

    public function exportPdf(Request $request, Ujian $ujian)
    {
        abort_unless($request->user()?->canModule('koreksi_nilai', 'read'), 403, 'Peran Anda tidak memiliki izin mengekspor nilai.');
        $this->authorize('view', $ujian);

        $kelasId = $request->input('kelas_id') ? (int) $request->input('kelas_id') : null;
        $allowedKelasIds = $ujian->assignedKelasIdsForGuru($request->user());
        if ($allowedKelasIds !== null && $kelasId && ! in_array($kelasId, $allowedKelasIds, true)) {
            abort(403, 'Anda tidak mengampu kelas tersebut.');
        }

        $attempts = ExamAttempt::with(['user.kelas', 'ujian.mataPelajaran'])
            ->where('ujian_id', $ujian->id)
            ->whereIn('status', ['selesai', 'waktu_habis', 'dilanggar'])
            ->when($allowedKelasIds !== null, function ($q) use ($allowedKelasIds) {
                $q->whereHas('user', fn ($u) => $u->whereIn('kelas_id', $allowedKelasIds));
            })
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

    public function exportAnalisis(Request $request, Ujian $ujian, ItemAnalysisService $service)
    {
        abort_unless($request->user()?->canModule('koreksi_nilai', 'read'), 403, 'Peran Anda tidak memiliki izin mengekspor analisis soal.');
        $this->authorize('view', $ujian);

        $kelasId = $request->input('kelas_id') ? (int) $request->input('kelas_id') : null;
        $allowedKelasIds = $ujian->assignedKelasIdsForGuru($request->user());
        if ($allowedKelasIds !== null && $kelasId && ! in_array($kelasId, $allowedKelasIds, true)) {
            abort(403, 'Anda tidak mengampu kelas tersebut.');
        }
        $sortBy = $request->input('sort', 'name') === 'score_desc' ? 'score_desc' : 'name';

        $analysis = $service->analyze($ujian, $kelasId, $sortBy);
        $fileName = 'analisis-butir-soal-0-1-'.Str::slug($ujian->judul).'-'.date('YmdHis').'.xlsx';

        return Excel::download(new AnalisisButirSoalExport($analysis), $fileName);
    }

    public function exportEbantu(Gradebook $gradebook, GradebookCalculatorService $calculator)
    {
        $this->authorize('manage', $gradebook);

        $gradebook->load(['mataPelajaran', 'kelas', 'guru']);
        $bookData = $calculator->buildBookViewData($gradebook);

        $mapelSlug = Str::slug($gradebook->mataPelajaran->nama ?? 'mapel');
        $kelasSlug = Str::slug($gradebook->kelas->nama ?? 'kelas');
        $fileName = "ebantu-nilai-{$mapelSlug}-{$kelasSlug}-".date('YmdHis').'.xlsx';

        return Excel::download(new EbantuBukuNilaiExport($gradebook, $bookData), $fileName);
    }

    public function exportErapor(Gradebook $gradebook, GradebookCalculatorService $calculator)
    {
        $this->authorize('manage', $gradebook);

        $gradebook->load(['mataPelajaran', 'kelas', 'guru']);
        $bookData = $calculator->buildBookViewData($gradebook);

        $mapelSlug = Str::slug($gradebook->mataPelajaran->nama ?? 'mapel');
        $kelasSlug = Str::slug($gradebook->kelas->nama ?? 'kelas');
        $fileName = "siap-paste-erapor-{$mapelSlug}-{$kelasSlug}-".date('YmdHis').'.xlsx';

        return Excel::download(new EraporSiapPasteExport($gradebook, $bookData), $fileName);
    }
}
