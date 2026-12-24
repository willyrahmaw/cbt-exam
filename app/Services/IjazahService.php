<?php

namespace App\Services;

use App\Models\CbtSetting;
use App\Models\ExamAttempt;
use App\Models\IjazahEntry;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class IjazahService
{
    public const MODE_1_TO_6 = '1-6';

    public const MODE_1_TO_5 = '1-5';

    public function __construct(
        private readonly AcademicRecapService $recapService,
    ) {}

    public function getNrMode(string $tahunPelajaran): string
    {
        $val = (string) CbtSetting::get($this->nrModeSettingKey($tahunPelajaran), self::MODE_1_TO_6);

        return $val === self::MODE_1_TO_5 ? self::MODE_1_TO_5 : self::MODE_1_TO_6;
    }

    public function setNrMode(string $tahunPelajaran, string $mode): string
    {
        $normalized = $mode === self::MODE_1_TO_5 ? self::MODE_1_TO_5 : self::MODE_1_TO_6;
        CbtSetting::set($this->nrModeSettingKey($tahunPelajaran), $normalized, 'academic', 'string');

        return $normalized;
    }

    public function nrModeLabel(string $mode): string
    {
        return $mode === self::MODE_1_TO_5 ? 'Sem 1–5' : 'Sem 1–6';
    }

    /**
     * Hitung rata-rata NR sesuai mode TP ('1-6' atau '1-5').
     *
     * @param  array<int, float|null>  $semesters
     */
    public function calculateNrRata(array $semesters, string $mode): ?float
    {
        $maxSem = $mode === self::MODE_1_TO_5 ? 5 : 6;
        $filled = [];
        for ($s = 1; $s <= $maxSem; $s++) {
            $val = $semesters[$s] ?? null;
            if ($val !== null) {
                $filled[] = (float) $val;
            }
        }

        return $filled !== []
            ? round(array_sum($filled) / count($filled), 2)
            : null;
    }

    private function nrModeSettingKey(string $tahunPelajaran): string
    {
        $slug = preg_replace('/[^0-9a-zA-Z]+/', '_', trim($tahunPelajaran));

        return 'ijazah_nr_mode_'.strtolower(trim((string) $slug, '_'));
    }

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
    public function getClassIjazahMatrix(int $kelasId, string $tahunPelajaran, ?string $nrMode = null): array
    {
        $mapels = MataPelajaran::orderBy('nama')->get(['id', 'nama', 'kode']);
        $students = User::where('role', 'siswa')
            ->where('kelas_id', $kelasId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'nomor_induk', 'nomor_peserta']);

        $columns = $nrMode !== null
            ? ['siswa_id', 'mata_pelajaran_id', 'nr_sem_1', 'nr_sem_2', 'nr_sem_3', 'nr_sem_4', 'nr_sem_5', 'nr_sem_6', 'ut_score', 'up_score', 'has_praktik', 'nilai_ijazah']
            : ['siswa_id', 'mata_pelajaran_id', 'nilai_ijazah'];

        $entriesBySiswa = IjazahEntry::where('kelas_id', $kelasId)
            ->where('tahun_pelajaran', $tahunPelajaran)
            ->get($columns)
            ->groupBy('siswa_id');

        $rows = [];
        foreach ($students as $idx => $student) {
            $studentEntries = $entriesBySiswa->get($student->id, collect())->keyBy('mata_pelajaran_id');
            $scores = [];
            $valid = [];

            foreach ($mapels as $mapel) {
                $entry = $studentEntries->get($mapel->id);
                if ($entry && $nrMode !== null) {
                    $nrRata = $this->calculateNrRata([
                        1 => $entry->nr_sem_1,
                        2 => $entry->nr_sem_2,
                        3 => $entry->nr_sem_3,
                        4 => $entry->nr_sem_4,
                        5 => $entry->nr_sem_5,
                        6 => $entry->nr_sem_6,
                    ], $nrMode);
                    $calc = $this->calculateScores(
                        $nrRata,
                        $entry->ut_score !== null ? (float) $entry->ut_score : null,
                        $entry->up_score !== null ? (float) $entry->up_score : null,
                        (bool) $entry->has_praktik
                    );
                    $val = $calc['nilai_ijazah'];
                } else {
                    $val = $entry && $entry->nilai_ijazah !== null ? (float) $entry->nilai_ijazah : null;
                }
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
    public function getRows(int $kelasId, int $mataPelajaranId, string $tahunPelajaran, ?string $nrMode = null): array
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
            $nrRata = $entry?->nr_rata;
            $asScore = $entry?->as_score;
            $nilaiIjazah = $entry?->nilai_ijazah;

            if ($entry && $nrMode !== null) {
                $nrRata = $this->calculateNrRata([
                    1 => $entry->nr_sem_1,
                    2 => $entry->nr_sem_2,
                    3 => $entry->nr_sem_3,
                    4 => $entry->nr_sem_4,
                    5 => $entry->nr_sem_5,
                    6 => $entry->nr_sem_6,
                ], $nrMode);
                $calc = $this->calculateScores(
                    $nrRata,
                    $entry->ut_score !== null ? (float) $entry->ut_score : null,
                    $entry->up_score !== null ? (float) $entry->up_score : null,
                    (bool) $entry->has_praktik
                );
                $asScore = $calc['as_score'];
                $nilaiIjazah = $calc['nilai_ijazah'];
            }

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
                'nr_rata' => $nrRata,
                'ut_score' => $entry?->ut_score,
                'ut_source' => $entry?->ut_source ?? 'manual',
                'up_score' => $entry?->up_score,
                'has_praktik' => (bool) ($entry?->has_praktik ?? false),
                'as_score' => $asScore,
                'nilai_ijazah' => $nilaiIjazah,
            ];
        }

        return $rows;
    }

    /**
     * Tarik otomatis Nilai Rapor Semester 1 s.d. 6 ke tabel Nilai Ijazah,
     * dan hitung NR sesuai mode TP aktif ('1-6' atau '1-5').
     */
    public function pullNrFromRapor(int $kelasId, int $mataPelajaranId, string $tahunPelajaran, int $actorId): int
    {
        $raporRows = $this->recapService->getSemester1To6ByMapel($kelasId, $mataPelajaranId);
        $mode = $this->getNrMode($tahunPelajaran);
        $updated = 0;

        DB::transaction(function () use ($raporRows, $kelasId, $mataPelajaranId, $tahunPelajaran, $actorId, $mode, &$updated): void {
            foreach ($raporRows as $r) {
                $entry = IjazahEntry::firstOrNew([
                    'siswa_id' => $r['siswa_id'],
                    'mata_pelajaran_id' => $mataPelajaranId,
                    'tahun_pelajaran' => $tahunPelajaran,
                ]);

                $entry->kelas_id = $kelasId;
                $sems = [];
                for ($s = 1; $s <= 6; $s++) {
                    $entry->{"nr_sem_{$s}"} = $r['semesters'][$s];
                    $sems[$s] = $r['semesters'][$s];
                }
                $entry->nr_rata = $this->calculateNrRata($sems, $mode);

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
     * Hitung ulang seluruh NR & NI pada satu Tahun Pelajaran sesuai mode baru ('1-6' atau '1-5'),
     * tanpa menghapus nilai S6 yang sudah tersimpan di database.
     */
    public function recalculateByYearAndMode(string $tahunPelajaran, string $mode, int $actorId): int
    {
        $normalized = $mode === self::MODE_1_TO_5 ? self::MODE_1_TO_5 : self::MODE_1_TO_6;
        $updated = 0;

        DB::transaction(function () use ($tahunPelajaran, $normalized, $actorId, &$updated): void {
            $entries = IjazahEntry::where('tahun_pelajaran', $tahunPelajaran)->get();

            foreach ($entries as $entry) {
                $sems = [];
                for ($s = 1; $s <= 6; $s++) {
                    $sems[$s] = $entry->{"nr_sem_{$s}"};
                }

                $nrRata = $this->calculateNrRata($sems, $normalized);
                $calc = $this->calculateScores(
                    $nrRata,
                    $entry->ut_score,
                    $entry->up_score,
                    (bool) $entry->has_praktik
                );

                $entry->nr_rata = $calc['nr_rata'];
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
        $mode = $this->getNrMode($tahunPelajaran);

        DB::transaction(function () use ($draftRows, $kelasId, $mataPelajaranId, $tahunPelajaran, $actorId, $mode): void {
            foreach ($draftRows as $siswaId => $row) {
                $sems = [];
                for ($s = 1; $s <= 6; $s++) {
                    $sems[$s] = $this->sanitize($row["nr_sem_{$s}"] ?? null);
                }

                $nrRata = $this->calculateNrRata($sems, $mode)
                    ?? $this->sanitize($row['nr_rata'] ?? null);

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

    /**
     * Import nilai rapor S1-S6, UT, UP, dan Ada UP dari array baris spreadsheet (.xlsx/.csv).
     * Baris pertama dianggap header. Sel kosong TIDAK menimpa nilai lama di database.
     *
     * @param  array<int, array<int, mixed>>  $sheetRows
     * @return array{imported: int, skipped: int}
     */
    public function importFromArray(
        int $kelasId,
        int $mataPelajaranId,
        string $tahunPelajaran,
        array $sheetRows,
        int $actorId
    ): array {
        $students = User::where('role', 'siswa')
            ->where('kelas_id', $kelasId)
            ->where('is_active', true)
            ->get(['id', 'nis', 'nomor_induk', 'nomor_peserta']);

        $byNis = [];
        $byPeserta = [];
        foreach ($students as $student) {
            foreach ([$student->nis, $student->nomor_induk] as $code) {
                $key = trim((string) $code);
                if ($key !== '') {
                    $byNis[mb_strtolower($key)] = $student;
                }
            }
            $pesertaKey = trim((string) $student->nomor_peserta);
            if ($pesertaKey !== '') {
                $byPeserta[mb_strtolower($pesertaKey)] = $student;
            }
        }

        $mode = $this->getNrMode($tahunPelajaran);
        $imported = 0;
        $skipped = 0;

        DB::transaction(function () use ($sheetRows, $byNis, $byPeserta, $kelasId, $mataPelajaranId, $tahunPelajaran, $actorId, $mode, &$imported, &$skipped): void {
            foreach ($sheetRows as $index => $cols) {
                if ($index === 0) {
                    continue;
                }

                $nisRaw = mb_strtolower(trim((string) ($cols[0] ?? '')));
                $pesertaRaw = mb_strtolower(trim((string) ($cols[1] ?? '')));

                if ($nisRaw === '' && $pesertaRaw === '' && trim((string) ($cols[2] ?? '')) === '') {
                    continue;
                }

                /** @var User|null $student */
                $student = ($nisRaw !== '' ? ($byNis[$nisRaw] ?? null) : null)
                    ?? ($pesertaRaw !== '' ? ($byPeserta[$pesertaRaw] ?? null) : null);

                if (! $student) {
                    $skipped++;

                    continue;
                }

                $entry = IjazahEntry::firstOrNew([
                    'siswa_id' => $student->id,
                    'mata_pelajaran_id' => $mataPelajaranId,
                    'tahun_pelajaran' => $tahunPelajaran,
                ]);
                $entry->kelas_id = $kelasId;

                for ($s = 1; $s <= 6; $s++) {
                    $parsed = $this->sanitizeSpreadsheetScore($cols[2 + $s] ?? null);
                    if ($parsed !== null) {
                        $entry->{"nr_sem_{$s}"} = $parsed;
                    }
                }

                $hasPraktikRaw = mb_strtolower(trim((string) ($cols[9] ?? '')));
                if ($hasPraktikRaw !== '') {
                    $entry->has_praktik = in_array($hasPraktikRaw, ['ya', 'yes', 'y', '1', 'true'], true);
                }

                $utParsed = $this->sanitizeSpreadsheetScore($cols[10] ?? null);
                if ($utParsed !== null) {
                    $entry->ut_score = $utParsed;
                }

                $upParsed = $this->sanitizeSpreadsheetScore($cols[11] ?? null);
                if ($upParsed !== null) {
                    $entry->up_score = $upParsed;
                }

                $sems = [];
                for ($s = 1; $s <= 6; $s++) {
                    $sems[$s] = $entry->{"nr_sem_{$s}"};
                }

                $nrRata = $this->calculateNrRata($sems, $mode);
                $calc = $this->calculateScores($nrRata, $entry->ut_score, $entry->up_score, (bool) $entry->has_praktik);

                $entry->nr_rata = $calc['nr_rata'];
                $entry->as_score = $calc['as_score'];
                $entry->nilai_ijazah = $calc['nilai_ijazah'];
                $entry->updated_by = $actorId;
                $entry->save();
                $imported++;
            }
        });

        return ['imported' => $imported, 'skipped' => $skipped];
    }

    private function sanitizeSpreadsheetScore(mixed $val): ?float
    {
        if ($val === null) {
            return null;
        }
        $str = trim((string) $val);
        if ($str === '' || $str === '-') {
            return null;
        }

        return $this->sanitize(str_replace(',', '.', $str));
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
