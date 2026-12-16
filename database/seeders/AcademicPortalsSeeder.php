<?php

namespace Database\Seeders;

use App\Models\CbtSetting;
use App\Models\ExamAttempt;
use App\Models\Gradebook;
use App\Models\GradebookEntry;
use App\Models\IjazahEntry;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\RuangUjian;
use App\Models\SupervisionNote;
use App\Models\Ujian;
use App\Models\UjianRuang;
use App\Models\UjianRuangSiswa;
use App\Models\User;
use App\Services\CharacterReportService;
use App\Services\GradebookCalculatorService;
use App\Services\IjazahService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AcademicPortalsSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        // 1. Akun Role Baru
        $waka = User::firstOrCreate(
            ['email' => 'waka@cbt.com'],
            [
                'name' => 'Drs. Mahapati (Waka Akademik)',
                'password' => $password,
                'role' => 'waka_akademik',
                'nomor_induk' => 'WAKA001',
                'is_active' => true,
            ]
        );

        $ks = User::firstOrCreate(
            ['email' => 'ks@cbt.com'],
            [
                'name' => 'Dewa Ruci, M.Pd. (Kepala Sekolah)',
                'password' => $password,
                'role' => 'kepala_sekolah',
                'nomor_induk' => 'KS001',
                'is_active' => true,
            ]
        );

        $pembina = User::firstOrCreate(
            ['email' => 'pembina@cbt.com'],
            [
                'name' => 'Prof. Empu Tantular (Pengawas Pembina)',
                'password' => $password,
                'role' => 'pengawas_pembina',
                'nomor_induk' => 'PBN001',
                'is_active' => true,
            ]
        );

        $waliKelas = User::firstOrCreate(
            ['email' => 'walikelas@cbt.com'],
            [
                'name' => 'Dewi Shinta, S.Pd. (Wali Kelas)',
                'password' => $password,
                'role' => 'wali_kelas',
                'nomor_induk' => 'WLK001',
                'is_active' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'pengawas@cbt.com'],
            [
                'name' => 'Ki Semar Badranaya (Pengawas Ruang 1)',
                'password' => $password,
                'role' => 'pengawas',
                'nomor_induk' => '198001012009031001',
                'is_active' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'pengawas2@cbt.com'],
            [
                'name' => 'Nyi Roro Kidul (Pengawas Ruang 2)',
                'password' => $password,
                'role' => 'pengawas',
                'nomor_induk' => '198304152010012002',
                'is_active' => true,
            ]
        );

        // 2. Assign Wali Kelas ke kelas-kelas yang ada
        $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get();
        $gurus = User::where('role', 'guru')->orderBy('id')->get();
        foreach ($kelasList as $idx => $kelas) {
            if ($kelas->wali_kelas_id) {
                continue;
            }
            if ($idx === 0) {
                $kelas->update(['wali_kelas_id' => $waliKelas->id]);
            } elseif ($gurus->isNotEmpty()) {
                $kelas->update(['wali_kelas_id' => $gurus[$idx % $gurus->count()]->id]);
            }
        }

        // 3. Set default parent_access_code & NIS (terpisah dari NISN/nomor_induk) untuk siswa
        User::where('role', 'siswa')
            ->chunkById(200, function ($students): void {
                foreach ($students as $student) {
                    $updates = [];
                    if (! $student->parent_access_code && $student->nomor_induk) {
                        $updates['parent_access_code'] = $student->nomor_induk;
                    }
                    if (! $student->nis) {
                        $updates['nis'] = (string) (10000 + $student->id);
                    }
                    if ($updates !== []) {
                        $student->update($updates);
                    }
                }
            });

        // 3b. Lengkapi NIP Kepala Sekolah, Waka Kesiswaan, & Pengawas Pembina jika belum diisi
        $defaultOfficials = [
            'headmaster_nip' => '197001011997021001',
            'waka_kesiswaan_name' => 'Raden Wijaya, M.Pd.',
            'waka_kesiswaan_nip' => '197505052005011002',
            'pengawas_pembina_name' => 'Prof. Empu Tantular, M.Pd.',
            'pengawas_pembina_nip' => '196803121995121001',
        ];
        foreach ($defaultOfficials as $key => $val) {
            if (trim((string) CbtSetting::get($key, '')) === '') {
                CbtSetting::set($key, $val, 'school', 'string');
            }
        }

        // 4. Generate Rapor Karakter untuk semua ExamAttempt yang sudah selesai/dilanggar
        $charService = app(CharacterReportService::class);
        ExamAttempt::whereIn('status', ['selesai', 'waktu_habis', 'dilanggar'])
            ->chunkById(100, function ($attempts) use ($charService): void {
                foreach ($attempts as $attempt) {
                    $charService->generateForAttempt($attempt);
                }
            });

        // 5. Seed Buku Nilai (Gradebook + GradebookEntry) & Nilai Ijazah untuk SEMUA kelas & SEMUA mapel
        $guru = $gurus->first();
        $mapels = MataPelajaran::orderBy('id')->get();

        if ($kelasList->isNotEmpty() && $guru && $mapels->isNotEmpty()) {
            $calcService = app(GradebookCalculatorService::class);
            $ijazahService = app(IjazahService::class);
            $now = Carbon::now();
            $semesters = [
                ['tahun' => '2024/2025', 'sem' => '1(Ganjil)'],
                ['tahun' => '2024/2025', 'sem' => '2(Genap)'],
                ['tahun' => '2025/2026', 'sem' => '1(Ganjil)'],
                ['tahun' => '2025/2026', 'sem' => '2(Genap)'],
                ['tahun' => '2026/2027', 'sem' => '1(Ganjil)'],
                ['tahun' => '2026/2027', 'sem' => '2(Genap)'],
            ];

            $studentsByKelas = User::where('role', 'siswa')
                ->where('is_active', true)
                ->whereNotNull('kelas_id')
                ->orderBy('name')
                ->get(['id', 'kelas_id'])
                ->groupBy('kelas_id');

            foreach ($kelasList as $kIdx => $kelas) {
                $students = $studentsByKelas->get($kelas->id, collect());
                if ($students->isEmpty()) {
                    continue;
                }

                foreach ($mapels as $mIdx => $mapel) {
                    $nrByStudent = [];

                    foreach ($semesters as $sIdx => $semInfo) {
                        $gb = Gradebook::firstOrCreate(
                            [
                                'guru_id' => $guru->id,
                                'mata_pelajaran_id' => $mapel->id,
                                'kelas_id' => $kelas->id,
                                'semester' => $semInfo['sem'],
                                'tahun_pelajaran' => $semInfo['tahun'],
                            ],
                            [
                                'kktp' => '(66 - 85) %',
                                'kepala_sekolah' => 'Dewa Ruci, M.Pd.',
                                'nama_guru' => $guru->name,
                            ]
                        );

                        $gbRows = [];
                        foreach ($students as $stIdx => $student) {
                            $base = 75 + (($kIdx + $stIdx + $mIdx + $sIdx) % 20);
                            $sumatif = [
                                '1' => ['ttls' => $base, 'rp' => null, 'tgs' => min(100, $base + 4), 'source' => 'manual'],
                                '2' => ['ttls' => min(100, $base + 2), 'rp' => null, 'tgs' => min(100, $base + 5), 'source' => 'manual'],
                            ];
                            $calc = $calcService->calculateEntry($sumatif, min(100, $base + 2), null, $base, null, 'manual');

                            $nrByStudent[$student->id][$sIdx + 1] = $calc['nilai_rapor'];

                            $gbRows[] = [
                                'gradebook_id' => $gb->id,
                                'siswa_id' => $student->id,
                                'sumatif_data' => json_encode($sumatif),
                                'sas_nontes_prkt' => $calc['sas_nontes_prkt'],
                                'sas_tes_ttls' => $calc['sas_tes_ttls'],
                                'sas_tes_source' => 'manual',
                                'nr_as' => $calc['nr_as'],
                                'na_sas' => $calc['na_sas'],
                                'nilai_rapor' => $calc['nilai_rapor'],
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }

                        GradebookEntry::upsert(
                            $gbRows,
                            ['gradebook_id', 'siswa_id'],
                            ['sumatif_data', 'sas_nontes_prkt', 'sas_tes_ttls', 'sas_tes_source', 'nr_as', 'na_sas', 'nilai_rapor', 'updated_at']
                        );
                    }

                    // Batch upsert Nilai Ijazah untuk seluruh siswa di kelas & mapel ini
                    $ijazahRows = [];
                    $hasPraktik = ($mIdx % 2) === 0;
                    foreach ($students as $stIdx => $student) {
                        $sems = $nrByStudent[$student->id] ?? [];
                        $nrRata = count($sems) > 0 ? round(array_sum($sems) / count($sems), 2) : null;
                        $ut = 78 + (($kIdx + $stIdx + $mIdx) % 18);
                        $up = $hasPraktik ? min(100, $ut + 4) : null;
                        $scores = $ijazahService->calculateScores($nrRata, $ut, $up, $hasPraktik);

                        $ijazahRows[] = [
                            'siswa_id' => $student->id,
                            'kelas_id' => $kelas->id,
                            'mata_pelajaran_id' => $mapel->id,
                            'tahun_pelajaran' => '2026/2027',
                            'nr_sem_1' => $sems[1] ?? null,
                            'nr_sem_2' => $sems[2] ?? null,
                            'nr_sem_3' => $sems[3] ?? null,
                            'nr_sem_4' => $sems[4] ?? null,
                            'nr_sem_5' => $sems[5] ?? null,
                            'nr_sem_6' => $sems[6] ?? null,
                            'nr_rata' => $scores['nr_rata'],
                            'ut_score' => $ut,
                            'ut_source' => 'manual',
                            'up_score' => $up,
                            'has_praktik' => $hasPraktik,
                            'as_score' => $scores['as_score'],
                            'nilai_ijazah' => $scores['nilai_ijazah'],
                            'updated_by' => $waka->id,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    IjazahEntry::upsert(
                        $ijazahRows,
                        ['siswa_id', 'mata_pelajaran_id', 'tahun_pelajaran'],
                        ['kelas_id', 'nr_sem_1', 'nr_sem_2', 'nr_sem_3', 'nr_sem_4', 'nr_sem_5', 'nr_sem_6', 'nr_rata', 'ut_score', 'ut_source', 'up_score', 'has_praktik', 'as_score', 'nilai_ijazah', 'updated_by', 'updated_at']
                    );
                }
            }
        }

        // 6. Catatan Supervisi Pengawas Pembina ↔ Kepala Sekolah
        if (SupervisionNote::count() === 0) {
            SupervisionNote::create([
                'pengawas_id' => $pembina->id,
                'kepala_sekolah_id' => $ks->id,
                'kategori' => 'integritas',
                'judul' => 'Apresiasi Pelaksanaan CBT Anti-Cheat',
                'catatan_pengawas' => 'Pelaksanaan ujian berjalan tertib. Pertahankan pengawasan pada kelas dengan catatan pindah tab.',
                'respon_kepala_sekolah' => 'Terima kasih, sudah kami koordinasikan dengan seluruh wali kelas dan pengawas ruang.',
                'status' => 'selesai',
                'responded_at' => Carbon::now()->subDay(),
            ]);

            SupervisionNote::create([
                'pengawas_id' => $pembina->id,
                'kategori' => 'pembinaan',
                'judul' => 'Pendampingan Persiapan Nilai Ijazah & TKAD',
                'catatan_pengawas' => 'Mohon pastikan seluruh mapel semester 1–6 sudah terverifikasi sebelum penarikan nilai ijazah.',
                'status' => 'terkirim',
            ]);
        }

        // 7. Master Ruang Ujian (7 Lab Komputer Kapasitas 7 + Ruang Kelas) & Contoh Plotting Pengawas
        for ($i = 1; $i <= 7; $i++) {
            RuangUjian::firstOrCreate(
                ['kode' => 'LAB-0'.$i],
                [
                    'nama' => 'Lab Komputer '.$i,
                    'jenis' => 'lab',
                    'kapasitas' => 7,
                    'lokasi' => 'Gedung Lab Komputer',
                    'is_active' => true,
                ]
            );
        }

        foreach ($kelasList as $kelas) {
            $kode = 'R-'.strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $kelas->nama) ?: $kelas->id);
            RuangUjian::firstOrCreate(
                ['kode' => substr($kode, 0, 30)],
                [
                    'nama' => 'Ruang Kelas '.$kelas->nama,
                    'jenis' => 'kelas',
                    'kapasitas' => 36,
                    'lokasi' => 'Ruang Kelas',
                    'is_active' => true,
                ]
            );
        }

        $sampleUjian = Ujian::with('kelas')->latest('id')->first();
        if ($sampleUjian && $sampleUjian->ruangs()->count() === 0) {
            $pengawas1 = User::where('email', 'pengawas@cbt.com')->first();
            $pengawas2 = User::where('email', 'pengawas2@cbt.com')->first();
            $sampleGuru = User::where('role', 'guru')->first();
            $labs = RuangUjian::where('jenis', 'lab')->orderBy('kode')->take(3)->get();
            $proctors = array_values(array_filter([$pengawas1?->id, $pengawas2?->id, $sampleGuru?->id]));

            $targetStudents = User::where('role', 'siswa')
                ->where('is_active', true)
                ->whereIn('kelas_id', $sampleUjian->kelas->pluck('id')->all())
                ->orderBy('kelas_id')
                ->orderBy('name')
                ->pluck('id')
                ->all();

            $idx = 0;
            foreach ($labs as $lIdx => $lab) {
                $ur = UjianRuang::create([
                    'ujian_id' => $sampleUjian->id,
                    'ruang_ujian_id' => $lab->id,
                    'pengawas_id' => $proctors[$lIdx % max(1, count($proctors))] ?? null,
                    'sesi' => 'Sesi 1',
                ]);

                for ($slot = 0; $slot < $lab->kapasitas && $idx < count($targetStudents); $slot++, $idx++) {
                    UjianRuangSiswa::create([
                        'ujian_ruang_id' => $ur->id,
                        'ujian_id' => $sampleUjian->id,
                        'siswa_id' => $targetStudents[$idx],
                    ]);
                }
            }
        }
    }
}
