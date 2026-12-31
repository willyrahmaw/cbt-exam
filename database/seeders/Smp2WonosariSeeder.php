<?php

namespace Database\Seeders;

use App\Models\CbtSetting;
use App\Models\GuruMapel;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class Smp2WonosariSeeder extends Seeder
{
    /**
     * Seeder data akhir klien SMP Negeri 2 Wonosari (offline-ready untuk VHDX / VPS).
     *
     * Sumber snapshot: database/seeders/data/smp2wonosari_seed.json
     * - 1 Akun Admin (admin@cbt.com / password, dapat diubah via ENV)
     * - 21 Kelas (VIIA–IXG; wali kelas VIIA dikosongkan sesuai permintaan)
     * - 15 Mata Pelajaran baku (termasuk agama: Islam, Kristen, Katolik)
     * - 39 PTK aktif (2 guru berwarna merah/pensiun sudah dikecualikan)
     * - 665 Siswa (NIPD -> nis, NISN -> nomor_induk, password sesuai kolom Pass)
     * - 253 penugasan guru_mapel dari sel angka jam mengajar
     */
    public function run(): void
    {
        $jsonPath = database_path('seeders/data/smp2wonosari_seed.json');

        if (! is_file($jsonPath)) {
            throw new RuntimeException("File snapshot seeder tidak ditemukan: {$jsonPath}");
        }

        $data = json_decode((string) file_get_contents($jsonPath), true);
        if (! is_array($data)) {
            throw new RuntimeException('Format JSON snapshot SMP Negeri 2 Wonosari tidak valid.');
        }

        $defaultPtkPassword = (string) env('CBT_DEFAULT_PTK_PASSWORD', 'password');
        $hashedPtkPassword = Hash::make($defaultPtkPassword);

        DB::transaction(function () use ($data, $hashedPtkPassword): void {
            $school = $data['school'] ?? [];
            $settings = [
                ['school_name', $school['name'] ?? 'SMP Negeri 2 Wonosari', 'school', 'string'],
                ['academic_year', $school['academic_year'] ?? '2026/2027', 'school', 'string'],
                ['semester', $school['semester'] ?? 'Ganjil', 'school', 'string'],
                ['school_address', 'Wonosari, Gunungkidul, D.I. Yogyakarta', 'school', 'text'],
                ['headmaster_name', $school['headmaster_name'] ?? 'Suhartati, M.Pd.', 'school', 'string'],
                ['timezone', 'Asia/Jakarta', 'general', 'string'],
                ['enable_anti_cheat', true, 'exam', 'boolean'],
                ['max_violation_count', 3, 'exam', 'integer'],
            ];

            foreach ($settings as [$key, $value, $group, $type]) {
                CbtSetting::set($key, $value, $group, $type);
            }

            // 1. Akun Administrator
            User::firstOrCreate(
                ['email' => (string) env('CBT_ADMIN_EMAIL', 'admin@cbt.com')],
                [
                    'name' => (string) env('CBT_ADMIN_NAME', 'Administrator Espero CBT'),
                    'password' => Hash::make((string) env('CBT_ADMIN_PASSWORD', 'password')),
                    'role' => 'admin',
                    'nomor_induk' => 'ADM001',
                    'is_active' => true,
                ]
            );

            // 2. Kelas (21 Rombel)
            $kelasByName = [];
            foreach ($data['kelas'] ?? [] as $row) {
                $kelas = Kelas::updateOrCreate(
                    ['nama' => $row['nama']],
                    ['tingkat' => (string) $row['tingkat']]
                );
                $kelasByName[$kelas->nama] = $kelas;
            }

            // 3. Mata Pelajaran (15 Mapel baku)
            $mapelByKode = [];
            foreach ($data['mata_pelajaran'] ?? [] as $row) {
                $mapel = MataPelajaran::updateOrCreate(
                    ['kode' => $row['kode']],
                    [
                        'nama' => $row['nama'],
                        'agama' => $row['agama'] ?? null,
                        'is_active' => true,
                    ]
                );
                $mapelByKode[$mapel->kode] = $mapel;
            }

            // 4. PTK / Guru & Kepala Sekolah (39 aktif; 2 pensiun tidak disertakan)
            $userByEmail = [];
            foreach ($data['ptk'] ?? [] as $row) {
                $user = User::updateOrCreate(
                    ['email' => $row['email']],
                    [
                        'name' => $row['name'],
                        'nomor_induk' => $row['nomor_induk'] ?: null,
                        'telepon' => $row['telepon'] ?: null,
                        'role' => $row['role'],
                        'is_kepala_sekolah' => (bool) ($row['is_kepala_sekolah'] ?? false),
                        'is_bk' => (bool) ($row['is_bk'] ?? false),
                        'is_active' => true,
                        'password' => $hashedPtkPassword,
                    ]
                );
                $userByEmail[$user->email] = $user;

                // Tetapkan Wali Kelas (VIIA dibiarkan kosong sesuai arahan)
                $wk = $row['wali_kelas'] ?? null;
                if ($wk && isset($kelasByName[$wk])) {
                    $kelasByName[$wk]->update(['wali_kelas_id' => $user->id]);
                }
            }

            // 5. Siswa (665 siswa; NIPD -> nis, NISN -> nomor_induk, password sesuai kolom Pass)
            foreach ($data['siswa'] ?? [] as $row) {
                $kelasId = isset($kelasByName[$row['kelas']]) ? $kelasByName[$row['kelas']]->id : null;
                $plainPass = (string) ($row['password'] ?? '');

                User::updateOrCreate(
                    ['email' => $row['email']],
                    [
                        'name' => $row['name'],
                        'nomor_induk' => $row['nomor_induk'] ?: null,
                        'nis' => $row['nis'] ?: null,
                        'kelas_id' => $kelasId,
                        'agama' => User::normalizeAgama($row['agama'] ?? null),
                        'jenis_kelamin' => $row['jenis_kelamin'] ?? null,
                        'telepon' => $row['telepon'] ?: null,
                        'role' => 'siswa',
                        'is_active' => true,
                        'password' => Hash::make($plainPass !== '' ? $plainPass : 'password'),
                    ]
                );
            }

            // 6. Pembagian Tugas Mengajar (253 relasi Guru x Mapel x Kelas)
            foreach ($data['guru_mapel'] ?? [] as $row) {
                $guru = $userByEmail[$row['email']] ?? null;
                $mapel = $mapelByKode[$row['mapel_kode']] ?? null;
                $kelas = $kelasByName[$row['kelas']] ?? null;

                if (! $guru || ! $mapel || ! $kelas) {
                    continue;
                }

                GuruMapel::firstOrCreate([
                    'guru_id' => $guru->id,
                    'mata_pelajaran_id' => $mapel->id,
                    'kelas_id' => $kelas->id,
                ]);
            }
        });
    }
}
