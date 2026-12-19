<?php

namespace App\Services;

use ZipArchive;

/**
 * Membuat template resmi Microsoft Word (.docx) secara native menggunakan ZipArchive
 * dengan dukungan template gabungan maupun template khusus per tipe soal (seluruh 12 tipe soal CBT)
 * dalam format List maupun Tabel.
 */
class WordTemplateExportService
{
    public const WACANA_TYPE = 'wacana_terpadu';

    public const SUPPORTED_TYPES = [
        'pilihan_ganda',
        'pilihan_ganda_kompleks',
        'benar_salah',
        'matrik_benar_salah',
        'isian_singkat',
        'isian_angka',
        'penjodohan',
        'penjodohan_banyak',
        'mengurutkan',
        'pg_kategori',
        'klasifikasi',
        'essay',
    ];

    public function buildTemplateFile(string $format = 'list', ?string $tipe = null): string
    {
        $normalizedType = ($tipe === self::WACANA_TYPE || in_array($tipe, self::SUPPORTED_TYPES, true)) ? $tipe : null;

        $tmpPath = tempnam(sys_get_temp_dir(), 'cbt_word_tpl_');
        if ($tmpPath === false) {
            throw new \RuntimeException('Gagal membuat berkas sementara template Word.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tmpPath, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
            @unlink($tmpPath);
            throw new \RuntimeException('Gagal membuat arsip .docx template.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->relsXml());
        $zip->addFromString('word/_rels/document.xml.rels', $this->documentRelsXml());
        $zip->addFromString(
            'word/document.xml',
            $format === 'tabel' ? $this->tableDocumentXml($normalizedType) : $this->listDocumentXml($normalizedType)
        );
        $zip->close();

        return $tmpPath;
    }

    protected function contentTypesXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
  <Default Extension="xml" ContentType="application/xml"/>
  <Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
</Types>
XML;
    }

    protected function relsXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>
</Relationships>
XML;
    }

    protected function documentRelsXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"/>
XML;
    }

    protected function listDocumentXml(?string $tipe = null): string
    {
        $titleMap = [
            'pilihan_ganda' => 'TEMPLATE SOAL WORD - PILIHAN GANDA (1 JAWABAN BENAR)',
            'pilihan_ganda_kompleks' => 'TEMPLATE SOAL WORD - KOTAK CENTANG / PG KOMPLEKS (MCMA)',
            'benar_salah' => 'TEMPLATE SOAL WORD - BENAR / SALAH',
            'matrik_benar_salah' => 'TEMPLATE SOAL WORD - MATRIK BENAR / SALAH',
            'isian_singkat' => 'TEMPLATE SOAL WORD - ISIAN SINGKAT',
            'isian_angka' => 'TEMPLATE SOAL WORD - ISIAN ANGKA TOLERANSI',
            'penjodohan' => 'TEMPLATE SOAL WORD - MENJODOHKAN (1 PASANGAN)',
            'penjodohan_banyak' => 'TEMPLATE SOAL WORD - MENJODOHKAN BANYAK PASANGAN',
            'mengurutkan' => 'TEMPLATE SOAL WORD - MENGURUTKAN',
            'pg_kategori' => 'TEMPLATE SOAL WORD - PILIHAN GANDA KATEGORI',
            'klasifikasi' => 'TEMPLATE SOAL WORD - TARIK & LETAKKAN KLASIFIKASI',
            'essay' => 'TEMPLATE SOAL WORD - PARAGRAF / ESSAY',
            self::WACANA_TYPE => 'TEMPLATE SOAL WORD - WACANA TERPADU (MULTI-SOAL)',
        ];

        $paragraphs = [
            $this->p($titleMap[$tipe] ?? 'TEMPLATE IMPORT SOAL WORD (.DOCX) - LENGKAP 12 TIPE SOAL CBT', true),
            $this->p('Petunjuk Pengisian (bagian di atas garis === otomatis diabaikan saat import):'),
            $this->p('- Awali setiap soal dengan nomor urut (1., 2., 3., dst.).'),
            $this->p('- Gambar (Insert -> Pictures) dapat disisipkan tepat di bawah pertanyaan atau opsi jawaban.'),
            $this->p('- Rumus matematika & kimia mendukung sintaks KaTeX $...$.'),
        ];

        if ($tipe === self::WACANA_TYPE) {
            $paragraphs[] = $this->p('- Bungkus teks bacaan dengan [WACANA] dan [/WACANA], lalu tulis "Judul: ..." di baris pertama.');
            $paragraphs[] = $this->p('- Semua soal bernomor di bawah blok [WACANA] otomatis terhubung ke wacana tersebut.');
            $paragraphs[] = $this->p('- Akhiri kelompok soal wacana dengan [/AKHIR_WACANA] (opsional, atau otomatis berganti saat [WACANA] baru dimulai).');
        }

        $paragraphs[] = $this->p('===');
        $paragraphs[] = $this->p('');

        $examples = $this->listExamplesByType($tipe);
        foreach ($examples as $line) {
            $paragraphs[] = $this->p($line);
        }

        $body = implode('', $paragraphs);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:body>'.$body.'<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1440" w:right="1440" w:bottom="1440" w:left="1440" w:header="708" w:footer="708" w:gutter="0"/></w:sectPr></w:body>'
            .'</w:document>';
    }

