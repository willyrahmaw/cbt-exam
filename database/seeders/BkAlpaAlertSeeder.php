<?php

namespace Database\Seeders;

use App\Models\AbsensiPiketDetail;
use App\Models\AbsensiPiketHarian;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class BkAlpaAlertSeeder extends Seeder
{
    /**
     * Seed contoh absensi piket harian dengan siswa Alpa (A) >= 3 (termasuk > 3)
     * agar peringatan tindak lanjut BK di /guru/bk langsung terlihat.
     */
    public function run(): void
    {
        $petugas = User::where('role', 'guru')->where('is_active', true)->orderBy('id')->first()
            ?? User::where('role', 'admin')->first();

        if (! $petugas) {
            $this->command?->warn('Tidak ada akun guru/admin untuk petugas absen piket.');

            return;
        }

        $targetStudents = User::where('role', 'siswa')
            ->where('is_active', true)
            ->whereNotNull('kelas_id')
            ->orderBy('kelas_id')
            ->orderBy('id')
            ->take(3)
            ->get();

        if ($targetStudents->isEmpty()) {
            $this->command?->warn('Tidak ada siswa aktif yang memiliki kelas.');

            return;
        }

        // Ambil 5 hari kerja terakhir (Senin–Jumat)
        $workDates = [];
        $cursor = Carbon::today();
        while (count($workDates) < 5) {
            if ($cursor->dayOfWeekIso <= 5) {
                $workDates[] = $cursor->copy();
            }
            $cursor->subDay();
        }
        $workDates = array_reverse($workDates);

        // Siswa 1: 5x Alpa, Siswa 2: 4x Alpa, Siswa 3: 3x Alpa
        $alpaTargets = [5, 4, 3];
        $seededSummary = [];

        foreach ($targetStudents as $idx => $siswa) {
            $alpaCount = $alpaTargets[$idx] ?? 3;
            $selectedDates = array_slice($workDates, 0, $alpaCount);

            foreach ($selectedDates as $date) {
                $header = AbsensiPiketHarian::where('kelas_id', $siswa->kelas_id)
                    ->whereDate('tanggal', $date->toDateString())
                    ->first();

                if (! $header) {
                    $header = AbsensiPiketHarian::create([
                        'kelas_id' => $siswa->kelas_id,
                        'tanggal' => $date->toDateString(),
                        'petugas_id' => $petugas->id,
                        'catatan' => 'Rekap piket harian (sample peringatan Alpa BK).',
                    ]);
                }

                AbsensiPiketDetail::updateOrCreate(
                    [
                        'absensi_piket_harian_id' => $header->id,
                        'siswa_id' => $siswa->id,
                    ],
                    [
                        'status' => 'A',
                        'keterangan' => 'Tanpa keterangan (sample alert BK)',
                    ]
                );
            }

            $seededSummary[] = "{$siswa->name}: {$alpaCount}x A";
        }

        $this->command?->info('BkAlpaAlertSeeder selesai: '.implode(', ', $seededSummary));
    }
}
