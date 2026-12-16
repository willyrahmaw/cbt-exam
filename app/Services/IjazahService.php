<?php

namespace App\Services;

use App\Models\ExamAttempt;
use App\Models\IjazahEntry;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class IjazahService
{
    public function __construct(
        private readonly AcademicRecapService $recapService,
    ) {}

    /**
     * Hitung AS dan NI sesuai rumus resmi:
     * - Jika ada 2 ujian (UT & UP): AS = (UT + UP) / 2, NI = 60% * NR + 40% * AS
     * - Jika hanya UT saja: AS = UT, NI = 60% * NR + 40% * UT
     *
     * @return array{nr_rata: ?float, as_score: ?float, nilai_ijazah: ?float}
     */
    public function calculateScores(
        ?float $nrRata,
        ?float $utScore,
        ?float $upScore,
        bool $hasPraktik
    ): array {
        $asScore = null;
        if ($hasPraktik && $utScore !== null && $upScore !== null) {
            $asScore = round(($utScore + $upScore) / 2.0, 2);
        } elseif ($utScore !== null) {
            $asScore = round($utScore, 2);
        }

        $nilaiIjazah = ($nrRata !== null && $asScore !== null)
            ? round((0.60 * $nrRata) + (0.40 * $asScore), 2)
            : null;

        return [
            'nr_rata' => $nrRata !== null ? round($nrRata, 2) : null,
            'as_score' => $asScore,
            'nilai_ijazah' => $nilaiIjazah,
        ];
    }

    /**
     * Rekap Nilai Ijazah (NI) keseluruhan mata pelajaran dalam 1 kelas.
     *
     * @return array{
     *     mapels: Collection<int, MataPelajaran>,
     *     rows: array<int, array<string, mixed>>
     * }
     */
    public function getClassIjazahMatrix(int $kelasId, string $tahunPelajaran): array
    {
        $mapels = MataPelajaran::orderBy('nama')->get(['id', 'nama', 'kode']);
        $students = User::where('role', 'siswa')
            ->where('kelas_id', $kelasId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'nomor_induk', 'nomor_peserta']);

        $entriesBySiswa = IjazahEntry::where('kelas_id', $kelasId)
            ->where('tahun_pelajaran', $tahunPelajaran)
            ->get(['siswa_id', 'mata_pelajaran_id', 'nilai_ijazah'])
            ->groupBy('siswa_id');

        $rows = [];
        foreach ($students as $idx => $student) {
            $studentEntries = $entriesBySiswa->get($student->id, collect())->keyBy('mata_pelajaran_id');
            $scores = [];
            $valid = [];

            foreach ($mapels as $mapel) {
                $entry = $studentEntries->get($mapel->id);
                $val = $entry && $entry->nilai_ijazah !== null ? (float) $entry->nilai_ijazah : null;
                $scores[$mapel->id] = $val;
                if ($val !== null) {
                    $valid[] = $val;
                }
            }

            $rows[] = [
                'no' => $idx + 1,
                'siswa_id' => $student->id,
                'name' => $student->name,
                'nomor_induk' => $student->nomor_induk ?? '-',
                'nomor_peserta' => $student->nomor_peserta ?? '-',
                'scores' => $scores,
                'sum' => $valid !== [] ? round(array_sum($valid), 2) : null,
                'avg' => $valid !== [] ? round(array_sum($valid) / count($valid), 2) : null,
                'rank' => null,
            ];
        }

        $ranked = collect($rows)
            ->filter(fn (array $r) => $r['avg'] !== null)
            ->sortByDesc('avg')
            ->values();

        $rankBySiswa = [];
        foreach ($ranked as $pos => $r) {
            $rankBySiswa[$r['siswa_id']] = $pos + 1;
        }
        foreach ($rows as &$row) {
            $row['rank'] = $rankBySiswa[$row['siswa_id']] ?? null;
        }
        unset($row);

        return [
            'mapels' => $mapels,
            'rows' => $rows,
        ];
    }

    /**
     * Ambil daftar baris Nilai Ijazah per kelas & mapel.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getRows(int $kelasId, int $mataPelajaranId, string $tahunPelajaran): array
    {
        $students = User::where('role', 'siswa')
            ->where('kelas_id', $kelasId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'nomor_induk', 'nomor_peserta']);

        $entries = IjazahEntry::where('kelas_id', $kelasId)
            ->where('mata_pelajaran_id', $mataPelajaranId)
            ->where('tahun_pelajaran', $tahunPelajaran)
            ->get()
            ->keyBy('siswa_id');

        $rows = [];
        foreach ($students as $idx => $student) {
            /** @var IjazahEntry|null $entry */
            $entry = $entries->get($student->id);

            $rows[] = [
                'no' => $idx + 1,
                'siswa_id' => $student->id,
                'name' => $student->name,
                'nomor_induk' => $student->nomor_induk ?? '-',
                'nomor_peserta' => $student->nomor_peserta ?? '-',
                'nr_sem_1' => $entry?->nr_sem_1,
                'nr_sem_2' => $entry?->nr_sem_2,
                'nr_sem_3' => $entry?->nr_sem_3,
                'nr_sem_4' => $entry?->nr_sem_4,
                'nr_sem_5' => $entry?->nr_sem_5,
                'nr_sem_6' => $entry?->nr_sem_6,
                'nr_rata' => $entry?->nr_rata,
                'ut_score' => $entry?->ut_score,
                'ut_source' => $entry?->ut_source ?? 'manual',
                'up_score' => $entry?->up_score,
                'has_praktik' => (bool) ($entry?->has_praktik ?? false),
                'as_score' => $entry?->as_score,
                'nilai_ijazah' => $entry?->nilai_ijazah,
            ];
        }

        return $rows;
    }

    /**
     * Tarik otomatis Nilai Rapor Semester 1 s.d. 6 ke tabel Nilai Ijazah.
     */
    public function pullNrFromRapor(int $kelasId, int $mataPelajaranId, string $tahunPelajaran, int $actorId): int
    {
        $raporRows = $this->recapService->getSemester1To6ByMapel($kelasId, $mataPelajaranId);
        $updated = 0;

        DB::transaction(function () use ($raporRows, $kelasId, $mataPelajaranId, $tahunPelajaran, $actorId, &$updated): void {
            foreach ($raporRows as $r) {
                $entry = IjazahEntry::firstOrNew([
                    'siswa_id' => $r['siswa_id'],
                    'mata_pelajaran_id' => $mataPelajaranId,
                    'tahun_pelajaran' => $tahunPelajaran,
                ]);

                $entry->kelas_id = $kelasId;
                for ($s = 1; $s <= 6; $s++) {
                    $entry->{"nr_sem_{$s}"} = $r['semesters'][$s];
                }
                $entry->nr_rata = $r['nr_rata'];

                $calc = $this->calculateScores(
                    $entry->nr_rata,
                    $entry->ut_score,
                    $entry->up_score,
                    (bool) $entry->has_praktik
                );
                $entry->as_score = $calc['as_score'];
                $entry->nilai_ijazah = $calc['nilai_ijazah'];
                $entry->updated_by = $actorId;
                $entry->save();
                $updated++;
            }
        });

        return $updated;
    }

    /**
     * Tarik nilai Ujian Tulis (UT) dari ujian CBT ke Nilai Ijazah.
     */
    public function pullUtFromCbt(
        int $kelasId,
        int $mataPelajaranId,
        int $ujianId,
        string $tahunPelajaran,
        int $actorId
    ): int {
        $siswaIds = User::where('role', 'siswa')
            ->where('kelas_id', $kelasId)
            ->where('is_active', true)
            ->pluck('id')
            ->all();

        $bestScores = ExamAttempt::where('ujian_id', $ujianId)
            ->whereIn('user_id', $siswaIds)
            ->whereIn('status', ['selesai', 'waktu_habis'])
            ->selectRaw('user_id, MAX(score_total) as best_score')
            ->groupBy('user_id')
            ->pluck('best_score', 'user_id');

        $updated = 0;

        DB::transaction(function () use ($bestScores, $kelasId, $mataPelajaranId, $tahunPelajaran, $actorId, &$updated): void {
            foreach ($bestScores as $siswaId => $score) {
                $entry = IjazahEntry::firstOrNew([
                    'siswa_id' => (int) $siswaId,
                    'mata_pelajaran_id' => $mataPelajaranId,
                    'tahun_pelajaran' => $tahunPelajaran,
                ]);

                $entry->kelas_id = $kelasId;
                $entry->ut_score = round((float) $score, 2);
                $entry->ut_source = 'cbt';

                $calc = $this->calculateScores(
                    $entry->nr_rata,
                    $entry->ut_score,
                    $entry->up_score,
                    (bool) $entry->has_praktik
                );
                $entry->as_score = $calc['as_score'];
                $entry->nilai_ijazah = $calc['nilai_ijazah'];
                $entry->updated_by = $actorId;
                $entry->save();
                $updated++;
            }
        });

        return $updated;
    }

    /**
     * Simpan perubahan Nilai Ijazah (hanya Admin & Waka Akademik).
     *
     * @param  array<int, array<string, mixed>>  $draftRows
     */
    public function saveEntries(
        int $kelasId,
        int $mataPelajaranId,
        string $tahunPelajaran,
        array $draftRows,
        int $actorId
    ): void {
        DB::transaction(function () use ($draftRows, $kelasId, $mataPelajaranId, $tahunPelajaran, $actorId): void {
            foreach ($draftRows as $siswaId => $row) {
                $sems = [];
                $filled = [];
                for ($s = 1; $s <= 6; $s++) {
                    $val = $this->sanitize($row["nr_sem_{$s}"] ?? null);
                    $sems[$s] = $val;
                    if ($val !== null) {
                        $filled[] = $val;
                    }
                }

                $nrRata = $filled !== []
                    ? round(array_sum($filled) / count($filled), 2)
                    : $this->sanitize($row['nr_rata'] ?? null);

                $utScore = $this->sanitize($row['ut_score'] ?? null);
                $upScore = $this->sanitize($row['up_score'] ?? null);
                $hasPraktik = (bool) ($row['has_praktik'] ?? false);

                $calc = $this->calculateScores($nrRata, $utScore, $upScore, $hasPraktik);

                IjazahEntry::updateOrCreate(
                    [
                        'siswa_id' => (int) $siswaId,
                        'mata_pelajaran_id' => $mataPelajaranId,
                        'tahun_pelajaran' => $tahunPelajaran,
                    ],
                    [
                        'kelas_id' => $kelasId,
                        'nr_sem_1' => $sems[1],
                        'nr_sem_2' => $sems[2],
                        'nr_sem_3' => $sems[3],
                        'nr_sem_4' => $sems[4],
                        'nr_sem_5' => $sems[5],
                        'nr_sem_6' => $sems[6],
                        'nr_rata' => $calc['nr_rata'],
                        'ut_score' => $utScore,
                        'ut_source' => ($row['ut_source'] ?? 'manual') === 'cbt' ? 'cbt' : 'manual',
                        'up_score' => $upScore,
                        'has_praktik' => $hasPraktik,
                        'as_score' => $calc['as_score'],
                        'nilai_ijazah' => $calc['nilai_ijazah'],
                        'updated_by' => $actorId,
                    ]
                );
            }
        });
    }

    private function sanitize(mixed $val): ?float
    {
        if ($val === null || $val === '') {
            return null;
        }
        if (! is_numeric($val)) {
            return null;
        }
        $num = (float) $val;

        return max(0.0, min(100.0, round($num, 2)));
    }
}