    /**
     * @return array<int, string>
     */
    protected function listExamplesByType(?string $tipe): array
    {
        $examplesByType = [
            'pilihan_ganda' => [
                'Hasil dari $\int 2x \, dx$ adalah ...',
                'A. $x^2 + C$',
                'B. $2x^2 + C$',
                'C. $x + C$',
                'D. $2 + C$',
                'E. $x^3 + C$',
                'Kunci: A',
                'Poin: 2',
                'Pembahasan: Integral pangkat ditambah 1 lalu dibagi pangkat baru.',
            ],
            'pilihan_ganda_kompleks' => [
                'Pilihlah dua bilangan prima di bawah ini!',
                'Tipe: pilihan_ganda_kompleks',
                'A. 2',
                'B. 4',
                'C. 5',
                'D. 9',
                'E. 10',
                'Kunci: A, C',
                'Poin: 3',
                'Pembahasan: 2 dan 5 hanya memiliki dua faktor yaitu 1 dan dirinya sendiri.',
            ],
            'benar_salah' => [
                'Air murni mendidih pada suhu 100 derajat Celsius pada tekanan 1 atm.',
                'Tipe: benar_salah',
                'Kunci: Benar',
                'Poin: 2',
                'Pembahasan: Titik didih standar air pada tekanan 1 atm adalah 100 C.',
            ],
            'matrik_benar_salah' => [
                'Tentukan apakah pernyataan-pernyataan berikut Benar atau Salah!',
                'Tipe: matrik_benar_salah',
                'A. Air mendidih pada suhu 100 derajat Celcius [Benar]',
                'B. Matahari terbit dari arah barat [Salah]',
                'C. Indonesia merdeka pada tahun 1945 [Benar]',
                'Poin: 3',
                'Pembahasan: Format lain yang didukung: Kunci: A=Benar, B=Salah, C=Benar.',
            ],
            'isian_singkat' => [
                'Ibu kota Provinsi Daerah Istimewa Yogyakarta adalah ...',
                'Tipe: isian_singkat',
                'Kunci: Yogyakarta',
                'Poin: 2',
                'Pembahasan: Jawaban singkat dicocokkan tanpa membedakan huruf besar/kecil.',
            ],
            'isian_angka' => [
                'Sebuah lingkaran memiliki jari-jari 7 cm ($\pi \approx 3.14$). Hitung luasnya dalam $cm^2$!',
                'Tipe: isian_angka',
                'Kunci: 153.86',
                'Toleransi: 0.5',
                'Poin: 3',
                'Pembahasan: Jawaban siswa dalam rentang 153.36 s/d 154.36 dianggap benar.',
            ],
            'penjodohan' => [
                'Pasangkan negara berikut dengan ibu kotanya!',
                'Tipe: penjodohan',
                'A. Indonesia => Jakarta',
                'B. Jepang => Tokyo',
                'C. Prancis => Paris',
                'D. Mesir => Kairo',
                'Poin: 4',
                'Pembahasan: Gunakan tanda "=>" untuk memisahkan sisi kiri dan pasangan kanan.',
            ],
            'penjodohan_banyak' => [
                'Pasangkan perangkat komputer berikut dengan fungsinya (satu perangkat bisa memiliki lebih dari satu fungsi)!',
                'Tipe: penjodohan_banyak',
                'Kanan:',
                'R1. Perangkat Input',
                'R2. Perangkat Output',
                'R3. Media Penyimpanan',
                'Kiri:',
                'L1. Keyboard => R1',
                'L2. Touchscreen => R1, R2',
                'L3. SSD => R3',
                'Poin: 4',
                'Pembahasan: Definisikan pilihan kanan (R1, R2, ...) lalu pasangkan premis kiri (L1, L2, ...) dengan => R1, R2.',
            ],
            'mengurutkan' => [
                'Urutkan tahapan siklus air berikut dari awal hingga akhir!',
                'Tipe: mengurutkan',
                'A. Evaporasi (Penguapan)',
                'B. Kondensasi (Pengembunan)',
                'C. Presipitasi (Hujan)',
                'D. Infiltrasi (Penyerapan)',
                'Kunci: A, B, C, D',
                'Poin: 3',
                'Pembahasan: Isi Kunci sesuai urutan huruf yang benar (misal: C, A, D, B jika opsi diacak).',
            ],
            'pg_kategori' => [
                'Tentukan kategori setiap pernyataan berikut ini!',
                'Tipe: pg_kategori',
                'Kategori: Sesuai, Tidak Sesuai',
                'A. Penggunaan energi surya ramah lingkungan [Sesuai]',
                'B. Pembakaran sampah plastik mengurangi polusi udara [Tidak Sesuai]',
                'C. Daur ulang kertas menghemat penebangan pohon [Sesuai]',
                'Poin: 3',
                'Pembahasan: Tulis nama kategori di dalam tanda kurung siku [Nama Kategori] di akhir tiap pernyataan.',
            ],
            'klasifikasi' => [
                'Kelompokkan hewan berikut ke dalam kelasnya masing-masing!',
                'Tipe: klasifikasi',
                'Kategori: Mamalia, Reptil',
                'A. Paus [Mamalia]',
                'B. Komodo [Reptil]',
                'C. Kelelawar [Mamalia]',
                'D. Buaya [Reptil]',
                'Poin: 4',
                'Pembahasan: Siswa akan menarik tiap item ke dalam kotak kelompok yang sesuai.',
            ],
            'essay' => [
                'Jelaskan bunyi Hukum II Newton beserta rumusnya!',
                'Tipe: essay',
                'Kunci: Percepatan benda berbanding lurus dengan resultan gaya ($\Sigma F = m \cdot a$).',
                'Poin: 5',
                'Pembahasan: Koreksi essay dilakukan manual oleh guru berdasarkan rubrik.',
            ],
        ];

        $secondExamples = [
            'pilihan_ganda' => ['2. Ibu kota negara Indonesia adalah ...', 'A. Bandung', 'B. Surabaya', 'C. Jakarta', 'D. Medan', 'Kunci: C', 'Poin: 2'],
            'pilihan_ganda_kompleks' => ['2. Manakah yang termasuk perangkat keras (hardware) komputer?', 'Tipe: pilihan_ganda_kompleks', 'A. Processor (CPU)', 'B. Microsoft Word', 'C. RAM', 'D. Google Chrome', 'Kunci: A, C', 'Poin: 3'],
            'benar_salah' => ['2. Bilangan 9 merupakan bilangan prima.', 'Tipe: benar_salah', 'Kunci: Salah', 'Poin: 2'],
            'matrik_benar_salah' => ['2. Tentukan kebenaran fakta geografi berikut!', 'Tipe: matrik_benar_salah', 'A. Sungai Nil berada di benua Afrika [Benar]', 'B. Gunung Everest adalah gunung tertinggi di dunia [Benar]', 'C. Samudra Pasifik adalah samudra terkecil [Salah]', 'Poin: 3'],
            'isian_singkat' => ['2. Lambang kimia untuk unsur air adalah ...', 'Tipe: isian_singkat', 'Kunci: H2O', 'Poin: 2'],
            'isian_angka' => ['2. Nilai $\sqrt{225}$ adalah ...', 'Tipe: isian_angka', 'Kunci: 15', 'Toleransi: 0', 'Poin: 2'],
            'penjodohan' => ['2. Pasangkan besaran pokok dengan satuannya (SI)!', 'Tipe: penjodohan', 'A. Panjang => Meter', 'B. Massa => Kilogram', 'C. Waktu => Sekon', 'Poin: 3'],
            'penjodohan_banyak' => ['2. Pasangkan bilangan berikut dengan faktor primanya!', 'Tipe: penjodohan_banyak', 'Kanan:', 'R1. 2', 'R2. 3', 'R3. 5', 'Kiri:', 'L1. 6 => R1, R2', 'L2. 15 => R2, R3', 'Poin: 3'],
            'mengurutkan' => ['2. Urutkan satuan panjang dari yang terbesar hingga terkecil!', 'Tipe: mengurutkan', 'A. Meter (m)', 'B. Kilometer (km)', 'C. Milimeter (mm)', 'D. Sentimeter (cm)', 'Kunci: B, A, D, C', 'Poin: 3'],
            'pg_kategori' => ['2. Klasifikasikan sifat zat berikut!', 'Tipe: pg_kategori', 'Kategori: Padat, Cair', 'A. Volume dan bentuk tetap [Padat]', 'B. Mengikuti bentuk wadahnya [Cair]', 'Poin: 2'],
            'klasifikasi' => ['2. Kelompokkan komponen berikut!', 'Tipe: klasifikasi', 'Kategori: Hardware, Software', 'A. Keyboard [Hardware]', 'B. Sistem Operasi Linux [Software]', 'Poin: 2'],
            'essay' => ['2. Uraikan perbedaan antara energi kinetik dan energi potensial beserta contohnya!', 'Tipe: essay', 'Poin: 10'],
        ];

        if ($tipe === self::WACANA_TYPE) {
            return [
                '[WACANA]',
                'Judul: Ekosistem Hutan Hujan Tropis',
                'Hutan hujan tropis merupakan salah satu ekosistem dengan keanekaragaman hayati tertinggi di dunia. Pepohonan yang tinggi dan rapat menciptakan berbagai lapisan tajuk yang menjadi habitat bagi ribuan spesies burung, serangga, mamalia, dan tumbuhan epifit.',
                'Selain menjadi rumah bagi flora dan fauna, hutan hujan tropis juga berperan penting dalam menjaga keseimbangan iklim global. Melalui proses fotosintesis, pepohonan menyerap karbon dioksida dari atmosfer dan melepaskan oksigen yang dibutuhkan makhluk hidup.',
                '[/WACANA]',
                '',
                '1. Apa peran utama hutan hujan tropis bagi iklim global berdasarkan bacaan di atas?',
                'Tipe: pilihan_ganda',
                'A. Meningkatkan kadar karbon dioksida di udara',
                'B. Menyerap karbon dioksida dan melepaskan oksigen',
                'C. Mempercepat penguapan air laut',
                'D. Mengurangi jumlah tumbuhan epifit',
                'Kunci: B',
                'Poin: 2',
                'Pembahasan: Paragraf kedua menjelaskan bahwa fotosintesis menyerap CO2 dan menghasilkan O2.',
                '',
                '2. Pilihlah pernyataan yang sesuai dengan isi teks bacaan!',
                'Tipe: pilihan_ganda_kompleks',
                'A. Hutan hujan tropis memiliki keanekaragaman hayati sangat tinggi',
                'B. Hutan hujan tropis tidak berpengaruh terhadap iklim global',
                'C. Lapisan tajuk menjadi habitat bagi berbagai spesies',
                'D. Pepohonan menyerap oksigen saat fotosintesis',
                'Kunci: A, C',
                'Poin: 3',
                'Pembahasan: Pernyataan A dan C sesuai dengan paragraf pertama.',
                '',
                '3. Jelaskan secara singkat mengapa kelestarian hutan hujan tropis penting bagi makhluk hidup!',
                'Tipe: essay',
                'Kunci: Karena menjadi habitat ribuan spesies sekaligus menghasilkan oksigen dan menyerap karbon dioksida.',
                'Poin: 5',
                '[/AKHIR_WACANA]',
                '',
                '[WACANA]',
                'Judul: Energi Terbarukan di Sekolah',
                'Pemasangan panel surya di atap gedung sekolah membantu menurunkan konsumsi listrik dari jaringan PLN hingga 30 persen setiap bulan sekaligus menjadi media belajar sains bagi siswa.',
                '[/WACANA]',
                '',
                '4. Berapa persen penurunan konsumsi listrik PLN menurut bacaan di atas?',
                'Tipe: isian_singkat',
                'Kunci: 30',
                'Poin: 2',
                '[/AKHIR_WACANA]',
            ];
        }

        if ($tipe !== null && isset($examplesByType[$tipe])) {
            $first = $examplesByType[$tipe];
            $first[0] = '1. '.$first[0];

            return array_merge($first, [''], $secondExamples[$tipe] ?? []);
        }

        $combined = [];
        $num = 1;
        foreach (self::SUPPORTED_TYPES as $typeKey) {
            if (! empty($combined)) {
                $combined[] = '';
            }
            $block = $examplesByType[$typeKey];
            $block[0] = $num.'. '.$block[0];
            $num++;
            array_push($combined, ...$block);
        }

        return $combined;
    }

