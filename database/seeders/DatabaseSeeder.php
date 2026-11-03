<?php

namespace Database\Seeders;

use App\Models\CbtSetting;
use App\Models\ExamActivityLog;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\GuruMapel;
use App\Models\KategoriSoal;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\SoalOpsi;
use App\Models\Ujian;
use App\Models\UjianKelas;
use App\Models\UjianSoal;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with folklore characters and authentic curriculum questions.
     */
    public function run(): void
    {
        $defaultPassword = Hash::make('password');

        // 0. Konfigurasi Sistem CBT & Identitas Sekolah
        CbtSetting::set('school_name', 'SMA Negeri 1 CBT Unggulan', 'school', 'string');
        CbtSetting::set('academic_year', '2026/2027', 'school', 'string');
        CbtSetting::set('semester', 'Ganjil', 'school', 'string');
        CbtSetting::set('school_address', 'Jl. Pasundan No. 45, Kompleks Budaya Nusantara', 'school', 'text');
        CbtSetting::set('headmaster_name', 'Dewa Ruci, M.Pd.', 'school', 'string');
        CbtSetting::set('timezone', 'Asia/Jakarta', 'general', 'string');
        CbtSetting::set('enable_anti_cheat', true, 'exam', 'boolean');
        CbtSetting::set('max_violation_count', 3, 'exam', 'integer');

        // 1. Data Pengguna: Administrator (Tokoh Kerajaan Legendaris)
        $admin = User::firstOrCreate(
            ['email' => 'admin@cbt.com'],
            [
                'name' => 'Prabu Siliwangi (Administrator)',
                'password' => $defaultPassword,
                'role' => 'admin',
                'nomor_induk' => 'ADM001',
                'telepon' => '081234567890',
                'is_active' => true,
            ]
        );

        // 2. Data Rombel Kelas
        $kelasX = Kelas::firstOrCreate(
            ['nama' => 'X MIPA 1'],
            ['tingkat' => '10', 'deskripsi' => 'Kelas X Peminatan MIPA 1']
        );
        $kelasXI = Kelas::firstOrCreate(
            ['nama' => 'XI MIPA 1'],
            ['tingkat' => '11', 'deskripsi' => 'Kelas XI Peminatan MIPA 1']
        );
        $kelasXII = Kelas::firstOrCreate(
            ['nama' => 'XII MIPA 1'],
            ['tingkat' => '12', 'deskripsi' => 'Kelas XII Peminatan MIPA 1']
        );

        // 3. Data Mata Pelajaran
        $mapelMtk = MataPelajaran::firstOrCreate(
            ['kode' => 'MTK'],
            ['nama' => 'Matematika Terpadu', 'deskripsi' => 'Kalkulus, Aljabar, Geometri, dan Trigonometri']
        );
        $mapelFis = MataPelajaran::firstOrCreate(
            ['kode' => 'FIS'],
            ['nama' => 'Fisika Eksperimental', 'deskripsi' => 'Mekanika, Termodinamika, Gelombang, dan Listrik Magnet']
        );
        $mapelKim = MataPelajaran::firstOrCreate(
            ['kode' => 'KIM'],
            ['nama' => 'Kimia Analitik', 'deskripsi' => 'Stoikiometri, Ikatan Kimia, Termokimia, dan Redoks']
        );
        $mapelBin = MataPelajaran::firstOrCreate(
            ['kode' => 'BIN'],
            ['nama' => 'Bahasa & Sastra Indonesia', 'deskripsi' => 'Analisis Teks Cerita Rakyat, Dongeng Nusantara, dan Tata Bahasa']
        );
        $mapelFra = MataPelajaran::firstOrCreate(
            ['kode' => 'FRA'],
            ['nama' => 'Bahasa & Sastra Prancis', 'deskripsi' => 'Français Langue Étrangère - Grammaire, Vocabulaire, Culture, et Compréhension Écrite']
        );
        $mapelJaw = MataPelajaran::firstOrCreate(
            ['kode' => 'JAW'],
            ['nama' => 'Basa & Sastra Jawa', 'deskripsi' => 'Aksara Jawa Hanacaraka, Unggah-Ungguh Basa, lan Kasusastran Gagrag Anyar/Lawas']
        );
        $mapelDeu = MataPelajaran::firstOrCreate(
            ['kode' => 'DEU'],
            ['nama' => 'Bahasa & Sastra Jerman', 'deskripsi' => 'Deutsch als Fremdsprache - Grammatik, Wortschatz, Kultur, und Leseverständnis']
        );
        $mapelJpn = MataPelajaran::firstOrCreate(
            ['kode' => 'JPN'],
            ['nama' => 'Bahasa & Sastra Jepang', 'deskripsi' => 'Nihongo N5/N4 - Huruf Hiragana, Katakana, Kanji Dasar, Tata Bahasa (Bunpou), dan Dokkai']
        );

        // 4. Data Guru (Tokoh Dongeng & Legenda Bijak Nusantara)
        // Guru Matematika: Raden Panji Asmarabangun
        $guruMtk = User::firstOrCreate(
            ['email' => 'guru.matematika@cbt.com'],
            [
                'name' => 'Raden Panji Asmarabangun, M.Pd.',
                'password' => $defaultPassword,
                'role' => 'guru',
                'nomor_induk' => '198501012010011001',
                'telepon' => '081298765432',
                'is_active' => true,
            ]
        );
        GuruMapel::firstOrCreate(['guru_id' => $guruMtk->id, 'mata_pelajaran_id' => $mapelMtk->id, 'kelas_id' => $kelasX->id]);
        GuruMapel::firstOrCreate(['guru_id' => $guruMtk->id, 'mata_pelajaran_id' => $mapelMtk->id, 'kelas_id' => $kelasXI->id]);

        // Guru Fisika: Dayang Sumbi
        $guruFis = User::firstOrCreate(
            ['email' => 'guru.fisika@cbt.com'],
            [
                'name' => 'Dayang Sumbi, S.Si.',
                'password' => $defaultPassword,
                'role' => 'guru',
                'nomor_induk' => '198802022012012002',
                'telepon' => '081298765433',
                'is_active' => true,
            ]
        );
        GuruMapel::firstOrCreate(['guru_id' => $guruFis->id, 'mata_pelajaran_id' => $mapelFis->id, 'kelas_id' => $kelasX->id]);

        // Guru Kimia: Dewi Sri Pohaci
        $guruKim = User::firstOrCreate(
            ['email' => 'guru.kimia@cbt.com'],
            [
                'name' => 'Dewi Sri Pohaci, M.Sc.',
                'password' => $defaultPassword,
                'role' => 'guru',
                'nomor_induk' => '198203032008011003',
                'telepon' => '081298765434',
                'is_active' => true,
            ]
        );
        GuruMapel::firstOrCreate(['guru_id' => $guruKim->id, 'mata_pelajaran_id' => $mapelKim->id, 'kelas_id' => $kelasX->id]);

        // Guru Bahasa Indonesia: Patih Gajah Mada
        $guruBin = User::firstOrCreate(
            ['email' => 'guru.bahasa@cbt.com'],
            [
                'name' => 'Patih Gajah Mada, M.Pd.',
                'password' => $defaultPassword,
                'role' => 'guru',
                'nomor_induk' => '198004042005011004',
                'telepon' => '081298765435',
                'is_active' => true,
            ]
        );
        GuruMapel::firstOrCreate(['guru_id' => $guruBin->id, 'mata_pelajaran_id' => $mapelBin->id, 'kelas_id' => $kelasX->id]);

        // Guru Bahasa Prancis: Madame Antoinette Dewi
        $guruFra = User::firstOrCreate(
            ['email' => 'guru.prancis@cbt.com'],
            [
                'name' => 'Madame Antoinette Dewi, M.Pd.',
                'password' => $defaultPassword,
                'role' => 'guru',
                'nomor_induk' => '198705052014012005',
                'telepon' => '081298765436',
                'is_active' => true,
            ]
        );
        GuruMapel::firstOrCreate(['guru_id' => $guruFra->id, 'mata_pelajaran_id' => $mapelFra->id, 'kelas_id' => $kelasX->id]);
        GuruMapel::firstOrCreate(['guru_id' => $guruFra->id, 'mata_pelajaran_id' => $mapelFra->id, 'kelas_id' => $kelasXI->id]);

        // Guru Bahasa Jawa: Ki Ageng Suryomentaram
        $guruJaw = User::firstOrCreate(
            ['email' => 'guru.jawa@cbt.com'],
            [
                'name' => 'Ki Ageng Suryomentaram, S.Pd.',
                'password' => $defaultPassword,
                'role' => 'guru',
                'nomor_induk' => '198406062009011006',
                'telepon' => '081298765437',
                'is_active' => true,
            ]
        );
        GuruMapel::firstOrCreate(['guru_id' => $guruJaw->id, 'mata_pelajaran_id' => $mapelJaw->id, 'kelas_id' => $kelasX->id]);
        GuruMapel::firstOrCreate(['guru_id' => $guruJaw->id, 'mata_pelajaran_id' => $mapelJaw->id, 'kelas_id' => $kelasXI->id]);

        // Guru Bahasa Jerman: Herr Johann Bach
        $guruDeu = User::firstOrCreate(
            ['email' => 'guru.jerman@cbt.com'],
            [
                'name' => 'Herr Johann Bach, M.Pd.',
                'password' => $defaultPassword,
                'role' => 'guru',
                'nomor_induk' => '198607072011011007',
                'telepon' => '081298765438',
                'is_active' => true,
            ]
        );
        GuruMapel::firstOrCreate(['guru_id' => $guruDeu->id, 'mata_pelajaran_id' => $mapelDeu->id, 'kelas_id' => $kelasX->id]);
        GuruMapel::firstOrCreate(['guru_id' => $guruDeu->id, 'mata_pelajaran_id' => $mapelDeu->id, 'kelas_id' => $kelasXI->id]);

        // Guru Bahasa Jepang: Sensei Kenji Takahashi
        $guruJpn = User::firstOrCreate(
            ['email' => 'guru.jepang@cbt.com'],
            [
                'name' => 'Sensei Kenji Takahashi, M.Ed.',
                'password' => $defaultPassword,
                'role' => 'guru',
                'nomor_induk' => '198808082012011008',
                'telepon' => '081298765439',
                'is_active' => true,
            ]
        );
        GuruMapel::firstOrCreate(['guru_id' => $guruJpn->id, 'mata_pelajaran_id' => $mapelJpn->id, 'kelas_id' => $kelasX->id]);
        GuruMapel::firstOrCreate(['guru_id' => $guruJpn->id, 'mata_pelajaran_id' => $mapelJpn->id, 'kelas_id' => $kelasXI->id]);

        // 5. Data Siswa (Tokoh-tokoh Dongeng & Cerita Rakyat Nusantara)
        $siswaList = [
            ['name' => 'Sangkuriang', 'email' => 'siswa1@cbt.com', 'nomor_induk' => '0012345671', 'kelas_id' => $kelasX->id],
            ['name' => 'Timun Mas', 'email' => 'siswa2@cbt.com', 'nomor_induk' => '0012345672', 'kelas_id' => $kelasX->id],
            ['name' => 'Bawang Putih', 'email' => 'siswa3@cbt.com', 'nomor_induk' => '0012345673', 'kelas_id' => $kelasX->id],
            ['name' => 'Malin Kundang', 'email' => 'siswa4@cbt.com', 'nomor_induk' => '0012345674', 'kelas_id' => $kelasXI->id],
            ['name' => 'Roro Jonggrang', 'email' => 'siswa5@cbt.com', 'nomor_induk' => '0012345675', 'kelas_id' => $kelasXII->id],
            ['name' => 'Lutung Kasarung', 'email' => 'siswa6@cbt.com', 'nomor_induk' => '0012345676', 'kelas_id' => $kelasX->id],
            ['name' => 'Si Pitung', 'email' => 'siswa7@cbt.com', 'nomor_induk' => '0012345677', 'kelas_id' => $kelasXI->id],
            ['name' => 'Ken Dedes', 'email' => 'siswa8@cbt.com', 'nomor_induk' => '0012345678', 'kelas_id' => $kelasXII->id],
            ['name' => 'Keong Mas (Candra Kirana)', 'email' => 'siswa9@cbt.com', 'nomor_induk' => '0012345679', 'kelas_id' => $kelasX->id],
            ['name' => 'Ande Ande Lumut', 'email' => 'siswa10@cbt.com', 'nomor_induk' => '0012345680', 'kelas_id' => $kelasXI->id],
            ['name' => 'Bawang Merah', 'email' => 'siswa11@cbt.com', 'nomor_induk' => '0012345681', 'kelas_id' => $kelasXII->id],
            ['name' => 'Jaka Tarub', 'email' => 'siswa12@cbt.com', 'nomor_induk' => '0012345682', 'kelas_id' => $kelasX->id],
        ];

        $createdSiswa = [];
        foreach ($siswaList as $s) {
            $createdSiswa[] = User::firstOrCreate(
                ['email' => $s['email']],
                [
                    'name' => $s['name'],
                    'password' => Hash::make($s['nomor_induk']),
                    'role' => 'siswa',
                    'nomor_induk' => $s['nomor_induk'],
                    'kelas_id' => $s['kelas_id'],
                    'telepon' => '0857'.rand(10000000, 99999999),
                    'is_active' => true,
                ]
            );
        }

        // 6. Kategori Soal Resmi
        $katMtkKalkulus = KategoriSoal::firstOrCreate([
            'mata_pelajaran_id' => $mapelMtk->id,
            'nama' => 'Bank Soal PTS Gasal - Kalkulus & Aljabar',
        ], ['guru_id' => $guruMtk->id, 'deskripsi' => 'Paket soal standar UTBK/UN materi integral, persamaan kuadrat, trigonometri, deret, dan diferensial']);

        $katFisMekanika = KategoriSoal::firstOrCreate([
            'mata_pelajaran_id' => $mapelFis->id,
            'nama' => 'Bank Soal Ulangan Harian - Dinamika & Energi',
        ], ['guru_id' => $guruFis->id, 'deskripsi' => 'Paket soal autentik materi Hukum Newton, usaha energi, optik geometri, dan listrik']);

        $katKimStoikiometri = KategoriSoal::firstOrCreate([
            'mata_pelajaran_id' => $mapelKim->id,
            'nama' => 'Bank Soal PAS - Stoikiometri & Redoks',
        ], ['guru_id' => $guruKim->id, 'deskripsi' => 'Paket soal stoikiometri gas, struktur atom, larutan penyangga, dan reaksi kimia']);

        $katBinSastra = KategoriSoal::firstOrCreate([
            'mata_pelajaran_id' => $mapelBin->id,
            'nama' => 'Bank Soal Sastra - Cerita Rakyat & Dongeng Nusantara',
        ], ['guru_id' => $guruBin->id, 'deskripsi' => 'Paket apresiasi teks narasi legenda rakyat, unsur intrinsik, perwatakan, dan nilai moral']);

        $katFraGrammaire = KategoriSoal::firstOrCreate([
            'mata_pelajaran_id' => $mapelFra->id,
            'nama' => 'Bank Soal PAS - Français Débutant & Vocabulaire',
        ], ['guru_id' => $guruFra->id, 'deskripsi' => 'Paket evaluasi komprehensif kosakata, konjugasi verba, aksen ortografi, dan budaya Prancis']);

        $katJawHanacaraka = KategoriSoal::firstOrCreate([
            'mata_pelajaran_id' => $mapelJaw->id,
            'nama' => 'Bank Soal PTS - Wacan Aksara Jawa & Unggah-Ungguh Basa',
        ], ['guru_id' => $guruJaw->id, 'deskripsi' => 'Paket soal komprehensif aksara Jawa Hanacaraka, sandhangan swara/panyigeg, lan tata krama']);

        $katDeuGrammatik = KategoriSoal::firstOrCreate([
            'mata_pelajaran_id' => $mapelDeu->id,
            'nama' => 'Bank Soal PAS - Deutsch A1/A2 Grundstufe & Wortschatz',
        ], ['guru_id' => $guruDeu->id, 'deskripsi' => 'Paket evaluasi komprehensif kosakata Jerman, ortografi Umlaut & Eszett, artikel der/die/das, dan tata bahasa']);

        $katJpnBunpou = KategoriSoal::firstOrCreate([
            'mata_pelajaran_id' => $mapelJpn->id,
            'nama' => 'Bank Soal PAS - Nihongo N5/N4 & Bunpou',
        ], ['guru_id' => $guruJpn->id, 'deskripsi' => 'Paket evaluasi komprehensif kosakata Jepang, partikel joshi, huruf Kana & Kanji, dan dokkai']);

        // 7. BUTIR SOAL ASLI (AUTENTIK) BERMUTU TINGGI LENGKAP 5 TIPE

        // ==========================================
        // SOAL MATEMATIKA (STANDAR UTBK / SNBT / UN)
        // ==========================================

        // Soal 1: Pilihan Ganda (Integral Aljabar Tentu/Tak Tentu)
        $soalMtk1 = Soal::create([
            'guru_id' => $guruMtk->id,
            'mata_pelajaran_id' => $mapelMtk->id,
            'kategori_soal_id' => $katMtkKalkulus->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Hasil dari integral tak tentu $\\int (6x^2 - 4x + 5) \\, dx$ adalah...',
            'poin' => 20,
            'pembahasan' => 'Berdasarkan rumus $\\int a x^n \\, dx = \\frac{a}{n+1} x^{n+1} + C$:'."\n".
                '$\\int (6x^2 - 4x + 5) \\, dx = \\frac{6}{3}x^3 - \\frac{4}{2}x^2 + 5x + C = 2x^3 - 2x^2 + 5x + C$.',
        ]);
        SoalOpsi::create(['soal_id' => $soalMtk1->id, 'label' => 'A', 'teks' => '$2x^3 - 2x^2 + 5x + C$', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $soalMtk1->id, 'label' => 'B', 'teks' => '$6x^3 - 4x^2 + 5x + C$', 'is_benar' => false, 'urutan' => 2]);
        SoalOpsi::create(['soal_id' => $soalMtk1->id, 'label' => 'C', 'teks' => '$2x^3 - 4x^2 + 5x + C$', 'is_benar' => false, 'urutan' => 3]);
        SoalOpsi::create(['soal_id' => $soalMtk1->id, 'label' => 'D', 'teks' => '$12x - 4 + C$', 'is_benar' => false, 'urutan' => 4]);

        // Soal 2: Pilihan Ganda Kompleks (Persamaan Kuadrat & Analisis Akar Vieta)
        $soalMtk2 = Soal::create([
            'guru_id' => $guruMtk->id,
            'mata_pelajaran_id' => $mapelMtk->id,
            'kategori_soal_id' => $katMtkKalkulus->id,
            'tipe' => 'pilihan_ganda_kompleks',
            'pertanyaan' => 'Perhatikan gambar kurva grafik fungsi kuadrat di atas! Diketahui grafik fungsi kuadrat $f(x) = -x^2 + 4x + 5$ memotong sumbu koordinat dan memiliki titik puncak $P$. Berdasarkan analisis grafik dan persamaan tersebut, manakah pernyataan berikut yang BENAR? (Pilih semua opsi yang benar)',
            'media_path' => 'soal/grafik-kuadrat.png',
            'poin' => 20,
            'pembahasan' => 'Analisis fungsi $f(x) = -x^2 + 4x + 5$:'."\n".
                '1) Titik puncak $x_p = -\\frac{b}{2a} = -\\frac{4}{2(-1)} = 2$, $y_p = -(2)^2 + 4(2) + 5 = 9$. Koordinat puncak $(2, 9)$ (BENAR)'."\n".
                '2) Titik potong sumbu Y diperoleh saat $x = 0 \\Rightarrow (0, 5)$ (BENAR)'."\n".
                '3) Titik potong sumbu X saat $-x^2+4x+5 = 0 \\Rightarrow x^2-4x-5 = 0 \\Rightarrow (x-5)(x+1)=0 \\Rightarrow (-1, 0)$ dan $(5, 0)$ (BENAR)'."\n".
                '4) Karena koefisien $a = -1 < 0$, kurva parabola membuka ke bawah.',
        ]);
        SoalOpsi::create(['soal_id' => $soalMtk2->id, 'label' => 'A', 'teks' => 'Jumlah kedua akarnya adalah $x_1 + x_2 = 3$.', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $soalMtk2->id, 'label' => 'B', 'teks' => 'Hasil kali kedua akarnya adalah $x_1 \\cdot x_2 = 1{,}5$.', 'is_benar' => true, 'urutan' => 2]);
        SoalOpsi::create(['soal_id' => $soalMtk2->id, 'label' => 'C', 'teks' => 'Nilai penjumlahan kuadrat akar-akarnya adalah $x_1^2 + x_2^2 = 6$.', 'is_benar' => true, 'urutan' => 3]);
        SoalOpsi::create(['soal_id' => $soalMtk2->id, 'label' => 'D', 'teks' => 'Persamaan tidak memiliki akar real karena diskriminan $D < 0$.', 'is_benar' => false, 'urutan' => 4]);

        // Soal 3: Benar / Salah (Turunan Trigonometri Aturan Rantai)
        $soalMtk3 = Soal::create([
            'guru_id' => $guruMtk->id,
            'mata_pelajaran_id' => $mapelMtk->id,
            'kategori_soal_id' => $katMtkKalkulus->id,
            'tipe' => 'benar_salah',
            'pertanyaan' => 'Turunan pertama dari fungsi trigonometri $f(x) = 3\\sin(2x) - 4\\cos(x)$ adalah $f\'(x) = 6\\cos(2x) + 4\\sin(x)$.',
            'poin' => 15,
            'pembahasan' => 'Menggunakan aturan turunan diferensial:'."\n".
                '$\\frac{d}{dx}[3\\sin(2x)] = 3 \\cdot \\cos(2x) \\cdot 2 = 6\\cos(2x)$'."\n".
                '$\\frac{d}{dx}[-4\\cos(x)] = -4(-\\sin(x)) = +4\\sin(x)$'."\n".
                'Maka $f\'(x) = 6\\cos(2x) + 4\\sin(x)$ bernilai BENAR.',
        ]);
        SoalOpsi::create(['soal_id' => $soalMtk3->id, 'label' => 'Benar', 'teks' => 'Benar', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $soalMtk3->id, 'label' => 'Salah', 'teks' => 'Salah', 'is_benar' => false, 'urutan' => 2]);

        // Soal 4: Isian Singkat (Barisan & Deret Aritmetika)
        $soalMtk4 = Soal::create([
            'guru_id' => $guruMtk->id,
            'mata_pelajaran_id' => $mapelMtk->id,
            'kategori_soal_id' => $katMtkKalkulus->id,
            'tipe' => 'isian_singkat',
            'pertanyaan' => 'Diketahui suatu barisan aritmetika memiliki suku ke-4 yaitu $U_4 = 17$ dan suku ke-9 yaitu $U_9 = 37$. Tentukan nilai suku pertama ($a$). (Tuliskan jawaban dalam bentuk angka bulat).',
            'poin' => 15,
            'kunci_jawaban_singkat' => '5',
            'pembahasan' => 'Rumus suku ke-$n$: $U_n = a + (n-1)b$'."\n".
                '$U_9 - U_4 = (a + 8b) - (a + 3b) = 5b = 37 - 17 = 20 \\Rightarrow b = 4$.'."\n".
                'Substitusi $b=4$ ke $U_4$: $a + 3(4) = 17 \\Rightarrow a + 12 = 17 \\Rightarrow a = 5$.',
        ]);

        // Soal 5: Essay (Aplikasi Nilai Maksimum dan Titik Stasioner)
        $soalMtk5 = Soal::create([
            'guru_id' => $guruMtk->id,
            'mata_pelajaran_id' => $mapelMtk->id,
            'kategori_soal_id' => $katMtkKalkulus->id,
            'tipe' => 'essay',
            'pertanyaan' => 'Sebuah peluru ditembakkan vertikal ke atas dengan tinggi lintasan pada waktu $t$ detik memenuhi persamaan $h(t) = 40t - 5t^2$ (tinggi dalam meter).'."\n\n".
                'a) Tentukan waktu $t$ saat peluru mencapai titik tertinggi (ketinggian maksimum).'."\n".
                'b) Hitung nilai ketinggian maksimum yang dicapai peluru tersebut.'."\n".
                'Tuliskan langkah-langkah penurunan rumus turunan pertama secara runtut!',
            'poin' => 30,
            'pembahasan' => 'Langkah Penyelesaian:'."\n".
                'a) Kecepatan sesaat peluru $v(t) = h\'(t) = 40 - 10t$.'."\n".
                'Titik tertinggi dicapai saat $v(t) = 0 \\Rightarrow 40 - 10t = 0 \\Rightarrow 10t = 40 \\Rightarrow t = 4$ detik.'."\n".
                'b) Ketinggian maksimum saat $t = 4$:'."\n".
                '$h(4) = 40(4) - 5(4^2) = 160 - 5(16) = 160 - 80 = 80$ meter.',
        ]);

        // ==========================================
        // SOAL FISIKA (STANDAR UTBK / SBMPTN FISIKA)
        // ==========================================

        // Soal Fisika 1: Pilihan Ganda (Rangkaian Listrik & Hukum Ohm)
        $soalFis1 = Soal::create([
            'guru_id' => $guruFis->id,
            'mata_pelajaran_id' => $mapelFis->id,
            'kategori_soal_id' => $katFisMekanika->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Perhatikan gambar skema rangkaian listrik di atas! Sumber tegangan $V = 24\\text{ Volt}$ dihubungkan dengan dua buah resistor yang tersusun paralel yaitu $R_1 = 4\\,\\Omega$ dan $R_2 = 6\\,\\Omega$. Tentukan besar kuat arus listrik total ($I$) yang mengalir pada rangkaian utama!',
            'media_path' => 'soal/rangkaian-listrik.png',
            'poin' => 20,
            'pembahasan' => 'Hambatan pengganti paralel ($R_p$):'."\n".
                '$\\frac{1}{R_p} = \\frac{1}{R_1} + \\frac{1}{R_2} = \\frac{1}{4} + \\frac{1}{6} = \\frac{3+2}{12} = \\frac{5}{12} \\Rightarrow R_p = 2{,}4\\,\\Omega$.'."\n".
                'Berdasarkan Hukum Ohm: $I_{\\text{total}} = \\frac{V}{R_p} = \\frac{24\\text{ V}}{2{,}4\\,\\Omega} = 10\\text{ Ampere}$.',
        ]);
        SoalOpsi::create(['soal_id' => $soalFis1->id, 'label' => 'A', 'teks' => '$10\\text{ Ampere}$', 'media_path' => 'soal/opsi-paralel.png', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $soalFis1->id, 'label' => 'B', 'teks' => '$6\\text{ Ampere}$', 'media_path' => 'soal/opsi-seri.png', 'is_benar' => false, 'urutan' => 2]);
        SoalOpsi::create(['soal_id' => $soalFis1->id, 'label' => 'C', 'teks' => '$4\\text{ Ampere}$', 'is_benar' => false, 'urutan' => 3]);
        SoalOpsi::create(['soal_id' => $soalFis1->id, 'label' => 'D', 'teks' => '$2{,}4\\text{ Ampere}$', 'is_benar' => false, 'urutan' => 4]);

        // Soal Fisika 2: Pilihan Ganda Kompleks (Gerak Jatuh Bebas & Hukum Kekekalan Energi Mekanik)
        $soalFis2 = Soal::create([
            'guru_id' => $guruFis->id,
            'mata_pelajaran_id' => $mapelFis->id,
            'kategori_soal_id' => $katFisMekanika->id,
            'tipe' => 'pilihan_ganda_kompleks',
            'pertanyaan' => 'Sebuah benda bermassa $2\\text{ kg}$ dijatuhkan bebas dari puncak gedung dengan ketinggian $h = 20\\text{ meter}$ tanpa kecepatan awal ($g = 10\\text{ m/s}^2$). Manakah pernyataan berikut yang BENAR? (Pilih semua yang sesuai)',
            'poin' => 20,
            'pembahasan' => '1) $E_{p\\text{ awal}} = mgh = 2 \\times 10 \\times 20 = 400\\text{ J}$ (BENAR).'."\n".
                '2) $v_{\\text{tanah}} = \\sqrt{2gh} = \\sqrt{2 \\times 10 \\times 20} = 20\\text{ m/s}$ (BENAR).'."\n".
                '3) $E_{k\\text{ tanah}} = \\frac{1}{2}mv^2 = \\frac{1}{2}(2)(400) = 400\\text{ J}$ (BENAR).'."\n".
                '4) Waktu jatuh $t = \\sqrt{\\frac{2h}{g}} = \\sqrt{\\frac{40}{10}} = 2\\text{ s}$, bukan 10 s.',
        ]);
        SoalOpsi::create(['soal_id' => $soalFis2->id, 'label' => 'A', 'teks' => 'Energi potensial mula-mula di puncak adalah $400\\text{ Joule}$.', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $soalFis2->id, 'label' => 'B', 'teks' => 'Kecepatan benda tepat saat menyentuh permukaan tanah adalah $20\\text{ m/s}$.', 'is_benar' => true, 'urutan' => 2]);
        SoalOpsi::create(['soal_id' => $soalFis2->id, 'label' => 'C', 'teks' => 'Energi kinetik benda tepat saat menyentuh tanah adalah $400\\text{ Joule}$.', 'is_benar' => true, 'urutan' => 3]);
        SoalOpsi::create(['soal_id' => $soalFis2->id, 'label' => 'D', 'teks' => 'Waktu yang dibutuhkan benda untuk tiba di tanah adalah $10\\text{ detik}$.', 'is_benar' => false, 'urutan' => 4]);

        // Soal Fisika 3: Benar / Salah (Optik Geometri & Pembiasan Cahaya)
        $soalFis3 = Soal::create([
            'guru_id' => $guruFis->id,
            'mata_pelajaran_id' => $mapelFis->id,
            'kategori_soal_id' => $katFisMekanika->id,
            'tipe' => 'benar_salah',
            'pertanyaan' => 'Ketika seberkas sinar cahaya merambat dari medium yang kurang rapat ke medium yang lebih rapat (misalnya dari udara ke air), sinar tersebut akan dibiaskan MENDEKATI garis normal.',
            'poin' => 15,
            'pembahasan' => 'Berdasarkan Hukum Snellius tentang pembiasan cahaya: Jika $n_2 > n_1$, maka $\\sin(\\theta_1) > \\sin(\\theta_2)$, yang berarti sudut bias lebih kecil daripada sudut datang (sinar dibiaskan mendekati garis normal).',
        ]);
        SoalOpsi::create(['soal_id' => $soalFis3->id, 'label' => 'Benar', 'teks' => 'Benar', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $soalFis3->id, 'label' => 'Salah', 'teks' => 'Salah', 'is_benar' => false, 'urutan' => 2]);

        // Soal Fisika 4: Isian Singkat (Cermin Cekung & Jarak Bayangan)
        $soalFis4 = Soal::create([
            'guru_id' => $guruFis->id,
            'mata_pelajaran_id' => $mapelFis->id,
            'kategori_soal_id' => $katFisMekanika->id,
            'tipe' => 'isian_singkat',
            'pertanyaan' => 'Sebuah benda diletakkan pada jarak $s = 15\\text{ cm}$ di depan cermin cekung yang memiliki titik fokus $f = 10\\text{ cm}$. Tentukan jarak bayangan yang terbentuk ($s\'$) dalam satuan cm! (Tuliskan hanya angka bulatnya saja).',
            'poin' => 15,
            'kunci_jawaban_singkat' => '30',
            'pembahasan' => 'Rumus cermin cekung: $\\frac{1}{f} = \\frac{1}{s} + \\frac{1}{s\'} \\Rightarrow \\frac{1}{s\'} = \\frac{1}{10} - \\frac{1}{15} = \\frac{3 - 2}{30} = \\frac{1}{30} \\Rightarrow s\' = 30\\text{ cm}$.',
        ]);

        // Soal Fisika 5: Essay (Hukum Coulomb & Gaya Elektrostatika)
        $soalFis5 = Soal::create([
            'guru_id' => $guruFis->id,
            'mata_pelajaran_id' => $mapelFis->id,
            'kategori_soal_id' => $katFisMekanika->id,
            'tipe' => 'essay',
            'pertanyaan' => 'Dua buah muatan titik bermuatan positif masing-masing $q_1 = 2 \\times 10^{-6}\\text{ C}$ ($2\\,\\mu\\text{C}$) dan $q_2 = 8 \\times 10^{-6}\\text{ C}$ ($8\\,\\mu\\text{C}$) terpisah pada jarak $r = 0{,}3\\text{ m}$ di udara ($k = 9 \\times 10^9\\text{ N}\\cdot\\text{m}^2/\\text{C}^2$).'."\n\n".
                'a) Hitung besar gaya tolak-menolak Coulomb antara kedua muatan tersebut!'."\n".
                'b) Jika sebuah muatan ketiga $q_3$ diletakkan pada garis hubung antara $q_1$ dan $q_2$, berapakah jarak $q_3$ dari muatan $q_1$ agar gaya listrik total yang dialami $q_3$ bernilai nol? Tuliskan langkah perhitungannya!',
            'poin' => 30,
            'pembahasan' => 'Penyelesaian:'."\n".
                'a) $F = k \\frac{q_1 q_2}{r^2} = (9 \\times 10^9) \\frac{(2 \\times 10^{-6})(8 \\times 10^{-6})}{(0{,}3)^2} = (9 \\times 10^9) \\frac{16 \\times 10^{-12}}{0{,}09} = 1{,}6\\text{ N}$.'."\n".
                'b) Agar gaya nol, medan listrik harus sama: $\\frac{k q_1}{x^2} = \\frac{k q_2}{(0{,}3 - x)^2} \\Rightarrow \\frac{2}{x^2} = \\frac{8}{(0{,}3 - x)^2}$.'."\n".
                'Akarkan kedua ruas: $\\frac{\\sqrt{2}}{x} = \\frac{\\sqrt{8}}{0{,}3 - x} = \\frac{2\\sqrt{2}}{0{,}3 - x} \\Rightarrow 0{,}3 - x = 2x \\Rightarrow 3x = 0{,}3 \\Rightarrow x = 0{,}1\\text{ m} = 10\\text{ cm}$ dari muatan $q_1$.',
        ]);

        // ==========================================
        // SOAL KIMIA (STANDAR UTBK DENGAN LATEX MHCHEM)
        // ==========================================

        // Soal Kimia 1: Pilihan Ganda (Diagram Sel Volta Elektrokimia)
        $soalKim1 = Soal::create([
            'guru_id' => $guruKim->id,
            'mata_pelajaran_id' => $mapelKim->id,
            'kategori_soal_id' => $katKimStoikiometri->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Perhatikan gambar diagram susunan sel volta di atas! Diketahui data potensial reduksi standar:'."\n".
                '$$\\ce{Zn^2+ + 2e- -> Zn} \\quad E^\\circ = -0{,}76\\text{ V}$$'."\n".
                '$$\\ce{Cu^2+ + 2e- -> Cu} \\quad E^\\circ = +0{,}34\\text{ V}$$'."\n".
                'Berdasarkan gambar dan data di atas, besar nilai potensial sel standar ($E^\\circ_{\\text{sel}}$) reaksi tersebut adalah...',
            'media_path' => 'soal/sel-volta.png',
            'poin' => 20,
            'pembahasan' => 'Katoda (reduksi) memiliki $E^\\circ$ lebih positif: $\\ce{Cu}$ ($E^\\circ = +0{,}34\\text{ V}$).'."\n".
                'Anoda (oksidasi): $\\ce{Zn}$ ($E^\\circ = -0{,}76\\text{ V}$).'."\n".
                '$E^\\circ_{\\text{sel}} = E^\\circ_{\\text{katoda}} - E^\\circ_{\\text{anoda}} = +0{,}34 - (-0{,}76) = +1{,}10\\text{ Volt}$.',
        ]);
        SoalOpsi::create(['soal_id' => $soalKim1->id, 'label' => 'A', 'teks' => '$+1{,}10\\text{ Volt}$', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $soalKim1->id, 'label' => 'B', 'teks' => '$-1{,}10\\text{ Volt}$', 'is_benar' => false, 'urutan' => 2]);
        SoalOpsi::create(['soal_id' => $soalKim1->id, 'label' => 'C', 'teks' => '$+0{,}42\\text{ Volt}$', 'is_benar' => false, 'urutan' => 3]);
        SoalOpsi::create(['soal_id' => $soalKim1->id, 'label' => 'D', 'teks' => '$+2{,}20\\text{ Volt}$', 'is_benar' => false, 'urutan' => 4]);

        // Soal Kimia 2: Pilihan Ganda Kompleks (Struktur Atom & Notasi Unsur)
        $soalKim2 = Soal::create([
            'guru_id' => $guruKim->id,
            'mata_pelajaran_id' => $mapelKim->id,
            'kategori_soal_id' => $katKimStoikiometri->id,
            'tipe' => 'pilihan_ganda_kompleks',
            'pertanyaan' => 'Unsur Kalsium memiliki lambang isotop $\\ce{^{40}_{20}Ca}$. Berdasarkan notasi atom tersebut, manakah pernyataan berikut yang BENAR? (Pilih semua opsi yang benar)',
            'poin' => 20,
            'pembahasan' => 'Nomor atom $Z = 20$ (jumlah proton = 20, elektron = 20). Nomor massa $A = 40$.'."\n".
                '1) Jumlah neutron $= A - Z = 40 - 20 = 20$ (BENAR).'."\n".
                '2) Konfigurasi elektron Bohr: $2, 8, 8, 2$ (elektron valensi = 2) (BENAR).'."\n".
                '3) Terletak pada Golongan IIA (Alkali Tanah) dan Periode 4 (BENAR).'."\n".
                '4) Opsi halogen salah karena halogen adalah Golongan VIIA.',
        ]);
        SoalOpsi::create(['soal_id' => $soalKim2->id, 'label' => 'A', 'teks' => 'Atom netral kalsium memiliki 20 proton dan 20 elektron.', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $soalKim2->id, 'label' => 'B', 'teks' => 'Jumlah neutron di dalam inti atom kalsium adalah 20.', 'is_benar' => true, 'urutan' => 2]);
        SoalOpsi::create(['soal_id' => $soalKim2->id, 'label' => 'C', 'teks' => 'Konfigurasi elektronnya memiliki 2 elektron valensi pada kulit terluar.', 'is_benar' => true, 'urutan' => 3]);
        SoalOpsi::create(['soal_id' => $soalKim2->id, 'label' => 'D', 'teks' => 'Kalsium tergolong ke dalam unsur non-logam golongan Halogen (VIIA).', 'is_benar' => false, 'urutan' => 4]);

        // Soal Kimia 3: Benar / Salah (Larutan Penyangga Asam)
        $soalKim3 = Soal::create([
            'guru_id' => $guruKim->id,
            'mata_pelajaran_id' => $mapelKim->id,
            'kategori_soal_id' => $katKimStoikiometri->id,
            'tipe' => 'benar_salah',
            'pertanyaan' => 'Campuran larutan asam lemah asam asetat ($\\ce{CH3COOH}$) dengan garam basa konjugasinya natrium asetat ($\\ce{CH3COONa}$) membentuk sistem larutan penyangga (buffer) yang dapat mempertahankan pH larutan dari penambahan sedikit asam kuat maupun basa kuat.',
            'poin' => 15,
            'pembahasan' => 'Sistem penyangga asam terbentuk dari asam lemah dan garam basa konjugasinya ($\\ce{CH3COOH / CH3COO-}$). Komponen asam lemah menetralkan ion $\\ce{OH-}$, sedangkan basa konjugasi menetralkan ion $\\ce{H+}$, sehingga pH relatif stabil.',
        ]);
        SoalOpsi::create(['soal_id' => $soalKim3->id, 'label' => 'Benar', 'teks' => 'Benar', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $soalKim3->id, 'label' => 'Salah', 'teks' => 'Salah', 'is_benar' => false, 'urutan' => 2]);

        // Soal Kimia 4: Isian Singkat (Perhitungan pH Asam Kuat)
        $soalKim4 = Soal::create([
            'guru_id' => $guruKim->id,
            'mata_pelajaran_id' => $mapelKim->id,
            'kategori_soal_id' => $katKimStoikiometri->id,
            'tipe' => 'isian_singkat',
            'pertanyaan' => 'Suatu larutan asam klorida ($\\ce{HCl}$) memiliki konsentrasi ion hidrogen $[\\ce{H+}] = 0{,}01\\text{ M} = 10^{-2}\\text{ M}$. Hitunglah nilai derajat keasaman ($\\text{pH}$) larutan tersebut! (Tuliskan dalam bentuk angka bulat saja).',
            'poin' => 15,
            'kunci_jawaban_singkat' => '2',
            'pembahasan' => 'Rumus Sorensen: $\\text{pH} = -\\log[\\ce{H+}] = -\\log(10^{-2}) = 2$.',
        ]);

        // Soal Kimia 5: Essay (Redoks dan Sel Elektrokimia)
        $soalKim5 = Soal::create([
            'guru_id' => $guruKim->id,
            'mata_pelajaran_id' => $mapelKim->id,
            'kategori_soal_id' => $katKimStoikiometri->id,
            'tipe' => 'essay',
            'pertanyaan' => 'Diketahui potensial reduksi standar dari dua elektrode:'."\n".
                '$$\\ce{Zn^{2+} (aq) + 2e- -> Zn (s)} \\quad E^\\circ = -0{,}76\\text{ V}$$'."\n".
                '$$\\ce{Cu^{2+} (aq) + 2e- -> Cu (s)} \\quad E^\\circ = +0{,}34\\text{ V}$$'."\n\n".
                'a) Tentukan katode (kutub positif) dan anode (kutub negatif) pada sel Volta tersebut!'."\n".
                'b) Tuliskan notasi sel Volta (diagram sel) yang berlangsung spontan!'."\n".
                'c) Hitung potensial sel standar ($E^\\circ_{\\text{sel}}$) yang dihasilkan!',
            'poin' => 30,
            'pembahasan' => 'Penyelesaian:'."\n".
                'a) Katode (reduksi) memiliki $E^\\circ$ lebih positif yaitu $\\ce{Cu}$ ($E^\\circ = +0{,}34\\text{ V}$). Anode (oksidasi) adalah $\\ce{Zn}$ ($E^\\circ = -0{,}76\\text{ V}$).'."\n".
                'b) Notasi sel Volta: $\\ce{Zn (s) | Zn^{2+} (aq) || Cu^{2+} (aq) | Cu (s)}$.'."\n".
                'c) $E^\\circ_{\\text{sel}} = E^\\circ_{\\text{katode}} - E^\\circ_{\\text{anode}} = (+0{,}34\\text{ V}) - (-0{,}76\\text{ V}) = +1{,}10\\text{ Volt}$.',
        ]);

        // ==========================================
        // SOAL BAHASA & SASTRA INDONESIA (DONGENG NUSANTARA)
        // ==========================================

        // Soal BIN 1: Pilihan Ganda (Amanat & Nilai Moral Cerita Rakyat)
        $soalBin1 = Soal::create([
            'guru_id' => $guruBin->id,
            'mata_pelajaran_id' => $mapelBin->id,
            'kategori_soal_id' => $katBinSastra->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Bacalah kutipan cerita rakyat Malin Kundang berikut:'."\n\n".
                '> *"Kala kapal megah itu merapat ke dermaga, seorang perempuan tua dengan pakaian lusuh berlari mendekat sambil memanggil namanya dengan suara gemetar penuh kerinduan. Namun, Malin membuang muka dan menghardik di depan istri bangsawan serta awak kapalnya, \'Perempuan celaka! Ibuku adalah seorang wanita terhormat, bukan pengemis compang-camping menjijikkan sepertimu!\' Seketika langit berguncang hebat, kilat menyambar, dan badai dahsyat membalikkan kapalnya menjadi karang abadi."*'."\n\n".
                'Amanat utama yang terkandung dalam kutipan cerita rakyat di atas adalah...',
            'poin' => 20,
            'pembahasan' => 'Amanat utama legenda Malin Kundang adalah pentingnya berbakti dan menghormati orang tua (terutama ibu), serta tidak sombong atau melupakan asal-usul ketika telah bergelimang harta dan kemuliaan duniawi.',
        ]);
        SoalOpsi::create(['soal_id' => $soalBin1->id, 'label' => 'A', 'teks' => 'Seorang anak wajib berbakti dan memuliakan orang tua tanpa memandang derajat maupun status sosial.', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $soalBin1->id, 'label' => 'B', 'teks' => 'Kemegahan kapal dan harta kekayaan adalah tolok ukur kesuksesan sejati di negeri perantauan.', 'is_benar' => false, 'urutan' => 2]);
        SoalOpsi::create(['soal_id' => $soalBin1->id, 'label' => 'C', 'teks' => 'Jangan pernah kembali ke tanah kelahiran jika telah memiliki pasangan dari keluarga bangsawan.', 'is_benar' => false, 'urutan' => 3]);
        SoalOpsi::create(['soal_id' => $soalBin1->id, 'label' => 'D', 'teks' => 'Pilihlah dermaga yang tenang agar kapal layar tidak karam dihantam gelombang badai.', 'is_benar' => false, 'urutan' => 4]);

        // Soal BIN 2: Pilihan Ganda Kompleks (Ciri-Ciri Sastra Lisan / Cerita Rakyat)
        $soalBin2 = Soal::create([
            'guru_id' => $guruBin->id,
            'mata_pelajaran_id' => $mapelBin->id,
            'kategori_soal_id' => $katBinSastra->id,
            'tipe' => 'pilihan_ganda_kompleks',
            'pertanyaan' => 'Karya sastra cerita rakyat dan dongeng Nusantara memiliki karakteristik unik yang membedakannya dari karya sastra modern. Manakah dari pernyataan berikut yang merupakan ciri khas cerita rakyat? (Pilih semua opsi yang benar)',
            'poin' => 20,
            'pembahasan' => 'Ciri cerita rakyat: 1) Bersifat anonim (tanpa pengarang tunggal), 2) Berkembang lewat tradisi tutur lisan turun-temurun, 3) Memuat pesan moral luhur dan fungsi edukatif, 4) Pralogis (memiliki unsur keajaiban).',
        ]);
        SoalOpsi::create(['soal_id' => $soalBin2->id, 'label' => 'A', 'teks' => 'Umumnya bersifat anonim karena tidak diketahui secara pasti siapa pencipta awalnya.', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $soalBin2->id, 'label' => 'B', 'teks' => 'Diwariskan secara lisan (tutur kata) dari generasi ke generasi.', 'is_benar' => true, 'urutan' => 2]);
        SoalOpsi::create(['soal_id' => $soalBin2->id, 'label' => 'C', 'teks' => 'Mengandung nilai-nilai moral, etika, dan kearifan lokal bagi masyarakatnya.', 'is_benar' => true, 'urutan' => 3]);
        SoalOpsi::create(['soal_id' => $soalBin2->id, 'label' => 'D', 'teks' => 'Wajib disusun berdasarkan data riset statistik laboratorium dan hukum fisika modern.', 'is_benar' => false, 'urutan' => 4]);

        // Soal BIN 3: Benar / Salah (Struktur Alur Cerita Narasi Dongeng)
        $soalBin3 = Soal::create([
            'guru_id' => $guruBin->id,
            'mata_pelajaran_id' => $mapelBin->id,
            'kategori_soal_id' => $katBinSastra->id,
            'tipe' => 'benar_salah',
            'pertanyaan' => 'Dalam struktur teks cerita naratif dongeng, bagian "Komplikasi" adalah tahapan di mana konflik mulai bermunculan antartokoh hingga memuncak menjadi klimaks pertentangan cerita.',
            'poin' => 15,
            'pembahasan' => 'Struktur naratif terdiri atas Orientasi (pengenalan), Komplikasi (muncul dan memuncaknya masalah/konflik), Resolusi (penyelesaian konflik), dan Koda (amanat/pesan penutup).',
        ]);
        SoalOpsi::create(['soal_id' => $soalBin3->id, 'label' => 'Benar', 'teks' => 'Benar', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $soalBin3->id, 'label' => 'Salah', 'teks' => 'Salah', 'is_benar' => false, 'urutan' => 2]);

        // Soal BIN 4: Isian Singkat (Dongeng Timun Mas)
        $soalBin4 = Soal::create([
            'guru_id' => $guruBin->id,
            'mata_pelajaran_id' => $mapelBin->id,
            'kategori_soal_id' => $katBinSastra->id,
            'tipe' => 'isian_singkat',
            'pertanyaan' => 'Dalam dongeng Timun Mas, benda terakhir yang dilemparkan oleh Timun Mas hingga berubah menjadi lautan lumpur mendidih yang menenggelamkan Raksasa Buto Ijo adalah... (Tuliskan nama bumbu dapur tradisional tersebut dalam 1 kata).',
            'poin' => 15,
            'kunci_jawaban_singkat' => 'Terasi',
            'pembahasan' => 'Empat bungkusan sakti Timun Mas: 1) Biji mentimun (menjadi ladang mentimun lebat), 2) Jarum (menjadi hutan bambu berduri), 3) Garam (menjadi lautan samudra luas), dan 4) Terasi (menjadi lautan lumpur mendidih).',
        ]);

        // Soal BIN 5: Essay (Analisis Karakter dan Nilai Simbolik Sangkuriang)
        $soalBin5 = Soal::create([
            'guru_id' => $guruBin->id,
            'mata_pelajaran_id' => $mapelBin->id,
            'kategori_soal_id' => $katBinSastra->id,
            'tipe' => 'essay',
            'pertanyaan' => 'Analisis legenda Sangkuriang dan asal-usul Gunung Tangkuban Parahu:'."\n\n".
                'a) Sebutkan 2 watak atau kepribadian utama tokoh Sangkuriang beserta buktinya dalam cerita.'."\n".
                'b) Jelaskan strategi cerdik Dayang Sumbi untuk menggagalkan pembuatan perahu sebelum fajar menyingsing.'."\n".
                'c) Nilai kearifan moral apakah yang dapat dipetik generasi muda dari tragedi kisah Sangkuriang?',
            'poin' => 30,
            'pembahasan' => 'Jawaban Acuan:'."\n".
                'a) Watak Sangkuriang: Sakti mandraguna, pemberani, namun keras kepala, tergesa-gesa, dan dikuasai amarah saat keinginannya tidak tercapai.'."\n".
                'b) Strategi Dayang Sumbi: Membentangkan kain tenun putih bercahaya di timur dan menyuruh ayam jantan berkokok sehingga para jin mengira fajar telah tiba.'."\n".
                'c) Pesan moral: Menahan hawa nafsu, mendengarkan nasihat orang tua, tidak mudah putus asa lalu melampiaskannya dengan kemarahan/kekerasan.',
        ]);

        // ==========================================
        // SOAL BAHASA PRANCIS (FRANÇAIS FLE)
        // ==========================================

        // Soal Fra 1: Pilihan Ganda (Kosakata & Monumen Ikonik dengan Opsi Bergambar)
        $soalFra1 = Soal::create([
            'guru_id' => $guruFra->id,
            'mata_pelajaran_id' => $mapelFra->id,
            'kategori_soal_id' => $katFraGrammaire->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Observez bien les options ci-dessous ! Quel monument emblématique de Paris correspond à la célèbre tour de fer conçue par Gustave Eiffel ?',
            'poin' => 20,
            'pembahasan' => "La Tour Eiffel est une tour de fer puddlé de 330 mètres de hauteur située à Paris, construite par Gustave Eiffel pour l'Exposition universelle de 1889.",
        ]);
        SoalOpsi::create(['soal_id' => $soalFra1->id, 'label' => 'A', 'teks' => 'La Tour Eiffel', 'media_path' => 'soal/opsi-tour-eiffel.png', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $soalFra1->id, 'label' => 'B', 'teks' => 'Le Musée du Louvre', 'is_benar' => false, 'urutan' => 2]);
        SoalOpsi::create(['soal_id' => $soalFra1->id, 'label' => 'C', 'teks' => "L'Arc de Triomphe", 'is_benar' => false, 'urutan' => 3]);
        SoalOpsi::create(['soal_id' => $soalFra1->id, 'label' => 'D', 'teks' => 'La Cathédrale Notre-Dame', 'is_benar' => false, 'urutan' => 4]);

        // Soal Fra 2: Pilihan Ganda Kompleks (Ortografi Aksentuasi: é, è, ê, à, ç)
        $soalFra2 = Soal::create([
            'guru_id' => $guruFra->id,
            'mata_pelajaran_id' => $mapelFra->id,
            'kategori_soal_id' => $katFraGrammaire->id,
            'tipe' => 'pilihan_ganda_kompleks',
            'pertanyaan' => "Quelles phrases en français sont correctement orthographiées avec leurs accents (l'accent aigu, grave, circonflexe ou la cédille) ? (Pilih semua opsi yang benar)",
            'poin' => 20,
            'pembahasan' => "Analyse orthographique :\n".
                "1) « Demain, nous achèterons des gâteaux délicieux pour la fête. » (achèterons, gâteaux, fête ont des accents corrects).\n".
                "2) « Mon frère aîné préfère étudier à la bibliothèque universitaire. » (aîné, préfère, bibliothèque ont des accents corrects).\n".
                "3) « Ce garçon français apprend rapidement les langues étrangères. » (garçon avec cédille, français avec cédille, étrangères avec accent grave sont corrects).\n".
                "4) « Nous mangeons a la cafe » est incorrect car il manque l'accent grave sur « à » et l'accent aigu sur « café ».",
        ]);
        SoalOpsi::create(['soal_id' => $soalFra2->id, 'label' => 'A', 'teks' => 'Demain, nous achèterons des gâteaux délicieux pour la fête.', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $soalFra2->id, 'label' => 'B', 'teks' => 'Mon frère aîné préfère étudier à la bibliothèque universitaire.', 'is_benar' => true, 'urutan' => 2]);
        SoalOpsi::create(['soal_id' => $soalFra2->id, 'label' => 'C', 'teks' => 'Ce garçon français apprend rapidement les langues étrangères.', 'is_benar' => true, 'urutan' => 3]);
        SoalOpsi::create(['soal_id' => $soalFra2->id, 'label' => 'D', 'teks' => 'Nous mangeons a la cafe de la ville sans payer.', 'is_benar' => false, 'urutan' => 4]);

        // Soal Fra 3: Benar / Salah (Ligature Française œ)
        $soalFra3 = Soal::create([
            'guru_id' => $guruFra->id,
            'mata_pelajaran_id' => $mapelFra->id,
            'kategori_soal_id' => $katFraGrammaire->id,
            'tipe' => 'benar_salah',
            'pertanyaan' => "En typographie et grammaire française, la ligature « œ » (e-dans-l'o) est obligatoire dans des mots d'origine latine tels que « sœur », « cœur », « œuf », « œil » et « chef-d'œuvre ».",
            'poin' => 15,
            'pembahasan' => "En français standard, l'e-dans-l'o (œ) est une ligature obligatoire issue du latin ou du grec qui ne doit pas être séparée en « oe » dans les mots patrimoniaux (cœur, sœur, œuf, œuvre, etc.).",
        ]);
        SoalOpsi::create(['soal_id' => $soalFra3->id, 'label' => 'Benar', 'teks' => 'Benar (Vrai)', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $soalFra3->id, 'label' => 'Salah', 'teks' => 'Salah (Faux)', 'is_benar' => false, 'urutan' => 2]);

        // Soal Fra 4: Isian Singkat (Terjemahan Kosakata dengan Aksen)
        $soalFra4 = Soal::create([
            'guru_id' => $guruFra->id,
            'mata_pelajaran_id' => $mapelFra->id,
            'kategori_soal_id' => $katFraGrammaire->id,
            'tipe' => 'isian_singkat',
            'pertanyaan' => 'Traduisez en français le mot indonésien « sekolah » : (Tuliskan kosakata dalam bahasa Prancis dengan aksen yang tepat, huruf kecil atau kapital diterima).',
            'poin' => 15,
            'kunci_jawaban_singkat' => 'école',
            'pembahasan' => 'Le mot indonésien « sekolah » se traduit par « école » (avec accent aigu sur le premier e).',
        ]);

        // Soal Fra 5: Essay (Production Écrite - Se Présenter)
        $soalFra5 = Soal::create([
            'guru_id' => $guruFra->id,
            'mata_pelajaran_id' => $mapelFra->id,
            'kategori_soal_id' => $katFraGrammaire->id,
            'tipe' => 'essay',
            'pertanyaan' => 'Rédigez un court paragraphe de présentation personnelle en français (3 à 5 phrases) contenant obligatoirement :'."\n".
                '1) Votre prénom et votre âge.'."\n".
                '2) Votre ville de résidence et votre nationalité.'."\n".
                '3) Une activité ou matière scolaire que vous aimez particulièrement.'."\n".
                "Exemple d'amorce : « Bonjour, je m'appelle... J'ai ... ans. J'habite à... »",
            'poin' => 30,
            'pembahasan' => "Critères d'évaluation de la rédaction :\n".
                "- Respect de la consigne (3-5 phrases complètes).\n".
                "- Conjugaison correcte des verbes (s'appeler, avoir, habiter, être, aimer).\n".
                "- Orthographe des accords et accents français (é, è, ê, ç, à).\n".
                '- Richesse lexicale adaptée au niveau débutant/intermédiaire A1-A2.',
        ]);

        // ==========================================
        // SOAL BASA & SASTRA JAWA (AKSARA HANACARAKA)
        // ==========================================

        // Soal Jaw 1: Pilihan Ganda (Maca Aksara Jawa Nglegena & Sandhangan kanthi Gambar)
        $soalJaw1 = Soal::create([
            'guru_id' => $guruJaw->id,
            'mata_pelajaran_id' => $mapelJaw->id,
            'kategori_soal_id' => $katJawHanacaraka->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Wacanen ukara aksara Jawa ing ngisor iki kanthi premati!'."\n\n".
                '« ꦲꦤꦕꦫꦏ꧈ꦢꦠꦱꦮꦭ꧈ꦥꦝꦗꦪꦚ꧈ꦩꦒꦧꦛꦔ »'."\n\n".
                'Aksara Jawa « ꦱꦼꦏꦺꦴꦭꦃ » menawa disalin menyang aksara Latin unine yaiku...',
            'poin' => 20,
            'pembahasan' => "Aksara « ꦱꦼꦏꦺꦴꦭꦃ » kaperang saka:\n".
                "- Aksara Sa dipepet (ꦱꦼ) = se\n".
                "- Aksara Ka ditaling-tarung (ꦏꦺꦴ) = ko\n".
                "- Aksara La kawuwuhan wignyan (ꦭꦃ) = lah\n".
                'Mula unine yaiku « sekolah ».',
        ]);
        SoalOpsi::create(['soal_id' => $soalJaw1->id, 'label' => 'A', 'teks' => 'sekolah', 'media_path' => 'soal/opsi-aksara-ha.png', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $soalJaw1->id, 'label' => 'B', 'teks' => 'surabaya', 'is_benar' => false, 'urutan' => 2]);
        SoalOpsi::create(['soal_id' => $soalJaw1->id, 'label' => 'C', 'teks' => 'sinau', 'is_benar' => false, 'urutan' => 3]);
        SoalOpsi::create(['soal_id' => $soalJaw1->id, 'label' => 'D', 'teks' => 'sregep', 'is_benar' => false, 'urutan' => 4]);

        // Soal Jaw 2: Pilihan Ganda Kompleks (Sandhangan Swara)
        $soalJaw2 = Soal::create([
            'guru_id' => $guruJaw->id,
            'mata_pelajaran_id' => $mapelJaw->id,
            'kategori_soal_id' => $katJawHanacaraka->id,
            'tipe' => 'pilihan_ganda_kompleks',
            'pertanyaan' => 'Ing panulisan aksara Jawa, sandhangan dipérang dadi telu yaiku sandhangan swara, panyigeging wanda, lan wyanjana. Ing ngisor iki endi wae kang klebu Sandhangan Swara? (Pilih kabeh wangsulan kang bener)',
            'poin' => 20,
            'pembahasan' => "Sandhangan swara ana 5:\n".
                "1) Wulu (ꦶ) kanggo swara i (BENER)\n".
                "2) Suku (ꦸ) kanggo swara u (BENER)\n".
                "3) Taling (ꦺ) kanggo swara é / è (BENER)\n".
                "4) Pepet (ꦼ) kanggo swara e\n".
                "5) Taling tarung (ꦺꦴ) kanggo swara o\n".
                'Dene Layar (ꦂ) iku klebu sandhangan panyigeging wanda (sigeg r), dudu sandhangan swara.',
        ]);
        SoalOpsi::create(['soal_id' => $soalJaw2->id, 'label' => 'A', 'teks' => 'Wulu (ꦶ) kanggo ngowahi swara dadi [i]', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $soalJaw2->id, 'label' => 'B', 'teks' => 'Suku (ꦸ) kanggo ngowahi swara dadi [u]', 'is_benar' => true, 'urutan' => 2]);
        SoalOpsi::create(['soal_id' => $soalJaw2->id, 'label' => 'C', 'teks' => 'Taling (ꦺ) kanggo ngowahi swara dadi [é]', 'is_benar' => true, 'urutan' => 3]);
        SoalOpsi::create(['soal_id' => $soalJaw2->id, 'label' => 'D', 'teks' => 'Layar (ꦂ) kanggo ngowahi swara dadi vokal [a]', 'is_benar' => false, 'urutan' => 4]);

        // Soal Jaw 3: Benar / Salah (Aksara Nglegena Dentawyanjana)
        $soalJaw3 = Soal::create([
            'guru_id' => $guruJaw->id,
            'mata_pelajaran_id' => $mapelJaw->id,
            'kategori_soal_id' => $katJawHanacaraka->id,
            'tipe' => 'benar_salah',
            'pertanyaan' => 'Aksara Jawa Nglegena utawa Dentawyanjana iku cacahe ana 20 aksara, kang kabeh isih wutuh durung kawuwuhan sandhangan apa-apa, diwiwiti saka aksara Ha (ꦲ) lan dipungkasi aksara Nga (ꦔ).',
            'poin' => 15,
            'pembahasan' => 'Aksara Jawa baku (Nglegena) cacahe pancen ana 20 aksara: ha, na, ca, ra, ka, da, ta, sa, wa, la, pa, dha, ja, ya, nya, ma, ga, ba, tha, nga. Mula pranyatan iki BENER.',
        ]);
        SoalOpsi::create(['soal_id' => $soalJaw3->id, 'label' => 'Benar', 'teks' => 'Benar (Bener)', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $soalJaw3->id, 'label' => 'Salah', 'teks' => 'Salah (Kleru)', 'is_benar' => false, 'urutan' => 2]);

        // Soal Jaw 4: Isian Singkat (Nulis Aksara Jawa)
        $soalJaw4 = Soal::create([
            'guru_id' => $guruJaw->id,
            'mata_pelajaran_id' => $mapelJaw->id,
            'kategori_soal_id' => $katJawHanacaraka->id,
            'tipe' => 'isian_singkat',
            'pertanyaan' => 'Salinen tembung « sekolah » ing ngisor iki migunakake aksara Jawa kanthi bener lan trep! (Gunakake papan tombol bantuan karakter khusus ing ngisor iki):',
            'poin' => 15,
            'kunci_jawaban_singkat' => 'ꦱꦼꦏꦺꦴꦭꦃ',
            'pembahasan' => 'Tembung « sekolah » ditulis aksara Jawa: Sa dipepet (ꦱꦼ), Ka ditaling tarung (ꦏꦺꦴ), La diwignyan (ꦭꦃ) dadi « ꦱꦼꦏꦺꦴꦭꦃ ».',
        ]);

        // Soal Jaw 5: Essay (Unggah-Ungguh Basa Jawa)
        $soalJaw5 = Soal::create([
            'guru_id' => $guruJaw->id,
            'mata_pelajaran_id' => $mapelJaw->id,
            'kategori_soal_id' => $katJawHanacaraka->id,
            'tipe' => 'essay',
            'pertanyaan' => 'Unggah-ungguh basa mujudake tata caraning basa Jawa miturut trapsila lan subasita nalika sesrawungan.'."\n\n".
                'a) Terangna bedane antarane Basa Ngoko Lugu lan Basa Krama Alus (Inggil)!'."\n".
                'b) Tulisen tuladha ukara 1 wae nganggo Basa Krama Alus nalika kowe matur nyuwun ijin marang Bapak utawa Ibu Guru ing sekolahan!',
            'poin' => 30,
            'pembahasan' => "Pedoman pambiji essay:\n".
                "a) Basa Ngoko Lugu digunakake marang kanca sapantaran, tetembungane kabeh ngoko. Dene Basa Krama Alus digunakake marang wong kang luwih sepuh/diajeni, tetembungane nganggo krama inggil kanggo ngurmati wong liya.\n".
                'b) Tuladha ukara Krama Alus: « Nyuwun sewu Bapak/Ibu Guru, kepareng kula nyuwun ijin badhe dhateng pakiwan rumiyin. » utawa ukara liyane kang trep tata kramane.',
        ]);

        // ==========================================
        // SOAL BAHASA JERMAN (DEUTSCH A1/A2)
        // ==========================================

        // Soal Deu 1: Pilihan Ganda (Wortschatz & Bauwerk mit Bildoptionen)
        $soalDeu1 = Soal::create([
            'guru_id' => $guruDeu->id,
            'mata_pelajaran_id' => $mapelDeu->id,
            'kategori_soal_id' => $katDeuGrammatik->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Betrachten Sie die Abbildung unten aufmerksam! Welches weltberühmte klassizistische Baudenkmal in der deutschen Hauptstadt Berlin ist auf der Abbildung zu sehen?',
            'poin' => 20,
            'pembahasan' => 'Das Brandenburger Tor in Berlin ist ein frühklassizistisches Triumphtor, das auf Anweisung des preußischen Königs Friedrich Wilhelm II. erbaut wurde. Es ist das bekannteste Wahrzeichen Berlins und ein nationales Symbol für die deutsche Einheit.',
        ]);
        SoalOpsi::create(['soal_id' => $soalDeu1->id, 'label' => 'A', 'teks' => 'Das Brandenburger Tor', 'media_path' => 'soal/opsi-brandenburger-tor.png', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $soalDeu1->id, 'label' => 'B', 'teks' => 'Der Kölner Dom', 'is_benar' => false, 'urutan' => 2]);
        SoalOpsi::create(['soal_id' => $soalDeu1->id, 'label' => 'C', 'teks' => 'Das Schloss Neuschwanstein', 'is_benar' => false, 'urutan' => 3]);
        SoalOpsi::create(['soal_id' => $soalDeu1->id, 'label' => 'D', 'teks' => 'Die Frauenkirche Dresden', 'is_benar' => false, 'urutan' => 4]);

        // Soal Deu 2: Pilihan Ganda Kompleks (Umlaute ä, ö, ü und Eszett ß)
        $soalDeu2 = Soal::create([
            'guru_id' => $guruDeu->id,
            'mata_pelajaran_id' => $mapelDeu->id,
            'kategori_soal_id' => $katDeuGrammatik->id,
            'tipe' => 'pilihan_ganda_kompleks',
            'pertanyaan' => 'Welche der folgenden deutschen Sätze verwenden die Umlaute (ä, ö, ü) und das Eszett (ß) grammatikalisch und orthographisch völlig KORREKT? (Wählen Sie alle zutreffenden Optionen aus)',
            'poin' => 20,
            'pembahasan' => "Grammatikalische und orthographische Analyse:\n".
                "1) « Die fleißigen Schüler essen frische Äpfel während der Pause. » (fleißigen mit ß, Äpfel mit Ä-Umlaut sind absolut korrekt).\n".
                "2) « Mein älterer Bruder wohnt in einer großen und schönen Wohnung in Österreich. » (älterer, großen, schönen, Österreich sind alle korrekt geschrieben).\n".
                "3) « Wir müssen pünktlich am Hauptbahnhof sein, um den Schnellzug nach München zu nehmen. » (müssen, pünktlich, München sind korrekt).\n".
                '4) « ich trinke gerne kalten kaffee ohne zucker » ist falsch, weil Substantive im Deutschen immer großgeschrieben werden müssen (Kaffee, Zucker) und der Satzanfang großgeschrieben wird.',
        ]);
        SoalOpsi::create(['soal_id' => $soalDeu2->id, 'label' => 'A', 'teks' => 'Die fleißigen Schüler essen frische Äpfel während der Pause.', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $soalDeu2->id, 'label' => 'B', 'teks' => 'Mein älterer Bruder wohnt in einer großen und schönen Wohnung in Österreich.', 'is_benar' => true, 'urutan' => 2]);
        SoalOpsi::create(['soal_id' => $soalDeu2->id, 'label' => 'C', 'teks' => 'Wir müssen pünktlich am Hauptbahnhof sein, um den Schnellzug nach München zu nehmen.', 'is_benar' => true, 'urutan' => 3]);
        SoalOpsi::create(['soal_id' => $soalDeu2->id, 'label' => 'D', 'teks' => 'ich trinke gerne kalten kaffee ohne zucker am morgen.', 'is_benar' => false, 'urutan' => 4]);

        // Soal Deu 3: Benar / Salah (Großschreibung der Substantive)
        $soalDeu3 = Soal::create([
            'guru_id' => $guruDeu->id,
            'mata_pelajaran_id' => $mapelDeu->id,
            'kategori_soal_id' => $katDeuGrammatik->id,
            'tipe' => 'benar_salah',
            'pertanyaan' => 'In der deutschen Rechtschreibung und Grammatik werden ausnahmslos alle Substantive (Nomen) unabhängig von ihrer Stellung im Satz immer mit einem großen Anfangsbuchstaben geschrieben (z. B. der Tisch, das Buch, die Schule).',
            'poin' => 15,
            'pembahasan' => 'Eines der wichtigsten Kennzeichen der deutschen Orthographie ist die konsequente Substantivgroßschreibung: Alle Nomen und substantivierten Wörter werden mit großem Anfangsbuchstaben geschrieben. Die Aussage ist daher RICHTIG (BENAR).',
        ]);
        SoalOpsi::create(['soal_id' => $soalDeu3->id, 'label' => 'Benar', 'teks' => 'Benar (Richtig)', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $soalDeu3->id, 'label' => 'Salah', 'teks' => 'Salah (Falsch)', 'is_benar' => false, 'urutan' => 2]);

        // Soal Deu 4: Isian Singkat (Wortschatz mit Artikel)
        $soalDeu4 = Soal::create([
            'guru_id' => $guruDeu->id,
            'mata_pelajaran_id' => $mapelDeu->id,
            'kategori_soal_id' => $katDeuGrammatik->id,
            'tipe' => 'isian_singkat',
            'pertanyaan' => 'Wie lautet das deutsche Nomen für das indonesische Wort « sekolah »? (Tuliskan kosakata dalam bahasa Jerman beserta artikel pastinya, contoh: « die Schule » atau kata bendanya « Schule »):',
            'poin' => 15,
            'kunci_jawaban_singkat' => 'die Schule',
            'pembahasan' => 'Das indonesische Wort « sekolah » heißt auf Deutsch « die Schule » (feminin, daher mit dem bestimmten Artikel « die »).',
        ]);

        // Soal Deu 5: Essay (Schriftlicher Ausdruck - Sich Vorstellen)
        $soalDeu5 = Soal::create([
            'guru_id' => $guruDeu->id,
            'mata_pelajaran_id' => $mapelDeu->id,
            'kategori_soal_id' => $katDeuGrammatik->id,
            'tipe' => 'essay',
            'pertanyaan' => 'Schreiben Sie einen kurzen und strukturierten Vorstellungstext auf Deutsch (3 bis 5 Sätze) mit folgenden Angaben:'."\n".
                '1) Ihr Name und wie alt Sie sind (z. B. « Hallo! Ich heiße... und ich bin ... Jahre alt »).'."\n".
                '2) Woher Sie kommen und wo Sie wohnen (z. B. « Ich komme aus Indonesien und ich wohne in... »).'."\n".
                '3) Ihr Lieblingshobby oder Schulfach (z. B. « Mein Lieblingsfach ist... » oder « In meiner Freizeit spiele ich gerne... »).',
            'poin' => 30,
            'pembahasan' => "Bewertungskriterien für die Textproduktion:\n".
                "- Inhaltliche Vollständigkeit (Name, Alter, Herkunft/Wohnort, Hobby/Lieblingsfach).\n".
                "- Korrekte Verbbildung und Verbposition im Hauptsatz (Verb an zweiter Position).\n".
                "- Großschreibung aller Substantive und Satzanfänge.\n".
                '- Angemessener Wortschatz der Stufen A1-A2.',
        ]);

        // ==========================================
        // SOAL BAHASA JEPANG (日本語 NIHONGO N5/N4)
        // ==========================================

        // Soal Jpn 1: Pilihan Ganda (Landmark Budaya Jepang dengan Opsi Gambar)
        $soalJpn1 = Soal::create([
            'guru_id' => $guruJpn->id,
            'mata_pelajaran_id' => $mapelJpn->id,
            'kategori_soal_id' => $katJpnBunpou->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => "Perhatikan ilustrasi di bawah ini dengan saksama!\n".
                'Manakah nama gunung berapi tertinggi dan termasyhur di Jepang (3.776 mdpl) yang menjadi simbol sakral kebudayaan nasional Negeri Sakura?',
            'poin' => 20,
            'pembahasan' => 'Gunung Fuji (富士山 - Fujisan) adalah gunung tertinggi di Jepang dengan ketinggian 3.776 meter. Gunung ini menjadi salah satu dari « Tiga Gunung Suci » di Jepang bersama Gunung Tate dan Gunung Haku, serta ditetapkan sebagai Situs Warisan Dunia UNESCO.',
        ]);
        SoalOpsi::create(['soal_id' => $soalJpn1->id, 'label' => 'A', 'teks' => '富士山 (Fujisan - Gunung Fuji)', 'media_path' => 'soal/opsi-gunung-fuji.png', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $soalJpn1->id, 'label' => 'B', 'teks' => '阿蘇山 (Asosan - Gunung Aso)', 'is_benar' => false, 'urutan' => 2]);
        SoalOpsi::create(['soal_id' => $soalJpn1->id, 'label' => 'C', 'teks' => '金閣寺 (Kinkaku-ji - Kuil Emas)', 'is_benar' => false, 'urutan' => 3]);
        SoalOpsi::create(['soal_id' => $soalJpn1->id, 'label' => 'D', 'teks' => '東京タワー (Tokyo Tower)', 'is_benar' => false, 'urutan' => 4]);

        // Soal Jpn 2: Pilihan Ganda Kompleks (Partikel / 助詞 Joshi & Furigana)
        $soalJpn2 = Soal::create([
            'guru_id' => $guruJpn->id,
            'mata_pelajaran_id' => $mapelJpn->id,
            'kategori_soal_id' => $katJpnBunpou->id,
            'tipe' => 'pilihan_ganda_kompleks',
            'pertanyaan' => "Perhatikan kalimat-kalimat berbahasa Jepang di bawah ini!\n".
                'Manakah kalimat yang menggunakan partikel (助詞) dan tata bahasa (文法) secara TEPAT dan BENAR? (Pilih semua opsi yang benar)',
            'poin' => 20,
            'pembahasan' => "Analisis tata bahasa dan partikel:\n".
                "1) « 毎日<ruby>図書館<rt>としょかん</rt></ruby>で日本語を<ruby>勉強<rt>べんきょう</rt></ruby>します。» (Benar: で menyatakan tempat aktivitas, を menyatakan objek langsung).\n".
                "2) « 私は明日<ruby>友達<rt>ともだち</rt></ruby>と<ruby>新幹線<rt>しんかんせん</rt></ruby>で東京へ行きます。» (Benar: と menyatakan kawan penyerta, で menyatakan sarana transportasi, へ menyatakan arah tujuan).\n".
                "3) « 朝ごはんを食べてから、学校に行きます。» (Benar: pola ~te kara menyatakan urutan kegiatan, に menyatakan tujuan perpindahan).\n".
                "4) « 私は日本語がを話します。» (Salah: partikel 'ga' dan 'o' bertumpukan dan tidak baku).",
        ]);
        SoalOpsi::create(['soal_id' => $soalJpn2->id, 'label' => 'A', 'teks' => '毎日図書館で日本語を勉強します。 (Setiap hari belajar bahasa Jepang di perpustakaan)', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $soalJpn2->id, 'label' => 'B', 'teks' => '私は明日友達と新幹線で東京へ行きます。 (Besok saya pergi ke Tokyo naik shinkansen bersama kawan)', 'is_benar' => true, 'urutan' => 2]);
        SoalOpsi::create(['soal_id' => $soalJpn2->id, 'label' => 'C', 'teks' => '朝ごはんを食べてから、学校に行きます。 (Setelah sarapan, pergi ke sekolah)', 'is_benar' => true, 'urutan' => 3]);
        SoalOpsi::create(['soal_id' => $soalJpn2->id, 'label' => 'D', 'teks' => '私は日本語がを話します。', 'is_benar' => false, 'urutan' => 4]);

        // Soal Jpn 3: Benar / Salah (Fonetik Partikel は dan Pola Kalimat SOV)
        $soalJpn3 = Soal::create([
            'guru_id' => $guruJpn->id,
            'mata_pelajaran_id' => $mapelJpn->id,
            'kategori_soal_id' => $katJpnBunpou->id,
            'tipe' => 'benar_salah',
            'pertanyaan' => 'Dalam tata bahasa Jepang standar, partikel penanda topik「は」selalu dilafalkan sebagai "wa" (bukan "ha"), dan struktur kalimat dasar bahasa Jepang umumnya berpola Subjek - Objek - Predikat (SOV) di mana kata kerja (動詞) selalu diletakkan di akhir kalimat.',
            'poin' => 15,
            'pembahasan' => 'Aturan fonetik partikel Jepang menyatakan bahwa huruf Hiragana「は」ketika berfungsi sebagai partikel penanda topik wajib diucapkan "wa". Selain itu, sintaksis bahasa Jepang menganut tipologi SOV di mana verba/predikat selalu menutup kalimat. Pernyataan tersebut BENAR (正しい).',
        ]);
        SoalOpsi::create(['soal_id' => $soalJpn3->id, 'label' => 'Benar', 'teks' => 'Benar (正しい - Tadashii)', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $soalJpn3->id, 'label' => 'Salah', 'teks' => 'Salah (誤り - Ayamari)', 'is_benar' => false, 'urutan' => 2]);

        // Soal Jpn 4: Isian Singkat (Kosakata Sekolah / がっこう)
        $soalJpn4 = Soal::create([
            'guru_id' => $guruJpn->id,
            'mata_pelajaran_id' => $mapelJpn->id,
            'kategori_soal_id' => $katJpnBunpou->id,
            'tipe' => 'isian_singkat',
            'pertanyaan' => 'Bagaimanakah penulisan kosakata bahasa Jepang untuk kata « sekolah » dalam huruf Hiragana atau Kanji? (Tuliskan kosakata dalam Hiragana seperti « がっこう » atau Kanji « 学校 » atau Romaji « gakkou »):',
            'poin' => 15,
            'kunci_jawaban_singkat' => 'がっこう | 学校 | gakkou',
            'pembahasan' => 'Kosakata bahasa Jepang untuk sekolah adalah がっこう (Gakkou) dengan penulisan kanji 学校 (Gaku = belajar, Kou = bangunan).',
        ]);

        // Soal Jpn 5: Essay (Perkenalan Diri - 自己紹介 Jikoshoukai)
        $soalJpn5 = Soal::create([
            'guru_id' => $guruJpn->id,
            'mata_pelajaran_id' => $mapelJpn->id,
            'kategori_soal_id' => $katJpnBunpou->id,
            'tipe' => 'essay',
            'pertanyaan' => "Tuliskan sebuah teks perkenalan diri sederhana (自己紹介 - Jikoshoukai) dalam bahasa Jepang (3 sampai 5 kalimat) dengan memuat unsur-unsur berikut:\n".
                "1) Salam pembuka dan nama Anda (contoh: « 初めまして、私は...です。»).\n".
                "2) Asal negara atau tempat tinggal (contoh: « インドネシアから来ました。...に住んでいます。»).\n".
                "3) Hobi atau hal yang disukai (contoh: « 趣味は...です。» atau « ...が好きです。»).\n".
                '4) Salam penutup (contoh: « どうぞよろしくお願いします。»).',
            'poin' => 30,
            'pembahasan' => "Pedoman penilaian teks perkenalan diri (Jikoshoukai):\n".
                "- Kesesuaian struktur baku perkenalan (Hajimemashite di awal, Yoroshiku onegaishimasu di akhir).\n".
                "- Ketepatan penggunaan partikel (wa, kara, ni, ga).\n".
                "- Penggunaan bentuk sopan desu/masu secara konsisten.\n".
                '- Penulisan huruf Kana (Hiragana/Katakana) atau Kanji dasar yang rapi.',
        ]);

        // ==========================================
        // SOAL BAHASA JEPANG (日本語 NIHONGO N5/N4)
        // ==========================================

        // Soal Jpn 1: Pilihan Ganda (Landmark Budaya Jepang dengan Opsi Gambar)
        $soalJpn1 = Soal::create([
            'guru_id' => $guruJpn->id,
            'mata_pelajaran_id' => $mapelJpn->id,
            'kategori_soal_id' => $katJpnBunpou->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => "Perhatikan ilustrasi di bawah ini dengan saksama!\n".
                "Manakah nama gunung berapi tertinggi dan termasyhur di Jepang (3.776 mdpl) yang menjadi simbol sakral kebudayaan nasional Negeri Sakura?",
            'poin' => 20,
            'pembahasan' => "Gunung Fuji (富士山 - Fujisan) adalah gunung tertinggi di Jepang dengan ketinggian 3.776 meter. Gunung ini menjadi salah satu dari « Tiga Gunung Suci » di Jepang bersama Gunung Tate dan Gunung Haku, serta ditetapkan sebagai Situs Warisan Dunia UNESCO.",
        ]);
        SoalOpsi::create(['soal_id' => $soalJpn1->id, 'label' => 'A', 'teks' => '富士山 (Fujisan - Gunung Fuji)', 'media_path' => 'soal/opsi-gunung-fuji.png', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $soalJpn1->id, 'label' => 'B', 'teks' => '阿蘇山 (Asosan - Gunung Aso)', 'is_benar' => false, 'urutan' => 2]);
        SoalOpsi::create(['soal_id' => $soalJpn1->id, 'label' => 'C', 'teks' => '金閣寺 (Kinkaku-ji - Kuil Emas)', 'is_benar' => false, 'urutan' => 3]);
        SoalOpsi::create(['soal_id' => $soalJpn1->id, 'label' => 'D', 'teks' => '東京タワー (Tokyo Tower)', 'is_benar' => false, 'urutan' => 4]);

        // Soal Jpn 2: Pilihan Ganda Kompleks (Partikel / 助詞 Joshi & Furigana)
        $soalJpn2 = Soal::create([
            'guru_id' => $guruJpn->id,
            'mata_pelajaran_id' => $mapelJpn->id,
            'kategori_soal_id' => $katJpnBunpou->id,
            'tipe' => 'pilihan_ganda_kompleks',
            'pertanyaan' => "Perhatikan kalimat-kalimat berbahasa Jepang di bawah ini!\n".
                "Manakah kalimat yang menggunakan partikel (助詞) dan tata bahasa (文法) secara TEPAT dan BENAR? (Pilih semua opsi yang benar)",
            'poin' => 20,
            'pembahasan' => "Analisis tata bahasa dan partikel:\n".
                "1) « 毎日<ruby>図書館<rt>としょかん</rt></ruby>で日本語を<ruby>勉強<rt>べんきょう</rt></ruby>します。» (Benar: で menyatakan tempat aktivitas, を menyatakan objek langsung).\n".
                "2) « 私は明日<ruby>友達<rt>ともだち</rt></ruby>と<ruby>新幹線<rt>しんかんせん</rt></ruby>で東京へ行きます。» (Benar: と menyatakan kawan penyerta, で menyatakan sarana transportasi, へ menyatakan arah tujuan).\n".
                "3) « 朝ごはんを食べてから、学校に行きます。» (Benar: pola ~te kara menyatakan urutan kegiatan, に menyatakan tujuan perpindahan).\n".
                "4) « 私は日本語がを話します。» (Salah: partikel 'ga' dan 'o' bertumpukan dan tidak baku).",
        ]);
        SoalOpsi::create(['soal_id' => $soalJpn2->id, 'label' => 'A', 'teks' => '毎日図書館で日本語を勉強します。 (Setiap hari belajar bahasa Jepang di perpustakaan)', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $soalJpn2->id, 'label' => 'B', 'teks' => '私は明日友達と新幹線で東京へ行きます。 (Besok saya pergi ke Tokyo naik shinkansen bersama kawan)', 'is_benar' => true, 'urutan' => 2]);
        SoalOpsi::create(['soal_id' => $soalJpn2->id, 'label' => 'C', 'teks' => '朝ごはんを食べてから、学校に行きます。 (Setelah sarapan, pergi ke sekolah)', 'is_benar' => true, 'urutan' => 3]);
        SoalOpsi::create(['soal_id' => $soalJpn2->id, 'label' => 'D', 'teks' => '私は日本語がを話します。', 'is_benar' => false, 'urutan' => 4]);

        // Soal Jpn 3: Benar / Salah (Fonetik Partikel は dan Pola Kalimat SOV)
        $soalJpn3 = Soal::create([
            'guru_id' => $guruJpn->id,
            'mata_pelajaran_id' => $mapelJpn->id,
            'kategori_soal_id' => $katJpnBunpou->id,
            'tipe' => 'benar_salah',
            'pertanyaan' => "Dalam tata bahasa Jepang standar, partikel penanda topik「は」selalu dilafalkan sebagai \"wa\" (bukan \"ha\"), dan struktur kalimat dasar bahasa Jepang umumnya berpola Subjek - Objek - Predikat (SOV) di mana kata kerja (動詞) selalu diletakkan di akhir kalimat.",
            'poin' => 15,
            'pembahasan' => "Aturan fonetik partikel Jepang menyatakan bahwa huruf Hiragana「は」ketika berfungsi sebagai partikel penanda topik wajib diucapkan \"wa\". Selain itu, sintaksis bahasa Jepang menganut tipologi SOV di mana verba/predikat selalu menutup kalimat. Pernyataan tersebut BENAR (正しい).",
        ]);
        SoalOpsi::create(['soal_id' => $soalJpn3->id, 'label' => 'Benar', 'teks' => 'Benar (正しい - Tadashii)', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $soalJpn3->id, 'label' => 'Salah', 'teks' => 'Salah (誤り - Ayamari)', 'is_benar' => false, 'urutan' => 2]);

        // Soal Jpn 4: Isian Singkat (Kosakata Sekolah / がっこう)
        $soalJpn4 = Soal::create([
            'guru_id' => $guruJpn->id,
            'mata_pelajaran_id' => $mapelJpn->id,
            'kategori_soal_id' => $katJpnBunpou->id,
            'tipe' => 'isian_singkat',
            'pertanyaan' => "Bagaimanakah penulisan kosakata bahasa Jepang untuk kata « sekolah » dalam huruf Hiragana atau Kanji? (Tuliskan kosakata dalam Hiragana seperti « がっこう » atau Kanji « 学校 » atau Romaji « gakkou »):",
            'poin' => 15,
            'kunci_jawaban_singkat' => 'がっこう | 学校 | gakkou',
            'pembahasan' => "Kosakata bahasa Jepang untuk sekolah adalah がっこう (Gakkou) dengan penulisan kanji 学校 (Gaku = belajar, Kou = bangunan).",
        ]);

        // Soal Jpn 5: Essay (Perkenalan Diri - 自己紹介 Jikoshoukai)
        $soalJpn5 = Soal::create([
            'guru_id' => $guruJpn->id,
            'mata_pelajaran_id' => $mapelJpn->id,
            'kategori_soal_id' => $katJpnBunpou->id,
            'tipe' => 'essay',
            'pertanyaan' => "Tuliskan sebuah teks perkenalan diri sederhana (自己紹介 - Jikoshoukai) dalam bahasa Jepang (3 sampai 5 kalimat) dengan memuat unsur-unsur berikut:\n".
                "1) Salam pembuka dan nama Anda (contoh: « 初めまして、私は...です。»).\n".
                "2) Asal negara atau tempat tinggal (contoh: « インドネシアから来ました。...に住んでいます。»).\n".
                "3) Hobi atau hal yang disukai (contoh: « 趣味は...です。» atau « ...が好きです。»).\n".
                "4) Salam penutup (contoh: « どうぞよろしくお願いします。»).",
            'poin' => 30,
            'pembahasan' => "Pedoman penilaian teks perkenalan diri (Jikoshoukai):\n".
                "- Kesesuaian struktur baku perkenalan (Hajimemashite di awal, Yoroshiku onegaishimasu di akhir).\n".
                "- Ketepatan penggunaan partikel (wa, kara, ni, ga).\n".
                "- Penggunaan bentuk sopan desu/masu secara konsisten.\n".
                "- Penulisan huruf Kana (Hiragana/Katakana) atau Kanji dasar yang rapi.",
        ]);

        // 8. PAKET JADWAL UJIAN CBT LENGKAP

        // Ujian 1: PTS Matematika Terpadu (Ketat / Lockdown Anti-Cheat)
        $ujianMtk = Ujian::create([
            'guru_id' => $guruMtk->id,
            'mata_pelajaran_id' => $mapelMtk->id,
            'judul' => 'Penilaian Tengah Semester (PTS) Matematika Terpadu',
            'deskripsi' => 'Ujian matematika wajib mencakup kalkulus, diferensial, integral dan aljabar. Dilarang keras membuka tab lain atau keluar dari mode fullscreen.',
            'waktu_mulai' => now()->subHours(2),
            'waktu_selesai' => now()->addDays(7),
            'durasi_menit' => 90,
            'token' => 'MTK123',
            'is_active' => true,
            'is_anti_cheat' => true,
            'acak_soal' => false,
            'acak_opsi' => false,
            'tampilkan_nilai' => true,
            'kkm' => 75.0,
        ]);
        UjianKelas::create(['ujian_id' => $ujianMtk->id, 'kelas_id' => $kelasX->id]);
        UjianKelas::create(['ujian_id' => $ujianMtk->id, 'kelas_id' => $kelasXI->id]);

        $daftarSoalMtk = [
            ['soal_id' => $soalMtk1->id, 'urutan' => 1, 'poin' => 20],
            ['soal_id' => $soalMtk2->id, 'urutan' => 2, 'poin' => 20],
            ['soal_id' => $soalMtk3->id, 'urutan' => 3, 'poin' => 15],
            ['soal_id' => $soalMtk4->id, 'urutan' => 4, 'poin' => 15],
            ['soal_id' => $soalMtk5->id, 'urutan' => 5, 'poin' => 30],
        ];
        foreach ($daftarSoalMtk as $su) {
            UjianSoal::create([
                'ujian_id' => $ujianMtk->id,
                'soal_id' => $su['soal_id'],
                'urutan' => $su['urutan'],
                'poin_override' => $su['poin'],
            ]);
        }

        // Ujian 2: Ulangan Harian Fisika (Ketat / Lockdown Anti-Cheat)
        $ujianFis = Ujian::create([
            'guru_id' => $guruFis->id,
            'mata_pelajaran_id' => $mapelFis->id,
            'judul' => 'Ulangan Harian Mekanika & Dinamika Gerak',
            'deskripsi' => 'Ujian kompetensi dasar hukum Newton, kinetika partikel, dan kekekalan energi.',
            'waktu_mulai' => now()->subDay(),
            'waktu_selesai' => now()->addDays(5),
            'durasi_menit' => 60,
            'token' => 'FIS456',
            'is_active' => true,
            'is_anti_cheat' => true,
            'acak_soal' => true,
            'acak_opsi' => true,
            'tampilkan_nilai' => true,
            'kkm' => 70.0,
        ]);
        UjianKelas::create(['ujian_id' => $ujianFis->id, 'kelas_id' => $kelasX->id]);

        $daftarSoalFis = [
            ['soal_id' => $soalFis1->id, 'urutan' => 1, 'poin' => 20],
            ['soal_id' => $soalFis2->id, 'urutan' => 2, 'poin' => 20],
            ['soal_id' => $soalFis3->id, 'urutan' => 3, 'poin' => 15],
            ['soal_id' => $soalFis4->id, 'urutan' => 4, 'poin' => 15],
            ['soal_id' => $soalFis5->id, 'urutan' => 5, 'poin' => 30],
        ];
        foreach ($daftarSoalFis as $su) {
            UjianSoal::create([
                'ujian_id' => $ujianFis->id,
                'soal_id' => $su['soal_id'],
                'urutan' => $su['urutan'],
                'poin_override' => $su['poin'],
            ]);
        }

        // Ujian 3: Ujian Reaksi Kimia & Stoikiometri (Ketat / Lockdown Anti-Cheat)
        $ujianKim = Ujian::create([
            'guru_id' => $guruKim->id,
            'mata_pelajaran_id' => $mapelKim->id,
            'judul' => 'Ujian Reaksi Kimia & Stoikiometri Larutan',
            'deskripsi' => 'Ujian materi redoks, struktur atom kalsium, dan perhitungan pH larutan asam kuat.',
            'waktu_mulai' => now()->subHours(4),
            'waktu_selesai' => now()->addDays(4),
            'durasi_menit' => 75,
            'token' => 'KIM789',
            'is_active' => true,
            'is_anti_cheat' => true,
            'acak_soal' => false,
            'acak_opsi' => true,
            'tampilkan_nilai' => true,
            'kkm' => 75.0,
        ]);
        UjianKelas::create(['ujian_id' => $ujianKim->id, 'kelas_id' => $kelasX->id]);

        $daftarSoalKim = [
            ['soal_id' => $soalKim1->id, 'urutan' => 1, 'poin' => 20],
            ['soal_id' => $soalKim2->id, 'urutan' => 2, 'poin' => 20],
            ['soal_id' => $soalKim3->id, 'urutan' => 3, 'poin' => 15],
            ['soal_id' => $soalKim4->id, 'urutan' => 4, 'poin' => 15],
            ['soal_id' => $soalKim5->id, 'urutan' => 5, 'poin' => 30],
        ];
        foreach ($daftarSoalKim as $su) {
            UjianSoal::create([
                'ujian_id' => $ujianKim->id,
                'soal_id' => $su['soal_id'],
                'urutan' => $su['urutan'],
                'poin_override' => $su['poin'],
            ]);
        }

        // Ujian 4: Kuis Apresiasi Sastra & Cerita Rakyat (Mode Fleksibel / Anti-Cheat Nonaktif)
        $ujianBin = Ujian::create([
            'guru_id' => $guruBin->id,
            'mata_pelajaran_id' => $mapelBin->id,
            'judul' => 'Kuis Apresiasi Sastra & Cerita Rakyat Nusantara',
            'deskripsi' => 'Kuis literasi cerita rakyat dongeng Nusantara dengan mode fleksibel santai tanpa pemblokiran layar penuh.',
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now()->addDays(10),
            'durasi_menit' => 60,
            'token' => 'DNG123',
            'is_active' => true,
            'is_anti_cheat' => false, // Demonstrasi Ujian Fleksibel
            'acak_soal' => true,
            'acak_opsi' => true,
            'tampilkan_nilai' => true,
            'kkm' => 75.0,
        ]);
        UjianKelas::create(['ujian_id' => $ujianBin->id, 'kelas_id' => $kelasX->id]);
        UjianKelas::create(['ujian_id' => $ujianBin->id, 'kelas_id' => $kelasXI->id]);

        $daftarSoalBin = [
            ['soal_id' => $soalBin1->id, 'urutan' => 1, 'poin' => 20],
            ['soal_id' => $soalBin2->id, 'urutan' => 2, 'poin' => 20],
            ['soal_id' => $soalBin3->id, 'urutan' => 3, 'poin' => 15],
            ['soal_id' => $soalBin4->id, 'urutan' => 4, 'poin' => 15],
            ['soal_id' => $soalBin5->id, 'urutan' => 5, 'poin' => 30],
        ];
        foreach ($daftarSoalBin as $su) {
            UjianSoal::create([
                'ujian_id' => $ujianBin->id,
                'soal_id' => $su['soal_id'],
                'urutan' => $su['urutan'],
                'poin_override' => $su['poin'],
            ]);
        }

        // Ujian 5: Évaluation de Français (Vocabulaire & Grammaire)
        $ujianFra = Ujian::create([
            'guru_id' => $guruFra->id,
            'mata_pelajaran_id' => $mapelFra->id,
            'judul' => 'Évaluation de Français - Grammaire & Vocabulaire',
            'deskripsi' => 'Ujian Bahasa Prancis autentik mencakup pemahaman monumen dan kosakata, ortografi aksen, ligatur, dan keterampilan menulis pengantar.',
            'waktu_mulai' => now()->subHours(3),
            'waktu_selesai' => now()->addDays(8),
            'durasi_menit' => 60,
            'token' => 'FRA123',
            'is_active' => true,
            'is_anti_cheat' => true,
            'acak_soal' => false,
            'acak_opsi' => true,
            'tampilkan_nilai' => true,
            'kkm' => 75.0,
        ]);
        UjianKelas::create(['ujian_id' => $ujianFra->id, 'kelas_id' => $kelasX->id]);
        UjianKelas::create(['ujian_id' => $ujianFra->id, 'kelas_id' => $kelasXI->id]);

        $daftarSoalFra = [
            ['soal_id' => $soalFra1->id, 'urutan' => 1, 'poin' => 20],
            ['soal_id' => $soalFra2->id, 'urutan' => 2, 'poin' => 20],
            ['soal_id' => $soalFra3->id, 'urutan' => 3, 'poin' => 15],
            ['soal_id' => $soalFra4->id, 'urutan' => 4, 'poin' => 15],
            ['soal_id' => $soalFra5->id, 'urutan' => 5, 'poin' => 30],
        ];
        foreach ($daftarSoalFra as $su) {
            UjianSoal::create([
                'ujian_id' => $ujianFra->id,
                'soal_id' => $su['soal_id'],
                'urutan' => $su['urutan'],
                'poin_override' => $su['poin'],
            ]);
        }

        // Ujian 6: Gladhen Basa Jawa & Aksara Hanacaraka
        $ujianJaw = Ujian::create([
            'guru_id' => $guruJaw->id,
            'mata_pelajaran_id' => $mapelJaw->id,
            'judul' => 'Gladhen Basa Jawa & Aksara Hanacaraka',
            'deskripsi' => 'Penilaian kompetensi aksara Jawa Hanacaraka, sandhangan swara, panyigeg wanda, lan unggah-ungguh basa Jawa.',
            'waktu_mulai' => now()->subHours(2),
            'waktu_selesai' => now()->addDays(8),
            'durasi_menit' => 60,
            'token' => 'JAW123',
            'is_active' => true,
            'is_anti_cheat' => true,
            'acak_soal' => false,
            'acak_opsi' => true,
            'tampilkan_nilai' => true,
            'kkm' => 75.0,
        ]);
        UjianKelas::create(['ujian_id' => $ujianJaw->id, 'kelas_id' => $kelasX->id]);
        UjianKelas::create(['ujian_id' => $ujianJaw->id, 'kelas_id' => $kelasXI->id]);

        $daftarSoalJaw = [
            ['soal_id' => $soalJaw1->id, 'urutan' => 1, 'poin' => 20],
            ['soal_id' => $soalJaw2->id, 'urutan' => 2, 'poin' => 20],
            ['soal_id' => $soalJaw3->id, 'urutan' => 3, 'poin' => 15],
            ['soal_id' => $soalJaw4->id, 'urutan' => 4, 'poin' => 15],
            ['soal_id' => $soalJaw5->id, 'urutan' => 5, 'poin' => 30],
        ];
        foreach ($daftarSoalJaw as $su) {
            UjianSoal::create([
                'ujian_id' => $ujianJaw->id,
                'soal_id' => $su['soal_id'],
                'urutan' => $su['urutan'],
                'poin_override' => $su['poin'],
            ]);
        }

        // Ujian 7: Prüfung Deutsch - Grundstufe A1/A2
        $ujianDeu = Ujian::create([
            'guru_id' => $guruDeu->id,
            'mata_pelajaran_id' => $mapelDeu->id,
            'judul' => 'Prüfung Deutsch - Grundstufe A1/A2',
            'deskripsi' => 'Ujian Bahasa Jerman autentik mencakup pemahaman monumen dan kosakata, ortografi Umlaut & Eszett, Substantivgroßschreibung, dan penulisan pengantar.',
            'waktu_mulai' => now()->subHours(2),
            'waktu_selesai' => now()->addDays(8),
            'durasi_menit' => 60,
            'token' => 'DEU123',
            'is_active' => true,
            'is_anti_cheat' => true,
            'acak_soal' => false,
            'acak_opsi' => true,
            'tampilkan_nilai' => true,
            'kkm' => 75.0,
        ]);
        UjianKelas::create(['ujian_id' => $ujianDeu->id, 'kelas_id' => $kelasX->id]);
        UjianKelas::create(['ujian_id' => $ujianDeu->id, 'kelas_id' => $kelasXI->id]);

        $daftarSoalDeu = [
            ['soal_id' => $soalDeu1->id, 'urutan' => 1, 'poin' => 20],
            ['soal_id' => $soalDeu2->id, 'urutan' => 2, 'poin' => 20],
            ['soal_id' => $soalDeu3->id, 'urutan' => 3, 'poin' => 15],
            ['soal_id' => $soalDeu4->id, 'urutan' => 4, 'poin' => 15],
            ['soal_id' => $soalDeu5->id, 'urutan' => 5, 'poin' => 30],
        ];
        foreach ($daftarSoalDeu as $su) {
            UjianSoal::create([
                'ujian_id' => $ujianDeu->id,
                'soal_id' => $su['soal_id'],
                'urutan' => $su['urutan'],
                'poin_override' => $su['poin'],
            ]);
        }

        // Ujian 8: Penilaian Akhir Semester (PAS) Bahasa Jepang N5
        $ujianJpn = Ujian::create([
            'guru_id' => $guruJpn->id,
            'mata_pelajaran_id' => $mapelJpn->id,
            'judul' => 'Penilaian Akhir Semester (PAS) Bahasa Jepang - Tingkat Dasar N5',
            'deskripsi' => 'Ujian Bahasa Jepang komprehensif mencakup kosakata & objek wisata Jepang bergambar, partikel joshi, fonetik wa & pola SOV, kanji/hiragana gakkou, dan perkenalan diri.',
            'waktu_mulai' => now()->subHours(2),
            'waktu_selesai' => now()->addDays(8),
            'durasi_menit' => 60,
            'token' => 'JPN123',
            'is_active' => true,
            'is_anti_cheat' => true,
            'acak_soal' => false,
            'acak_opsi' => true,
            'tampilkan_nilai' => true,
            'kkm' => 75.0,
        ]);
        UjianKelas::create(['ujian_id' => $ujianJpn->id, 'kelas_id' => $kelasX->id]);
        UjianKelas::create(['ujian_id' => $ujianJpn->id, 'kelas_id' => $kelasXI->id]);

        $daftarSoalJpn = [
            ['soal_id' => $soalJpn1->id, 'urutan' => 1, 'poin' => 20],
            ['soal_id' => $soalJpn2->id, 'urutan' => 2, 'poin' => 20],
            ['soal_id' => $soalJpn3->id, 'urutan' => 3, 'poin' => 15],
            ['soal_id' => $soalJpn4->id, 'urutan' => 4, 'poin' => 15],
            ['soal_id' => $soalJpn5->id, 'urutan' => 5, 'poin' => 30],
        ];
        foreach ($daftarSoalJpn as $su) {
            UjianSoal::create([
                'ujian_id' => $ujianJpn->id,
                'soal_id' => $su['soal_id'],
                'urutan' => $su['urutan'],
                'poin_override' => $su['poin'],
            ]);
        }

        // 9. DATA ATTEMPT & JAWABAN SISWA (SIMULASI REALISTIS)

        // --- Siswa 1: Sangkuriang (Selesai, Menunggu Koreksi Essay Guru) ---
        $opsiBenarMtk1 = SoalOpsi::where('soal_id', $soalMtk1->id)->where('is_benar', true)->first();
        $opsiBenarMtk2 = SoalOpsi::where('soal_id', $soalMtk2->id)->where('is_benar', true)->pluck('id')->toArray();
        $opsiBenarMtk3 = SoalOpsi::where('soal_id', $soalMtk3->id)->where('is_benar', true)->first();

        $attempt1 = ExamAttempt::create([
            'ujian_id' => $ujianMtk->id,
            'user_id' => $createdSiswa[0]->id, // Sangkuriang
            'status' => 'selesai',
            'token_used' => 'MTK123',
            'started_at' => now()->subMinutes(80),
            'finished_at' => now()->subMinutes(10),
            'score_auto' => 70, // 20 + 20 + 15 + 15
            'score_essay' => 0,
            'score_total' => 70,
            'needs_grading' => true,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
            'violation_count' => 0,
            'device_id' => 'device_seed_sangkuriang',
        ]);

        ExamAnswer::create([
            'exam_attempt_id' => $attempt1->id,
            'soal_id' => $soalMtk1->id,
            'selected_opsi_ids' => [$opsiBenarMtk1->id],
            'score_obtained' => 20,
            'is_correct' => true,
            'is_ragu' => false,
        ]);
        ExamAnswer::create([
            'exam_attempt_id' => $attempt1->id,
            'soal_id' => $soalMtk2->id,
            'selected_opsi_ids' => $opsiBenarMtk2,
            'score_obtained' => 20,
            'is_correct' => true,
            'is_ragu' => false,
        ]);
        ExamAnswer::create([
            'exam_attempt_id' => $attempt1->id,
            'soal_id' => $soalMtk3->id,
            'selected_opsi_ids' => [$opsiBenarMtk3->id],
            'score_obtained' => 15,
            'is_correct' => true,
            'is_ragu' => false,
        ]);
        ExamAnswer::create([
            'exam_attempt_id' => $attempt1->id,
            'soal_id' => $soalMtk4->id,
            'jawaban_teks' => '5',
            'score_obtained' => 15,
            'is_correct' => true,
            'is_ragu' => false,
        ]);
        ExamAnswer::create([
            'exam_attempt_id' => $attempt1->id,
            'soal_id' => $soalMtk5->id,
            'jawaban_teks' => "Langkah:\na) Kecepatan peluru v(t) = h'(t) = 40 - 10t = 0 => t = 4 detik.\nb) Ketinggian puncak h(4) = 40(4) - 5(4^2) = 160 - 80 = 80 meter.",
            'score_obtained' => 0,
            'is_correct' => null,
            'is_ragu' => false,
        ]);

        // --- Siswa 2: Timun Mas (Attempt Dilanggar karena Pelanggaran Anti-Cheat) ---
        $attempt2 = ExamAttempt::create([
            'ujian_id' => $ujianMtk->id,
            'user_id' => $createdSiswa[1]->id, // Timun Mas
            'status' => 'dilanggar',
            'token_used' => 'MTK123',
            'started_at' => now()->subMinutes(45),
            'finished_at' => now()->subMinutes(30),
            'score_auto' => 20,
            'score_essay' => 0,
            'score_total' => 20,
            'needs_grading' => false,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
            'violation_count' => 2,
            'device_id' => 'device_seed_timun_mas',
        ]);

        ExamActivityLog::create([
            'exam_attempt_id' => $attempt2->id,
            'event_type' => 'fullscreen_exit',
            'description' => 'Peserta keluar dari mode fullscreen saat ujian berlangsung.',
            'payload' => ['reason' => 'Fullscreen mode deactivated'],
            'created_at' => now()->subMinutes(35),
        ]);

        ExamActivityLog::create([
            'exam_attempt_id' => $attempt2->id,
            'event_type' => 'tab_hidden',
            'description' => 'Peserta berpindah tab atau meminimalkan browser.',
            'payload' => ['visibility' => 'hidden'],
            'created_at' => now()->subMinutes(30),
        ]);

        // --- Siswa 3: Bawang Putih (Telah Dinilai Sempurna Oleh Guru) ---
        $attempt3 = ExamAttempt::create([
            'ujian_id' => $ujianMtk->id,
            'user_id' => $createdSiswa[2]->id, // Bawang Putih
            'status' => 'selesai',
            'token_used' => 'MTK123',
            'started_at' => now()->subHours(1),
            'finished_at' => now()->subMinutes(15),
            'score_auto' => 70,
            'score_essay' => 28,
            'score_total' => 98,
            'needs_grading' => false,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
            'violation_count' => 0,
            'device_id' => 'device_seed_bawang_putih',
        ]);

        ExamAnswer::create([
            'exam_attempt_id' => $attempt3->id,
            'soal_id' => $soalMtk5->id,
            'jawaban_teks' => "Penurunan turunan fungsi tinggi: h'(t) = 40 - 10t = 0 => 10t = 40 => t = 4 detik. Ketinggian maksimum saat t = 4 detik adalah h(4) = 40(4) - 5(16) = 160 - 80 = 80 meter.",
            'score_obtained' => 28,
            'is_correct' => true,
            'catatan_guru' => 'Langkah penurunan diferensial akurat dan perhitungan benar!',
            'is_ragu' => false,
            'is_graded' => true,
            'graded_at' => now()->subMinutes(10),
            'graded_by' => $guruMtk->id,
        ]);
    }
}
