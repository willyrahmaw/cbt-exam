<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SekretarisAkademikSeeder extends Seeder
{
    public function run(): void
    {
        $sekretaris = User::updateOrCreate(
            ['email' => 'sekretaris@cbt.com'],
            [
                'name' => 'Sekretaris Akademik (Siti Rahayu, S.Pd.)',
                'password' => Hash::make('password'),
                'role' => 'guru',
                'nomor_induk' => '198909092015022009',
                'telepon' => '081234560009',
                'is_active' => true,
                'is_sekretaris_akademik' => true,
            ]
        );

        $this->command?->info("Sekretaris Akademik siap: {$sekretaris->email} (password: password)");
    }
}
