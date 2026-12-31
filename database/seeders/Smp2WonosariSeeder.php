<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class Smp2WonosariSeeder extends Seeder
{
    /**
     * Seeder gabungan data akhir klien SMP Negeri 2 Wonosari (offline-ready untuk VHDX / VPS).
     *
     * Setiap bagian juga bisa dijalankan terpisah agar lebih cepat saat debugging/pembaruan:
     * - Smp2WonosariMasterSeeder : Settings, Admin, 21 Kelas, 15 Mapel
     * - Smp2WonosariPtkSeeder    : 39 PTK aktif, 20 Wali Kelas (VIIA kosong), 253 guru_mapel
     * - Smp2WonosariSiswaSeeder  : 665 Siswa (bulk upsert, NIPD -> nis, password sesuai Pass)
     */
    public function run(): void
    {
        $this->call([
            Smp2WonosariMasterSeeder::class,
            Smp2WonosariPtkSeeder::class,
            Smp2WonosariSiswaSeeder::class,
        ]);
    }
}
