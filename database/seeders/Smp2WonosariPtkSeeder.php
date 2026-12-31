<?php

namespace Database\Seeders;

use App\Models\GuruMapel;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class Smp2WonosariPtkSeeder extends Seeder
{
    /**
     * Seed 39 PTK aktif (1 Kepala Sekolah + 38 Guru), Wali Kelas (VIIA kosong),
     * dan 253 relasi pembagian tugas mengajar (guru_mapel).
     */
    public function run(): void
    {
        $data = Smp2WonosariMasterSeeder::loadSnapshot();

        $kelasByName = Kelas::query()->get()->keyBy('nama');
        $mapelByKode = MataPelajaran::query()->get()->keyBy('kode');

        $defaultPtkPassword = (string) env('CBT_DEFAULT_PTK_PASSWORD', 'esperojayaroot');
        $hashedPtkPassword = Hash::make($defaultPtkPassword, ['rounds' => min(10, (int) config('hashing.bcrypt.rounds', 10))]);

        DB::transaction(function () use ($data, $kelasByName, $mapelByKode, $hashedPtkPassword): void {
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

                $wk = $row['wali_kelas'] ?? null;
                if ($wk && $kelasByName->has($wk)) {
                    $kelasByName->get($wk)->update(['wali_kelas_id' => $user->id]);
                }
            }

            $now = now();
            $assignments = [];
            foreach ($data['guru_mapel'] ?? [] as $row) {
                $guru = $userByEmail[$row['email']] ?? null;
                $mapel = $mapelByKode->get($row['mapel_kode']);
                $kelas = $kelasByName->get($row['kelas']);

                if (! $guru || ! $mapel || ! $kelas) {
                    continue;
                }

                $assignments[] = [
                    'guru_id' => $guru->id,
                    'mata_pelajaran_id' => $mapel->id,
                    'kelas_id' => $kelas->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            if ($assignments !== []) {
                foreach (array_chunk($assignments, 100) as $chunk) {
                    GuruMapel::upsert($chunk, ['guru_id', 'mata_pelajaran_id', 'kelas_id'], ['updated_at']);
                }
            }
        });
    }
}
