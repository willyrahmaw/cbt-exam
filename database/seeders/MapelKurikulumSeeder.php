<?php

namespace Database\Seeders;

use App\Models\MataPelajaran;
use Illuminate\Database\Seeder;

class MapelKurikulumSeeder extends Seeder
{
    public function run(): void
    {
        $subjects = [
            ['kode' => 'PABP', 'nama' => 'Pendidikan Agama dan Budi Pekerti', 'agama' => null],
            ['kode' => 'PP', 'nama' => 'Pendidikan Pancasila', 'agama' => null],
            ['kode' => 'BIN', 'nama' => 'Bahasa Indonesia', 'agama' => null],
            ['kode' => 'MTK', 'nama' => 'Matematika', 'agama' => null],
            ['kode' => 'IPA', 'nama' => 'Ilmu Pengetahuan Alam', 'agama' => null],
            ['kode' => 'IPS', 'nama' => 'Ilmu Pengetahuan Sosial', 'agama' => null],
            ['kode' => 'BIG', 'nama' => 'Bahasa Inggris', 'agama' => null],
            ['kode' => 'PJOK', 'nama' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan', 'agama' => null],
            ['kode' => 'INF', 'nama' => 'Informatika', 'agama' => null],
            ['kode' => 'SBD', 'nama' => 'Seni Budaya', 'agama' => null],
            ['kode' => 'BJW', 'nama' => 'Bahasa Jawa', 'agama' => null],
        ];

        $keptIds = [];

        foreach ($subjects as $sub) {
            $existing = MataPelajaran::where('nama', $sub['nama'])
                ->orWhere('kode', $sub['kode'])
                ->first();

            if ($existing) {
                $existing->update([
                    'kode' => $sub['kode'],
                    'nama' => $sub['nama'],
                    'agama' => $sub['agama'],
                    'is_active' => true,
                ]);
                $keptIds[] = $existing->id;
            } else {
                $created = MataPelajaran::create([
                    'kode' => $sub['kode'],
                    'nama' => $sub['nama'],
                    'agama' => $sub['agama'],
                    'is_active' => true,
                ]);
                $keptIds[] = $created->id;
            }
        }

        // Hapus mapel lain selain 11 mapel kurikulum ini
        MataPelajaran::whereNotIn('id', $keptIds)->delete();
    }
}
