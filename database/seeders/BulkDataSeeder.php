<?php

namespace Database\Seeders;

use App\Models\ExamActivityLog;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\GuruMapel;
use App\Models\KategoriSoal;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\SoalOpsi;
use App\Models\Ujian;
use App\Models\UjianKelas;
use App\Models\UjianSoal;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class BulkDataSeeder extends Seeder
{
    public function run(): void
    {
        $defaultPassword = Hash::make('password');
        $now = now();

        $kelasMap = $this->seedKelas();
        $mapelMap = $this->seedMapel();
        $guruByKode = $this->seedGuru($kelasMap, $mapelMap, $defaultPassword);
        $this->seedSiswa($kelasMap, $defaultPassword, $now);
        $soalByMapel = $this->seedBankSoal($kelasMap, $mapelMap, $guruByKode);
        $createdUjianBaru = $this->seedJadwalUjian($kelasMap, $mapelMap, $soalByMapel, $now);
        $this->seedSimulasiAttempts($createdUjianBaru, $now);
    }

    /**
     * @return array<string, Kelas>
     */
    private function seedKelas(): array
    {
        // =====================================================================
        // 1. EKSPANSI KELAS (TOTAL 15 KELAS: X, XI, XII - MIPA & IPS)
        // =====================================================================
        $daftarKelas = [
            // Tingkat 10
            ['nama' => 'X MIPA 1', 'tingkat' => '10', 'deskripsi' => 'Kelas 10 Peminatan Matematika dan Ilmu Pengetahuan Alam 1'],
            ['nama' => 'X MIPA 2', 'tingkat' => '10', 'deskripsi' => 'Kelas 10 Peminatan Matematika dan Ilmu Pengetahuan Alam 2'],
            ['nama' => 'X MIPA 3', 'tingkat' => '10', 'deskripsi' => 'Kelas 10 Peminatan Matematika dan Ilmu Pengetahuan Alam 3'],
            ['nama' => 'X IPS 1', 'tingkat' => '10', 'deskripsi' => 'Kelas 10 Peminatan Ilmu Pengetahuan Sosial 1'],
            ['nama' => 'X IPS 2', 'tingkat' => '10', 'deskripsi' => 'Kelas 10 Peminatan Ilmu Pengetahuan Sosial 2'],
            // Tingkat 11
            ['nama' => 'XI MIPA 1', 'tingkat' => '11', 'deskripsi' => 'Kelas 11 Peminatan Matematika dan Ilmu Pengetahuan Alam 1'],
            ['nama' => 'XI MIPA 2', 'tingkat' => '11', 'deskripsi' => 'Kelas 11 Peminatan Matematika dan Ilmu Pengetahuan Alam 2'],
            ['nama' => 'XI MIPA 3', 'tingkat' => '11', 'deskripsi' => 'Kelas 11 Peminatan Matematika dan Ilmu Pengetahuan Alam 3'],
            ['nama' => 'XI IPS 1', 'tingkat' => '11', 'deskripsi' => 'Kelas 11 Peminatan Ilmu Pengetahuan Sosial 1'],
            ['nama' => 'XI IPS 2', 'tingkat' => '11', 'deskripsi' => 'Kelas 11 Peminatan Ilmu Pengetahuan Sosial 2'],
            // Tingkat 12
            ['nama' => 'XII MIPA 1', 'tingkat' => '12', 'deskripsi' => 'Kelas 12 Peminatan Matematika dan Ilmu Pengetahuan Alam 1'],
            ['nama' => 'XII MIPA 2', 'tingkat' => '12', 'deskripsi' => 'Kelas 12 Peminatan Matematika dan Ilmu Pengetahuan Alam 2'],
            ['nama' => 'XII MIPA 3', 'tingkat' => '12', 'deskripsi' => 'Kelas 12 Peminatan Matematika dan Ilmu Pengetahuan Alam 3'],
            ['nama' => 'XII IPS 1', 'tingkat' => '12', 'deskripsi' => 'Kelas 12 Peminatan Ilmu Pengetahuan Sosial 1'],
            ['nama' => 'XII IPS 2', 'tingkat' => '12', 'deskripsi' => 'Kelas 12 Peminatan Ilmu Pengetahuan Sosial 2'],
        ];

        $kelasMap = [];
        foreach ($daftarKelas as $k) {
            $kelasMap[$k['nama']] = Kelas::firstOrCreate(
                ['nama' => $k['nama']],
                ['tingkat' => $k['tingkat'], 'deskripsi' => $k['deskripsi']]
            );
        }

        return $kelasMap;
    }

    /**
     * @return array<string, MataPelajaran>
     */
    private function seedMapel(): array
    {
        // =====================================================================
        // 2. EKSPANSI MATA PELAJARAN (TOTAL 15 MAPEL)
        // =====================================================================
        $daftarMapelBaru = [
            ['kode' => 'BIO', 'nama' => 'Biologi & Genetika Molekuler', 'deskripsi' => 'Mata pelajaran Biologi Sel, Fisiologi, Ekologi, dan Genetika ($p^2 + 2pq + q^2 = 1$)'],
            ['kode' => 'EKO', 'nama' => 'Ekonomi & Akuntansi Dasar', 'deskripsi' => 'Mata pelajaran Ekonomi Mikro, Makro, Kebijakan Moneter, dan Persamaan Dasar Akuntansi'],
            ['kode' => 'ING', 'nama' => 'Bahasa Inggris Akademik', 'deskripsi' => 'Academic English Reading Comprehension, Grammar, and Analytical Exposition'],
            ['kode' => 'SEJ', 'nama' => 'Sejarah Indonesia & Dunia', 'deskripsi' => 'Sejarah Perjuangan Bangsa Indonesia, Peradaban Nusantara, dan Sejarah Kontemporer'],
            ['kode' => 'GEO', 'nama' => 'Geografi & Kebumian', 'deskripsi' => 'Sistem Informasi Geografis (SIG), Kartografi, Litosfer, Atmosfer, dan Hidrosfer'],
            ['kode' => 'SOS', 'nama' => 'Sosiologi & Antropologi', 'deskripsi' => 'Struktur Sosial, Mobilitas Sosial, Konflik, dan Integrasi Masyarakat Multikultural'],
            ['kode' => 'INF', 'nama' => 'Informatika & Algoritma', 'deskripsi' => 'Berpikir Komputasional, Struktur Data, Algoritma Pemrograman, dan Jaringan Komputer'],
        ];

        $mapelMap = [];
        foreach (MataPelajaran::all() as $existingMapel) {
            $mapelMap[$existingMapel->kode] = $existingMapel;
        }
        foreach ($daftarMapelBaru as $m) {
            $mapelMap[$m['kode']] = MataPelajaran::firstOrCreate(
                ['kode' => $m['kode']],
                ['nama' => $m['nama'], 'deskripsi' => $m['deskripsi']]
            );
        }

        return $mapelMap;
    }

    /**
     * @param  array<string, Kelas>  $kelasMap
     * @param  array<string, MataPelajaran>  $mapelMap
     * @return array<string, User>
     */
    private function seedGuru(array $kelasMap, array $mapelMap, string $defaultPassword): array
    {
        $kelasMipaNames = ['X MIPA 1', 'X MIPA 2', 'X MIPA 3', 'XI MIPA 1', 'XI MIPA 2', 'XI MIPA 3', 'XII MIPA 1', 'XII MIPA 2', 'XII MIPA 3'];
        $kelasIpsNames = ['X IPS 1', 'X IPS 2', 'XI IPS 1', 'XI IPS 2', 'XII IPS 1', 'XII IPS 2'];
        $allKelasNames = array_keys($kelasMap);

        // =====================================================================
        // 3. EKSPANSI GURU PENGAJAR (TOTAL 18 GURU + PENUGASAN GURU MAPEL)
        // =====================================================================
        $daftarGuruBaru = [
            [
                'email' => 'guru.biologi@cbt.com',
                'name' => 'Dr. Ratna Sari Dewi, M.Biomed.',
                'nomor_induk' => '198301152008012009',
                'telepon' => '081234560009',
                'mapel_kode' => 'BIO',
                'kelas_list' => $kelasMipaNames,
            ],
            [
                'email' => 'guru.ekonomi@cbt.com',
                'name' => 'Drs. Agus Setiawan, M.M.',
                'nomor_induk' => '197804202005011010',
                'telepon' => '081234560010',
                'mapel_kode' => 'EKO',
                'kelas_list' => $kelasIpsNames,
            ],
            [
                'email' => 'guru.inggris@cbt.com',
                'name' => 'Sarah Amelia Putri, M.Hum.',
                'nomor_induk' => '199006122015012011',
                'telepon' => '081234560011',
                'mapel_kode' => 'ING',
                'kelas_list' => $allKelasNames,
            ],
            [
                'email' => 'guru.sejarah@cbt.com',
                'name' => 'Drs. Bambang Suryono, M.Pd.',
                'nomor_induk' => '197611082003121012',
                'telepon' => '081234560012',
                'mapel_kode' => 'SEJ',
                'kelas_list' => $allKelasNames,
            ],
            [
                'email' => 'guru.geografi@cbt.com',
                'name' => 'Ir. Lukman Hakim, M.Sc.',
                'nomor_induk' => '198209142009021013',
                'telepon' => '081234560013',
                'mapel_kode' => 'GEO',
                'kelas_list' => $kelasIpsNames,
            ],
            [
                'email' => 'guru.sosiologi@cbt.com',
                'name' => 'Dra. Nurul Hidayah, M.Si.',
                'nomor_induk' => '198103252007012014',
                'telepon' => '081234560014',
                'mapel_kode' => 'SOS',
                'kelas_list' => $kelasIpsNames,
            ],
            [
                'email' => 'guru.informatika@cbt.com',
                'name' => 'Reza Rahardian Pratama, S.Kom., M.T.',
                'nomor_induk' => '199212032018031015',
                'telepon' => '081234560015',
                'mapel_kode' => 'INF',
                'kelas_list' => $allKelasNames,
            ],
            [
                'email' => 'guru.matematika2@cbt.com',
                'name' => 'Ahmad Fauzi, S.Pd., M.Mat.',
                'nomor_induk' => '198707192012011016',
                'telepon' => '081234560016',
                'mapel_kode' => 'MTK',
                'kelas_list' => ['X MIPA 2', 'X MIPA 3', 'X IPS 1', 'X IPS 2', 'XI MIPA 2', 'XI MIPA 3', 'XI IPS 1', 'XI IPS 2'],
            ],
            [
                'email' => 'guru.fisika2@cbt.com',
                'name' => 'Dian Kusuma Wardani, S.Pd., M.Si.',
                'nomor_induk' => '198902282014022017',
                'telepon' => '081234560017',
                'mapel_kode' => 'FIS',
                'kelas_list' => ['X MIPA 2', 'X MIPA 3', 'XI MIPA 2', 'XI MIPA 3', 'XII MIPA 2', 'XII MIPA 3'],
            ],
            [
                'email' => 'guru.kimia2@cbt.com',
                'name' => 'Fajar Nugroho, S.Si., M.Pd.',
                'nomor_induk' => '198605112011011018',
                'telepon' => '081234560018',
                'mapel_kode' => 'KIM',
                'kelas_list' => ['X MIPA 2', 'X MIPA 3', 'XI MIPA 2', 'XI MIPA 3', 'XII MIPA 2', 'XII MIPA 3'],
            ],
        ];

        $guruByKode = [];
        foreach ($daftarGuruBaru as $g) {
            $guruUser = User::firstOrCreate(
                ['email' => $g['email']],
                [
                    'name' => $g['name'],
                    'password' => $defaultPassword,
                    'role' => 'guru',
                    'nomor_induk' => $g['nomor_induk'],
                    'telepon' => $g['telepon'],
                    'is_active' => true,
                ]
            );

            $guruByKode[$g['email']] = $guruUser;
            $mapelObj = $mapelMap[$g['mapel_kode']];

            foreach ($g['kelas_list'] as $kName) {
                if (isset($kelasMap[$kName])) {
                    GuruMapel::firstOrCreate([
                        'guru_id' => $guruUser->id,
                        'mata_pelajaran_id' => $mapelObj->id,
                        'kelas_id' => $kelasMap[$kName]->id,
                    ]);
                }
            }
        }

        // Perluas juga penugasan kelas untuk guru utama agar bisa mengakses kelas-kelas baru
        $guruMtk1 = User::where('email', 'guru.matematika@cbt.com')->first();
        $guruFis1 = User::where('email', 'guru.fisika@cbt.com')->first();
        $guruKim1 = User::where('email', 'guru.kimia@cbt.com')->first();
        $guruBin1 = User::where('email', 'guru.bahasa@cbt.com')->first();

        if ($guruMtk1) {
            foreach (['XII MIPA 2', 'XII MIPA 3', 'XII IPS 1', 'XII IPS 2', 'X MIPA 2', 'XI MIPA 2'] as $kName) {
                GuruMapel::firstOrCreate(['guru_id' => $guruMtk1->id, 'mata_pelajaran_id' => $mapelMap['MTK']->id, 'kelas_id' => $kelasMap[$kName]->id]);
            }
        }
        if ($guruFis1) {
            foreach (['X MIPA 2', 'XI MIPA 2', 'XII MIPA 2'] as $kName) {
                GuruMapel::firstOrCreate(['guru_id' => $guruFis1->id, 'mata_pelajaran_id' => $mapelMap['FIS']->id, 'kelas_id' => $kelasMap[$kName]->id]);
            }
        }
        if ($guruKim1) {
            foreach (['X MIPA 2', 'XI MIPA 2', 'XII MIPA 2'] as $kName) {
                GuruMapel::firstOrCreate(['guru_id' => $guruKim1->id, 'mata_pelajaran_id' => $mapelMap['KIM']->id, 'kelas_id' => $kelasMap[$kName]->id]);
            }
        }
        if ($guruBin1) {
            foreach ($allKelasNames as $kName) {
                GuruMapel::firstOrCreate(['guru_id' => $guruBin1->id, 'mata_pelajaran_id' => $mapelMap['BIN']->id, 'kelas_id' => $kelasMap[$kName]->id]);
            }
        }

        return $guruByKode;
    }

    /**
     * @param  array<string, Kelas>  $kelasMap
     */
    private function seedSiswa(array $kelasMap, string $defaultPassword, Carbon $now): void
    {
        // =====================================================================
        // 4. EKSPANSI SISWA (TOTAL 300 SISWA = 20 SISWA PER KELAS DI 15 KELAS)
        // =====================================================================
        $firstNames = [
            'Aditya', 'Aisyah', 'Aldi', 'Alif', 'Amanda', 'Amira', 'Ananda', 'Andika', 'Angga', 'Anisa',
            'Arif', 'Arjuna', 'Arya', 'Aulia', 'Ayu', 'Azhara', 'Bagas', 'Bagus', 'Bayu', 'Bella',
            'Bima', 'Bintang', 'Cahya', 'Cantika', 'Chandra', 'Citra', 'Daffa', 'Danang', 'Dani', 'Davin',
            'Dea', 'Desta', 'Devina', 'Dharma', 'Dian', 'Dimas', 'Dinda', 'Dito', 'Dwi', 'Dzaki',
            'Eka', 'Elvira', 'Erlangga', 'Fadhil', 'Fahmi', 'Faisal', 'Fajar', 'Farah', 'Farhan', 'Farrel',
            'Fathur', 'Fauzan', 'Febri', 'Fikri', 'Fiona', 'Firman', 'Galang', 'Galih', 'Ganesha', 'Gilang',
            'Gita', 'Hafiz', 'Haikal', 'Hana', 'Hanif', 'Hasna', 'Hendra', 'Hilmi', 'Ibrahim', 'Ihsan',
            'Ilham', 'Indah', 'Indra', 'Intan', 'Iqbal', 'Irfan', 'Ismail', 'Jasmine', 'Jihan', 'Jovan',
            'Karina', 'Kartika', 'Kayla', 'Keisya', 'Kelvin', 'Kevin', 'Khansa', 'Kirana', 'Laras', 'Lathifah',
            'Lintang', 'Luthfi', 'Maharani', 'Mahesa', 'Marsha', 'Maulana', 'Mega', 'Melati', 'Miftah', 'Mirza',
            'Muhammad', 'Mutia', 'Nabila', 'Nada', 'Nadhifa', 'Nadia', 'Nafisa', 'Naufal', 'Naura', 'Nayla',
            'Niken', 'Nisa', 'Noval', 'Nur', 'Olivia', 'Pandu', 'Pasha', 'Pratama', 'Putra', 'Putri',
            'Qonita', 'prestige', 'Raditya', 'Rafa', 'on', 'Rafi', 'Rahma', 'Raihan', 'Raka', 'Rama',
            'Rangga', 'Rania', 'Ratna', 'Rayhan', 'Rehan', 'vito', 'Rendi', 'Respati', 'Revan', 'Reza',
            'Rian', 'Ridho', 'Rifqi', 'Rina', 'Rizki', 'Rizky', 'Rossa', 'Sabrina', 'Safa', 'Salma',
            'Salsabila', 'Salwa', 'Satria', 'Sekar', 'Selvi', 'Shafa', 'Shania', 'Sheila', 'Shinta', 'Siti',
            'Sofi', 'Surya', 'Syifa', 'Talitha', 'Tania', 'Taufik', 'Tegar', 'Tiara', 'Tio', 'Tri',
            'Ulfa', 'Vania', 'Vino', 'Vira', 'Wahyu', 'Wulan', 'Yasmine', 'Yoga', 'Yudha', 'Yulia',
            'Yusuf', 'Zahra', 'Zaidan', 'Zaki', 'Zalfa', 'Zaskia', 'Zidan', 'Zikri', 'Zulfa', 'Zulfikar',
        ];
        // Perbaiki kapitalisasi nama depan
        $firstNames = array_map('ucfirst', $firstNames);

        $middleNames = [
            'Adi', 'Agung', 'Akbar', 'Al', 'Anugrah', 'Ardi', 'Aryo', 'Aulia', 'Bakti', 'Cakra',
            'Chandra', 'Darma', 'Dewi', 'Dwi', 'Eka', 'Fajar', 'Gading', 'Gemilang', 'Hadi', 'Haris',
            'Indra', 'Jaya', 'Kencana', 'Kusuma', 'Laksmana', 'Mahardika', 'Mandala', 'Mulia', 'Nanda', 'Nugraha',
            'Permana', 'Pradana', 'Prakoso', 'Prameswari', 'Pratama', 'Purnama', 'Puspa', 'Putra', 'Putri', 'Rahadian',
            'Ramadhan', 'Ratnasari', 'Saputra', 'Saputri', 'Sari', 'Satria', 'Setia', 'Surya', 'Utama', 'Utami',
            'Wardhana', 'Wibowo', 'Wicaksono', 'Widodo', 'Wijaya', 'Wirawan', 'Yudhistira', 'Zulkarnain',
        ];

        $lastNames = [
            'Adriansyah', 'Alfarizi', 'Anggraini', 'Ardiansyah', 'Asshiddiqi', 'Azzahra', 'Budiman', 'Cahyono',
            'Damayanti', 'Firmansyah', 'Gunawan', 'Hakim', 'Halim', 'Handayani', 'Hardiansyah', 'Hartono',
            'Hasanah', 'Hermawan', 'Hidayat', 'Hidayatullah', 'Irawan', 'Iskandar', 'Kurniawan', 'Kurniawati',
            'Kusuma', 'Laksmi', 'Lestari', 'Mahendra', 'Mahmudah', 'Maulida', 'Mulyani', 'Mustofa',
            'Nasution', 'Nugroho', 'Nuraini', 'Nurhaliza', 'Octaviani', 'Pamungkas', 'Pangestu', 'Permatasari',
            'Prabowo', 'Praditya', 'Prakarsa', 'Prameswari', 'Prasetya', 'Prasetyo', 'Pratiwi', 'Prayoga',
            'Purnomo', 'Purwanto', 'Puspitasari', 'Putranto', 'Rahmawati', 'Ramadhani', 'Riyadi', 'Santoso',
            'Saraswati', 'Setiawan', 'Setyawati', 'Siregar', 'Subagja', 'Sudrajat', 'Sugiarto', 'Sulistyo',
            'Supriyanto', 'Suryani', 'Susanto', 'Syahputra', 'Tampubolon', 'Wahyudi', 'Wahyuni', 'Wardani',
            'Wibisono', 'Wicaksana', 'Widyastuti', 'Wijayanti', 'Winata', 'Wulandari', 'Yulianto', 'Yuniarti',
        ];

        $targetPerKelas = 20;
        $studentSeq = 13; // Melanjutkan siswa1..siswa12 dari DatabaseSeeder

        $bulkStudentsToInsert = [];

        foreach ($kelasMap as $kelasNama => $kelasObj) {
            $existingCount = User::where('role', 'siswa')->where('kelas_id', $kelasObj->id)->count();
            $needed = max(0, $targetPerKelas - $existingCount);

            for ($i = 0; $i < $needed; $i++) {
                $email = "siswa{$studentSeq}@cbt.com";

                if (! User::where('email', $email)->exists()) {
                    $fn = $firstNames[($studentSeq * 7 + $i * 3) % count($firstNames)];
                    $mn = $middleNames[($studentSeq * 5 + $i * 11) % count($middleNames)];
                    $ln = $lastNames[($studentSeq * 13 + $i * 7) % count($lastNames)];
                    $fullName = ($studentSeq % 3 === 0) ? "{$fn} {$ln}" : "{$fn} {$mn} {$ln}";

                    $nisn = sprintf('001234%04d', 5670 + $studentSeq);
                    $noPeserta = sprintf('CBT26-%04d', $studentSeq);

                    $bulkStudentsToInsert[] = [
                        'name' => $fullName,
                        'email' => $email,
                        'password' => $defaultPassword,
                        'role' => 'siswa',
                        'nomor_induk' => $nisn,
                        'nomor_peserta' => $noPeserta,
                        'kelas_id' => $kelasObj->id,
                        'telepon' => sprintf('0857%08d', 10000000 + $studentSeq * 137),
                        'is_active' => true,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                $studentSeq++;
            }
        }

        foreach (array_chunk($bulkStudentsToInsert, 100) as $chunk) {
            User::insert($chunk);
        }
    }

    /**
     * @param  array<string, Kelas>  $kelasMap
     * @param  array<string, MataPelajaran>  $mapelMap
     * @param  array<string, User>  $guruByKode
     * @return array<string, array<int, Soal>>
     */
    private function seedBankSoal(array $kelasMap, array $mapelMap, array $guruByKode): array
    {
        // =====================================================================
        // 5. BANK SOAL BARU (BIO, EKO, ING, SEJ, GEO, SOS, INF)
        // =====================================================================
        $bankSoalConfig = [
            'BIO' => [
                'guru_email' => 'guru.biologi@cbt.com',
                'kategori' => 'Bank Soal Biologi Sel, Enzim & Genetika Populasi',
                'soal' => [
                    [
                        'tipe' => 'pilihan_ganda',
                        'poin' => 20,
                        'pertanyaan' => 'Organel sel eukariotik yang memiliki membran ganda (krista dan matriks) serta berperan sebagai pusat respirasi aerobik untuk menghasilkan molekul $\text{ATP}$ adalah...',
                        'pembahasan' => 'Mitokondria memiliki membran dalam berlekuk-lekuk (krista) tempat berlangsungnya rantai transpor elektron dan fosforilasi oksidatif penghasil ATP.',
                        'opsi' => [
                            ['label' => 'A', 'teks' => 'Retikulum Endoplasma Kasar', 'is_benar' => false],
                            ['label' => 'B', 'teks' => 'Mitokondria', 'is_benar' => true],
                            ['label' => 'C', 'teks' => 'Aparatus Golgi', 'is_benar' => false],
                            ['label' => 'D', 'teks' => 'Lisosom', 'is_benar' => false],
                        ],
                    ],
                    [
                        'tipe' => 'pilihan_ganda_kompleks',
                        'poin' => 20,
                        'pertanyaan' => 'Berdasarkan hukum kesetimbangan Hardy-Weinberg ($p^2 + 2pq + q^2 = 1$ dan $p + q = 1$), manakah syarat-syarat agar frekuensi alel dalam suatu populasi tetap konstan dari generasi ke generasi? (Pilih semua yang benar)',
                        'pembahasan' => 'Syarat kesetimbangan Hardy-Weinberg: ukuran populasi sangat besar, perkawinan acak, tidak ada mutasi, tidak ada seleksi alam, dan tidak ada migrasi (aliran gen).',
                        'opsi' => [
                            ['label' => 'A', 'teks' => 'Terjadi perkawinan secara acak (random mating) antar individu', 'is_benar' => true],
                            ['label' => 'B', 'teks' => 'Tidak terjadi mutasi gen maupun seleksi alam', 'is_benar' => true],
                            ['label' => 'C', 'teks' => 'Ukuran populasi sangat besar dan tertutup dari migrasi', 'is_benar' => true],
                            ['label' => 'D', 'teks' => 'Terjadi hanyutan genetik (genetic drift) secara ekstrem', 'is_benar' => false],
                        ],
                    ],
                    [
                        'tipe' => 'benar_salah',
                        'poin' => 15,
                        'pertanyaan' => 'Pada reaksi terang fotosintesis di membran tilakoid kloroplas, fotolisis molekul air ($\ce{2H2O -> 4H+ + 4e- + O2}$) melepaskan gas oksigen ($\ce{O2}$) sebagai hasil sampingan.',
                        'pembahasan' => 'Fotolisis air (reaksi Hill) memecah H2O menggunakan energi cahaya menjadi proton, elektron, dan gas O2.',
                        'opsi' => [
                            ['label' => 'Benar', 'teks' => 'Benar', 'is_benar' => true],
                            ['label' => 'Salah', 'teks' => 'Salah', 'is_benar' => false],
                        ],
                    ],
                    [
                        'tipe' => 'isian_singkat',
                        'poin' => 15,
                        'pertanyaan' => 'Dalam suatu populasi berjumlah $10.000$ orang, diketahui frekuensi gen resesif albino ($a$) adalah $q = 0,2$. Berapakah frekuensi alel dominan normal ($p$) dalam bentuk desimal satu angka di belakang koma? (Gunakan titik atau koma, contoh: 0.8)',
                        'kunci_jawaban_singkat' => '0.8 | 0,8',
                        'pembahasan' => 'Karena $p + q = 1$, maka $p = 1 - 0,2 = 0,8$.',
                    ],
                    [
                        'tipe' => 'essay',
                        'poin' => 30,
                        'pertanyaan' => 'Jelaskan perbedaan mendasar antara pembelahan sel secara Mitosis dan Meiosis ditinjau dari: (a) tempat terjadinya, (b) jumlah sel anakan yang dihasilkan, dan (c) sifat ploidi kromosom sel anakan!',
                        'pembahasan' => 'Mitosis terjadi di sel somatik menghasilkan 2 sel anakan diploid (2n) identik; Meiosis terjadi di sel gametogenesis menghasilkan 4 sel anakan haploid (n) dengan variasi genetik.',
                    ],
                ],
            ],
            'EKO' => [
                'guru_email' => 'guru.ekonomi@cbt.com',
                'kategori' => 'Bank Soal Ekonomi Mikro, Makro & Akuntansi',
                'soal' => [
                    [
                        'tipe' => 'pilihan_ganda',
                        'poin' => 20,
                        'pertanyaan' => 'Diketahui fungsi permintaan suatu komoditas adalah $Q_d = 100 - 2P$ dan fungsi penawarannya $Q_s = -20 + 4P$. Berapakah harga keseimbangan pasar ($P_e$) dan jumlah keseimbangan ($Q_e$)?',
                        'pembahasan' => 'Syarat keseimbangan $Q_d = Q_s \implies 100 - 2P = -20 + 4P \implies 6P = 120 \implies P_e = 20$. Substitusi: $Q_e = 100 - 2(20) = 60$.',
                        'opsi' => [
                            ['label' => 'A', 'teks' => '$P_e = 20$ dan $Q_e = 60$', 'is_benar' => true],
                            ['label' => 'B', 'teks' => '$P_e = 30$ dan $Q_e = 40$', 'is_benar' => false],
                            ['label' => 'C', 'teks' => '$P_e = 25$ dan $Q_e = 50$', 'is_benar' => false],
                            ['label' => 'D', 'teks' => '$P_e = 15$ dan $Q_e = 70$', 'is_benar' => false],
                        ],
                    ],
                    [
                        'tipe' => 'pilihan_ganda_kompleks',
                        'poin' => 20,
                        'pertanyaan' => 'Manakah instrumen kebijakan moneter kontraktif (tight money policy) yang dapat ditempuh Bank Sentral untuk mengendalikan laju inflasi yang tinggi? (Pilih semua yang benar)',
                        'pembahasan' => 'Untuk menekan inflasi (mengurangi jumlah uang beredar), Bank Sentral menaikkan suku bunga acuan, menjual surat berharga (SBI/SBN), dan menaikkan Giro Wajib Minimum (GWM).',
                        'opsi' => [
                            ['label' => 'A', 'teks' => 'Menaikkan tingkat suku bunga acuan (BI-Rate)', 'is_benar' => true],
                            ['label' => 'B', 'teks' => 'Menjual Surat Berharga Negara di pasar terbuka', 'is_benar' => true],
                            ['label' => 'C', 'teks' => 'Menaikkan rasio cadangan wajib minimum (Giro Wajib Minimum)', 'is_benar' => true],
                            ['label' => 'D', 'teks' => 'Menurunkan suku bunga pinjaman secara drastis', 'is_benar' => false],
                        ],
                    ],
                    [
                        'tipe' => 'benar_salah',
                        'poin' => 15,
                        'pertanyaan' => 'Dalam persamaan dasar akuntansi ($\text{Aset} = \text{Liabilitas} + \text{Ekuitas}$), pembelian peralatan kantor secara kredit akan meningkatkan akun Aset (Peralatan) dan meningkatkan akun Liabilitas (Utang Usaha) dengan nominal yang sama.',
                        'pembahasan' => 'Pembelian aset secara kredit menambah harta (Aset) dan menambah kewajiban (Liabilitas), sehingga persamaan tetap seimbang.',
                        'opsi' => [
                            ['label' => 'Benar', 'teks' => 'Benar', 'is_benar' => true],
                            ['label' => 'Salah', 'teks' => 'Salah', 'is_benar' => false],
                        ],
                    ],
                    [
                        'tipe' => 'isian_singkat',
                        'poin' => 15,
                        'pertanyaan' => 'Apabila harga barang naik sebesar $10\%$ dan mengakibatkan jumlah permintaan turun sebesar $20\%$, berapakah nilai koefisien elastisitas harga permintaan ($|E_d|$)? (Tuliskan angkanya saja)',
                        'kunci_jawaban_singkat' => '2',
                        'pembahasan' => '$|E_d| = \frac{\%\Delta Q_d}{\%\Delta P} = \frac{20\%}{10\%} = 2$ (Elastis).',
                    ],
                    [
                        'tipe' => 'essay',
                        'poin' => 30,
                        'pertanyaan' => 'Uraikan perbedaan antara Produk Domestik Bruto (PDB / GDP) dan Produk Nasional Bruto (PNB / GNP) beserta rumusnya, serta jelaskan kondisi ketika nilai PDB suatu negara lebih besar daripada nilai PNB-nya!',
                        'pembahasan' => 'PDB menghitung output di dalam batas wilayah negara, sedangkan PNB menghitung output oleh warga negara. Jika PDB > PNB, maka pendapatan faktor produksi asing di dalam negeri lebih besar daripada pendapatan warga negara di luar negeri (Net Factor Income from Abroad negatif).',
                    ],
                ],
            ],
            'ING' => [
                'guru_email' => 'guru.inggris@cbt.com',
                'kategori' => 'Bank Soal Academic English & Reading Comprehension',
                'soal' => [
                    [
                        'tipe' => 'pilihan_ganda',
                        'poin' => 20,
                        'pertanyaan' => 'Choose the correct conditional sentence to complete the following statement: "If the research team _____ the experiment earlier, they would have published the findings before the conference."',
                        'pembahasan' => 'Third Conditional (unreal past condition): If + Subject + Past Perfect (had + V3), Subject + would have + V3.',
                        'opsi' => [
                            ['label' => 'A', 'teks' => 'conducts', 'is_benar' => false],
                            ['label' => 'B', 'teks' => 'conducted', 'is_benar' => false],
                            ['label' => 'C', 'teks' => 'had conducted', 'is_benar' => true],
                            ['label' => 'D', 'teks' => 'has conducted', 'is_benar' => false],
                        ],
                    ],
                    [
                        'tipe' => 'pilihan_ganda_kompleks',
                        'poin' => 20,
                        'pertanyaan' => 'Which of the following sentences are grammatically CORRECT in formal academic English? (Select all correct options)',
                        'pembahasan' => 'Options A, B, and C follow correct subject-verb agreement and passive/relative clause structures.',
                        'opsi' => [
                            ['label' => 'A', 'teks' => 'Neither the principal nor the teachers were informed about the schedule change.', 'is_benar' => true],
                            ['label' => 'B', 'teks' => 'The data collected during the clinical trial suggest a significant correlation.', 'is_benar' => true],
                            ['label' => 'C', 'teks' => 'Had I known about the traffic jam, I would have taken the commuter train.', 'is_benar' => true],
                            ['label' => 'D', 'teks' => 'Everyone in the classrooms have submitted their assignment yesterday.', 'is_benar' => false],
                        ],
                    ],
                    [
                        'tipe' => 'benar_salah',
                        'poin' => 15,
                        'pertanyaan' => 'In an Analytical Exposition text, the generic structure consists of Thesis, Arguments, and Reiteration (Conclusion) aimed at persuading the reader that an issue is important.',
                        'pembahasan' => 'Analytical exposition presents a thesis, supporting arguments, and reiteration without giving a recommendation (which belongs to Hortatory Exposition).',
                        'opsi' => [
                            ['label' => 'Benar', 'teks' => 'Benar (True)', 'is_benar' => true],
                            ['label' => 'Salah', 'teks' => 'Salah (False)', 'is_benar' => false],
                        ],
                    ],
                    [
                        'tipe' => 'isian_singkat',
                        'poin' => 15,
                        'pertanyaan' => 'What is the passive voice auxiliary + past participle form of the verb "write" in Simple Past Tense for a singular subject (e.g., "The novel _____ by Andrea Hirata")?',
                        'kunci_jawaban_singkat' => 'was written',
                        'pembahasan' => 'Simple past passive for singular subject: was + past participle (was written).',
                    ],
                    [
                        'tipe' => 'essay',
                        'poin' => 30,
                        'pertanyaan' => 'Write a short analytical paragraph (4–6 sentences) in English discussing the benefits and challenges of Artificial Intelligence (AI) in modern high school education!',
                        'pembahasan' => 'Rubric evaluates thesis clarity, grammatical accuracy, academic vocabulary, and balanced discussion of advantages vs challenges.',
                    ],
                ],
            ],
            'SEJ' => [
                'guru_email' => 'guru.sejarah@cbt.com',
                'kategori' => 'Bank Soal Sejarah Pergerakan Nasional & Kemerdekaan RI',
                'soal' => [
                    [
                        'tipe' => 'pilihan_ganda',
                        'poin' => 20,
                        'pertanyaan' => 'Organisasi pergerakan nasional modern pertama di Indonesia yang didirikan oleh Dr. Sutomo dan para mahasiswa STOVIA pada tanggal 20 Mei 1908 serta diperingati sebagai Hari Kebangkitan Nasional adalah...',
                        'pembahasan' => 'Budi Utomo didirikan pada 20 Mei 1908 atas gagasan dr. Wahidin Sudirohusodo dan dipimpin oleh Dr. Sutomo di STOVIA Jakarta.',
                        'opsi' => [
                            ['label' => 'A', 'teks' => 'Sarekat Islam', 'is_benar' => false],
                            ['label' => 'B', 'teks' => 'Budi Utomo', 'is_benar' => true],
                            ['label' => 'C', 'teks' => 'Indische Partij', 'is_benar' => false],
                            ['label' => 'D', 'teks' => 'Perhimpunan Indonesia', 'is_benar' => false],
                        ],
                    ],
                    [
                        'tipe' => 'pilihan_ganda_kompleks',
                        'poin' => 20,
                        'pertanyaan' => 'Manakah pernyataan yang tepat mengenai hasil Sidang PPKI pertama pada tanggal 18 Agustus 1945? (Pilih semua jawaban yang benar)',
                        'pembahasan' => 'Sidang PPKI 18 Agustus 1945 mengesahkan UUD 1945, memilih Ir. Soekarno dan Drs. Moh. Hatta sebagai Presiden dan Wakil Presiden, serta membentuk Komite Nasional Indonesia Pusat (KNIP).',
                        'opsi' => [
                            ['label' => 'A', 'teks' => 'Mengesahkan Undang-Undang Dasar Negara Republik Indonesia Tahun 1945', 'is_benar' => true],
                            ['label' => 'B', 'teks' => 'Memilih Ir. Soekarno sebagai Presiden dan Drs. Moh. Hatta sebagai Wakil Presiden', 'is_benar' => true],
                            ['label' => 'C', 'teks' => 'Membentuk Komite Nasional Indonesia Pusat (KNIP) untuk membantu tugas Presiden', 'is_benar' => true],
                            ['label' => 'D', 'teks' => 'Membubarkan kabinet parlementer dan mengeluarkan Dekrit Presiden 5 Juli', 'is_benar' => false],
                        ],
                    ],
                    [
                        'tipe' => 'benar_salah',
                        'poin' => 15,
                        'pertanyaan' => 'Peristiwa Rengasdengklok pada 16 Agustus 1945 dilatarbelakangi oleh perbedaan pendapat antara golongan muda dan golongan tua mengenai waktu dan mekanisme pelaksanaan Proklamasi Kemerdekaan Indonesia agar tidak terpengaruh kekuasaan Jepang.',
                        'pembahasan' => 'Golongan muda mengamankan Soekarno-Hatta ke Rengasdengklok agar proklamasi segera dilaksanakan di luar pengaruh PPKI bentukan Jepang.',
                        'opsi' => [
                            ['label' => 'Benar', 'teks' => 'Benar', 'is_benar' => true],
                            ['label' => 'Salah', 'teks' => 'Salah', 'is_benar' => false],
                        ],
                    ],
                    [
                        'tipe' => 'isian_singkat',
                        'poin' => 15,
                        'pertanyaan' => 'Siapakah tokoh pengetik naskah Proklamasi Kemerdekaan Republik Indonesia yang diketik di rumah Laksamana Tadashi Maeda pada dini hari 17 Agustus 1945?',
                        'kunci_jawaban_singkat' => 'Sayuti Melik | Mohamad Ibnu Sayuti',
                        'pembahasan' => 'Naskah proklamasi yang ditulis tangan oleh Ir. Soekarno diketik bersih oleh Sayuti Melik.',
                    ],
                    [
                        'tipe' => 'essay',
                        'poin' => 30,
                        'pertanyaan' => 'Analisislah peran penting perjuangan diplomasi Indonesia (Perjanjian Linggarjati, Perjanjian Renville, dan Konferensi Meja Bundar) dalam mempertahankan kemerdekaan Indonesia di forum internasional!',
                        'pembahasan' => 'Perjuangan diplomasi melengkapi perjuangan bersenjata untuk memperoleh pengakuan de facto dan de jure kedaulatan RI dari dunia internasional dan PBB.',
                    ],
                ],
            ],
            'GEO' => [
                'guru_email' => 'guru.geografi@cbt.com',
                'kategori' => 'Bank Soal Kartografi, SIG & Dinamika Litosfer',
                'soal' => [
                    [
                        'tipe' => 'pilihan_ganda',
                        'poin' => 20,
                        'pertanyaan' => 'Pada sebuah peta topografi berskala $1 : 50.000$, jarak lurus antara Kota A dan Kota B di peta adalah $8\text{ cm}$. Berapakah jarak sebenarnya di lapangan antara kedua kota tersebut?',
                        'pembahasan' => '$\text{Jarak Sebenarnya} = 8\text{ cm} \times 50.000 = 400.000\text{ cm} = 4\text{ km}$.',
                        'opsi' => [
                            ['label' => 'A', 'teks' => '$2\text{ km}$', 'is_benar' => false],
                            ['label' => 'B', 'teks' => '$4\text{ km}$', 'is_benar' => true],
                            ['label' => 'C', 'teks' => '$8\text{ km}$', 'is_benar' => false],
                            ['label' => 'D', 'teks' => '$40\text{ km}$', 'is_benar' => false],
                        ],
                    ],
                    [
                        'tipe' => 'pilihan_ganda_kompleks',
                        'poin' => 20,
                        'pertanyaan' => 'Manakah komponen utama yang wajib terdapat dalam Sistem Informasi Geografis (SIG / GIS) untuk mengolah data spasial dan atribut? (Pilih semua yang benar)',
                        'pembahasan' => 'Komponen SIG meliputi perangkat keras (hardware), perangkat lunak (software), data geospasial (spasial & atribut), serta sumber daya manusia (brainware).',
                        'opsi' => [
                            ['label' => 'A', 'teks' => 'Data Spasial (Vektor & Raster) dan Data Atribut', 'is_benar' => true],
                            ['label' => 'B', 'teks' => 'Perangkat Keras (Hardware) dan Perangkat Lunak (Software GIS)', 'is_benar' => true],
                            ['label' => 'C', 'teks' => 'Sumber Daya Manusia / Analis Geospasial (Brainware)', 'is_benar' => true],
                            ['label' => 'D', 'teks' => 'Mesin Turbin Uap Konvensional', 'is_benar' => false],
                        ],
                    ],
                    [
                        'tipe' => 'benar_salah',
                        'poin' => 15,
                        'pertanyaan' => 'Menurut rumus Contour Interval ($\text{CI} = \frac{1}{2000} \times \text{Penyebut Skala}$), peta topografi dengan skala $1 : 100.000$ memiliki selisih garis kontur (Contour Interval) sebesar $50\text{ meter}$.',
                        'pembahasan' => '$\text{CI} = \frac{1}{2000} \times 100.000 = 50\text{ meter}$. Pernyataan benar.',
                        'opsi' => [
                            ['label' => 'Benar', 'teks' => 'Benar', 'is_benar' => true],
                            ['label' => 'Salah', 'teks' => 'Salah', 'is_benar' => false],
                        ],
                    ],
                    [
                        'tipe' => 'isian_singkat',
                        'poin' => 15,
                        'pertanyaan' => 'Stasiun pencatat gempa merekam gelombang primer ($P$) pada pukul $08.15.20\text{ WIB}$ dan gelombang sekunder ($S$) pada pukul $08.18.20\text{ WIB}$. Berdasarkan rumus Laska ($\Delta = [(S - P) - 1\text{ menit}] \times 1000\text{ km}$), berapakah jarak episentrum gempa (dalam $\text{km}$, tulis angkanya saja)?',
                        'kunci_jawaban_singkat' => '2000',
                        'pembahasan' => 'Selisih $S - P = 3\text{ menit}$. Maka $\Delta = (3 - 1) \times 1000 = 2000\text{ km}$.',
                    ],
                    [
                        'tipe' => 'essay',
                        'poin' => 30,
                        'pertanyaan' => 'Jelaskan dampak geografis dan geologis pertemuan tiga lempeng tektonik besar dunia (Indo-Australia, Eurasia, dan Pasifik) terhadap potensi sumber daya alam serta potensi bencana geologi di kepulauan Indonesia!',
                        'pembahasan' => 'Menimbulkan jalur cincin api (Ring of Fire) yang menyuburkan tanah vulkanik dan kaya mineral tambang, namun meningkatkan risiko gempa tektonik, vulkanik, dan tsunami.',
                    ],
                ],
            ],
            'SOS' => [
                'guru_email' => 'guru.sosiologi@cbt.com',
                'kategori' => 'Bank Soal Struktur Sosial, Konflik & Mobilitas Sosial',
                'soal' => [
                    [
                        'tipe' => 'pilihan_ganda',
                        'poin' => 20,
                        'pertanyaan' => 'Seorang anak petani desa berhasil menyelesaikan pendidikan doktor dengan beasiswa penuh lalu diangkat menjadi rektor perguruan tinggi negeri. Bentuk mobilitas sosial yang dialami tokoh tersebut adalah...',
                        'pembahasan' => 'Perpindahan status sosial dari lapisan bawah ke lapisan atas antar generasi disebut mobilitas sosial vertikal naik (social climbing).',
                        'opsi' => [
                            ['label' => 'A', 'teks' => 'Mobilitas sosial horizontal', 'is_benar' => false],
                            ['label' => 'B', 'teks' => 'Mobilitas sosial vertikal naik (Social Climbing)', 'is_benar' => true],
                            ['label' => 'C', 'teks' => 'Mobilitas sosial vertikal turun (Social Sinking)', 'is_benar' => false],
                            ['label' => 'D', 'teks' => 'Diferensiasi sosial statis', 'is_benar' => false],
                        ],
                    ],
                    [
                        'tipe' => 'pilihan_ganda_kompleks',
                        'poin' => 20,
                        'pertanyaan' => 'Manakah di bawah ini yang termasuk saluran-saluran mobilitas sosial vertikal (social circulation) menurut Pitirim A. Sorokin? (Pilih semua yang benar)',
                        'pembahasan' => 'Menurut Pitirim A. Sorokin, saluran mobilitas vertikal mencakup lembaga pendidikan, organisasi politik, organisasi ekonomi, dan organisasi profesi.',
                        'opsi' => [
                            ['label' => 'A', 'teks' => 'Lembaga Pendidikan Formal dan Perguruan Tinggi', 'is_benar' => true],
                            ['label' => 'B', 'teks' => 'Organisasi Ekonomi, Bisnis, dan Korporasi', 'is_benar' => true],
                            ['label' => 'C', 'teks' => 'Organisasi Politik dan Lembaga Pemerintahan', 'is_benar' => true],
                            ['label' => 'D', 'teks' => 'Isolasi Sosial Masyarakat Tertutup', 'is_benar' => false],
                        ],
                    ],
                    [
                        'tipe' => 'benar_salah',
                        'poin' => 15,
                        'pertanyaan' => 'Penyelesaian sengketa sosial melalui pihak ketiga yang netral di mana pihak ketiga tersebut memiliki wewenang mengambil keputusan yang mengikat kedua belah pihak disebut Arbitrase.',
                        'pembahasan' => 'Mediasi pihak ketiga hanya penasihat; Arbitrase pihak ketiga berwenang memberi putusan mengikat.',
                        'opsi' => [
                            ['label' => 'Benar', 'teks' => 'Benar', 'is_benar' => true],
                            ['label' => 'Salah', 'teks' => 'Salah', 'is_benar' => false],
                        ],
                    ],
                    [
                        'tipe' => 'isian_singkat',
                        'poin' => 15,
                        'pertanyaan' => 'Proses percampuran dua kebudayaan atau lebih yang saling bertemu dan saling memengaruhi sehingga menghasilkan bentuk kebudayaan baru tanpa menghilangkan unsur-unsur budaya asli disebut...',
                        'kunci_jawaban_singkat' => 'Akulturasi | akulturasi',
                        'pembahasan' => 'Akulturasi memadukan dua budaya tanpa menghilangkan kepribadian budaya asli ($A + B = AB$).',
                    ],
                    [
                        'tipe' => 'essay',
                        'poin' => 30,
                        'pertanyaan' => 'Jelaskan perbedaan mendasar antara Diferensiasi Sosial (pengelompokan horizontal) dan Stratifikasi Sosial (pelapisan vertikal) dalam masyarakat majemuk beserta masing-masing 2 contoh nyata di Indonesia!',
                        'pembahasan' => 'Diferensiasi bersifat sejajar (suku, agama, ras, gender); Stratifikasi bersifat bertingkat berdasarkan kekayaan, kekuasaan, kehormatan, atau pendidikan.',
                    ],
                ],
            ],
            'INF' => [
                'guru_email' => 'guru.informatika@cbt.com',
                'kategori' => 'Bank Soal Algoritma, Struktur Data & Kompleksitas Komputasi',
                'soal' => [
                    [
                        'tipe' => 'pilihan_ganda',
                        'poin' => 20,
                        'pertanyaan' => 'Berapakah kompleksitas waktu kasus terburuk (worst-case time complexity) dari algoritma pencarian bagi-dua (Binary Search) pada larik terurut berukuran $n$ elemen?',
                        'pembahasan' => 'Binary Search membagi ruang pencarian menjadi separuh pada setiap langkah, sehingga kompleksitas waktunya adalah $\mathcal{O}(\log_2 n)$.',
                        'opsi' => [
                            ['label' => 'A', 'teks' => '$\mathcal{O}(n)$', 'is_benar' => false],
                            ['label' => 'B', 'teks' => '$\mathcal{O}(\log n)$', 'is_benar' => true],
                            ['label' => 'C', 'teks' => '$\mathcal{O}(n^2)$', 'is_benar' => false],
                            ['label' => 'D', 'teks' => '$\mathcal{O}(2^n)$', 'is_benar' => false],
                        ],
                    ],
                    [
                        'tipe' => 'pilihan_ganda_kompleks',
                        'poin' => 20,
                        'pertanyaan' => 'Manakah pernyataan yang BENAR mengenai struktur data Tumpukan (Stack) dan Antrean (Queue)? (Pilih semua jawaban yang benar)',
                        'pembahasan' => 'Stack menganut LIFO (Last In First Out) dengan operasi push/pop, sedangkan Queue menganut FIFO (First In First Out) dengan operasi enqueue/dequeue.',
                        'opsi' => [
                            ['label' => 'A', 'teks' => 'Stack bekerja dengan prinsip LIFO (Last-In First-Out)', 'is_benar' => true],
                            ['label' => 'B', 'teks' => 'Queue bekerja dengan prinsip FIFO (First-In First-Out)', 'is_benar' => true],
                            ['label' => 'C', 'teks' => 'Fitur Undo/Redo pada editor teks dan Call Stack rekursi memanfaatkan struktur Stack', 'is_benar' => true],
                            ['label' => 'D', 'teks' => 'Queue selalu mengeluarkan elemen yang paling terakhir dimasukkan terlebih dahulu', 'is_benar' => false],
                        ],
                    ],
                    [
                        'tipe' => 'benar_salah',
                        'poin' => 15,
                        'pertanyaan' => 'Bilangan biner $11010_2$ jika dikonversi ke dalam sistem bilangan desimal (basis 10) memiliki nilai sebesar $26_{10}$.',
                        'pembahasan' => '$1 \cdot 2^4 + 1 \cdot 2^3 + 0 \cdot 2^2 + 1 \cdot 2^1 + 0 \cdot 2^0 = 16 + 8 + 0 + 2 + 0 = 26$.',
                        'opsi' => [
                            ['label' => 'Benar', 'teks' => 'Benar', 'is_benar' => true],
                            ['label' => 'Salah', 'teks' => 'Salah', 'is_benar' => false],
                        ],
                    ],
                    [
                        'tipe' => 'isian_singkat',
                        'poin' => 15,
                        'pertanyaan' => 'Sebuah perulangan bersarang menjalankan operasi dasar sebanyak $\sum_{i=1}^{10} i = 1 + 2 + 3 + \dots + 10$ kali. Berapakah total eksekusi operasi dasar tersebut?',
                        'kunci_jawaban_singkat' => '55',
                        'pembahasan' => '$\frac{n(n+1)}{2} = \frac{10 \times 11}{2} = 55$.',
                    ],
                    [
                        'tipe' => 'essay',
                        'poin' => 30,
                        'pertanyaan' => 'Tuliskan algoritma atau pseudocode fungsi rekursif untuk menghitung nilai Faktorial $n! = n \times (n-1)!$ beserta kondisi basisnya ($0! = 1$), lalu jelaskan mengapa kondisi basis (base case) wajib ada dalam fungsi rekursif!',
                        'pembahasan' => 'Base case (if n <= 1 return 1) menghentikan pemanggilan rekursif agar tidak terjadi infinite recursion / stack overflow.',
                    ],
                ],
            ],
        ];

        $soalByMapel = [];
        foreach ($bankSoalConfig as $kodeMapel => $cfg) {
            $guruObj = $guruByKode[$cfg['guru_email']];
            $mapelObj = $mapelMap[$kodeMapel];

            $kategoriObj = KategoriSoal::firstOrCreate(
                ['mata_pelajaran_id' => $mapelObj->id, 'nama' => $cfg['kategori']],
                ['guru_id' => $guruObj->id, 'deskripsi' => $cfg['kategori']]
            );

            $soalByMapel[$kodeMapel] = [];

            foreach ($cfg['soal'] as $sData) {
                $soalObj = Soal::firstOrCreate(
                    [
                        'guru_id' => $guruObj->id,
                        'mata_pelajaran_id' => $mapelObj->id,
                        'kategori_soal_id' => $kategoriObj->id,
                        'tipe' => $sData['tipe'],
                        'pertanyaan' => $sData['pertanyaan'],
                    ],
                    [
                        'poin' => $sData['poin'],
                        'kunci_jawaban_singkat' => $sData['kunci_jawaban_singkat'] ?? null,
                        'pembahasan' => $sData['pembahasan'],
                    ]
                );

                if (! empty($sData['opsi']) && $soalObj->opsi()->count() === 0) {
                    foreach ($sData['opsi'] as $idx => $op) {
                        SoalOpsi::create([
                            'soal_id' => $soalObj->id,
                            'label' => $op['label'],
                            'teks' => $op['teks'],
                            'is_benar' => $op['is_benar'],
                            'urutan' => $idx + 1,
                        ]);
                    }
                }

                $soalByMapel[$kodeMapel][] = $soalObj;
            }
        }

        // Ambil juga soal existing untuk MTK, FIS, KIM, BIN
        foreach (['MTK', 'FIS', 'KIM', 'BIN', 'FRA', 'JAW', 'DEU', 'JPN'] as $kodeExisting) {
            if (isset($mapelMap[$kodeExisting])) {
                $soalByMapel[$kodeExisting] = Soal::where('mata_pelajaran_id', $mapelMap[$kodeExisting]->id)
                    ->orderBy('id')
                    ->take(5)
                    ->get()
                    ->all();
            }
        }

        // Perluas penugasan kelas pada 8 ujian awal agar mencakup kelas-kelas paralel baru
        $ujianAwal = Ujian::orderBy('id')->take(8)->get();
        foreach ($ujianAwal as $uj) {
            foreach (['X MIPA 2', 'X MIPA 3', 'XI MIPA 2', 'XI MIPA 3', 'XII MIPA 1', 'XII MIPA 2'] as $kName) {
                if (isset($kelasMap[$kName])) {
                    UjianKelas::firstOrCreate([
                        'ujian_id' => $uj->id,
                        'kelas_id' => $kelasMap[$kName]->id,
                    ]);
                }
            }
        }

        return $soalByMapel;
    }

    /**
     * @param  array<string, Kelas>  $kelasMap
     * @param  array<string, MataPelajaran>  $mapelMap
     * @param  array<string, array<int, Soal>>  $soalByMapel
     * @return array<string, Ujian>
     */
    private function seedJadwalUjian(array $kelasMap, array $mapelMap, array $soalByMapel, Carbon $now): array
    {
        $kelasMipaNames = ['X MIPA 1', 'X MIPA 2', 'X MIPA 3', 'XI MIPA 1', 'XI MIPA 2', 'XI MIPA 3', 'XII MIPA 1', 'XII MIPA 2', 'XII MIPA 3'];
        $kelasIpsNames = ['X IPS 1', 'X IPS 2', 'XI IPS 1', 'XI IPS 2', 'XII IPS 1', 'XII IPS 2'];
        $allKelasNames = array_keys($kelasMap);

        // =====================================================================
        // 6. EKSPANSI JADWAL UJIAN (12 UJIAN BARU -> TOTAL 20 UJIAN)
        // =====================================================================
        $jadwalUjianBaru = [
            // --- UJIAN AKTIF (SEDANG BERLANGSUNG) ---
            [
                'judul' => 'Penilaian Tengah Semester (PTS) Biologi Sel & Genetika',
                'deskripsi' => 'Evaluasi terpadu struktur organel sel, respirasi aerobik, fotosintesis, dan hukum kesetimbangan Hardy-Weinberg.',
                'guru_email' => 'guru.biologi@cbt.com',
                'mapel_kode' => 'BIO',
                'waktu_mulai' => $now->copy()->subHours(5),
                'waktu_selesai' => $now->copy()->addDays(7),
                'durasi_menit' => 90,
                'token' => 'BIO202',
                'is_active' => true,
                'is_anti_cheat' => true,
                'acak_soal' => true,
                'acak_opsi' => true,
                'tampilkan_nilai' => true,
                'kkm' => 75.0,
                'kelas_list' => $kelasMipaNames,
            ],
            [
                'judul' => 'Penilaian Tengah Semester (PTS) Ekonomi Makro & Akuntansi',
                'deskripsi' => 'Ujian kompetensi keseimbangan pasar, elastisitas harga, kebijakan moneter Bank Sentral, dan persamaan dasar akuntansi.',
                'guru_email' => 'guru.ekonomi@cbt.com',
                'mapel_kode' => 'EKO',
                'waktu_mulai' => $now->copy()->subHours(4),
                'waktu_selesai' => $now->copy()->addDays(7),
                'durasi_menit' => 90,
                'token' => 'EKO303',
                'is_active' => true,
                'is_anti_cheat' => true,
                'acak_soal' => false,
                'acak_opsi' => true,
                'tampilkan_nilai' => true,
                'kkm' => 75.0,
                'kelas_list' => $kelasIpsNames,
            ],
            [
                'judul' => 'Academic English Proficiency & Reading Assessment',
                'deskripsi' => 'Comprehensive assessment of conditional sentences, formal academic grammar, passive voice, and analytical writing.',
                'guru_email' => 'guru.inggris@cbt.com',
                'mapel_kode' => 'ING',
                'waktu_mulai' => $now->copy()->subHours(6),
                'waktu_selesai' => $now->copy()->addDays(10),
                'durasi_menit' => 75,
                'token' => 'ING404',
                'is_active' => true,
                'is_anti_cheat' => true,
                'acak_soal' => true,
                'acak_opsi' => true,
                'tampilkan_nilai' => true,
                'kkm' => 75.0,
                'kelas_list' => $allKelasNames,
            ],
            [
                'judul' => 'Ujian Sejarah Pergerakan Nasional & Kemerdekaan RI',
                'deskripsi' => 'Evaluasi sejarah kebangkitan nasional, peristiwa Rengasdengklok, sidang PPKI, dan diplomasi mempertahankan kemerdekaan.',
                'guru_email' => 'guru.sejarah@cbt.com',
                'mapel_kode' => 'SEJ',
                'waktu_mulai' => $now->copy()->subHours(3),
                'waktu_selesai' => $now->copy()->addDays(6),
                'durasi_menit' => 60,
                'token' => 'SEJ505',
                'is_active' => true,
                'is_anti_cheat' => false,
                'acak_soal' => true,
                'acak_opsi' => true,
                'tampilkan_nilai' => true,
                'kkm' => 75.0,
                'kelas_list' => $allKelasNames,
            ],
            [
                'judul' => 'Evaluasi Geografi: Kartografi, SIG & Dinamika Litosfer',
                'deskripsi' => 'Ujian perhitungan skala peta, interval kontur, jarak episentrum gempa rumus Laska, dan Sistem Informasi Geografis.',
                'guru_email' => 'guru.geografi@cbt.com',
                'mapel_kode' => 'GEO',
                'waktu_mulai' => $now->copy()->subHours(2),
                'waktu_selesai' => $now->copy()->addDays(6),
                'durasi_menit' => 75,
                'token' => 'GEO606',
                'is_active' => true,
                'is_anti_cheat' => true,
                'acak_soal' => false,
                'acak_opsi' => true,
                'tampilkan_nilai' => true,
                'kkm' => 72.0,
                'kelas_list' => $kelasIpsNames,
            ],
            [
                'judul' => 'Ulangan Harian Sosiologi: Struktur & Mobilitas Sosial',
                'deskripsi' => 'Penilaian pemahaman stratifikasi sosial, diferensiasi sosial, saluran mobilitas vertikal, dan resolusi konflik.',
                'guru_email' => 'guru.sosiologi@cbt.com',
                'mapel_kode' => 'SOS',
                'waktu_mulai' => $now->copy()->subHours(3),
                'waktu_selesai' => $now->copy()->addDays(7),
                'durasi_menit' => 60,
                'token' => 'SOS707',
                'is_active' => true,
                'is_anti_cheat' => false,
                'acak_soal' => true,
                'acak_opsi' => true,
                'tampilkan_nilai' => true,
                'kkm' => 75.0,
                'kelas_list' => $kelasIpsNames,
            ],
            [
                'judul' => 'Ujian Informatika: Algoritma, Struktur Data & Komputasi',
                'deskripsi' => 'Ujian berpikir komputasional mencakup kompleksitas Big-O, Stack & Queue, sistem bilangan biner, dan fungsi rekursif.',
                'guru_email' => 'guru.informatika@cbt.com',
                'mapel_kode' => 'INF',
                'waktu_mulai' => $now->copy()->subHours(5),
                'waktu_selesai' => $now->copy()->addDays(9),
                'durasi_menit' => 90,
                'token' => 'INF808',
                'is_active' => true,
                'is_anti_cheat' => true,
                'acak_soal' => false,
                'acak_opsi' => true,
                'tampilkan_nilai' => true,
                'kkm' => 78.0,
                'kelas_list' => $allKelasNames,
            ],
            [
                'judul' => 'Ujian Pemantapan Matematika Kelas XI & XII (Kalkulus Lanjut)',
                'deskripsi' => 'Ujian pemantapan materi kalkulus diferensial, integral tentu, dan deret geometri untuk kelas paralel.',
                'guru_email' => 'guru.matematika2@cbt.com',
                'mapel_kode' => 'MTK',
                'waktu_mulai' => $now->copy()->subHours(4),
                'waktu_selesai' => $now->copy()->addDays(8),
                'durasi_menit' => 90,
                'token' => 'MTK909',
                'is_active' => true,
                'is_anti_cheat' => true,
                'acak_soal' => true,
                'acak_opsi' => true,
                'tampilkan_nilai' => true,
                'kkm' => 75.0,
                'kelas_list' => ['X MIPA 2', 'X MIPA 3', 'XI MIPA 2', 'XI MIPA 3', 'XI IPS 1', 'XI IPS 2'],
            ],

            // --- UJIAN AKAN DATANG (UPCOMING) ---
            [
                'judul' => 'Tryout Akbar UTBK-SNBT Penalaran Matematika & Kuantitatif',
                'deskripsi' => 'Simulasi terjadwal persiapan seleksi masuk perguruan tinggi negeri bagi seluruh siswa kelas XII.',
                'guru_email' => 'guru.matematika2@cbt.com',
                'mapel_kode' => 'MTK',
                'waktu_mulai' => $now->copy()->addDays(2),
                'waktu_selesai' => $now->copy()->addDays(12),
                'durasi_menit' => 120,
                'token' => 'SNBT26',
                'is_active' => true,
                'is_anti_cheat' => true,
                'acak_soal' => true,
                'acak_opsi' => true,
                'tampilkan_nilai' => false,
                'kkm' => 80.0,
                'kelas_list' => ['XII MIPA 1', 'XII MIPA 2', 'XII MIPA 3', 'XII IPS 1', 'XII IPS 2'],
            ],
            [
                'judul' => 'Seleksi Olimpiade Sains Sekolah (OSN) Bidang Fisika Terapan',
                'deskripsi' => 'Seleksi tingkat sekolah untuk menjaring delegasi Olimpiade Sains Nasional bidang Fisika.',
                'guru_email' => 'guru.fisika2@cbt.com',
                'mapel_kode' => 'FIS',
                'waktu_mulai' => $now->copy()->addDays(3),
                'waktu_selesai' => $now->copy()->addDays(10),
                'durasi_menit' => 120,
                'token' => 'OSNFIS',
                'is_active' => true,
                'is_anti_cheat' => true,
                'acak_soal' => true,
                'acak_opsi' => true,
                'tampilkan_nilai' => false,
                'kkm' => 80.0,
                'kelas_list' => ['X MIPA 1', 'X MIPA 2', 'X MIPA 3', 'XI MIPA 1', 'XI MIPA 2', 'XI MIPA 3'],
            ],

            // --- UJIAN TELAH BERAKHIR (FINISHED / RIWAYAT) ---
            [
                'judul' => 'Ulangan Harian 1: Aljabar, Eksponen & Persamaan Kuadrat',
                'deskripsi' => 'Ulangan harian bab pertama yang telah selesai dilaksanakan pekan lalu.',
                'guru_email' => 'guru.matematika@cbt.com',
                'mapel_kode' => 'MTK',
                'waktu_mulai' => $now->copy()->subDays(10),
                'waktu_selesai' => $now->copy()->subDays(3),
                'durasi_menit' => 60,
                'token' => 'UH1MTK',
                'is_active' => true,
                'is_anti_cheat' => true,
                'acak_soal' => false,
                'acak_opsi' => false,
                'tampilkan_nilai' => true,
                'kkm' => 75.0,
                'kelas_list' => ['X MIPA 1', 'X MIPA 2', 'XI MIPA 1', 'XII MIPA 1'],
            ],
            [
                'judul' => 'Evaluasi Kompetensi Dasar 1: Struktur Atom & Ikatan Kimia',
                'deskripsi' => 'Ujian kompetensi dasar kimia yang telah selesai dilaksanakan dan direkapitulasi.',
                'guru_email' => 'guru.kimia2@cbt.com',
                'mapel_kode' => 'KIM',
                'waktu_mulai' => $now->copy()->subDays(8),
                'waktu_selesai' => $now->copy()->subDays(2),
                'durasi_menit' => 60,
                'token' => 'UH1KIM',
                'is_active' => true,
                'is_anti_cheat' => true,
                'acak_soal' => true,
                'acak_opsi' => true,
                'tampilkan_nilai' => true,
                'kkm' => 75.0,
                'kelas_list' => ['X MIPA 2', 'X MIPA 3', 'XI MIPA 2', 'XII MIPA 2'],
            ],
        ];

        $createdUjianBaru = [];
        foreach ($jadwalUjianBaru as $uData) {
            $guruObj = User::where('email', $uData['guru_email'])->first();
            $mapelObj = $mapelMap[$uData['mapel_kode']];

            $ujianObj = Ujian::firstOrCreate(
                ['judul' => $uData['judul'], 'guru_id' => $guruObj->id],
                [
                    'mata_pelajaran_id' => $mapelObj->id,
                    'deskripsi' => $uData['deskripsi'],
                    'waktu_mulai' => $uData['waktu_mulai'],
                    'waktu_selesai' => $uData['waktu_selesai'],
                    'durasi_menit' => $uData['durasi_menit'],
                    'token' => $uData['token'],
                    'is_active' => $uData['is_active'],
                    'is_anti_cheat' => $uData['is_anti_cheat'],
                    'acak_soal' => $uData['acak_soal'],
                    'acak_opsi' => $uData['acak_opsi'],
                    'tampilkan_nilai' => $uData['tampilkan_nilai'],
                    'kkm' => $uData['kkm'],
                ]
            );

            foreach ($uData['kelas_list'] as $kName) {
                if (isset($kelasMap[$kName])) {
                    UjianKelas::firstOrCreate([
                        'ujian_id' => $ujianObj->id,
                        'kelas_id' => $kelasMap[$kName]->id,
                    ]);
                }
            }

            if ($ujianObj->soals()->count() === 0 && ! empty($soalByMapel[$uData['mapel_kode']])) {
                foreach ($soalByMapel[$uData['mapel_kode']] as $idx => $soalItem) {
                    UjianSoal::create([
                        'ujian_id' => $ujianObj->id,
                        'soal_id' => $soalItem->id,
                        'urutan' => $idx + 1,
                        'poin_override' => $soalItem->poin,
                    ]);
                }
            }

            $createdUjianBaru[$uData['token']] = $ujianObj;
        }

        return $createdUjianBaru;
    }

    /**
     * @param  array<string, Ujian>  $createdUjianBaru
     */
    private function seedSimulasiAttempts(array $createdUjianBaru, Carbon $now): void
    {
        // =====================================================================
        // 7. SIMULASI MASSAL ATTEMPT, JAWABAN & LOG PELANGGARAN SISWA
        // =====================================================================
        // Kita tambahkan attempt realistis pada beberapa ujian utama agar tabel
        // Monitoring, Koreksi Essay, dan Rekap Nilai terisi banyak data.
        $ujianTargets = [
            Ujian::where('token', 'MTK123')->first(),
            Ujian::where('token', 'FIS456')->first(),
            Ujian::where('token', 'KIM789')->first(),
            $createdUjianBaru['BIO202'] ?? null,
            $createdUjianBaru['EKO303'] ?? null,
            $createdUjianBaru['ING404'] ?? null,
            $createdUjianBaru['INF808'] ?? null,
            $createdUjianBaru['UH1MTK'] ?? null,
        ];

        foreach (array_filter($ujianTargets) as $uIdx => $ujianTarget) {
            $kelasIds = UjianKelas::where('ujian_id', $ujianTarget->id)->pluck('kelas_id');
            $pesertaList = User::where('role', 'siswa')
                ->whereIn('kelas_id', $kelasIds)
                ->orderBy('id')
                ->take(18)
                ->get();

            $soals = $ujianTarget->soals()->with('opsi')->orderBy('ujian_soal.urutan')->get();
            if ($soals->count() < 5) {
                continue;
            }

            $soalPG = $soals[0];
            $soalPGK = $soals[1];
            $soalBS = $soals[2];
            $soalIsian = $soals[3];
            $soalEssay = $soals[4];

            $opsiBenarPG = $soalPG->opsi->where('is_benar', true)->first();
            $opsiSalahPG = $soalPG->opsi->where('is_benar', false)->first();
            $opsiBenarPGK = $soalPGK->opsi->where('is_benar', true)->pluck('id')->values()->all();
            $opsiBenarBS = $soalBS->opsi->where('is_benar', true)->first();

            foreach ($pesertaList as $pIdx => $siswa) {
                // Jangan timpa attempt siswa 1, 2, 3 pada ujian MTK123 yang sudah dibuat oleh DatabaseSeeder
                if (ExamAttempt::where('ujian_id', $ujianTarget->id)->where('user_id', $siswa->id)->exists()) {
                    continue;
                }

                // Variasi status pengerjaan:
                // 0..9   -> selesai & sudah dinilai guru (needs_grading = false)
                // 10..13 -> selesai & menunggu koreksi essay (needs_grading = true)
                // 14..15 -> sedang berlangsung (berlangsung)
                // 16     -> dilanggar (anti-cheat violation)
                // 17     -> waktu_habis
                if ($ujianTarget->token === 'UH1MTK') {
                    // Ujian lampau semua selesai dan dinilai
                    $mode = 'graded';
                } elseif ($pIdx <= 9) {
                    $mode = 'graded';
                } elseif ($pIdx <= 13) {
                    $mode = 'waiting_essay';
                } elseif ($pIdx <= 15) {
                    $mode = 'ongoing';
                } elseif ($pIdx === 16) {
                    $mode = 'violated';
                } else {
                    $mode = 'timeout';
                }

                $allObjectiveCorrect = ($pIdx % 3 !== 2);
                $scoreAuto = $allObjectiveCorrect ? 70 : 50; // 20+20+15+15 = 70, atau salah PG = 50
                $scoreEssay = 0;
                $needsGrading = false;
                $status = 'selesai';
                $violationCount = 0;
                $startedAt = $now->copy()->subMinutes(85 - ($pIdx * 2));
                $finishedAt = $now->copy()->subMinutes(15 - ($pIdx % 10));

                if ($mode === 'graded') {
                    $scoreEssay = 22 + ($pIdx % 9); // 22..30
                    $needsGrading = false;
                } elseif ($mode === 'waiting_essay') {
                    $scoreEssay = 0;
                    $needsGrading = true;
                } elseif ($mode === 'ongoing') {
                    $status = 'berlangsung';
                    $startedAt = $now->copy()->subMinutes(20 + $pIdx);
                    $finishedAt = null;
                    $scoreAuto = 0;
                    $scoreEssay = 0;
                } elseif ($mode === 'violated') {
                    $status = 'dilanggar';
                    $violationCount = 2;
                    $scoreAuto = 35;
                    $scoreEssay = 0;
                } elseif ($mode === 'timeout') {
                    $status = 'waktu_habis';
                    $scoreEssay = 20;
                    $needsGrading = false;
                }

                $attempt = ExamAttempt::create([
                    'ujian_id' => $ujianTarget->id,
                    'user_id' => $siswa->id,
                    'status' => $status,
                    'token_used' => $ujianTarget->token,
                    'started_at' => $startedAt,
                    'finished_at' => $finishedAt,
                    'score_auto' => $scoreAuto,
                    'score_essay' => $scoreEssay,
                    'score_total' => $scoreAuto + $scoreEssay,
                    'needs_grading' => $needsGrading,
                    'ip_address' => '192.168.1.'.(10 + $pIdx),
                    'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0.0.0',
                    'violation_count' => $violationCount,
                    'device_id' => 'device_bulk_'.$ujianTarget->id.'_'.$siswa->id,
                ]);

                // Buat jawaban butir soal
                if ($opsiBenarPG) {
                    ExamAnswer::create([
                        'exam_attempt_id' => $attempt->id,
                        'soal_id' => $soalPG->id,
                        'selected_opsi_ids' => [$allObjectiveCorrect ? $opsiBenarPG->id : ($opsiSalahPG->id ?? $opsiBenarPG->id)],
                        'score_obtained' => $allObjectiveCorrect ? 20 : 0,
                        'is_correct' => $allObjectiveCorrect,
                        'is_ragu' => false,
                    ]);
                }

                if (! empty($opsiBenarPGK)) {
                    ExamAnswer::create([
                        'exam_attempt_id' => $attempt->id,
                        'soal_id' => $soalPGK->id,
                        'selected_opsi_ids' => $opsiBenarPGK,
                        'score_obtained' => 20,
                        'is_correct' => true,
                        'is_ragu' => false,
                    ]);
                }

                if ($opsiBenarBS) {
                    ExamAnswer::create([
                        'exam_attempt_id' => $attempt->id,
                        'soal_id' => $soalBS->id,
                        'selected_opsi_ids' => [$opsiBenarBS->id],
                        'score_obtained' => 15,
                        'is_correct' => true,
                        'is_ragu' => false,
                    ]);
                }

                $kunciSingkat = trim(explode('|', (string) $soalIsian->kunci_jawaban_singkat)[0]);
                ExamAnswer::create([
                    'exam_attempt_id' => $attempt->id,
                    'soal_id' => $soalIsian->id,
                    'jawaban_teks' => $kunciSingkat !== '' ? $kunciSingkat : '5',
                    'score_obtained' => 15,
                    'is_correct' => true,
                    'is_ragu' => false,
                ]);

                if ($mode === 'graded' || $mode === 'timeout') {
                    ExamAnswer::create([
                        'exam_attempt_id' => $attempt->id,
                        'soal_id' => $soalEssay->id,
                        'jawaban_teks' => 'Penjelasan analisis komprehensif oleh '.$siswa->name.' sesuai konsep materi dan langkah penyelesaian sistematis.',
                        'score_obtained' => $scoreEssay,
                        'is_correct' => true,
                        'catatan_guru' => 'Argumen tepat, sistematis, dan memenuhi indikator penilaian.',
                        'is_ragu' => false,
                        'is_graded' => true,
                        'graded_at' => $now->copy()->subMinutes(5),
                        'graded_by' => $ujianTarget->guru_id,
                    ]);
                } elseif ($mode === 'waiting_essay') {
                    ExamAnswer::create([
                        'exam_attempt_id' => $attempt->id,
                        'soal_id' => $soalEssay->id,
                        'jawaban_teks' => 'Uraian jawaban essay oleh '.$siswa->name.' yang menjabarkan konsep utama beserta contoh penerapannya secara rinci.',
                        'score_obtained' => 0,
                        'is_correct' => null,
                        'is_ragu' => false,
                        'is_graded' => false,
                    ]);
                } elseif ($mode === 'violated') {
                    ExamActivityLog::create([
                        'exam_attempt_id' => $attempt->id,
                        'event_type' => 'fullscreen_exit',
                        'description' => 'Peserta keluar dari mode layar penuh (fullscreen) saat ujian berlangsung.',
                        'payload' => ['reason' => 'Fullscreen exited by user'],
                        'created_at' => $now->copy()->subMinutes(25),
                    ]);
                    ExamActivityLog::create([
                        'exam_attempt_id' => $attempt->id,
                        'event_type' => 'tab_hidden',
                        'description' => 'Peserta berpindah ke tab atau jendela aplikasi lain.',
                        'payload' => ['visibility' => 'hidden'],
                        'created_at' => $now->copy()->subMinutes(22),
                    ]);
                }
            }
        }
    }
}
