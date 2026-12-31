<?php

namespace Database\Seeders;

use App\Models\CbtSetting;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class Smp2WonosariMasterSeeder extends Seeder
{
    /**
     * Seed pengaturan sekolah SMP Negeri 2 Wonosari, akun Admin, 21 Kelas, dan 15 Mata Pelajaran.
     */
    public function run(): void
    {
        $data = self::loadSnapshot();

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

        User::firstOrCreate(
            ['email' => (string) env('CBT_ADMIN_EMAIL', 'admin@smp2wonosari.sch.id')],
            [
                'name' => (string) env('CBT_ADMIN_NAME', 'Administrator Espero CBT'),
                'password' => Hash::make((string) env('CBT_ADMIN_PASSWORD', 'esperojayaroot')),
                'role' => 'admin',
                'nomor_induk' => 'ADM001',
                'is_active' => true,
            ]
        );

        foreach ($data['kelas'] ?? [] as $row) {
            Kelas::updateOrCreate(
                ['nama' => $row['nama']],
                ['tingkat' => (string) $row['tingkat']]
            );
        }

        foreach ($data['mata_pelajaran'] ?? [] as $row) {
            MataPelajaran::updateOrCreate(
                ['kode' => $row['kode']],
                [
                    'nama' => $row['nama'],
                    'agama' => $row['agama'] ?? null,
                    'is_active' => true,
                ]
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    public static function loadSnapshot(): array
    {
        $jsonPath = database_path('seeders/data/smp2wonosari_seed.json');

        if (! is_file($jsonPath)) {
            throw new RuntimeException("File snapshot seeder tidak ditemukan: {$jsonPath}");
        }

        $data = json_decode((string) file_get_contents($jsonPath), true);
        if (! is_array($data)) {
            throw new RuntimeException('Format JSON snapshot SMP Negeri 2 Wonosari tidak valid.');
        }

        return $data;
    }
}
