<?php

namespace App\Services;

use App\Models\Gradebook;
use App\Models\GradebookEntry;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Support\Collection;

class AcademicRecapService
{
    /**
     * Rekap Nilai Murni (NA SAS: ASAS Sem 1 / ASAT Sem 2) atau Leger Rapor (nilai_rapor) seluruh mapel untuk 1 kelas.
     *
     * @return array{
     *     mapels: Collection<int, MataPelajaran>,
     *     rows: array<int, array<string, mixed>>
     * }
     */
    public function getClassMatrix(
        int $kelasId,
        string $semester,
        string $tahunPelajaran,
        string $metric = 'na_sas'
    ): array {
        $mapels = MataPelajaran::orderBy('nama')->get(['id', 'nama', 'kode']);
        $students = User::where('role', 'siswa')
            ->where('kelas_id', $kelasId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'nis', 'nomor_induk', 'nomor_peserta']);

        $gradebooks = Gradebook::where('kelas_id', $kelasId)
            ->where('semester', $semester)
            ->where('tahun_pelajaran', $tahunPelajaran)
            ->get(['id', 'mata_pelajaran_id']);

        $gradebookMap = $gradebooks->groupBy('mata_pelajaran_id');
        $gbIds = $gradebooks->pluck('id')->all();

        $entriesByGbAndSiswa = $gbIds !== []
            ? GradebookEntry::whereIn('gradebook_id', $gbIds)
                ->get(['gradebook_id', 'siswa_id', 'na_sas', 'nr_as', 'nilai_rapor'])
                ->groupBy('siswa_id')
            : collect();

        $rows = [];
        foreach ($students as $idx => $student) {
            $studentEntries = $entriesByGbAndSiswa->get($student->id, collect())->keyBy('gradebook_id');
            $scores = [];
            $validValues = [];

            foreach ($mapels as $mapel) {
                $val = null;
                $mapelGbs = $gradebookMap->get($mapel->id, collect());
                foreach ($mapelGbs as $gb) {
                    $entry = $studentEntries->get($gb->id);
                    if ($entry && $entry->{$metric} !== null) {
                        $val = (float) $entry->{$metric};
                        break;
                    }
                }
                $scores[$mapel->id] = $val;
                if ($val !== null) {
                    $validValues[] = $val;
                }
            }

            $rawAvg = $validValues !== [] ? array_sum($validValues) / count($validValues) : null;
            $avg = $rawAvg !== null ? floor(($rawAvg * 100) + 1e-9) / 100 : null;
            $sum = $validValues !== [] ? floor((array_sum($validValues) * 100) + 1e-9) / 100 : null;

            $rows[] = [
                'no' => $idx + 1,
                'siswa_id' => $student->id,
                'name' => $student->name,
                'nis' => $student->nis ?? '-',
                'nomor_induk' => $student->nomor_induk ?? '-',
                'nomor_peserta' => $student->nomor_peserta ?? '-',
                'scores' => $scores,
                'sum' => $sum,
                'avg' => $avg,
                'avg_raw' => $rawAvg,
                'rank' => null,
            ];
        }

        $ranked = $this->applyDenseRanks(array_values(array_filter(
            $rows,
            fn (array $r): bool => $r['avg_raw'] !== null
        )));

