<?php

namespace Database\Seeders;

use App\Models\CbtSetting;
use App\Models\TahunPelajaran;
use Illuminate\Database\Seeder;

class TahunPelajaranSeeder extends Seeder
{
    public function run(): void
    {
        $activeYear = (string) CbtSetting::get('academic_year', '2026/2027');
        $activeSem = strtolower((string) CbtSetting::get('semester', 'Ganjil')) === 'genap' ? 'Genap' : 'Ganjil';

        $items = [
            ['nama' => '2024/2025', 'semester' => 'Ganjil', 'tanggal_mulai' => '2024-07-15', 'tanggal_selesai' => '2024-12-20'],
            ['nama' => '2024/2025', 'semester' => 'Genap', 'tanggal_mulai' => '2025-01-06', 'tanggal_selesai' => '2025-06-20'],
            ['nama' => '2025/2026', 'semester' => 'Ganjil', 'tanggal_mulai' => '2025-07-14', 'tanggal_selesai' => '2025-12-19'],
            ['nama' => '2025/2026', 'semester' => 'Genap', 'tanggal_mulai' => '2026-01-05', 'tanggal_selesai' => '2026-06-19'],
            ['nama' => '2026/2027', 'semester' => 'Ganjil', 'tanggal_mulai' => '2026-07-13', 'tanggal_selesai' => '2026-12-18'],
            ['nama' => '2026/2027', 'semester' => 'Genap', 'tanggal_mulai' => '2027-01-04', 'tanggal_selesai' => '2027-06-18'],
        ];

        foreach ($items as $item) {
            TahunPelajaran::firstOrCreate(
                ['nama' => $item['nama'], 'semester' => $item['semester']],
                [
                    'tanggal_mulai' => $item['tanggal_mulai'],
                    'tanggal_selesai' => $item['tanggal_selesai'],
                    'is_active' => false,
                ]
            );
        }

        if (! TahunPelajaran::where('is_active', true)->exists()) {
            $current = TahunPelajaran::where('nama', $activeYear)->where('semester', $activeSem)->first()
                ?? TahunPelajaran::orderByDesc('nama')->first();
            $current?->activate();
        }

        $this->command?->info('Data Tahun Pelajaran (TP) berhasil di-seed.');
    }
}
