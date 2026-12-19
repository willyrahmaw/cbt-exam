<?php

namespace Database\Seeders;

use App\Enums\KategoriEvaluasi;
use App\Models\KategoriSoal;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\SoalOpsi;
use App\Models\Ujian;
use App\Models\User;
use App\Models\Wacana;
use Illuminate\Database\Seeder;

class WacanaUjianSeeder extends Seeder
{
    public function run(): void
    {
        $guru = User::where('email', 'guru.matematika@cbt.com')->first()
            ?? User::where('role', 'guru')->first()
            ?? User::where('role', 'admin')->first();

        $mapel = MataPelajaran::where('kode', 'BIN')->first()
            ?? MataPelajaran::where('is_active', true)->first();

        if (! $guru || ! $mapel) {
            return;
        }

        $paket = KategoriSoal::firstOrCreate(
            [
                'guru_id' => $guru->id,
                'mata_pelajaran_id' => $mapel->id,
                'nama' => 'Paket Literasi Wacana Terpadu',
            ],
            [
                'kategori_evaluasi' => KategoriEvaluasi::AsesmenLingkupMateri->value,
                'deskripsi' => 'Kumpulan soal berbasis wacana terpadu multisoal.',
            ]
        );

        $wacana = Wacana::firstOrCreate(
            [
                'guru_id' => $guru->id,
                'mata_pelajaran_id' => $mapel->id,
                'judul' => 'Ekonomi Sirkular dan Pengelolaan Sampah Perkotaan',
            ],
            [
                'kategori_soal_id' => $paket->id,
                'konten' => implode("\n\n", [
                    'Pertumbuhan penduduk di wilayah perkotaan berdampak langsung pada peningkatan volume sampah rumah tangga dan industri. Selama puluhan tahun, sebagian besar kota masih mengandalkan model ekonomi linear, yakni ambil-pakai-buang. Model ini menimbulkan tekanan berat terhadap tempat pembuangan akhir (TPA) sekaligus mempercepat pencemaran tanah dan air.',
                    'Sebagai solusi jangka panjang, berbagai pemerintah daerah mulai menerapkan konsep ekonomi sirkular. Dalam pendekatan ini, sampah tidak lagi dipandang sebagai limbah akhir, melainkan sumber daya yang dapat dipilah, didaur ulang, dan dimanfaatkan kembali menjadi produk bernilai ekonomi, seperti kompos organik, bahan baku plastik daur ulang, serta energi listrik berbasis biomassa.',
                    'Keberhasilan ekonomi sirkular menuntut kolaborasi tiga pihak utama: warga yang disiplin memilah sampah dari rumah, industri yang mendesain kemasan ramah lingkungan, serta pemerintah yang menyediakan infrastruktur bank sampah dan insentif daur ulang. Apabila ketiga unsur tersebut berjalan serempak, beban TPA dapat ditekan hingga 40 persen dalam lima tahun.',
                ]),
            ]
        );

        if ($wacana->soals()->count() === 0) {
            // Soal 1: Pilihan Ganda
            $soal1 = Soal::create([
                'guru_id' => $guru->id,
                'mata_pelajaran_id' => $mapel->id,
                'kategori_soal_id' => $paket->id,
                'wacana_id' => $wacana->id,
                'wacana_urutan' => 1,
                'tipe' => 'pilihan_ganda',
                'pertanyaan' => 'Berdasarkan wacana di atas, apa perbedaan utama antara model ekonomi linear dan ekonomi sirkular dalam pengelolaan sampah?',
                'poin' => 25,
                'pembahasan' => 'Ekonomi linear berakhir pada pembuangan (ambil-pakai-buang), sedangkan ekonomi sirkular memanfaatkan kembali sampah menjadi sumber daya bernilai.',
            ]);
            SoalOpsi::create(['soal_id' => $soal1->id, 'label' => 'A', 'teks' => 'Ekonomi linear berfokus pada daur ulang, sedangkan ekonomi sirkular membuang seluruh sampah ke TPA.', 'is_benar' => false, 'urutan' => 1]);
            SoalOpsi::create(['soal_id' => $soal1->id, 'label' => 'B', 'teks' => 'Ekonomi linear berhenti pada tahap pembuangan, sedangkan ekonomi sirkular mengolah kembali sampah menjadi sumber daya bernilai.', 'is_benar' => true, 'urutan' => 2]);
            SoalOpsi::create(['soal_id' => $soal1->id, 'label' => 'C', 'teks' => 'Ekonomi sirkular hanya melibatkan pemerintah daerah tanpa peran warga.', 'is_benar' => false, 'urutan' => 3]);
            SoalOpsi::create(['soal_id' => $soal1->id, 'label' => 'D', 'teks' => 'Keduanya sama-sama mengandalkan perluasan lahan TPA setiap tahun.', 'is_benar' => false, 'urutan' => 4]);

            // Soal 2: PG Kompleks
            $soal2 = Soal::create([
                'guru_id' => $guru->id,
                'mata_pelajaran_id' => $mapel->id,
                'kategori_soal_id' => $paket->id,
                'wacana_id' => $wacana->id,
                'wacana_urutan' => 2,
                'tipe' => 'pilihan_ganda_kompleks',
                'pertanyaan' => 'Manakah hasil pemanfaatan kembali sampah yang disebutkan dalam bacaan? (Pilih semua yang benar)',
                'poin' => 25,
                'pembahasan' => 'Paragraf kedua menyebutkan kompos organik, bahan baku plastik daur ulang, dan energi listrik berbasis biomassa.',
            ]);
            SoalOpsi::create(['soal_id' => $soal2->id, 'label' => 'A', 'teks' => 'Kompos organik', 'is_benar' => true, 'urutan' => 1]);
            SoalOpsi::create(['soal_id' => $soal2->id, 'label' => 'B', 'teks' => 'Bahan bakar nuklir', 'is_benar' => false, 'urutan' => 2]);
            SoalOpsi::create(['soal_id' => $soal2->id, 'label' => 'C', 'teks' => 'Energi listrik berbasis biomassa', 'is_benar' => true, 'urutan' => 3]);
            SoalOpsi::create(['soal_id' => $soal2->id, 'label' => 'D', 'teks' => 'Bahan baku plastik daur ulang', 'is_benar' => true, 'urutan' => 4]);

            // Soal 3: Benar / Salah
            $soal3 = Soal::create([
                'guru_id' => $guru->id,
                'mata_pelajaran_id' => $mapel->id,
                'kategori_soal_id' => $paket->id,
                'wacana_id' => $wacana->id,
                'wacana_urutan' => 3,
                'tipe' => 'benar_salah',
                'pertanyaan' => 'Kolaborasi antara warga, industri, dan pemerintah diproyeksikan mampu menekan beban TPA hingga 40 persen dalam lima tahun.',
                'poin' => 25,
                'pembahasan' => 'Sesuai kalimat terakhir paragraf ketiga pada bacaan.',
            ]);
            SoalOpsi::create(['soal_id' => $soal3->id, 'label' => 'Benar', 'teks' => 'Benar', 'is_benar' => true, 'urutan' => 1]);
            SoalOpsi::create(['soal_id' => $soal3->id, 'label' => 'Salah', 'teks' => 'Salah', 'is_benar' => false, 'urutan' => 2]);

            // Soal 4: Isian Singkat
            Soal::create([
                'guru_id' => $guru->id,
                'mata_pelajaran_id' => $mapel->id,
                'kategori_soal_id' => $paket->id,
                'wacana_id' => $wacana->id,
                'wacana_urutan' => 4,
                'tipe' => 'isian_singkat',
                'pertanyaan' => 'Istilah model ekonomi yang menganut pola ambil-pakai-buang dalam bacaan adalah ekonomi ...',
                'kunci_jawaban_singkat' => 'linear',
                'poin' => 25,
                'pembahasan' => 'Paragraf pertama menyebut model ekonomi linear (ambil-pakai-buang).',
            ]);
        }

        $ujian = Ujian::firstOrCreate(
            ['token' => 'WACANA1'],
            [
                'guru_id' => $guru->id,
                'mata_pelajaran_id' => $mapel->id,
                'judul' => 'Ujian Literasi Berbasis Wacana Terpadu',
                'kategori_evaluasi' => KategoriEvaluasi::AsesmenLingkupMateri->value,
                'deskripsi' => 'Simulasi ujian dengan panel Wacana Terpadu Multisoal.',
                'durasi_menit' => 60,
                'waktu_mulai' => now()->subHours(2),
                'waktu_selesai' => now()->addDays(7),
                'kkm' => 75,
                'acak_soal' => false,
                'acak_opsi' => true,
                'tampilkan_nilai' => true,
                'is_anti_cheat' => false,
                'is_active' => true,
            ]
        );

        $kelasIds = Kelas::pluck('id')->all();
        if (! empty($kelasIds)) {
            $ujian->kelas()->syncWithoutDetaching($kelasIds);
        }

        $syncSoal = [];
        foreach ($wacana->soals()->orderBy('wacana_urutan')->pluck('id') as $idx => $soalId) {
            $syncSoal[$soalId] = ['urutan' => $idx + 1];
        }
        if (! empty($syncSoal)) {
            $ujian->soals()->syncWithoutDetaching($syncSoal);
        }
    }
}
