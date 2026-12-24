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
}
