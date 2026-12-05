<?php

namespace Database\Seeders;

use App\Models\KategoriSoal;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\SoalOpsi;
use App\Models\Ujian;
use App\Models\UjianSoal;
use App\Models\User;
use App\Services\ExamQuestionCache;
use Illuminate\Database\Seeder;

class PenjodohanSoalSeeder extends Seeder
{
    /**
     * Seed authentic "penjodohan" (matching pairs + distractors) questions
     * across all 15 subjects and attach them to active/existing exams.
     */
    public function run(): void
    {
        $items = [
            'MTK' => [
                'pertanyaan' => 'Pasangkan setiap fungsi matematika di kolom kiri dengan turunan pertamanya ($f\'(x)$) yang tepat di kolom kanan!',
                'poin' => 20,
                'pembahasan' => 'Gunakan aturan turunan pangkat dan trigonometri dasar: $\\frac{d}{dx}(x^n) = nx^{n-1}$, $\\frac{d}{dx}(\\sin x) = \\cos x$, $\\frac{d}{dx}(\\cos x) = -\\sin x$, dan $\\frac{d}{dx}(e^{2x}) = 2e^{2x}$.',
                'pairs' => [
                    ['$f(x) = x^3 + 4x$', '$3x^2 + 4$'],
                    ['$f(x) = \\sin(2x)$', '$2\\cos(2x)$'],
                    ['$f(x) = e^{2x}$', '$2e^{2x}$'],
                    ['$f(x) = \\ln(x)$', '$\\frac{1}{x}$'],
                ],
                'distractors' => [
                    '$-2\\sin(2x)$',
                ],
            ],
            'FIS' => [
                'pertanyaan' => 'Jodohkan besaran fisika di kolom kiri dengan satuan SI (Sistem Internasional) yang sesuai di kolom kanan!',
                'poin' => 20,
                'pembahasan' => 'Satuan SI: Gaya = Newton ($\text{N}$), Energi/Usaha = Joule ($\text{J}$), Daya = Watt ($\text{W}$), dan Tekanan = Pascal ($\text{Pa}$).',
                'pairs' => [
                    ['Gaya ($F$)', 'Newton ($\text{N}$)'],
                    ['Usaha & Energi ($W$)', 'Joule ($\text{J}$)'],
                    ['Daya Listrik ($P$)', 'Watt ($\text{W}$)'],
                    ['Tekanan ($p$)', 'Pascal ($\text{Pa}$)'],
                ],
                'distractors' => [
                    'Coulomb ($\text{C}$)',
                ],
            ],
            'KIM' => [
                'pertanyaan' => 'Pasangkan senyawa atau unsur kimia di kolom kiri dengan jenis ikatan atau sifat khasnya di kolom kanan!',
                'poin' => 20,
                'pembahasan' => '$\\text{NaCl}$ berikatan ionik, $\\text{H}_2\\text{O}$ berikatan kovalen polar dengan ikatan hidrogen, $\\text{CH}_4$ berikatan kovalen nonpolar simetris, dan $\\text{Fe}$ memiliki ikatan logam.',
                'pairs' => [
                    ['Natrium Klorida ($\\text{NaCl}$)', 'Ikatan Ionik'],
                    ['Air ($\\text{H}_2\\text{O}$)', 'Ikatan Kovalen Polar & Hidrogen'],
                    ['Metana ($\\text{CH}_4$)', 'Ikatan Kovalen Nonpolar'],
                    ['Besi ($\\text{Fe}$)', 'Ikatan Logam'],
                ],
                'distractors' => [
                    'Ikatan Van der Waals Murni',
                ],
            ],
            'BIN' => [
                'pertanyaan' => 'Pasangkan judul cerita rakyat Nusantara di kolom kiri dengan daerah asalnya yang tepat di kolom kanan!',
                'poin' => 20,
                'pembahasan' => 'Sangkuriang berasal dari Jawa Barat (Sunda), Malin Kundang dari Sumatera Barat (Minangkabau), Timun Mas dari Jawa Tengah, dan Danau Toba dari Sumatera Utara.',
                'pairs' => [
                    ['Legenda Sangkuriang & Tangkuban Perahu', 'Jawa Barat'],
                    ['Kisah Malin Kundang', 'Sumatera Barat'],
                    ['Dongeng Timun Mas', 'Jawa Tengah'],
                    ['Asal-Usul Danau Toba', 'Sumatera Utara'],
                ],
                'distractors' => [
                    'Kalimantan Timur',
                ],
            ],
            'FRA' => [
                'pertanyaan' => 'Associez les expressions françaises à gauche avec leur traduction indonésienne correcte à droite ! (Pasangkan ungkapan bahasa Prancis dengan artinya)',
                'poin' => 20,
                'pembahasan' => 'Bonjour = Selamat pagi/siang, Merci beaucoup = Terima kasih banyak, Excusez-moi = Permisi/Maaf, À bientôt = Sampai jumpa lagi.',
                'pairs' => [
                    ['Bonjour, comment allez-vous ?', 'Selamat pagi, apa kabar Anda?'],
                    ['Merci beaucoup', 'Terima kasih banyak'],
                    ['Excusez-moi', 'Permisi / Maaf'],
                    ['À bientôt', 'Sampai jumpa lagi'],
                ],
                'distractors' => [
                    'Selamat tidur nyenyak',
                ],
            ],
            'JAW' => [
                'pertanyaan' => 'Gathukna tembung Ngoko ing sisih kiwa karo tembung Krama Inggil ing sisih tengen kang trep!',
                'poin' => 20,
                'pembahasan' => 'Ing unggah-ungguhing basa Jawa: mangan -> dhahar, turu -> sare, lunga -> tindak, lan omah -> dalem.',
                'pairs' => [
                    ['Mangan', 'Dhahar'],
                    ['Turu', 'Sare'],
                    ['Lunga', 'Tindak'],
                    ['Omah', 'Dalem'],
                ],
                'distractors' => [
                    'Nyerat',
                ],
            ],
            'DEU' => [
                'pertanyaan' => 'Ordnen Sie die deutschen Begriffe links den richtigen Bedeutungen rechts zu! (Pasangkan kosakata Jerman dengan artinya)',
                'poin' => 20,
                'pembahasan' => 'die Schule = Sekolah, das Buch = Buku, der Lehrer = Guru laki-laki, das Wasser = Air.',
                'pairs' => [
                    ['die Schule', 'Sekolah'],
                    ['das Buch', 'Buku'],
                    ['der Lehrer', 'Guru (laki-laki)'],
                    ['das Wasser', 'Air'],
                ],
                'distractors' => [
                    'Jendela (das Fenster)',
                ],
            ],
            'JPN' => [
                'pertanyaan' => 'Pasangkan kosakata bahasa Jepang di kolom kiri dengan arti bahasa Indonesia yang tepat di kolom kanan!',
                'poin' => 20,
                'pembahasan' => '先生 (Sensei) = Guru, 学生 (Gakusei) = Siswa/Pelajar, 図書館 (Toshokan) = Perpustakaan, 日本語 (Nihongo) = Bahasa Jepang.',
                'pairs' => [
                    ['先生 (せんせい)', 'Guru / Pengajar'],
                    ['学生 (がくせい)', 'Siswa / Pelajar'],
                    ['図書館 (としょかん)', 'Perpustakaan'],
                    ['日本語 (にほんご)', 'Bahasa Jepang'],
                ],
                'distractors' => [
                    'Rumah Sakit (病院)',
                ],
            ],
            'BIO' => [
                'pertanyaan' => 'Pasangkan nama organel sel eukariotik di kolom kiri dengan fungsi utamanya di kolom kanan!',
                'poin' => 20,
                'pembahasan' => 'Mitokondria menghasilkan ATP lewat respirasi seluler, Ribosom menyintesis protein, Kloroplas tempat fotosintesis, dan Lisosom mencerna materi intraseluler.',
                'pairs' => [
                    ['Mitokondria', 'Respirasi seluler & penghasil ATP'],
                    ['Ribosom', 'Tempat sintesis protein'],
                    ['Kloroplas', 'Tempat berlangsungnya fotosintesis'],
                    ['Lisosom', 'Pencernaan intraseluler (enzim hidrolitik)'],
                ],
                'distractors' => [
                    'Pengaturan pembelahan kromosom (Sentriol)',
                ],
            ],
            'EKO' => [
                'pertanyaan' => 'Pasangkan jenis akun akuntansi di kolom kiri dengan klasifikasi saldo normalnya di kolom kanan!',
                'poin' => 20,
                'pembahasan' => 'Dalam persamaan dasar akuntansi: Harta (Kas) & Beban bersaldo normal Debit; sedangkan Utang, Pendapatan, dan Modal bersaldo normal Kredit.',
                'pairs' => [
                    ['Kas & Piutang Usaha', 'Aset (Saldo Normal: Debit)'],
                    ['Utang Usaha', 'Liabilitas (Saldo Normal: Kredit)'],
                    ['Modal Pemilik', 'Ekuitas (Saldo Normal: Kredit)'],
                    ['Beban Gaji', 'Beban (Saldo Normal: Debit)'],
                ],
                'distractors' => [
                    'Prive (Saldo Normal: Kredit)',
                ],
            ],
            'ING' => [
                'pertanyaan' => 'Match each English idiom or academic connector on the left with its correct meaning on the right!',
                'poin' => 20,
                'pembahasan' => 'Nevertheless = Namun demikian, Consequently = Akibatnya, In spite of = Meskipun, Furthermore = Selain itu / Lebih lanjut.',
                'pairs' => [
                    ['Nevertheless', 'Namun demikian (Kontras)'],
                    ['Consequently', 'Akibatnya / Oleh karena itu (Sebab-Akibat)'],
                    ['Furthermore', 'Selain itu / Terlebih lagi (Penambahan)'],
                    ['In spite of', 'Meskipun / Terlepas dari'],
                ],
                'distractors' => [
                    'Sebagai kesimpulan singkat (In brief)',
                ],
            ],
            'SEJ' => [
                'pertanyaan' => 'Pasangkan tokoh pergerakan nasional Indonesia di kolom kiri dengan peran atau organisasi bersejarahnya di kolom kanan!',
                'poin' => 20,
                'pembahasan' => 'Dr. Sutomo mendirikan Budi Utomo (1908), Ki Hajar Dewantara mendirikan Taman Siswa, H.O.S. Tjokroaminoto memimpin Sarekat Islam, dan Soekarno–Hatta memproklamasikan kemerdekaan RI.',
                'pairs' => [
                    ['Dr. Sutomo', 'Pendiri Budi Utomo (1908)'],
                    ['Ki Hajar Dewantara', 'Pendiri Perguruan Taman Siswa'],
                    ['H.O.S. Tjokroaminoto', 'Pemimpin Sarekat Islam'],
                    ['Ir. Soekarno', 'Proklamator & Presiden Pertama RI'],
                ],
                'distractors' => [
                    'Pendiri Perhimpunan Indonesia di Jakarta (1945)',
                ],
            ],
            'GEO' => [
                'pertanyaan' => 'Pasangkan komponen lapisan bumi dan fenomena geosfer di kolom kiri dengan penjelasannya di kolom kanan!',
                'poin' => 20,
                'pembahasan' => 'Litosfer = Lapisan kerak batuan bumi, Hidrosfer = Lapisan air, Atmosfer = Lapisan udara/gas pelindung bumi, dan Biosfer = Lapisan tempat makhluk hidup.',
                'pairs' => [
                    ['Litosfer', 'Lapisan kerak dan batuan penyusun bumi'],
                    ['Hidrosfer', 'Lapisan perairan di permukaan bumi'],
                    ['Atmosfer', 'Lapisan gas udara yang menyelimuti bumi'],
                    ['Biosfer', 'Lapisan ekosistem tempat makhluk hidup'],
                ],
                'distractors' => [
                    'Inti dalam bumi yang tersusun dari silikon cair',
                ],
            ],
            'SOS' => [
                'pertanyaan' => 'Pasangkan konsep interaksi dan mobilitas sosial di kolom kiri dengan contoh atau definisinya di kolom kanan!',
                'poin' => 20,
                'pembahasan' => 'Social Climbing = Mobilitas vertikal naik, Social Sinking = Mobilitas vertikal turun, Asimilasi = Peleburan budaya menjadi budaya baru, dan Akomodasi = Upaya meredakan konflik.',
                'pairs' => [
                    ['Social Climbing', 'Perpindahan status sosial ke tingkat lebih tinggi'],
                    ['Social Sinking', 'Penurunan status sosial ke tingkat lebih rendah'],
                    ['Asimilasi', 'Peleburan dua kebudayaan membentuk budaya baru'],
                    ['Akomodasi', 'Proses penyesuaian untuk meredakan pertentangan'],
                ],
                'distractors' => [
                    'Disintegrasi permanen antar lembaga hukum',
                ],
            ],
            'INF' => [
                'pertanyaan' => 'Pasangkan struktur data dan notasi algoritma di kolom kiri dengan karakteristik utamanya di kolom kanan!',
                'poin' => 20,
                'pembahasan' => 'Stack menganut LIFO (Last In First Out), Queue menganut FIFO (First In First Out), Binary Search berwaktu O(log n), dan Hash Table rata-rata pencarian O(1).',
                'pairs' => [
                    ['Stack (Tumpukan)', 'Prinsip LIFO (Last In, First Out)'],
                    ['Queue (Antrean)', 'Prinsip FIFO (First In, First Out)'],
                    ['Binary Search', 'Kompleksitas waktu $O(\\log n)$ pada data terurut'],
                    ['Hash Table', 'Pencarian kunci rata-rata $O(1)$'],
                ],
                'distractors' => [
                    'Pengurutan Bubble Sort selalu $O(\\log n)$',
                ],
            ],
        ];

        $mapels = MataPelajaran::all()->keyBy('kode');

        foreach ($items as $kode => $data) {
            $mapel = $mapels->get($kode);
            if (! $mapel) {
                continue;
            }

            $kategori = KategoriSoal::where('mata_pelajaran_id', $mapel->id)->orderBy('id')->first();
            $guruId = $kategori?->guru_id
                ?? Soal::where('mata_pelajaran_id', $mapel->id)->value('guru_id')
                ?? User::where('role', 'guru')->value('id');

            if (! $guruId) {
                continue;
            }

            $soal = Soal::firstOrCreate(
                [
                    'mata_pelajaran_id' => $mapel->id,
                    'tipe' => 'penjodohan',
                    'pertanyaan' => $data['pertanyaan'],
                ],
                [
                    'guru_id' => $guruId,
                    'kategori_soal_id' => $kategori?->id,
                    'poin' => $data['poin'],
                    'pembahasan' => $data['pembahasan'],
                ]
            );

            if ($soal->opsi()->count() === 0) {
                $urutan = 1;
                foreach ($data['pairs'] as $idx => [$left, $right]) {
                    SoalOpsi::create([
                        'soal_id' => $soal->id,
                        'label' => (string) ($idx + 1),
                        'teks' => $left,
                        'pair_teks' => $right,
                        'is_benar' => true,
                        'urutan' => $urutan++,
                    ]);
                }

                foreach ($data['distractors'] as $dIdx => $distractor) {
                    SoalOpsi::create([
                        'soal_id' => $soal->id,
                        'label' => 'P'.($dIdx + 1),
                        'teks' => '',
                        'pair_teks' => $distractor,
                        'is_benar' => false,
                        'urutan' => $urutan++,
                    ]);
                }
            }

            // Pasangkan ke setiap ujian milik mata pelajaran terkait agar semua 6 tipe soal muncul saat ujian
            $ujians = Ujian::where('mata_pelajaran_id', $mapel->id)->get();
            foreach ($ujians as $ujian) {
                $alreadyAttached = UjianSoal::where('ujian_id', $ujian->id)
                    ->where('soal_id', $soal->id)
                    ->exists();

                if (! $alreadyAttached) {
                    $maxUrutan = (int) UjianSoal::where('ujian_id', $ujian->id)->max('urutan');
                    UjianSoal::create([
                        'ujian_id' => $ujian->id,
                        'soal_id' => $soal->id,
                        'urutan' => $maxUrutan + 1,
                        'poin_override' => $data['poin'],
                    ]);
                    ExamQuestionCache::forgetUjian($ujian->id);
                }
            }
        }
    }
}
