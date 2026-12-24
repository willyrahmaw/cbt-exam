<?php

namespace Database\Seeders;

use App\Models\CbtSetting;
use App\Models\PrestasiSiswa;
use App\Models\User;
use Illuminate\Database\Seeder;

class PrestasiSiswaSeeder extends Seeder
{
    public function run(): void
    {
        $siswaList = User::query()
            ->where('role', 'siswa')
            ->orderBy('id')
            ->limit(10)
            ->get();

        if ($siswaList->isEmpty()) {
            $this->command?->warn('Tidak ada data siswa untuk PrestasiSiswaSeeder.');

            return;
        }

        $pencatat = User::query()
            ->whereIn('role', ['kesiswaan', 'guru', 'admin'])
            ->orderByRaw("FIELD(role, 'kesiswaan', 'guru', 'admin')")
            ->first();

        $academicYear = (string) CbtSetting::get('academic_year', '2026/2027');
        $semester = (string) CbtSetting::get('semester', 'Ganjil');

        $records = [
            [
                'kategori_lomba' => 'Luar Dinas',
                'penyelenggara_tipe' => 'luar_dinas',
                'nama_penyelenggara' => 'Kejuaraan Adiwira Taekwondo Championship Piala Wali Kota Yogyakarta ke XIII',
                'nama_lomba' => 'Kyorugi Junior U 78 Putra',
                'tingkat' => 'Provinsi',
                'peringkat' => 'Juara 1',
                'tanggal_lomba' => now()->subDays(12)->toDateString(),
                'catatan' => 'Meraih medali emas pada nomor Kyorugi Junior putra.',
            ],
            [
                'kategori_lomba' => 'OSN',
                'penyelenggara_tipe' => 'dinas_pendidikan',
                'nama_penyelenggara' => 'Dinas Pendidikan Kabupaten Gunungkidul',
                'nama_lomba' => 'OSN Matematika',
                'tingkat' => 'Kabupaten',
                'peringkat' => 'Juara 1',
                'tanggal_lomba' => now()->subDays(28)->toDateString(),
                'catatan' => 'Lolos seleksi menuju OSN tingkat Provinsi DIY.',
            ],
            [
                'kategori_lomba' => 'OSN',
                'penyelenggara_tipe' => 'dinas_pendidikan',
                'nama_penyelenggara' => 'Dinas Pendidikan Pemuda dan Olahraga DIY',
                'nama_lomba' => 'OSN Ilmu Pengetahuan Alam (IPA)',
                'tingkat' => 'Provinsi',
                'peringkat' => 'Juara 2',
                'tanggal_lomba' => now()->subDays(35)->toDateString(),
                'catatan' => 'Peraih medali perak bidang IPA terpadu.',
            ],
            [
                'kategori_lomba' => 'O2SN',
                'penyelenggara_tipe' => 'dinas_pendidikan',
                'nama_penyelenggara' => 'Dinas Pendidikan Kabupaten Gunungkidul',
                'nama_lomba' => 'Atletik Lari 100 Meter Putra',
                'tingkat' => 'Kabupaten',
                'peringkat' => 'Juara 1',
                'tanggal_lomba' => now()->subDays(41)->toDateString(),
                'catatan' => 'Catatan waktu terbaik tingkat kabupaten.',
            ],
            [
                'kategori_lomba' => 'O2SN',
                'penyelenggara_tipe' => 'dinas_pendidikan',
                'nama_penyelenggara' => 'Dinas Pendidikan Pemuda dan Olahraga DIY',
                'nama_lomba' => 'Bulutangkis Tunggal Putri',
                'tingkat' => 'Provinsi',
                'peringkat' => 'Juara 3',
                'tanggal_lomba' => now()->subDays(49)->toDateString(),
                'catatan' => 'Meraih medali perunggu tingkat provinsi.',
            ],
            [
                'kategori_lomba' => 'FLSN',
                'penyelenggara_tipe' => 'dinas_pendidikan',
                'nama_penyelenggara' => 'Dinas Pendidikan Kabupaten Gunungkidul',
                'nama_lomba' => 'Festival Tari Tradisional Yogyakarta',
                'tingkat' => 'Kabupaten',
                'peringkat' => 'Juara 1',
                'tanggal_lomba' => now()->subDays(54)->toDateString(),
                'catatan' => 'Membawakan garapan tari kreasi bernuansa klasik Yogyakarta.',
            ],
            [
                'kategori_lomba' => 'FL2SN',
                'penyelenggara_tipe' => 'dinas_pendidikan',
                'nama_penyelenggara' => 'Balai Pengembangan Talenta Indonesia (Kemendikdasmen)',
                'nama_lomba' => 'Cipta & Baca Puisi',
                'tingkat' => 'Nasional',
                'peringkat' => 'Juara 2',
                'tanggal_lomba' => now()->subDays(62)->toDateString(),
                'catatan' => 'Finalis nasional dengan penampilan terbaik kategori ekspresi.',
            ],
            [
                'kategori_lomba' => 'FL2SN',
                'penyelenggara_tipe' => 'dinas_pendidikan',
                'nama_penyelenggara' => 'Dinas Pendidikan Pemuda dan Olahraga DIY',
                'nama_lomba' => 'Seni Lukis Poster Digital',
                'tingkat' => 'Provinsi',
                'peringkat' => 'Juara 3',
                'tanggal_lomba' => now()->subDays(70)->toDateString(),
                'catatan' => 'Karya poster edukasi lingkungan terbaik ketiga.',
            ],
            [
                'kategori_lomba' => 'Luar Dinas',
                'penyelenggara_tipe' => 'luar_dinas',
                'nama_penyelenggara' => 'Universitas Gadjah Mada (UGM Science Expo)',
                'nama_lomba' => 'Robotika & IoT Pelajar',
                'tingkat' => 'Nasional',
                'peringkat' => 'Harapan 1',
                'tanggal_lomba' => now()->subDays(80)->toDateString(),
                'catatan' => 'Inovasi alat pemantau kualitas udara sekolah.',
            ],
            [
                'kategori_lomba' => 'OSN',
                'penyelenggara_tipe' => 'dinas_pendidikan',
                'nama_penyelenggara' => 'Dinas Pendidikan Kabupaten Gunungkidul',
                'nama_lomba' => 'OSN Ilmu Pengetahuan Sosial (IPS)',
                'tingkat' => 'Kabupaten',
                'peringkat' => 'Juara 2',
                'tanggal_lomba' => now()->subDays(92)->toDateString(),
                'catatan' => 'Penguasaan materi sejarah dan geografi sangat baik.',
            ],
        ];

        $count = 0;
        foreach ($records as $index => $record) {
            $siswa = $siswaList[$index % $siswaList->count()];

            PrestasiSiswa::query()->updateOrCreate(
                [
                    'siswa_id' => $siswa->id,
                    'nama_lomba' => $record['nama_lomba'],
                    'tahun_pelajaran' => $academicYear,
                ],
                [
                    'kelas_id' => $siswa->kelas_id,
                    'pencatat_id' => $pencatat?->id,
                    'semester' => $semester,
                    'kategori_lomba' => $record['kategori_lomba'],
                    'penyelenggara_tipe' => $record['penyelenggara_tipe'],
                    'nama_penyelenggara' => $record['nama_penyelenggara'],
                    'tingkat' => $record['tingkat'],
                    'peringkat' => $record['peringkat'],
                    'tanggal_lomba' => $record['tanggal_lomba'],
                    'catatan' => $record['catatan'],
                    'tampil_di_ortu' => true,
                ]
            );
            $count++;
        }

        $this->command?->info("PrestasiSiswaSeeder selesai: {$count} data prestasi siswa.");
    }
}
