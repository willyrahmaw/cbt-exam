<?php

namespace Database\Seeders;

use App\Models\AbsensiPiketHarian;
use App\Models\AuditLog;
use App\Models\CbtSetting;
use App\Models\ExamAttempt;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\SuratBk;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class AuditLogSeeder extends Seeder
{
    /**
     * Seed contoh data Audit Trail untuk demo halaman /admin/audit-logs.
     */
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();
        $guru = User::where('role', 'guru')->orderBy('id')->first();
        $guruLain = User::where('role', 'guru')->orderByDesc('id')->first();
        $guruBk = User::where('role', 'guru')->where('is_bk', true)->first() ?? $guru;
        $siswa = User::where('role', 'siswa')->orderBy('id')->first();
        $kelas = Kelas::orderBy('id')->first();
        $mapel = MataPelajaran::orderBy('id')->first();
        $attempt = ExamAttempt::with(['user', 'ujian'])->orderBy('id')->first();
        $absenPiket = AbsensiPiketHarian::with('kelas')->orderBy('id')->first();
        $suratBk = SuratBk::with('catatanBk')->orderBy('id')->first();
        $tahun = (string) CbtSetting::get('academic_year', '2026/2027');

        $kelasId = $kelas?->id ?? 1;
        $kelasNama = $kelas?->nama ?? 'VII-A';
        $mapelId = $mapel?->id ?? 1;
        $mapelNama = $mapel?->nama ?? 'Matematika';
        $siswaId = $siswa?->id ?? 1;
        $siswaNama = $siswa?->name ?? 'Peserta Didik';
        $attemptId = $attempt?->id ?? 1;
        $ujianId = $attempt?->ujian_id ?? 1;
        $ujianJudul = $attempt?->ujian?->judul ?? "Ujian #{$ujianId}";
        $attemptSiswaNama = $attempt?->user?->name ?? $siswaNama;
        $piketKelasNama = $absenPiket?->kelas?->nama ?? $kelasNama;
        $piketTanggal = $absenPiket?->tanggal instanceof Carbon
            ? $absenPiket->tanggal->toDateString()
            : ($absenPiket?->tanggal ? (string) $absenPiket->tanggal : now()->subDay()->toDateString());
        $prevPetugasId = $absenPiket?->petugas_id ?? ($guruLain?->id ?? 2);
        $prevPetugasNama = User::whereKey($prevPetugasId)->value('name') ?? ($guruLain?->name ?? 'Guru Piket Sebelumnya');
        $suratSiswaNama = $suratBk?->catatanBk?->siswa?->name ?? $siswaNama;

        $entries = [
            [
                'user_id' => $admin?->id,
                'action' => 'ijazah.update',
                'target_type' => 'kelas',
                'target_id' => $kelasId,
                'description' => "Memperbarui Nilai Ijazah kelas {$kelasNama} mapel {$mapelNama} ({$tahun})",
                'metadata' => [
                    'mapel_id' => $mapelId,
                    'tahun_pelajaran' => $tahun,
                    'count' => 28,
                ],
                'ip_address' => '192.168.10.15',
                'created_at' => now()->subDays(2)->setTime(9, 12, 0),
            ],
            [
                'user_id' => $guru?->id ?? $admin?->id,
                'action' => 'piket.override',
                'target_type' => 'absensi_piket_harian',
                'target_id' => $absenPiket?->id ?? 1,
                'description' => "Mengoreksi absen piket kelas {$piketKelasNama} tanggal {$piketTanggal} (petugas sebelumnya: {$prevPetugasNama})",
                'metadata' => [
                    'kelas' => $piketKelasNama,
                    'tanggal' => $piketTanggal,
                    'previous_petugas_id' => $prevPetugasId,
                ],
                'ip_address' => '192.168.10.22',
                'created_at' => now()->subDays(1)->setTime(10, 35, 0),
            ],
            [
                'user_id' => $admin?->id,
                'action' => 'user.reset_session',
                'target_type' => 'user',
                'target_id' => $siswaId,
                'description' => "Mereset kunci sesi login pengguna {$siswaNama} (siswa)",
                'metadata' => [
                    'role' => 'siswa',
                ],
                'ip_address' => '192.168.10.10',
                'created_at' => now()->subHours(6)->setSeconds(0),
            ],
            [
                'user_id' => $admin?->id,
                'action' => 'exam.reset_attempt',
                'target_type' => 'exam_attempt',
                'target_id' => $attemptId,
                'description' => "Mereset hasil pengerjaan {$ujianJudul} milik siswa {$attemptSiswaNama}",
                'metadata' => [
                    'ujian_id' => $ujianId,
                ],
                'ip_address' => '192.168.10.10',
                'created_at' => now()->subHours(3)->setSeconds(0),
            ],
            [
                'user_id' => $guruBk?->id ?? $admin?->id,
                'action' => 'bk.surat_saved',
                'target_type' => 'surat_bk',
                'target_id' => $suratBk?->id ?? 1,
                'description' => "Menyimpan Surat Panggilan Orang Tua / Wali untuk siswa {$suratSiswaNama}",
                'metadata' => [
                    'jenis_surat' => $suratBk?->jenis_surat ?? 'panggilan_ortu',
                ],
                'ip_address' => '192.168.10.31',
                'created_at' => now()->subHours(1)->setSeconds(0),
            ],
        ];

        foreach ($entries as $entry) {
            AuditLog::firstOrCreate(
                [
                    'action' => $entry['action'],
                    'target_type' => $entry['target_type'],
                    'target_id' => $entry['target_id'],
                    'description' => $entry['description'],
                ],
                $entry
            );
        }

        $this->command?->info('AuditLogSeeder selesai: '.count($entries).' contoh log Audit Trail siap ditampilkan di /admin/audit-logs.');
    }
}