    protected function tableDocumentXml(?string $tipe = null): string
    {
        $paragraphs = [
            $this->p('TEMPLATE IMPORT SOAL WORD (.DOCX) - FORMAT TABEL CBT'.($tipe ? ' ('.strtoupper($tipe).')' : ''), true),
            $this->p('Petunjuk Pengisian:'),
            $this->p('- Isi soal di dalam tabel di bawah ini. Gambar dapat disisipkan langsung ke dalam sel Pertanyaan atau sel Opsi A-E.'),
            $this->p('- Kolom Tipe mendukung semua 12 tipe soal: pilihan_ganda, pilihan_ganda_kompleks, benar_salah, matrik_benar_salah, isian_singkat, isian_angka, penjodohan, penjodohan_banyak, mengurutkan, pg_kategori, klasifikasi, dan essay.'),
            $this->p('- Rumus matematika mendukung KaTeX $...$.'),
            $this->p(''),
        ];

        $allRows = [
            'pilihan_ganda' => ['1', 'pilihan_ganda', 'Hasil dari $\int 2x \, dx$ adalah ...', '$x^2 + C$', '$2x^2 + C$', '$x + C$', '$2 + C$', '$x^3 + C$', 'A', '2', 'Integral pangkat ditambah 1 lalu dibagi pangkat baru.'],
            'pilihan_ganda_kompleks' => ['2', 'pilihan_ganda_kompleks', 'Pilih dua bilangan prima di bawah ini:', '2', '4', '5', '9', '10', 'A,C', '3', '2 dan 5 hanya memiliki dua faktor yaitu 1 dan dirinya sendiri.'],
            'benar_salah' => ['3', 'benar_salah', 'Air murni mendidih pada suhu 100 C pada tekanan 1 atm.', '', '', '', '', '', 'Benar', '2', ''],
            'matrik_benar_salah' => ['4', 'matrik_benar_salah', 'Tentukan pernyataan berikut Benar atau Salah!', 'Air mendidih pada suhu 100 C', 'Matahari terbit dari barat', 'Indonesia merdeka tahun 1945', '', '', 'A=Benar, B=Salah, C=Benar', '3', ''],
            'isian_singkat' => ['5', 'isian_singkat', 'Ibu kota Provinsi Daerah Istimewa Yogyakarta adalah ...', '', '', '', '', '', 'Yogyakarta', '2', ''],
            'isian_angka' => ['6', 'isian_angka', 'Hitung luas lingkaran berjari-jari 7 cm (pi=3.14)!', '', '', '', '', '', '153.86 | toleransi: 0.5', '3', ''],
            'penjodohan' => ['7', 'penjodohan', 'Pasangkan negara berikut dengan ibu kotanya!', 'Indonesia => Jakarta', 'Jepang => Tokyo', 'Prancis => Paris', 'Mesir => Kairo', '', '', '4', ''],
            'penjodohan_banyak' => ['8', 'penjodohan_banyak', 'Pasangkan perangkat dengan fungsinya!', "R1. Input\nR2. Output\nR3. Penyimpanan", "L1. Keyboard => R1\nL2. Touchscreen => R1, R2\nL3. SSD => R3", '', '', '', '', '4', ''],
            'mengurutkan' => ['9', 'mengurutkan', 'Urutkan tahapan siklus air dari awal hingga akhir!', 'Evaporasi', 'Kondensasi', 'Presipitasi', 'Infiltrasi', '', 'A, B, C, D', '3', ''],
            'pg_kategori' => ['10', 'pg_kategori', 'Tentukan kategori tiap pernyataan berikut!', 'Energi surya ramah lingkungan', 'Membakar plastik kurangi polusi', 'Daur ulang hemat pohon', '', '', 'Kategori: Sesuai, Tidak Sesuai | A=Sesuai, B=Tidak Sesuai, C=Sesuai', '3', ''],
            'klasifikasi' => ['11', 'klasifikasi', 'Kelompokkan hewan berikut ke dalam kelasnya!', 'Paus [Mamalia]', 'Komodo [Reptil]', 'Kelelawar [Mamalia]', 'Buaya [Reptil]', '', 'Kategori: Mamalia, Reptil', '4', ''],
            'essay' => ['12', 'essay', 'Jelaskan bunyi Hukum II Newton beserta rumusnya!', '', '', '', '', '', 'Percepatan berbanding lurus dengan resultan gaya ($\Sigma F = m \cdot a$).', '5', ''],
        ];

        $rows = [['No', 'Tipe', 'Pertanyaan', 'Opsi A', 'Opsi B', 'Opsi C', 'Opsi D', 'Opsi E', 'Kunci', 'Poin', 'Pembahasan']];
        if ($tipe === self::WACANA_TYPE) {
            $paragraphs[] = $this->p('Catatan Wacana Terpadu: untuk import otomatis beserta relasi wacana, gunakan template List (.docx) dengan penanda [WACANA]...[/WACANA] atau buat wacana terlebih dahulu di menu + Buat Wacana.');
            $paragraphs[] = $this->p('');
            $rows[] = ['1', 'pilihan_ganda', 'Apa peran utama hutan hujan tropis bagi iklim global?', 'Meningkatkan CO2', 'Menyerap CO2 dan menghasilkan O2', 'Mempercepat penguapan laut', 'Mengurangi epifit', '', 'B', '2', 'Sesuai paragraf kedua bacaan.'];
            $rows[] = ['2', 'pilihan_ganda_kompleks', 'Pilihlah pernyataan yang sesuai dengan bacaan!', 'Keanekaragaman hayati tinggi', 'Tidak memengaruhi iklim', 'Tajuk menjadi habitat spesies', 'Menyerap O2 saat fotosintesis', '', 'A,C', '3', ''];
            $rows[] = ['3', 'essay', 'Jelaskan mengapa hutan hujan tropis penting bagi makhluk hidup!', '', '', '', '', '', 'Habitat ribuan spesies dan menjaga iklim global.', '5', ''];
        } elseif ($tipe && isset($allRows[$tipe])) {
            $row = $allRows[$tipe];
            $row[0] = '1';
            $rows[] = $row;
        } else {
            foreach ($allRows as $row) {
                $rows[] = $row;
            }
        }

        $body = implode('', $paragraphs).$this->table($rows).$this->p('');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:body>'.$body.'<w:sectPr><w:pgSz w:w="16838" w:h="11906" w:orient="landscape"/><w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134" w:header="708" w:footer="708" w:gutter="0"/></w:sectPr></w:body>'
            .'</w:document>';
    }

