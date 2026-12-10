<?php

namespace Database\Seeders;

use App\Models\CbtSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminOnlySeeder extends Seeder
{
    /**
     * Seed hanya pengaturan awal sistem dan 1 akun Administrator untuk produksi / VHD sekolah.
     */
    public function run(): void
    {
        $defaults = [
            ['school_name', 'SMA / SMK CBT Unggulan', 'school', 'string'],
            ['academic_year', '2026/2027', 'school', 'string'],
            ['semester', 'Ganjil', 'school', 'string'],
            ['school_address', 'Alamat Sekolah', 'school', 'text'],
            ['headmaster_name', 'Kepala Sekolah', 'school', 'string'],
            ['timezone', 'Asia/Jakarta', 'general', 'string'],
            ['enable_anti_cheat', true, 'exam', 'boolean'],
            ['max_violation_count', 3, 'exam', 'integer'],
        ];

        foreach ($defaults as [$key, $value, $group, $type]) {
            if (CbtSetting::where('key', $key)->doesntExist()) {
                CbtSetting::set($key, $value, $group, $type);
            }
        }

        $adminEmail = (string) env('CBT_ADMIN_EMAIL', 'admin@cbt.com');
        $adminName = (string) env('CBT_ADMIN_NAME', 'Administrator CBT');
        $adminPassword = (string) env('CBT_ADMIN_PASSWORD', 'password');

        User::firstOrCreate(
            ['email' => $adminEmail],
            [
                'name' => $adminName,
                'password' => Hash::make($adminPassword),
                'role' => 'admin',
                'nomor_induk' => 'ADM001',
                'is_active' => true,
            ]
        );
    }
}
