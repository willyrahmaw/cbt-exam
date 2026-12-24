<?php

namespace Database\Seeders;

use App\Models\CbtSetting;
use App\Models\Gradebook;
use App\Models\GradebookEntry;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Database\Seeder;

class AcademicEvaluationDemoSeeder extends Seeder
{
    public function run(): void
    {
        $tahun = (string) CbtSetting::get('academic_year', '2026/2027');
        $semester = '2(Genap)';

        $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get(['id', 'nama', 'tingkat', 'wali_kelas_id']);
        $mapels = MataPelajaran::orderBy('id')->get(['id', 'nama']);
        $gurus = User::whereIn('role', ['guru', 'wali_kelas', 'admin'])->orderBy('id')->pluck('id')->all();

        if ($kelasList->isEmpty() || $mapels->isEmpty() || $gurus === []) {
            $this->command?->warn('Data kelas, mapel, atau guru belum tersedia.');

            return;
        }

        $totalEntries = 0;

        foreach ($kelasList as $kIdx => $kelas) {
            $students = User::where('role', 'siswa')
                ->where('kelas_id', $kelas->id)
                ->where('is_active', true)
                ->orderBy('id')
                ->pluck('id')
                ->all();

            if ($students === []) {
                continue;
            }

            // Variasikan rata-rata antar kelas supaya grafik perbandingan tampak jelas
            $classOffset = match ($kIdx % 5) {
                0 => 9,
                1 => 4,
                2 => 0,
                3 => -4,
                default => -8,
            };

            foreach ($mapels as $mIdx => $mapel) {
                // Sebaran status progres: ~20% belum input, ~25% sebagian, ~55% selesai
                $bucket = ($kIdx + $mIdx) % 10;
                if ($bucket === 0 || $bucket === 5) {
                    // Belum Input: kosongkan entri bila ada agar status "Belum Input" terlihat nyata
                    $existingGb = Gradebook::where('kelas_id', $kelas->id)
                        ->where('mata_pelajaran_id', $mapel->id)
                        ->where('semester', $semester)
                        ->where('tahun_pelajaran', $tahun)
                        ->first();
                    if ($existingGb) {
                        GradebookEntry::where('gradebook_id', $existingGb->id)->delete();
                    }

                    continue;
                }

                $guruId = $gurus[($kIdx + $mIdx) % count($gurus)];
                $gb = Gradebook::firstOrCreate(
                    [
                        'kelas_id' => $kelas->id,
                        'mata_pelajaran_id' => $mapel->id,
                        'semester' => $semester,
                        'tahun_pelajaran' => $tahun,
                    ],
                    [
                        'guru_id' => $guruId,
                        'kktp' => 75,
                    ]
                );

                $isPartial = ($bucket === 2 || $bucket === 7);
                $fillCount = $isPartial
                    ? max(1, (int) floor(count($students) * 0.6))
                    : count($students);

                $filledIds = array_slice($students, 0, $fillCount);
                if ($isPartial) {
                    GradebookEntry::where('gradebook_id', $gb->id)
                        ->whereNotIn('siswa_id', $filledIds)
                        ->delete();
                }

                foreach ($filledIds as $sIdx => $siswaId) {
                    // Sekitar 18% siswa di bawah KKTP (55..74) untuk simulasi remedial realistis
                    $isRemedial = (($kIdx * 3 + $mIdx * 5 + $sIdx) % 6) === 0;
                    $score = $isRemedial
                        ? max(52, min(74, 62 + (($sIdx + $mIdx * 3) % 13)))
                        : max(75, min(98, 82 + $classOffset + (($sIdx * 3 + $mIdx) % 11)));

                    GradebookEntry::updateOrCreate(
                        [
                            'gradebook_id' => $gb->id,
                            'siswa_id' => $siswaId,
                        ],
                        [
                            'nr_as' => (float) $score,
                            'na_sas' => (float) $score,
                            'nilai_rapor' => $score,
                        ]
                    );
                    $totalEntries++;
                }
            }
        }

        $this->command?->info("AcademicEvaluationDemoSeeder selesai: {$totalEntries} entri nilai {$semester} {$tahun} (data 1(Ganjil) tetap utuh).");
    }
}
