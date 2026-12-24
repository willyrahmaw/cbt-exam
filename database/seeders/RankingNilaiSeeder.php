<?php

namespace Database\Seeders;

use App\Models\CbtSetting;
use App\Models\Gradebook;
use App\Models\GradebookEntry;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Database\Seeder;

class RankingNilaiSeeder extends Seeder
{
    public function run(): void
    {
        $tahun = (string) CbtSetting::get('academic_year', '2026/2027');
        $semester = '1(Ganjil)';

        $mapels = MataPelajaran::orderBy('id')->get(['id', 'nama']);
        if ($mapels->isEmpty()) {
            $this->command?->warn('Tidak ada data MataPelajaran.');

            return;
        }

        $guru = User::whereIn('role', ['guru', 'wali_kelas', 'admin'])->orderBy('id')->first();
        if (! $guru) {
            $this->command?->warn('Tidak ada data Guru/Admin.');

            return;
        }

        $tingkatList = Kelas::query()
            ->select('tingkat')
            ->distinct()
            ->orderBy('tingkat')
            ->pluck('tingkat');

        $mapelCount = $mapels->count();
        $totalUpdated = 0;

        foreach ($tingkatList as $tingkat) {
            $kelasList = Kelas::where('tingkat', $tingkat)
                ->orderBy('nama')
                ->get(['id', 'nama', 'wali_kelas_id']);

            // Kumpulkan siswa per kelas lalu selang-seling (round-robin)
            // agar Top 10 Paralel terlihat jelas bercampur dari berbagai kelas.
            $queues = [];
            $maxLen = 0;
            foreach ($kelasList as $kelas) {
                $students = User::where('role', 'siswa')
                    ->where('kelas_id', $kelas->id)
                    ->where('is_active', true)
                    ->orderBy('id')
                    ->get(['id', 'name', 'kelas_id']);

                $queues[$kelas->id] = $students->values();
                $maxLen = max($maxLen, $students->count());
            }

            $orderedStudents = [];
            for ($i = 0; $i < $maxLen; $i++) {
                foreach ($kelasList as $kelas) {
                    if (isset($queues[$kelas->id][$i])) {
                        $orderedStudents[] = $queues[$kelas->id][$i];
                    }
                }
            }

            // Siapkan Gradebook per kelas x mapel (idempotent)
            $gradebooks = [];
            foreach ($kelasList as $kelas) {
                foreach ($mapels as $mapel) {
                    $gradebooks[$kelas->id][$mapel->id] = Gradebook::firstOrCreate(
                        [
                            'kelas_id' => $kelas->id,
                            'mata_pelajaran_id' => $mapel->id,
                            'semester' => $semester,
                            'tahun_pelajaran' => $tahun,
                        ],
                        [
                            'guru_id' => $kelas->wali_kelas_id ?: $guru->id,
                            'kktp' => 75,
                        ]
                    );
                }
            }

            // Beri total nilai unik menurun (-1 per siswa) sehingga tidak ada nilai sama!
            // Contoh 11 mapel: maxSum = 98 * 11 = 1078, turun 1 tiap siswa -> 1078, 1077, 1076, ...
            $maxPossibleSum = 98 * $mapelCount;
            $minAllowedSum = 68 * $mapelCount;

            foreach ($orderedStudents as $idx => $student) {
                $targetSum = max($minAllowedSum, $maxPossibleSum - $idx);
                $base = intdiv($targetSum, $mapelCount);
                $remainder = $targetSum % $mapelCount;

                foreach ($mapels as $mIdx => $mapel) {
                    $score = $base + ($mIdx < $remainder ? 1 : 0);
                    $gb = $gradebooks[$student->kelas_id][$mapel->id];

                    GradebookEntry::updateOrCreate(
                        [
                            'gradebook_id' => $gb->id,
                            'siswa_id' => $student->id,
                        ],
                        [
                            'nr_as' => (float) $score,
                            'na_sas' => (float) $score,
                            'nilai_rapor' => $score,
                        ]
                    );
                    $totalUpdated++;
                }
            }
        }

        $this->command?->info("RankingNilaiSeeder selesai: {$totalUpdated} entri nilai unik (tanpa nilai sama) untuk {$semester} {$tahun}.");
    }
}
