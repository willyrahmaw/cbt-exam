<?php

namespace Database\Seeders;

use App\Models\CatatanPoinSiswa;
use App\Models\CbtSetting;
use App\Models\MasterPoinSiswa;
use App\Models\User;
use Illuminate\Database\Seeder;

class BukuPoinSeeder extends Seeder
{
    public function run(): void
    {
        // Default ambang batas peringatan SP (dapat diubah Admin di /admin/master-poin)
        if (CbtSetting::get('poin_threshold_sp1') === null) {
            CbtSetting::set('poin_threshold_sp1', 25, 'buku_poin', 'integer');
        }
        if (CbtSetting::get('poin_threshold_sp2') === null) {
            CbtSetting::set('poin_threshold_sp2', 50, 'buku_poin', 'integer');
        }
        if (CbtSetting::get('poin_threshold_sp3') === null) {
            CbtSetting::set('poin_threshold_sp3', 75, 'buku_poin', 'integer');
        }

        $masters = [
            // Pelanggaran
            ['kode' => 'P-01', 'jenis' => 'pelanggaran', 'kategori' => 'Kedisiplinan', 'nama' => 'Terlambat masuk sekolah > 15 menit', 'poin' => 5],
            ['kode' => 'P-02', 'jenis' => 'pelanggaran', 'kategori' => 'Kerapian', 'nama' => 'Atribut / seragam tidak lengkap', 'poin' => 5],
            ['kode' => 'P-03', 'jenis' => 'pelanggaran', 'kategori' => 'Kedisiplinan', 'nama' => 'Tidak masuk tanpa keterangan (Alpa)', 'poin' => 10],
            ['kode' => 'P-04', 'jenis' => 'pelanggaran', 'kategori' => 'Kedisiplinan', 'nama' => 'Membolos jam pelajaran', 'poin' => 15],
            ['kode' => 'P-05', 'jenis' => 'pelanggaran', 'kategori' => 'Sikap & Etika', 'nama' => 'Berkata tidak sopan kepada guru / teman', 'poin' => 20],
            ['kode' => 'P-06', 'jenis' => 'pelanggaran', 'kategori' => 'Kedisiplinan', 'nama' => 'Membawa / menggunakan HP tanpa izin saat KBM', 'poin' => 10],
            ['kode' => 'P-07', 'jenis' => 'pelanggaran', 'kategori' => 'Sikap & Etika', 'nama' => 'Perkelahian / perundungan (bullying)', 'poin' => 50],
            ['kode' => 'P-08', 'jenis' => 'pelanggaran', 'kategori' => 'Kedisiplinan', 'nama' => 'Merokok di lingkungan sekolah', 'poin' => 50],
            // Reward / Prestasi
            ['kode' => 'R-01', 'jenis' => 'reward', 'kategori' => 'Kedisiplinan', 'nama' => 'Kehadiran penuh 1 bulan tanpa alpa', 'poin' => 10],
            ['kode' => 'R-02', 'jenis' => 'reward', 'kategori' => 'Sosial & Kepedulian', 'nama' => 'Membantu guru / kegiatan sekolah secara aktif', 'poin' => 5],
            ['kode' => 'R-03', 'jenis' => 'reward', 'kategori' => 'Sosial & Kepedulian', 'nama' => 'Mengembalikan barang temuan dengan jujur', 'poin' => 10],
            ['kode' => 'R-04', 'jenis' => 'reward', 'kategori' => 'Prestasi', 'nama' => 'Juara lomba tingkat sekolah / kecamatan', 'poin' => 15],
            ['kode' => 'R-05', 'jenis' => 'reward', 'kategori' => 'Prestasi', 'nama' => 'Juara lomba tingkat kabupaten / provinsi', 'poin' => 25],
            ['kode' => 'R-06', 'jenis' => 'reward', 'kategori' => 'Akademik', 'nama' => 'Menjadi tutor sebaya / membantu teman belajar', 'poin' => 10],
        ];

        $masterMap = [];
        foreach ($masters as $m) {
            $masterMap[$m['kode']] = MasterPoinSiswa::firstOrCreate(
                ['kode' => $m['kode']],
                array_merge($m, ['is_active' => true])
            );
        }

        $guru = User::where('role', 'guru')->where('is_active', true)->orderBy('id')->first()
            ?? User::where('role', 'admin')->first();
        $students = User::where('role', 'siswa')
            ->where('is_active', true)
            ->whereNotNull('kelas_id')
            ->orderBy('kelas_id')
            ->orderBy('id')
            ->take(3)
            ->get();

        if (! $guru || $students->isEmpty()) {
            $this->command?->info('BukuPoinSeeder selesai (master poin saja).');

            return;
        }

        // Contoh transaksi agar peringatan SP 1 & SP 2 serta reward langsung terlihat
        $samples = [
            // Siswa 1: total pelanggaran 55 (SP 2), reward 10
            ['siswa' => $students[0], 'kode' => 'P-01', 'days_ago' => 6, 'ket' => 'Terlambat 20 menit karena bangun kesiangan.'],
            ['siswa' => $students[0], 'kode' => 'P-07', 'days_ago' => 3, 'ket' => 'Terlibat perselisihan di kantin saat istirahat.'],
            ['siswa' => $students[0], 'kode' => 'R-02', 'days_ago' => 1, 'ket' => 'Membantu merapikan kursi ruang kelas setelah acara.'],
            ['siswa' => $students[0], 'kode' => 'R-02', 'days_ago' => 2, 'ket' => 'Aktif menjadi petugas piket kebersihan.'],
        ];

        if (isset($students[1])) {
            // Siswa 2: total pelanggaran 25 (SP 1), reward 15
            $samples[] = ['siswa' => $students[1], 'kode' => 'P-03', 'days_ago' => 5, 'ket' => 'Tidak hadir tanpa surat izin orang tua.'];
            $samples[] = ['siswa' => $students[1], 'kode' => 'P-04', 'days_ago' => 2, 'ket' => 'Tidak masuk jam ke-5 dan ke-6.'];
            $samples[] = ['siswa' => $students[1], 'kode' => 'R-04', 'days_ago' => 1, 'ket' => 'Juara 2 lomba pidato Bahasa Indonesia tingkat sekolah.'];
        }

        if (isset($students[2])) {
            // Siswa 3: aman (0 pelanggaran), reward 20
            $samples[] = ['siswa' => $students[2], 'kode' => 'R-01', 'days_ago' => 4, 'ket' => 'Kehadiran sangat baik bulan ini.'];
            $samples[] = ['siswa' => $students[2], 'kode' => 'R-03', 'days_ago' => 2, 'ket' => 'Menemukan dan menyerahkan dompet ke ruang guru.'];
        }

        foreach ($samples as $s) {
            $item = $masterMap[$s['kode']] ?? null;
            if (! $item) {
                continue;
            }
            $tanggal = now()->subDays($s['days_ago'])->toDateString();

            CatatanPoinSiswa::firstOrCreate(
                [
                    'siswa_id' => $s['siswa']->id,
                    'master_poin_id' => $item->id,
                    'tanggal' => $tanggal,
                    'keterangan' => $s['ket'],
                ],
                [
                    'kelas_id' => $s['siswa']->kelas_id,
                    'pencatat_id' => $guru->id,
                    'jenis' => $item->jenis,
                    'judul' => $item->nama,
                    'poin' => $item->poin,
                    'status' => 'aktif',
                    'tampil_di_ortu' => true,
                ]
            );
        }

        $this->command?->info('BukuPoinSeeder selesai: '.count($masters).' master poin & '.count($samples).' contoh catatan poin.');
    }
}