    protected function p(string $text, bool $bold = false): string
    {
        $escaped = htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $rPr = $bold ? '<w:rPr><w:b/><w:sz w:val="26"/></w:rPr>' : '<w:rPr><w:sz w:val="22"/></w:rPr>';

        return '<w:p><w:r>'.$rPr.'<w:t xml:space="preserve">'.$escaped.'</w:t></w:r></w:p>';
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     */
    protected function table(array $rows): string
    {
        $tblPr = '<w:tblPr>'
            .'<w:tblW w:w="0" w:type="auto"/>'
            .'<w:tblBorders>'
            .'<w:top w:val="single" w:sz="6" w:space="0" w:color="999999"/>'
            .'<w:left w:val="single" w:sz="6" w:space="0" w:color="999999"/>'
            .'<w:bottom w:val="single" w:sz="6" w:space="0" w:color="999999"/>'
            .'<w:right w:val="single" w:sz="6" w:space="0" w:color="999999"/>'
            .'<w:insideH w:val="single" w:sz="4" w:space="0" w:color="CCCCCC"/>'
            .'<w:insideV w:val="single" w:sz="4" w:space="0" w:color="CCCCCC"/>'
            .'</w:tblBorders>'
            .'</w:tblPr>';

        $rowsXml = '';
        foreach ($rows as $rowIdx => $row) {
            $cellsXml = '';
            $isHeader = ($rowIdx === 0);
            foreach ($row as $cellText) {
                $shd = $isHeader ? '<w:shd w:val="clear" w:color="auto" w:fill="E5E7EB"/>' : '';
                $rPr = $isHeader ? '<w:rPr><w:b/><w:sz w:val="18"/></w:rPr>' : '<w:rPr><w:sz w:val="18"/></w:rPr>';
                $lines = explode("\n", $cellText);
                $cellParagraphs = '';
                foreach ($lines as $line) {
                    $escaped = htmlspecialchars($line, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $cellParagraphs .= '<w:p><w:r>'.$rPr.'<w:t xml:space="preserve">'.$escaped.'</w:t></w:r></w:p>';
                }
                $cellsXml .= '<w:tc><w:tcPr>'.$shd.'</w:tcPr>'.$cellParagraphs.'</w:tc>';
            }
            $rowsXml .= '<w:tr>'.$cellsXml.'</w:tr>';
        }

        $colCount = ! empty($rows) ? count($rows[0]) : 1;
        $tblGrid = '<w:tblGrid>'.str_repeat('<w:gridCol w:w="1400"/>', $colCount).'</w:tblGrid>';

        return '<w:tbl>'.$tblPr.$tblGrid.$rowsXml.'</w:tbl>';
    }
}