        $rankBySiswa = [];
        foreach ($ranked as $r) {
            $rankBySiswa[$r['siswa_id']] = $r['rank'];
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
     * Peringkat paralel gabungan seluruh kelas dalam satu jenjang (tingkat).
     * Dihitung dari avg_raw tanpa pembulatan; tampilan avg tetap 2 desimal (truncate);
     * nilai benar-benar identik mendapatkan peringkat kembar (1, 1, 3 / 1, 2, 2, 4).
     *
     * @return array{tingkat: string, kelas_count: int, rows: array<int, array<string, mixed>>}
     */
    public function getTingkatRanking(
        string $tingkat,
        string $semester,
        string $tahunPelajaran,
        string $metric = 'nilai_rapor'
    ): array {
        $kelasList = Kelas::where('tingkat', $tingkat)
            ->orderBy('nama')
            ->get(['id', 'nama', 'tingkat']);

        $merged = [];
        foreach ($kelasList as $kelas) {
            $matrix = $this->getClassMatrix($kelas->id, $semester, $tahunPelajaran, $metric);
            foreach ($matrix['rows'] as $row) {
                if ($row['avg_raw'] === null) {
                    continue;
                }
                $row['kelas_id'] = $kelas->id;
                $row['kelas_nama'] = $kelas->nama;
                $row['rank_kelas'] = $row['rank'];
                $merged[] = $row;
            }
        }

        return [
            'tingkat' => $tingkat,
            'kelas_count' => $kelasList->count(),
            'rows' => $this->applyDenseRanks($merged),
        ];
    }

    /**
     * Terapkan dense ranking (1, 1, 2, 3) berdasarkan avg_raw tanpa pembulatan.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function applyDenseRanks(array $rows): array
    {
        usort($rows, fn (array $a, array $b): int => ((float) ($b['avg_raw'] ?? -1)) <=> ((float) ($a['avg_raw'] ?? -1)));

        $currentRank = 0;
        $prevScoreKey = null;
        foreach ($rows as &$row) {
            $scoreKey = sprintf('%.8f', (float) $row['avg_raw']);
            if ($prevScoreKey === null || $scoreKey !== $prevScoreKey) {
                $currentRank++;
                $prevScoreKey = $scoreKey;
            }
            $row['rank'] = $currentRank;
        }
        unset($row);

        return $rows;
    }

    /**
     * Rekap Nilai Rapor Semester 1 s.d. 6 per siswa untuk 1 mapel (keperluan Ijazah & TKAD).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getSemester1To6ByMapel(int $kelasId, int $mataPelajaranId, int $maxSemester = 6): array
    {
        $maxSemester = $maxSemester === 5 ? 5 : 6;
        $students = User::where('role', 'siswa')
            ->where('kelas_id', $kelasId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'nis', 'nomor_induk', 'nomor_peserta']);

        $gradebooks = Gradebook::where('mata_pelajaran_id', $mataPelajaranId)
            ->whereIn('id', function ($q) use ($students) {
                $q->select('gradebook_id')
                    ->from('gradebook_entries')
                    ->whereIn('siswa_id', $students->pluck('id')->all());
            })
            ->orderBy('tahun_pelajaran')
            ->orderBy('semester')
            ->get(['id', 'tahun_pelajaran', 'semester']);

        $entries = $gradebooks->isNotEmpty()
            ? GradebookEntry::whereIn('gradebook_id', $gradebooks->pluck('id')->all())
                ->whereIn('siswa_id', $students->pluck('id')->all())
                ->get(['gradebook_id', 'siswa_id', 'nilai_rapor'])
                ->groupBy('siswa_id')
            : collect();

        $rows = [];
        foreach ($students as $idx => $student) {
            $studentEntries = $entries->get($student->id, collect())->keyBy('gradebook_id');
            $semValues = [1 => null, 2 => null, 3 => null, 4 => null, 5 => null, 6 => null];

            // Urutkan kronologis gradebook milik siswa ini untuk memetakan ke Sem 1..6
            $orderedGrades = [];
            foreach ($gradebooks as $gb) {
                $entry = $studentEntries->get($gb->id);
                if ($entry && $entry->nilai_rapor !== null) {
                    $orderedGrades[] = (float) $entry->nilai_rapor;
                }
            }
            for ($i = 0; $i < min(6, count($orderedGrades)); $i++) {
                $semValues[$i + 1] = $orderedGrades[$i];
            }

            $filled = [];
            for ($s = 1; $s <= $maxSemester; $s++) {
                if ($semValues[$s] !== null) {
                    $filled[] = $semValues[$s];
                }
            }
            $nrRata = $filled !== [] ? floor(((array_sum($filled) / count($filled)) * 100) + 1e-9) / 100 : null;

            $rows[] = [
                'no' => $idx + 1,
                'siswa_id' => $student->id,
                'name' => $student->name,
                'nis' => $student->nis ?? '-',
                'nomor_induk' => $student->nomor_induk ?? '-',
                'nomor_peserta' => $student->nomor_peserta ?? '-',
                'semesters' => $semValues,
                'nr_rata' => $nrRata,
            ];
        }

        return $rows;
    }

    /**
     * Daftar otomatis siswa dengan nilai di bawah KKTP (perlu remedial).
     *
     * @param  array<int, int>  $allowedKelasIds
     * @return array{
     *     rows: array<int, array<string, mixed>>,
     *     stats: array{total_kasus: int, siswa_terdampak: int, mapel_terbanyak: string, mapel_terbanyak_count: int, avg_selisih: float}
     * }
     */
    public function getRemedialList(
        array $allowedKelasIds,
        string $semester,
        string $tahunPelajaran,
        string $metric = 'nilai_rapor',
        ?int $kelasId = null,
        ?int $mapelId = null,
        ?string $tingkat = null
    ): array {
        if ($allowedKelasIds === []) {
            return [
                'rows' => [],
                'stats' => [
                    'total_kasus' => 0,
                    'siswa_terdampak' => 0,
                    'mapel_terbanyak' => '-',
                    'mapel_terbanyak_count' => 0,
                    'avg_selisih' => 0.0,
                ],
            ];
        }

        $targetKelasIds = $allowedKelasIds;
        if ($kelasId && in_array($kelasId, $allowedKelasIds, true)) {
            $targetKelasIds = [$kelasId];
        } elseif ($tingkat !== null && $tingkat !== '') {
            $targetKelasIds = Kelas::whereIn('id', $allowedKelasIds)
                ->where('tingkat', $tingkat)
                ->pluck('id')
                ->all();
        }

        if ($targetKelasIds === []) {
            return [
                'rows' => [],
                'stats' => [
                    'total_kasus' => 0,
                    'siswa_terdampak' => 0,
                    'mapel_terbanyak' => '-',
                    'mapel_terbanyak_count' => 0,
                    'avg_selisih' => 0.0,
                ],
            ];
        }

        $gradebooks = Gradebook::with([
            'kelas:id,nama,tingkat',
            'mataPelajaran:id,nama,kode',
            'guru:id,name',
        ])
            ->whereIn('kelas_id', $targetKelasIds)
            ->where('semester', $semester)
            ->where('tahun_pelajaran', $tahunPelajaran)
            ->when($mapelId && $mapelId > 0, fn ($q) => $q->where('mata_pelajaran_id', $mapelId))
            ->get();

        if ($gradebooks->isEmpty()) {
            return [
                'rows' => [],
                'stats' => [
                    'total_kasus' => 0,
                    'siswa_terdampak' => 0,
                    'mapel_terbanyak' => '-',
                    'mapel_terbanyak_count' => 0,
                    'avg_selisih' => 0.0,
                ],
            ];
        }

        $metricCol = $metric === 'na_sas' ? 'na_sas' : 'nilai_rapor';
        $gbById = $gradebooks->keyBy('id');

        $entries = GradebookEntry::with('siswa:id,name,nis,nomor_induk,kelas_id,is_active')
            ->whereIn('gradebook_id', $gbById->keys()->all())
            ->whereNotNull($metricCol)
            ->get(['id', 'gradebook_id', 'siswa_id', 'na_sas', 'nilai_rapor']);

        $rows = [];
        $siswaIds = [];
        $mapelCounts = [];
        $selisihTotal = 0.0;

        foreach ($entries as $entry) {
            $siswa = $entry->siswa;
            if (! $siswa || ! $siswa->is_active) {
                continue;
            }
            $gb = $gbById->get($entry->gradebook_id);
            if (! $gb) {
                continue;
            }
            $kktp = $this->parseKktp($gb->kktp);
            $score = (float) $entry->{$metricCol};
            if ($score >= $kktp) {
                continue;
            }

            $selisih = round($kktp - $score, 2);
            $mapelNama = (string) ($gb->mataPelajaran?->nama ?? '-');
            $rows[] = [
                'siswa_id' => $siswa->id,
                'name' => $siswa->name,
                'nis' => $siswa->nis ?: ($siswa->nomor_induk ?: '-'),
                'kelas_id' => $gb->kelas_id,
                'kelas_nama' => (string) ($gb->kelas?->nama ?? '-'),
                'tingkat' => (string) ($gb->kelas?->tingkat ?? '-'),
                'mapel_id' => $gb->mata_pelajaran_id,
                'mapel_nama' => $mapelNama,
                'guru_nama' => (string) ($gb->guru?->name ?? '-'),
                'score' => $score,
                'kktp' => $kktp,
                'selisih' => $selisih,
            ];

            $siswaIds[$siswa->id] = true;
            $mapelCounts[$mapelNama] = ($mapelCounts[$mapelNama] ?? 0) + 1;
            $selisihTotal += $selisih;
        }

        usort($rows, function (array $a, array $b): int {
            return [$b['selisih'], $a['kelas_nama'], $a['mapel_nama'], $a['name']]
                <=> [$a['selisih'], $b['kelas_nama'], $b['mapel_nama'], $b['name']];
        });

        arsort($mapelCounts);
        $topMapel = array_key_first($mapelCounts);

        return [
            'rows' => $rows,
            'stats' => [
                'total_kasus' => count($rows),
                'siswa_terdampak' => count($siswaIds),
                'mapel_terbanyak' => $topMapel !== null ? (string) $topMapel : '-',
                'mapel_terbanyak_count' => $topMapel !== null ? (int) $mapelCounts[$topMapel] : 0,
                'avg_selisih' => count($rows) > 0 ? round($selisihTotal / count($rows), 2) : 0.0,
            ],
        ];
    }

    /**
     * Ringkasan perbandingan nilai antar kelas dalam satu jenjang (tingkat).
     *
     * @return array{
     *     tingkat: string,
     *     rows: array<int, array<string, mixed>>,
     *     summary: array{jenjang_avg: ?float, kelas_tertinggi: string, kelas_terendah: string, jenjang_ketuntasan: ?float}
     * }
     */
    public function getClassComparisonByTingkat(
        string $tingkat,
        string $semester,
        string $tahunPelajaran,
        string $metric = 'nilai_rapor',
        ?int $mapelId = null
    ): array {
        $kelasList = Kelas::with('waliKelas:id,name')
            ->where('tingkat', $tingkat)
            ->orderBy('nama')
            ->get(['id', 'nama', 'tingkat', 'wali_kelas_id']);

        $metricCol = $metric === 'na_sas' ? 'na_sas' : 'nilai_rapor';

        $rows = [];
        $allJenjangValues = [];
        $jenjangTuntas = 0;
        $jenjangTotalNilai = 0;

        foreach ($kelasList as $kelas) {
            $gradebooks = Gradebook::where('kelas_id', $kelas->id)
                ->where('semester', $semester)
                ->where('tahun_pelajaran', $tahunPelajaran)
                ->when($mapelId && $mapelId > 0, fn ($q) => $q->where('mata_pelajaran_id', $mapelId))
                ->get(['id', 'kktp']);

            $gbKktp = $gradebooks->mapWithKeys(fn ($gb) => [$gb->id => $this->parseKktp($gb->kktp)])->all();
            $gbIds = array_keys($gbKktp);

            $entries = $gbIds !== []
                ? GradebookEntry::whereIn('gradebook_id', $gbIds)
                    ->whereNotNull($metricCol)
                    ->get(['gradebook_id', 'siswa_id', 'na_sas', 'nilai_rapor'])
                : collect();

            $values = [];
            $tuntas = 0;
            $remedial = 0;
            $siswaSet = [];

            foreach ($entries as $entry) {
                $val = (float) $entry->{$metricCol};
                $kktp = $gbKktp[$entry->gradebook_id] ?? 75.0;
                $values[] = $val;
                $allJenjangValues[] = $val;
                $siswaSet[$entry->siswa_id] = true;
                if ($val >= $kktp) {
                    $tuntas++;
                    $jenjangTuntas++;
                } else {
                    $remedial++;
                }
                $jenjangTotalNilai++;
            }

            $avgRaw = $values !== [] ? array_sum($values) / count($values) : null;
            $avg = $avgRaw !== null ? floor(($avgRaw * 100) + 1e-9) / 100 : null;
            $ketuntasan = ($tuntas + $remedial) > 0
                ? round(($tuntas / ($tuntas + $remedial)) * 100, 1)
                : null;

            $rows[] = [
                'kelas_id' => $kelas->id,
                'kelas_nama' => $kelas->nama,
                'wali_kelas' => $kelas->waliKelas?->name ?? '-',
                'jumlah_siswa' => count($siswaSet),
                'jumlah_nilai' => count($values),
                'avg' => $avg,
                'avg_raw' => $avgRaw,
                'max' => $values !== [] ? max($values) : null,
                'min' => $values !== [] ? min($values) : null,
                'tuntas' => $tuntas,
                'remedial' => $remedial,
                'ketuntasan' => $ketuntasan,
                'delta' => null,
            ];
        }

        $jenjangAvgRaw = $allJenjangValues !== [] ? array_sum($allJenjangValues) / count($allJenjangValues) : null;
        $jenjangAvg = $jenjangAvgRaw !== null ? floor(($jenjangAvgRaw * 100) + 1e-9) / 100 : null;
        $jenjangKetuntasan = $jenjangTotalNilai > 0 ? round(($jenjangTuntas / $jenjangTotalNilai) * 100, 1) : null;

        foreach ($rows as &$row) {
            if ($row['avg'] !== null && $jenjangAvg !== null) {
                $row['delta'] = round($row['avg'] - $jenjangAvg, 2);
            }
        }
        unset($row);

        $scored = array_values(array_filter($rows, fn (array $r): bool => $r['avg_raw'] !== null));
        usort($scored, fn (array $a, array $b): int => ((float) $b['avg_raw']) <=> ((float) $a['avg_raw']));

        return [
            'tingkat' => $tingkat,
            'rows' => $rows,
            'summary' => [
                'jenjang_avg' => $jenjangAvg,
                'kelas_tertinggi' => $scored !== [] ? (string) $scored[0]['kelas_nama'] : '-',
                'kelas_terendah' => $scored !== [] ? (string) $scored[count($scored) - 1]['kelas_nama'] : '-',
                'jenjang_ketuntasan' => $jenjangKetuntasan,
            ],
        ];
    }

    /**
     * Checklist progres kelengkapan input nilai per pasangan (kelas × mata pelajaran).
     *
     * @param  array<int, int>  $allowedKelasIds
     * @return array{
     *     rows: array<int, array<string, mixed>>,
     *     stats: array{total_pasangan: int, selesai: int, sebagian: int, belum: int, percent_selesai: float}
     * }
     */
    public function getGradeInputProgress(
        array $allowedKelasIds,
        string $semester,
        string $tahunPelajaran,
        string $metric = 'nilai_rapor',
        ?string $tingkat = null,
        ?int $kelasId = null,
        ?int $mapelId = null
    ): array {
        $emptyStats = [
            'total_pasangan' => 0,
            'selesai' => 0,
            'sebagian' => 0,
            'belum' => 0,
            'percent_selesai' => 0.0,
        ];

        if ($allowedKelasIds === []) {
            return ['rows' => [], 'stats' => $emptyStats];
        }

        $kelasList = Kelas::whereIn('id', $allowedKelasIds)
            ->when($kelasId && in_array($kelasId, $allowedKelasIds, true), fn ($q) => $q->whereKey($kelasId))
            ->when((! $kelasId || $kelasId <= 0) && $tingkat !== null && $tingkat !== '', fn ($q) => $q->where('tingkat', $tingkat))
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get(['id', 'nama', 'tingkat']);

        if ($kelasList->isEmpty()) {
            return ['rows' => [], 'stats' => $emptyStats];
        }

        $mapels = MataPelajaran::query()
            ->when($mapelId && $mapelId > 0, fn ($q) => $q->whereKey($mapelId))
            ->orderBy('nama')
            ->get(['id', 'nama', 'kode']);

        if ($mapels->isEmpty()) {
            return ['rows' => [], 'stats' => $emptyStats];
        }

        $targetKelasIds = $kelasList->pluck('id')->all();
        $studentCounts = User::where('role', 'siswa')
            ->where('is_active', true)
            ->whereIn('kelas_id', $targetKelasIds)
            ->selectRaw('kelas_id, COUNT(*) as total')
            ->groupBy('kelas_id')
            ->pluck('total', 'kelas_id')
            ->all();

        $metricCol = $metric === 'na_sas' ? 'na_sas' : 'nilai_rapor';

        $gradebooks = Gradebook::with('guru:id,name')
            ->whereIn('kelas_id', $targetKelasIds)
            ->where('semester', $semester)
            ->where('tahun_pelajaran', $tahunPelajaran)
            ->when($mapelId && $mapelId > 0, fn ($q) => $q->where('mata_pelajaran_id', $mapelId))
            ->get(['id', 'kelas_id', 'mata_pelajaran_id', 'guru_id']);

        $gbLookup = [];
        foreach ($gradebooks as $gb) {
            $gbLookup[$gb->kelas_id.'_'.$gb->mata_pelajaran_id] = $gb;
        }

        $filledCounts = [];
        if ($gradebooks->isNotEmpty()) {
            $rawCounts = GradebookEntry::query()
                ->whereIn('gradebook_id', $gradebooks->pluck('id')->all())
                ->whereNotNull($metricCol)
                ->selectRaw('gradebook_id, COUNT(DISTINCT siswa_id) as filled')
                ->groupBy('gradebook_id')
                ->pluck('filled', 'gradebook_id')
                ->all();

            foreach ($rawCounts as $gbId => $cnt) {
                $filledCounts[(int) $gbId] = (int) $cnt;
            }
        }

        $rows = [];
        $selesai = 0;
        $sebagian = 0;
        $belum = 0;

        foreach ($kelasList as $kelas) {
            $totalSiswa = (int) ($studentCounts[$kelas->id] ?? 0);
            foreach ($mapels as $mapel) {
                /** @var Gradebook|null $gb */
                $gb = $gbLookup[$kelas->id.'_'.$mapel->id] ?? null;
                $terisi = $gb ? min($totalSiswa, (int) ($filledCounts[$gb->id] ?? 0)) : 0;
                $kosong = max(0, $totalSiswa - $terisi);
                $percent = $totalSiswa > 0 ? round(($terisi / $totalSiswa) * 100, 1) : 0.0;

                if ($totalSiswa > 0 && $terisi >= $totalSiswa) {
                    $status = 'selesai';
                    $selesai++;
                } elseif ($terisi > 0) {
                    $status = 'sebagian';
                    $sebagian++;
                } else {
                    $status = 'belum';
                    $belum++;
                }

                $rows[] = [
                    'kelas_id' => $kelas->id,
                    'kelas_nama' => $kelas->nama,
                    'tingkat' => $kelas->tingkat,
                    'mapel_id' => $mapel->id,
                    'mapel_nama' => $mapel->nama,
                    'guru_nama' => $gb?->guru?->name ?? 'Belum diatur',
                    'has_gradebook' => $gb !== null,
                    'total_siswa' => $totalSiswa,
                    'terisi' => $terisi,
                    'kosong' => $kosong,
                    'percent' => $percent,
                    'status' => $status,
                ];
            }
        }

        $orderWeight = ['belum' => 0, 'sebagian' => 1, 'selesai' => 2];
        usort($rows, function (array $a, array $b) use ($orderWeight): int {
            return [$orderWeight[$a['status']], $a['kelas_nama'], $a['mapel_nama']]
                <=> [$orderWeight[$b['status']], $b['kelas_nama'], $b['mapel_nama']];
        });

        $total = count($rows);

        return [
            'rows' => $rows,
            'stats' => [
                'total_pasangan' => $total,
                'selesai' => $selesai,
                'sebagian' => $sebagian,
                'belum' => $belum,
                'percent_selesai' => $total > 0 ? round(($selesai / $total) * 100, 1) : 0.0,
            ],
        ];
    }

    /**
     * Parse nilai KKTP dari angka (75) maupun format rentang teks seperti "(66 - 85) %".
     */
    private function parseKktp(mixed $raw): float
    {
        if (is_numeric($raw)) {
            $val = (float) $raw;

            return $val > 0 ? $val : 75.0;
        }

        $str = trim((string) $raw);
        if ($str !== '' && preg_match('/(\d+(?:[.,]\d+)?)/', $str, $m)) {
            $val = (float) str_replace(',', '.', $m[1]);

            return $val > 0 ? $val : 75.0;
        }

        return 75.0;
    }
}
