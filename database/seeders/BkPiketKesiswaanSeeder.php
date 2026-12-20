<?php

namespace Database\Seeders;

use App\Models\AbsensiPiketDetail;
use App\Models\AbsensiPiketHarian;
use App\Models\CatatanBk;
use App\Models\JadwalPiket;
use App\Models\Kelas;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class BkPiketKesiswaanSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        // 1. Akun Kesiswaan
        $kesiswaan = User::firstOrCreate(
            ['email' => 'kesiswaan@cbt.com'],
            [
                'name' => 'Drs. H. Suryo Pranoto (Kesiswaan)',
                'password' => $password,
                'role' => 'kesiswaan',
                'nomor_induk' => '197505102000031001',
                'jenis_kelamin' => 'L',
                'telepon' => '081234500001',
                'is_active' => true,
            ]
        );

        // Konversi akun lama yang sempat memakai role 'bk' kembali ke role 'guru' + is_bk = true
        User::where('role', 'bk')->update(['role' => 'guru', 'is_bk' => true]);

        // 2. Akun Guru BK (menyatu di portal Guru: /guru/bk + bisa mengajar/asesmen biasa)
        $guruBk = User::firstOrCreate(
            ['email' => 'guru.bk@cbt.com'],
            [
                'name' => 'Dra. Retno Wulandari, M.Psi. (BK)',
                'password' => $password,
                'role' => 'guru',
                'nomor_induk' => '198407122009022004',
                'jenis_kelamin' => 'P',
                'telepon' => '081234500002',
                'is_bk' => true,
                'is_active' => true,
            ]
        );

        if ($guruBk->role !== 'guru' || ! $guruBk->is_bk) {
            $guruBk->forceFill(['role' => 'guru', 'is_bk' => true])->save();
        }

        // 3. Jadwal Piket Senin (1) s/d Jumat (5) — hingga 8 guru per hari
        $allGurus = User::where('role', 'guru')
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        if ($allGurus->isNotEmpty()) {
            $guruCount = $allGurus->count();
            for ($hari = 1; $hari <= 5; $hari++) {
                $targetCount = min(8, $guruCount);
                for ($i = 0; $i < $targetCount; $i++) {
                    $guru = $allGurus[($i + ($hari - 1)) % $guruCount];
                    JadwalPiket::updateOrCreate(
                        [
                            'hari' => $hari,
                            'guru_id' => $guru->id,
                        ],
                        [
                            'urutan' => $i + 1,
                            'is_active' => true,
                        ]
                    );
                }
            }
        }

        // 4. Absensi Piket Harian (3 hari kerja terakhir untuk semua kelas yang punya siswa)
        $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get();
        $petugasPool = $allGurus->isNotEmpty() ? $allGurus : collect([$kesiswaan]);

        $workDates = [];
        $cursor = Carbon::today();
        while (count($workDates) < 3) {
            if ($cursor->dayOfWeekIso <= 5) {
                $workDates[] = $cursor->copy();
            }
            $cursor->subDay();
        }
        $workDates = array_reverse($workDates);

        foreach ($kelasList as $kelasIdx => $kelas) {
            $students = User::where('role', 'siswa')
                ->where('kelas_id', $kelas->id)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id']);

            if ($students->isEmpty()) {
                continue;
            }

            foreach ($workDates as $dateIdx => $date) {
                $petugas = $petugasPool[($kelasIdx + $dateIdx) % $petugasPool->count()];
                $header = AbsensiPiketHarian::firstOrCreate(
                    [
                        'kelas_id' => $kelas->id,
                        'tanggal' => $date->toDateString(),
                    ],
                    [
                        'petugas_id' => $petugas->id,
                        'catatan' => $dateIdx === 2 ? 'Situasi kelas kondusif.' : null,
                    ]
                );

                foreach ($students->values() as $sIdx => $student) {
                    $status = 'H';
                    $ket = null;

                    if (($sIdx + $kelasIdx + $dateIdx) % 13 === 0) {
                        $status = 'S';
                        $ket = 'Surat keterangan sakit orang tua';
                    } elseif (($sIdx + $kelasIdx + $dateIdx) % 17 === 0) {
                        $status = 'I';
                        $ket = 'Keperluan keluarga';
                    } elseif (($sIdx + $kelasIdx + $dateIdx) % 23 === 0) {
                        $status = 'A';
                        $ket = 'Tanpa keterangan';
                    }

                    AbsensiPiketDetail::firstOrCreate(
                        [
                            'absensi_piket_harian_id' => $header->id,
                            'siswa_id' => $student->id,
                        ],
                        [
                            'status' => $status,
                            'keterangan' => $ket,
                        ]
                    );
                }
            }
        }

        // 5. Catatan Konseling BK (3 publik ke Kesiswaan, 1 rahasia khusus BK)
        $sampleStudents = User::where('role', 'siswa')
            ->where('is_active', true)
            ->orderBy('id')
            ->take(4)
            ->get();

        $bkSamples = [
            [
                'jenis_layanan' => 'individu',
                'kategori' => 'kedisiplinan',
                'permasalahan' => 'Terlambat hadir ke sekolah sebanyak 3 kali dalam dua minggu terakhir.',
                'tindak_lanjut' => 'Siswa berkomitmen berangkat lebih pagi dan dipantau selama 2 pekan.',
                'status' => 'pantau',
                'tampil_di_kesiswaan' => true,
            ],
            [
                'jenis_layanan' => 'individu',
                'kategori' => 'belajar',
                'permasalahan' => 'Kesulitan memahami materi Matematika dan sering merasa kurang percaya diri saat ujian.',
                'tindak_lanjut' => 'Direkomendasikan mengikuti klinik belajar sore bersama guru mapel.',
                'status' => 'proses',
                'tampil_di_kesiswaan' => true,
            ],
            [
                'jenis_layanan' => 'konsultasi_ortu',
                'kategori' => 'sosial',
                'permasalahan' => 'Kurang aktif berinteraksi dengan teman sekelas setelah perpindahan tempat duduk.',
                'tindak_lanjut' => 'Koordinasi dengan wali kelas untuk penugasan kelompok kolaboratif.',
                'status' => 'selesai',
                'tampil_di_kesiswaan' => true,
            ],
            [
                'jenis_layanan' => 'individu',
                'kategori' => 'pribadi',
                'permasalahan' => 'Curhatan pribadi terkait kondisi internal keluarga (khusus arsip ruang BK).',
                'tindak_lanjut' => 'Pendampingan berkala bersama konselor BK.',
                'status' => 'pantau',
                'tampil_di_kesiswaan' => false,
            ],
        ];

        foreach ($sampleStudents->values() as $idx => $student) {
            $sample = $bkSamples[$idx] ?? $bkSamples[0];
            CatatanBk::firstOrCreate(
                [
                    'guru_bk_id' => $guruBk->id,
                    'siswa_id' => $student->id,
                    'permasalahan' => $sample['permasalahan'],
                ],
                [
                    'kelas_id' => $student->kelas_id,
                    'tanggal' => Carbon::today()->subDays($idx)->toDateString(),
                    'jenis_layanan' => $sample['jenis_layanan'],
                    'kategori' => $sample['kategori'],
                    'tindak_lanjut' => $sample['tindak_lanjut'],
                    'status' => $sample['status'],
                    'tampil_di_kesiswaan' => $sample['tampil_di_kesiswaan'],
                ]
            );
        }

        $this->command?->info('BkPiketKesiswaanSeeder selesai:');
        $this->command?->info('- Kesiswaan : kesiswaan@cbt.com / password');
        $this->command?->info('- Guru BK   : guru.bk@cbt.com / password');
        $this->command?->info('- Jadwal Piket, Absensi Piket 3 hari kerja, & 4 Catatan BK berhasil dibuat.');
    }
}
