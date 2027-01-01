<?php

namespace Database\Seeders;

use App\Models\Kelas;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;

class Smp2WonosariSiswaSeeder extends Seeder
{
    /**
     * Seed 665 siswa SMP Negeri 2 Wonosari menggunakan bulk upsert agar cepat.
     * - NIPD -> nis
     * - NISN -> nomor_induk
     * - Password sesuai kolom Pass (bcrypt rounds=10) + salinan terenkripsi untuk cetak kartu
     */
    public function run(): void
    {
        $data = Smp2WonosariMasterSeeder::loadSnapshot();
        $kelasIds = Kelas::query()->pluck('id', 'nama');
        $rounds = max(4, min(10, (int) config('hashing.bcrypt.rounds', 10)));
        $now = now();

        $existingPasswords = User::query()
            ->where('role', 'siswa')
            ->pluck('password', 'email');

        $rows = [];
        foreach ($data['siswa'] ?? [] as $row) {
            $email = $row['email'];
            $plainPass = (string) ($row['password'] ?? '');
            $effectivePass = $plainPass !== '' ? $plainPass : 'password';

            // Gunakan hash lama jika siswa sudah ada & password sudah terisi agar re-seed sangat cepat
            $passwordHash = $existingPasswords->get($email);
            if (! $passwordHash) {
                $passwordHash = Hash::make($effectivePass, ['rounds' => $rounds]);
            }

            $rows[] = [
                'email' => $email,
                'name' => $row['name'],
                'nomor_induk' => $row['nomor_induk'] ?: null,
                'nis' => $row['nis'] ?: null,
                'kelas_id' => $kelasIds->get($row['kelas']),
                'agama' => User::normalizeAgama($row['agama'] ?? null),
                'jenis_kelamin' => $row['jenis_kelamin'] ?? null,
                'telepon' => $row['telepon'] ?: null,
                'role' => 'siswa',
                'is_active' => true,
                'password' => $passwordHash,
                'printable_password' => Crypt::encryptString($effectivePass),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 150) as $chunk) {
            User::upsert(
                $chunk,
                ['email'],
                ['name', 'nomor_induk', 'nis', 'kelas_id', 'agama', 'jenis_kelamin', 'telepon', 'role', 'is_active', 'printable_password', 'updated_at']
            );
        }
    }
}
