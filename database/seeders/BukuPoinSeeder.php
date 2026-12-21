<?php

namespace Database\Seeders;

use App\Models\CatatanPoinSiswa;
use App\Models\KolaborasiOrtu;
use App\Models\User;
use Illuminate\Database\Seeder;

class BukuPoinSeeder extends Seeder
{
    /**
     * Seed contoh Buku Catatan Perilaku & Restitusi Siswa (Disiplin Positif - Kurikulum Merdeka)
     * lengkap dengan kategori masalah, tingkat kasus (ringan/sedang/berat), evaluasi KS,
     * dan kolaborasi orang tua/wali.
     */
    public function run(): void
    {
        $guruMapel = User::where('role', 'guru')->where('is_bk', false)->where('is_active', true)->orderBy('id')->first()
            ?? User::where('role', 'admin')->first();
        $guruBk = User::where('role', 'guru')->where('is_bk', true)->where('is_active', true)->first()
            ?? $guruMapel;
        $ks = User::where('role', 'kepala_sekolah')->where('is_active', true)->first()
            ?? User::where('role', 'admin')->first();

        $students = User::where('role', 'siswa')
            ->where('is_active', true)
            ->whereNotNull('kelas_id')
            ->orderBy('kelas_id')
            ->orderBy('id')
            ->take(4)
            ->get();

        if (! $guruMapel || $students->isEmpty()) {
            $this->command?->warn('Tidak ada guru/siswa aktif untuk di-seed.');

            return;
        }

        $s1 = $students[0];
        $s2 = $students[1] ?? $s1;
        $s3 = $students[2] ?? $s1;
        $s4 = $students[3] ?? $s2;

        $samples = [
            [
                'siswa' => $s1,
                'pencatat' => $guruMapel,
                'kategori_masalah' => 'Kedisiplinan',
                'tingkat_kasus' => 'ringan',
                'judul' => 'Terlambat masuk kelas 15 menit setelah jam istirahat',
                'keterangan' => 'Masuk saat kegiatan inti pelajaran sudah berlangsung.',
                'keyakinan_kelas' => 'Menghargai waktu & tanggung jawab.',
                'alasan_validasi' => 'Lupa melihat jam karena mengobrol dengan teman di kantin.',
                'solusi_komitmen' => 'Akan langsung kembali ke kelas saat bel berbunyi dan merangkum materi yang tertinggal.',
                'langkah_pencegahan' => 'Memperhatikan bel masuk istirahat bersama teman sebangku.',
                'status_restitusi' => 'selesai',
                'days_ago' => 6,
                'evaluasi_pimpinan' => null,
            ],
            [
                'siswa' => $s1,
                'pencatat' => $guruMapel,
                'kategori_masalah' => 'Sikap & Etika',
                'tingkat_kasus' => 'ringan',
                'judul' => 'Gaduh di kelas saat penjelasan materi',
                'keterangan' => 'Berbicara keras bersama teman belakang ketika guru menjelaskan.',
                'keyakinan_kelas' => 'Saling menghormati hak belajar teman.',
                'alasan_validasi' => 'Merasa jenuh dan belum paham tugas yang diberikan.',
                'solusi_komitmen' => 'Meminta izin bertanya bila belum paham dan menjaga ketenangan kelas.',
                'langkah_pencegahan' => 'Pindah duduk sementara lebih dekat ke papan tulis.',
                'status_restitusi' => 'dalam_pemantauan',
                'days_ago' => 2,
                'evaluasi_pimpinan' => null,
            ],
            [
                'siswa' => $s2,
                'pencatat' => $guruBk,
                'kategori_masalah' => 'Kehadiran',
                'tingkat_kasus' => 'sedang',
                'judul' => 'Membolos jam pelajaran ke-5 dan ke-6',
                'keterangan' => 'Tidak kembali ke kelas setelah izin ke kamar mandi.',
                'keyakinan_kelas' => 'Kejujuran & tanggung jawab sebagai pelajar.',
                'alasan_validasi' => 'Merasa takut karena belum menyelesaikan tugas kelompok.',
                'solusi_komitmen' => 'Menyelesaikan tugas tertinggal dengan pendampingan guru mapel.',
                'langkah_pencegahan' => 'Segera berkomunikasi dengan wali kelas/BK bila mengalami kesulitan tugas.',
                'status_restitusi' => 'dalam_pemantauan',
                'days_ago' => 4,
                'evaluasi_pimpinan' => 'Pantau kehadiran selama 2 minggu ke depan bersama wali kelas.',
            ],
            [
                'siswa' => $s3,
                'pencatat' => $guruBk,
                'kategori_masalah' => 'Keamanan & Ketertiban',
                'tingkat_kasus' => 'berat',
                'judul' => 'Perundungan (bullying) verbal terhadap teman sekelas',
                'keterangan' => 'Mengejek teman di depan kelas saat jam istirahat hingga membuat teman menangis.',
                'keyakinan_kelas' => 'Menjaga keamanan, empati, dan saling menghargai.',
                'alasan_validasi' => 'Ingin mencari perhatian teman-teman dan terbawa emosi.',
                'solusi_komitmen' => 'Meminta maaf secara tulus dan membangun kerja sama positif dalam kelompok belajar.',
                'langkah_pencegahan' => 'Mengikuti sesi konseling lanjutan bersama Guru BK dan orang tua.',
                'status_restitusi' => 'perlu_tindak_lanjut',
                'days_ago' => 1,
                'evaluasi_pimpinan' => 'Segera jadwalkan pertemuan bersama orang tua dan wali kelas untuk pembinaan intensif.',
            ],
            [
                'siswa' => $s4,
                'pencatat' => $guruMapel,
                'jenis' => 'pelanggaran',
                'kategori_masalah' => 'Kerapian',
                'tingkat_kasus' => 'ringan',
                'judul' => 'Atribut / seragam tidak lengkap',
                'keterangan' => 'Tidak memakai dasi dan ikat pinggang saat apel pagi.',
                'keyakinan_kelas' => 'Disiplin dan kerapian sebagai warga sekolah.',
                'alasan_validasi' => 'Terburu-buru berangkat karena bangun kesiangan.',
                'solusi_komitmen' => 'Menyiapkan perlengkapan seragam sejak malam hari.',
                'langkah_pencegahan' => 'Mengecek kelengkapan seragam sebelum berangkat sekolah.',
                'status_restitusi' => 'selesai',
                'days_ago' => 3,
                'evaluasi_pimpinan' => null,
            ],
            [
                'siswa' => $s1,
                'pencatat' => $guruMapel,
                'jenis' => 'reward',
                'kategori_masalah' => 'Sikap & Karakter',
                'tingkat_kasus' => 'ringan',
                'judul' => 'Mengembalikan barang temuan dengan jujur',
                'keterangan' => 'Menemukan dompet di lapangan dan menyerahkannya ke ruang guru.',
                'keyakinan_kelas' => null,
                'alasan_validasi' => null,
                'solusi_komitmen' => 'Pujian / Apresiasi langsung',
                'langkah_pencegahan' => null,
                'status_restitusi' => 'selesai',
                'days_ago' => 1,
                'evaluasi_pimpinan' => null,
            ],
            [
                'siswa' => $s2,
                'pencatat' => $guruMapel,
                'jenis' => 'reward',
                'kategori_masalah' => 'Prestasi Non-Akademik',
                'tingkat_kasus' => 'ringan',
                'judul' => 'Juara 2 lomba pidato Bahasa Indonesia tingkat sekolah',
                'keterangan' => 'Menjadi perwakilan kelas pada kegiatan bulan bahasa.',
                'keyakinan_kelas' => null,
                'alasan_validasi' => null,
                'solusi_komitmen' => 'Sertifikat / Piagam penghargaan',
                'langkah_pencegahan' => null,
                'status_restitusi' => 'selesai',
                'days_ago' => 2,
                'evaluasi_pimpinan' => null,
            ],
        ];

        $savedCatatan = [];
        foreach ($samples as $item) {
            $tanggal = now()->subDays($item['days_ago'])->toDateString();

            $savedCatatan[] = CatatanPoinSiswa::firstOrCreate(
                [
                    'siswa_id' => $item['siswa']->id,
                    'judul' => $item['judul'],
                    'tanggal' => $tanggal,
                ],
                [
                    'kelas_id' => $item['siswa']->kelas_id,
                    'master_poin_id' => null,
                    'pencatat_id' => $item['pencatat']->id,
                    'jenis' => $item['jenis'] ?? 'pelanggaran',
                    'kategori_masalah' => $item['kategori_masalah'],
                    'tingkat_kasus' => $item['tingkat_kasus'],
                    'poin' => 0,
                    'keterangan' => $item['keterangan'],
                    'keyakinan_kelas' => $item['keyakinan_kelas'],
                    'alasan_validasi' => $item['alasan_validasi'],
                    'solusi_komitmen' => $item['solusi_komitmen'],
                    'langkah_pencegahan' => $item['langkah_pencegahan'],
                    'status_restitusi' => $item['status_restitusi'],
                    'evaluasi_pimpinan' => $item['evaluasi_pimpinan'],
                    'evaluasi_by' => $item['evaluasi_pimpinan'] ? $ks?->id : null,
                    'evaluasi_at' => $item['evaluasi_pimpinan'] ? now() : null,
                    'status' => 'aktif',
                    'tampil_di_ortu' => true,
                ]
            );
        }

        // Contoh Kolaborasi Orang Tua / Wali (Sheet 5 Workbook)
        $kolaborasiSamples = [
            [
                'siswa' => $s3,
                'catatan_poin_id' => $savedCatatan[3]->id ?? null,
                'pencatat' => $guruBk,
                'tanggal' => now()->subDay()->toDateString(),
                'bentuk_komunikasi' => 'tatap_muka',
                'poin_diskusi' => 'Membahas kejadian perundungan verbal dan pendampingan emosi siswa di sekolah maupun di rumah.',
                'kesepakatan' => 'Orang tua memantau pergaulan serta mengingatkan sikap saling menghargai setiap hari.',
            ],
            [
                'siswa' => $s2,
                'catatan_poin_id' => $savedCatatan[2]->id ?? null,
                'pencatat' => $guruBk,
                'tanggal' => now()->subDays(3)->toDateString(),
                'bentuk_komunikasi' => 'wa',
                'poin_diskusi' => 'Konfirmasi ketidakhadiran siswa pada jam ke-5 dan ke-6 serta kendala tugas kelompok.',
                'kesepakatan' => 'Orang tua membantu memastikan jadwal belajar malam agar tugas selesai tepat waktu.',
            ],
        ];

        foreach ($kolaborasiSamples as $k) {
            KolaborasiOrtu::firstOrCreate(
                [
                    'siswa_id' => $k['siswa']->id,
                    'tanggal' => $k['tanggal'],
                    'bentuk_komunikasi' => $k['bentuk_komunikasi'],
                    'poin_diskusi' => $k['poin_diskusi'],
                ],
                [
                    'kelas_id' => $k['siswa']->kelas_id,
                    'catatan_poin_id' => $k['catatan_poin_id'],
                    'pencatat_id' => $k['pencatat']->id,
                    'kesepakatan' => $k['kesepakatan'],
                ]
            );
        }

        $this->command?->info('BukuPoinSeeder selesai: '.count($samples).' catatan restitusi & '.count($kolaborasiSamples).' kolaborasi orang tua.');
    }
}
