<?php

namespace App\Console\Commands;

use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\SoalOpsi;
use App\Models\Ujian;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class PrepareLoadTest extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cbt:prepare-load-test
                            {--count=1000 : Jumlah siswa simulasi yang akan dibuat (default: 1000)}
                            {--cleanup : Hapus semua data akun dan attempt simulasi load test}
                            {--output=tests/k6/data/users.json : Lokasi ekspor berkas data k6}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Menyiapkan data 1.000 user siswa & ujian simulasi untuk uji beban k6';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if ($this->option('cleanup')) {
            return $this->cleanupData();
        }

        $count = (int) $this->option('count');
        if ($count < 1) {
            $this->error('Jumlah user minimal 1.');

            return self::FAILURE;
        }

        $this->info("=== Menyiapkan Lingkungan Uji Beban CBT (k6) dengan {$count} Siswa ===");

        // 1. Buat / Ambil Kelas Khusus Uji Beban
        $kelas = Kelas::firstOrCreate(
            ['nama' => 'Kelas Simulasi 1K'],
            ['tingkat' => 12]
        );
        $this->line("1. Kelas simulasi: [ID: {$kelas->id}] {$kelas->nama}");

        // 2. Buat / Ambil Ujian Simulasi
        $ujian = $this->ensureSimulationExam($kelas);
        $this->line("2. Ujian simulasi: [ID: {$ujian->id}] {$ujian->judul} (Token: {$ujian->token})");

        // 3. Generate Akun Siswa Secara Massal (High Performance Batch Insert)
        $this->line("3. Membuat {$count} akun siswa simulasi...");
        $outputPath = base_path($this->option('output'));
        $usersData = $this->generateStudents($count, $kelas->id);

        // 4. Ekspor Berkas JSON untuk k6
        $outputDir = dirname($outputPath);
        if (! is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        file_put_contents($outputPath, json_encode([
            'meta' => [
                'total_users' => count($usersData),
                'generated_at' => Carbon::now()->toIso8601String(),
                'ujian_id' => $ujian->id,
                'ujian_token' => $ujian->token,
                'kelas_id' => $kelas->id,
            ],
            'users' => $usersData,
        ], JSON_PRETTY_PRINT));

        $this->info("4. Berkas data k6 tersimpan di: {$outputPath}");
        $this->newLine();
        $this->info('=== Persiapan Selesai! ===');
        $this->line('Jalankan pengujian k6 dengan perintah:');
        $this->comment('& "C:\Program Files\k6\k6.exe" run tests/k6/01-smoke.js');
        $this->comment('& "C:\Program Files\k6\k6.exe" run tests/k6/02-web-stress-1k.js');
        $this->comment('& "C:\Program Files\k6\k6.exe" run tests/k6/03-exam-simulation-1k.js');

        return self::SUCCESS;
    }

    /**
     * Pastikan terdapat ujian aktif yang dialokasikan ke kelas simulasi.
     */
    private function ensureSimulationExam(Kelas $kelas): Ujian
    {
        $guru = User::where('role', 'guru')->first();
        if (! $guru) {
            $guru = User::create([
                'name' => 'Guru Penguji Simulasi',
                'email' => 'guru.simulasi@cbt.test',
                'password' => Hash::make('password123'),
                'role' => 'guru',
                'nomor_induk' => '9990001',
                'is_active' => true,
            ]);
        }

        $mapel = MataPelajaran::firstOrCreate(
            ['kode' => 'SIM-1K'],
            ['nama' => 'Simulasi Asesmen CBT Skala Besar']
        );

        $ujian = Ujian::firstOrCreate(
            ['judul' => 'Simulasi Ujian Massal 1.000 Siswa'],
            [
                'guru_id' => $guru->id,
                'mata_pelajaran_id' => $mapel->id,
                'deskripsi' => 'Ujian simulasi uji beban performa dan konkurensi 1.000 peserta bersamaan.',
                'durasi_menit' => 120,
                'waktu_mulai' => Carbon::now()->subHour(),
                'waktu_selesai' => Carbon::now()->addDays(7),
                'kkm' => 75,
                'token' => 'SIM1K',
                'acak_soal' => true,
                'acak_opsi' => true,
                'tampilkan_nilai' => true,
                'is_active' => true,
            ]
        );

        // Pastikan ujian terhubung ke kelas simulasi
        if (! $ujian->kelas()->where('kelas.id', $kelas->id)->exists()) {
            $ujian->kelas()->attach($kelas->id);
        }

        // Pastikan ada beberapa butir soal
        if ($ujian->soals()->count() < 5) {
            $this->seedSimulationQuestions($guru, $mapel, $ujian);
        }

        return $ujian;
    }

    /**
     * Tambahkan contoh butir soal simulasi.
     */
    private function seedSimulationQuestions(User $guru, MataPelajaran $mapel, Ujian $ujian): void
    {
        $questions = [
            [
                'tipe' => 'pilihan_ganda',
                'pertanyaan' => 'Protokol jaringan yang bertugas mentransmisikan data web secara aman dan terenkripsi adalah...',
                'poin' => 20,
                'opsi' => [
                    ['label' => 'A', 'teks' => 'HTTP', 'is_benar' => false],
                    ['label' => 'B', 'teks' => 'HTTPS (TLS/SSL)', 'is_benar' => true],
                    ['label' => 'C', 'teks' => 'FTP', 'is_benar' => false],
                    ['label' => 'D', 'teks' => 'Telnet', 'is_benar' => false],
                ],
            ],
            [
                'tipe' => 'pilihan_ganda',
                'pertanyaan' => 'Strategi caching yang efektif untuk mempercepat respons server pada beban 1.000 pengguna bersamaan adalah...',
                'poin' => 20,
                'opsi' => [
                    ['label' => 'A', 'teks' => 'In-memory Cache (Redis / Memcached)', 'is_benar' => true],
                    ['label' => 'B', 'teks' => 'Menyimpan cache ke file disk lambat', 'is_benar' => false],
                    ['label' => 'C', 'teks' => 'Menghapus indeks database', 'is_benar' => false],
                    ['label' => 'D', 'teks' => 'Mematikan opcache PHP', 'is_benar' => false],
                ],
            ],
            [
                'tipe' => 'pilihan_ganda_kompleks',
                'pertanyaan' => 'Pilihlah komponen infrastruktur yang penting dalam arsitektur sistem ujian CBT berskala besar:',
                'poin' => 20,
                'opsi' => [
                    ['label' => 'A', 'teks' => 'Load Balancer (Reverse Proxy Nginx/HAProxy)', 'is_benar' => true],
                    ['label' => 'B', 'teks' => 'Database Connection Pooling', 'is_benar' => true],
                    ['label' => 'C', 'teks' => 'Sistem Autosave Jawaban Asinkron', 'is_benar' => true],
                    ['label' => 'D', 'teks' => 'Koneksi internet tanpa cadangan (single point of failure)', 'is_benar' => false],
                ],
            ],
            [
                'tipe' => 'benar_salah',
                'pertanyaan' => 'Autosave jawaban pada CBT memastikan jawaban siswa tidak hilang saat koneksi jaringan terputus tiba-tiba.',
                'poin' => 20,
                'opsi' => [
                    ['label' => 'A', 'teks' => 'Benar', 'is_benar' => true],
                    ['label' => 'B', 'teks' => 'Salah', 'is_benar' => false],
                ],
            ],
            [
                'tipe' => 'isian_singkat',
                'pertanyaan' => 'Singkatan dari format pengujian beban sumber terbuka (open-source load testing tool) berbasis skrip JavaScript yang dikembangkan Grafana adalah...',
                'poin' => 20,
                'kunci' => 'k6',
                'opsi' => [],
            ],
        ];

        $urutan = 1;
        foreach ($questions as $qData) {
            $soal = Soal::create([
                'guru_id' => $guru->id,
                'mata_pelajaran_id' => $mapel->id,
                'tipe' => $qData['tipe'],
                'pertanyaan' => $qData['pertanyaan'],
                'poin' => $qData['poin'],
                'kunci_jawaban_singkat' => $qData['kunci'] ?? null,
            ]);

            foreach ($qData['opsi'] as $idx => $o) {
                SoalOpsi::create([
                    'soal_id' => $soal->id,
                    'label' => $o['label'],
                    'teks' => $o['teks'],
                    'is_benar' => $o['is_benar'],
                    'urutan' => $idx + 1,
                ]);
            }

            $ujian->soals()->attach($soal->id, ['urutan' => $urutan++]);
        }
    }

    /**
     * Generate siswa dengan batching cepat.
     */
    private function generateStudents(int $count, int $kelasId): array
    {
        // 1 Hash Bcrypt dilakukan sekali di memori untuk performa tinggi
        $hashedPassword = Hash::make('password123');
        $now = Carbon::now();

        $batchSize = 250;
        $usersList = [];
        $exportList = [];

        $existingEmails = User::where('email', 'like', 'k6_siswa_%@cbt.test')->pluck('email')->flip()->toArray();

        for ($i = 1; $i <= $count; $i++) {
            $pad = str_pad($i, 4, '0', STR_PAD_LEFT);
            $email = "k6_siswa_{$pad}@cbt.test";
            $nisn = "9900{$pad}0000";

            $exportList[] = [
                'index' => $i,
                'name' => "Siswa K6 {$pad}",
                'email' => $email,
                'nomor_induk' => $nisn,
                'password' => 'password123',
            ];

            if (isset($existingEmails[$email])) {
                continue;
            }

            $usersList[] = [
                'name' => "Siswa K6 {$pad}",
                'email' => $email,
                'nomor_induk' => $nisn,
                'password' => $hashedPassword,
                'role' => 'siswa',
                'kelas_id' => $kelasId,
                'telepon' => '08990000'.$pad,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (count($usersList) >= $batchSize) {
                User::insert($usersList);
                $usersList = [];
            }
        }

        if (! empty($usersList)) {
            User::insert($usersList);
        }

        return $exportList;
    }

    /**
     * Bersihkan data uji beban.
     */
    private function cleanupData(): int
    {
        $this->warn('Membersihkan data simulasi uji beban...');

        $k6Users = User::where('email', 'like', 'k6_siswa_%@cbt.test')->get();
        $userIds = $k6Users->pluck('id')->toArray();

        if (! empty($userIds)) {
            $attempts = ExamAttempt::whereIn('user_id', $userIds)->get();
            $attemptIds = $attempts->pluck('id')->toArray();

            ExamAnswer::whereIn('exam_attempt_id', $attemptIds)->delete();
            ExamAttempt::whereIn('id', $attemptIds)->delete();
            User::whereIn('id', $userIds)->delete();

            $this->info('Dihapus: '.count($userIds).' akun siswa k6.');
        }

        $kelas = Kelas::where('nama', 'Kelas Simulasi 1K')->first();
        if ($kelas) {
            $kelas->delete();
            $this->info('Dihapus: Kelas Simulasi 1K.');
        }

        $ujian = Ujian::where('judul', 'Simulasi Ujian Massal 1.000 Siswa')->first();
        if ($ujian) {
            $ujian->soals()->detach();
            $ujian->delete();
            $this->info('Dihapus: Simulasi Ujian Massal 1.000 Siswa.');
        }

        $outputFile = base_path($this->option('output'));
        if (file_exists($outputFile)) {
            @unlink($outputFile);
            $this->info("Dihapus: {$outputFile}");
        }

        $this->info('Data uji beban k6 berhasil dibersihkan!');

        return self::SUCCESS;
    }
}
