<?php

namespace App\Services;

use App\Models\ExamActivityLog;
use App\Models\ExamAttempt;
use App\Models\ExamCharacterReport;
use App\Models\GradebookEntry;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\SupervisionNote;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AcademicSummaryService
{
    /**
     * Ringkasan eksekutif untuk Dashboard Summary (Waka, Kepala Sekolah, Pengawas Pembina).
     *
     * @return array<string, mixed>
     */
    public function getExecutiveSummary(): array
    {
        $totalSiswa = User::where('role', 'siswa')->where('is_active', true)->count();
        $totalKelas = Kelas::count();
        $totalGuru = User::where('role', 'guru')->where('is_active', true)->count();
        $totalUjianAktif = Ujian::where('is_active', true)->count();

        $completedStats = ExamAttempt::whereIn('status', ['selesai', 'waktu_habis'])
            ->selectRaw('COUNT(*) as total_attempts, AVG(score_total) as avg_score')
            ->first();

        $avgCharacter = ExamCharacterReport::selectRaw(
            'AVG(kejujuran) as avg_kejujuran, AVG(kedisiplinan) as avg_kedisiplinan, AVG(tanggung_jawab) as avg_tanggung_jawab, AVG(integritas) as avg_integritas'
        )->first();

        $predikatCounts = ExamCharacterReport::select('predikat', DB::raw('COUNT(*) as total'))
            ->groupBy('predikat')
            ->pluck('total', 'predikat')
            ->all();

        $openSupervisionCount = SupervisionNote::where('status', 'terkirim')->count();

        return [
            'total_siswa' => $totalSiswa,
            'total_kelas' => $totalKelas,
            'total_guru' => $totalGuru,
            'total_ujian_aktif' => $totalUjianAktif,
            'total_attempts' => (int) ($completedStats?->total_attempts ?? 0),
            'avg_score' => $completedStats?->avg_score !== null ? round((float) $completedStats->avg_score, 2) : null,
            'avg_kejujuran' => $avgCharacter?->avg_kejujuran !== null ? round((float) $avgCharacter->avg_kejujuran, 1) : null,
            'avg_kedisiplinan' => $avgCharacter?->avg_kedisiplinan !== null ? round((float) $avgCharacter->avg_kedisiplinan, 1) : null,
            'avg_tanggung_jawab' => $avgCharacter?->avg_tanggung_jawab !== null ? round((float) $avgCharacter->avg_tanggung_jawab, 1) : null,
            'avg_integritas' => $avgCharacter?->avg_integritas !== null ? round((float) $avgCharacter->avg_integritas, 1) : null,
            'predikat_counts' => $predikatCounts,
            'open_supervision_count' => $openSupervisionCount,
        ];
    }

    /**
     * Rekap performa per kelas (21 kelas) untuk grafik & tabel analitik.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getClassPerformanceRows(): Collection
    {
        $classes = Kelas::with('waliKelas:id,name')
            ->withCount('siswas')
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get();

        $attemptStats = ExamAttempt::query()
            ->join('users', 'users.id', '=', 'exam_attempts.user_id')
            ->whereIn('exam_attempts.status', ['selesai', 'waktu_habis', 'dilanggar'])
            ->selectRaw('users.kelas_id, COUNT(*) as attempts_count, AVG(CASE WHEN exam_attempts.status IN ("selesai","waktu_habis") THEN exam_attempts.score_total ELSE NULL END) as avg_score, SUM(exam_attempts.violation_count) as total_violations')
            ->groupBy('users.kelas_id')
            ->get()
            ->keyBy('kelas_id');

        $characterStats = ExamCharacterReport::query()
            ->join('users', 'users.id', '=', 'exam_character_reports.user_id')
            ->selectRaw('users.kelas_id, AVG(exam_character_reports.integritas) as avg_integritas')
            ->groupBy('users.kelas_id')
            ->get()
            ->keyBy('kelas_id');

        return $classes->map(function (Kelas $kelas) use ($attemptStats, $characterStats): array {
            $att = $attemptStats->get($kelas->id);
            $chr = $characterStats->get($kelas->id);

            return [
                'kelas_id' => $kelas->id,
                'nama' => $kelas->nama,
                'tingkat' => $kelas->tingkat,
                'wali_kelas' => $kelas->waliKelas?->name ?? '-',
                'siswas_count' => (int) $kelas->siswas_count,
                'attempts_count' => (int) ($att?->attempts_count ?? 0),
                'avg_score' => $att?->avg_score !== null ? round((float) $att->avg_score, 2) : null,
                'total_violations' => (int) ($att?->total_violations ?? 0),
                'avg_integritas' => $chr?->avg_integritas !== null ? round((float) $chr->avg_integritas, 1) : null,
            ];
        });
    }

    /**
     * Early Warning System: kelas dengan rata-rata rendah / pelanggaran tinggi.
     *
     * @return array{low_score_classes: array<int, array<string, mixed>>, high_violation_classes: array<int, array<string, mixed>>}
     */
    public function getEarlyWarnings(): array
    {
        $rows = $this->getClassPerformanceRows();

        $lowScore = $rows
            ->filter(fn (array $r) => $r['avg_score'] !== null && $r['avg_score'] < 65)
            ->sortBy('avg_score')
            ->values()
            ->all();

        $highViolations = $rows
            ->filter(fn (array $r) => $r['total_violations'] >= 5)
            ->sortByDesc('total_violations')
            ->values()
            ->all();

        return [
            'low_score_classes' => $lowScore,
            'high_violation_classes' => $highViolations,
        ];
    }

    /**
     * Daftar rapor karakter terbaru, opsional filter per kelas.
     *
     * @return Collection<int, ExamCharacterReport>
     */
    public function getCharacterReports(?int $kelasId = null, int $limit = 100): Collection
    {
        return ExamCharacterReport::with(['user:id,name,nomor_induk,nomor_peserta,kelas_id', 'user.kelas:id,nama', 'ujian:id,judul'])
            ->when($kelasId, fn ($q) => $q->whereHas('user', fn ($uq) => $uq->where('kelas_id', $kelasId)))
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Paket analitik lengkap Dashboard Summary khusus Admin & Waka Akademik.
     *
     * @return array<string, mixed>
     */
    public function getAdminWakaAnalytics(): array
    {
        $summary = $this->getExecutiveSummary();
        $gradeStats = GradebookEntry::query()
            ->selectRaw('COUNT(nilai_rapor) as total_rapor, AVG(nilai_rapor) as avg_rapor, SUM(CASE WHEN nilai_rapor >= 75 THEN 1 ELSE 0 END) as pass_count')
            ->first();

        $totalRapor = (int) ($gradeStats?->total_rapor ?? 0);
        $summary['avg_rapor'] = $gradeStats?->avg_rapor !== null ? round((float) $gradeStats->avg_rapor, 2) : null;
        $summary['kktp_pass_rate'] = $totalRapor > 0
            ? round(((int) ($gradeStats?->pass_count ?? 0) / $totalRapor) * 100, 1)
            : null;

        return [
            'summary' => $summary,
            'longitudinal' => $this->buildLongitudinalTrend($summary['avg_integritas']),
            'mapelAverages' => $this->buildMapelAverages(),
            'classAverages' => $this->getClassPerformanceRows()->values()->all(),
            'examIncidents' => $this->buildExamIncidents(),
            'questionBank' => $this->buildQuestionBankStats(),
            'recentLogs' => ExamActivityLog::with(['attempt.user:id,name', 'attempt.ujian:id,judul'])
                ->latest('id')
                ->limit(5)
                ->get(),
            'ksReflections' => SupervisionNote::with(['kepalaSekolah:id,name', 'pengawas:id,name'])
                ->whereNotNull('respon_kepala_sekolah')
                ->latest('responded_at')
                ->limit(5)
                ->get(),
            'supervisionNotes' => SupervisionNote::with(['pengawas:id,name', 'kepalaSekolah:id,name'])
                ->latest('id')
                ->limit(5)
                ->get(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildLongitudinalTrend(?float $fallbackIntegrity): array
    {
        $rows = GradebookEntry::query()
            ->join('gradebooks', 'gradebooks.id', '=', 'gradebook_entries.gradebook_id')
            ->whereNotNull('gradebook_entries.nilai_rapor')
            ->selectRaw('gradebooks.tahun_pelajaran, gradebooks.semester, AVG(COALESCE(gradebook_entries.na_sas, gradebook_entries.nilai_rapor)) as avg_nilai, COUNT(*) as total_rows, SUM(CASE WHEN gradebook_entries.nilai_rapor >= 75 THEN 1 ELSE 0 END) as pass_rows')
            ->groupBy('gradebooks.tahun_pelajaran', 'gradebooks.semester')
            ->orderBy('gradebooks.tahun_pelajaran')
            ->orderBy('gradebooks.semester')
            ->get();

        return $rows->map(function ($r) use ($fallbackIntegrity): array {
            $total = max(1, (int) $r->total_rows);
            $semShort = str_contains((string) $r->semester, '1') ? 'S1' : 'S2';

            return [
                'label' => $r->tahun_pelajaran.' '.$semShort,
                'avg_nilai' => round((float) $r->avg_nilai, 1),
                'kktp_rate' => round(((int) $r->pass_rows / $total) * 100, 1),
                'avg_integritas' => $fallbackIntegrity !== null ? round($fallbackIntegrity, 1) : 0.0,
            ];
        })->values()->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function buildMapelAverages(): array
    {
        $raporByMapel = GradebookEntry::query()
            ->join('gradebooks', 'gradebooks.id', '=', 'gradebook_entries.gradebook_id')
            ->whereNotNull('gradebook_entries.nilai_rapor')
            ->selectRaw('gradebooks.mata_pelajaran_id, AVG(gradebook_entries.nilai_rapor) as avg_nilai')
            ->groupBy('gradebooks.mata_pelajaran_id')
            ->pluck('avg_nilai', 'mata_pelajaran_id');

        $cbtByMapel = ExamAttempt::query()
            ->join('ujian', 'ujian.id', '=', 'exam_attempts.ujian_id')
            ->whereIn('exam_attempts.status', ['selesai', 'waktu_habis'])
            ->selectRaw('ujian.mata_pelajaran_id, AVG(exam_attempts.score_total) as avg_cbt')
            ->groupBy('ujian.mata_pelajaran_id')
            ->pluck('avg_cbt', 'mata_pelajaran_id');

        return MataPelajaran::orderBy('nama')
            ->get(['id', 'nama', 'kode'])
            ->map(function (MataPelajaran $m) use ($raporByMapel, $cbtByMapel): array {
                $rapor = $raporByMapel->get($m->id);
                $cbt = $cbtByMapel->get($m->id);
                $score = $rapor !== null ? (float) $rapor : ($cbt !== null ? (float) $cbt : 0.0);

                return [
                    'nama' => $m->nama,
                    'kode' => $m->kode,
                    'avg_nilai' => round($score, 1),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<string, int|float>
     */
    private function buildExamIncidents(): array
    {
        $row = ExamAttempt::query()
            ->selectRaw("SUM(CASE WHEN status != 'dilanggar' AND violation_count = 0 THEN 1 ELSE 0 END) as tertib")
            ->selectRaw("SUM(CASE WHEN status != 'dilanggar' AND violation_count > 0 THEN 1 ELSE 0 END) as pelanggaran_ringan")
            ->selectRaw("SUM(CASE WHEN status = 'dilanggar' THEN 1 ELSE 0 END) as terkunci")
            ->first();

        $tertib = (int) ($row?->tertib ?? 0);
        $ringan = (int) ($row?->pelanggaran_ringan ?? 0);
        $terkunci = (int) ($row?->terkunci ?? 0);
        $total = max(1, $tertib + $ringan + $terkunci);

        return [
            'tertib' => $tertib,
            'pelanggaran_ringan' => $ringan,
            'terkunci' => $terkunci,
            'total' => $tertib + $ringan + $terkunci,
            'tertib_pct' => round(($tertib / $total) * 100, 1),
            'ringan_pct' => round(($ringan / $total) * 100, 1),
            'terkunci_pct' => round(($terkunci / $total) * 100, 1),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildQuestionBankStats(): array
    {
        $byMapel = Soal::query()
            ->join('mata_pelajaran', 'mata_pelajaran.id', '=', 'soal.mata_pelajaran_id')
            ->selectRaw('mata_pelajaran.nama, COUNT(soal.id) as total')
            ->groupBy('mata_pelajaran.id', 'mata_pelajaran.nama')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => ['nama' => $r->nama, 'total' => (int) $r->total])
            ->values()
            ->all();

        $byType = Soal::query()
            ->selectRaw('tipe, COUNT(*) as total')
            ->groupBy('tipe')
            ->pluck('total', 'tipe')
            ->all();

        return [
            'total_soal' => array_sum($byType),
            'by_mapel' => $byMapel,
            'by_type' => $byType,
        ];
    }
}
