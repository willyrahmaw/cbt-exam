<?php

namespace App\Services;

use ZipArchive;

/**
 * Membuat template resmi Microsoft Word (.docx) secara native menggunakan ZipArchive
 * dengan format utama List/Paragraf Word (1. / A. / Kunci:) yang sama dengan Copas Word,
 * serta opsi format Tabel Word (?format=tabel).
 */
class WordTemplateExportService
{
    public function buildTemplateFile(string $format = 'list'): string
    {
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
            $format === 'tabel' ? $this->tableDocumentXml() : $this->listDocumentXml()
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

    protected function listDocumentXml(): string
    {
        $paragraphs = [
            $this->p('TEMPLATE IMPORT SOAL WORD (.DOCX) - FORMAT LIST CBT', true),
            $this->p('Petunjuk Pengisian (bagian di atas garis === otomatis diabaikan saat import):'),
            $this->p('- Awali setiap soal dengan nomor urut (1., 2., 3., dst.).'),
            $this->p('- Tulis pilihan jawaban dengan huruf (A., B., C., D., E.).'),
            $this->p('- Tulis "Kunci: A" (atau "Kunci: A, C" untuk PG Kompleks). Opsional: "Poin: 2.5", "Tipe: benar_salah", "Pembahasan: ...".'),
            $this->p('- Untuk gambar: sisipkan gambar (Insert -> Pictures) tepat di bawah teks pertanyaan atau di baris opsi jawaban terkait.'),
            $this->p('- Rumus matematika mendukung sintaks KaTeX $...$.'),
            $this->p('==='),
            $this->p(''),
            $this->p('1. Hasil dari $\int 2x \, dx$ adalah ...'),
            $this->p('A. $x^2 + C$'),
            $this->p('B. $2x^2 + C$'),
            $this->p('C. $x + C$'),
            $this->p('D. $2 + C$'),
            $this->p('E. $x^3 + C$'),
            $this->p('Kunci: A'),
            $this->p('Poin: 2'),
            $this->p('Pembahasan: Integral pangkat ditambah 1 lalu dibagi pangkat baru.'),
            $this->p(''),
            $this->p('2. Pilihlah dua bilangan prima di bawah ini!'),
            $this->p('A. 2'),
            $this->p('B. 4'),
            $this->p('C. 5'),
            $this->p('D. 9'),
            $this->p('E. 10'),
            $this->p('Kunci: A, C'),
            $this->p('Poin: 3'),
            $this->p(''),
            $this->p('3. Air mendidih pada suhu 100 derajat Celsius pada tekanan 1 atm.'),
            $this->p('Tipe: benar_salah'),
            $this->p('Kunci: Benar'),
            $this->p('Poin: 2'),
            $this->p(''),
            $this->p('4. Jelaskan bunyi Hukum II Newton beserta rumusnya!'),
            $this->p('Tipe: essay'),
            $this->p('Kunci: Percepatan benda berbanding lurus dengan resultan gaya ($\Sigma F = m \cdot a$).'),
            $this->p('Poin: 5'),
        ];

        $body = implode('', $paragraphs);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:body>'.$body.'<w:sectPr><w:pgSz w:w="11906" w:h="16838"/></w:sectPr></w:body>'
            .'</w:document>';
    }

    protected function tableDocumentXml(): string
    {
        $paragraphs = [
            $this->p('TEMPLATE IMPORT SOAL WORD (.DOCX) - FORMAT TABEL CBT', true),
            $this->p('Petunjuk Pengisian:'),
            $this->p('- Isi soal di dalam tabel di bawah ini. Gambar dapat disisipkan langsung ke dalam sel Pertanyaan atau sel Opsi A-E.'),
            $this->p('- Kolom Tipe boleh diisi: pilihan_ganda, pilihan_ganda_kompleks, benar_salah, isian_singkat, atau essay.'),
            $this->p('- Kolom Kunci untuk PG Kompleks dipisahkan koma (contoh: A,C). Rumus matematika mendukung KaTeX $...$.'),
            $this->p(''),
        ];

        $rows = [
            ['No', 'Tipe', 'Pertanyaan', 'Opsi A', 'Opsi B', 'Opsi C', 'Opsi D', 'Opsi E', 'Kunci', 'Poin', 'Pembahasan'],
            ['1', 'pilihan_ganda', 'Hasil dari $\int 2x \, dx$ adalah ...', '$x^2 + C$', '$2x^2 + C$', '$x + C$', '$2 + C$', '$x^3 + C$', 'A', '2', 'Integral pangkat: pangkat ditambah 1 lalu dibagi pangkat baru.'],
            ['2', 'pilihan_ganda_kompleks', 'Pilih dua bilangan prima di bawah ini:', '2', '4', '5', '9', '10', 'A,C', '3', '2 dan 5 hanya memiliki dua faktor yaitu 1 dan dirinya sendiri.'],
            ['3', 'essay', 'Jelaskan bunyi Hukum II Newton beserta rumusnya!', '', '', '', '', '', 'Percepatan berbanding lurus dengan resultan gaya ($\Sigma F = m \cdot a$).', '5', ''],
        ];

        $body = implode('', $paragraphs).$this->table($rows).$this->p('');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:body>'.$body.'<w:sectPr><w:pgSz w:w="16838" w:h="11906" w:orient="landscape"/></w:sectPr></w:body>'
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
                $escaped = htmlspecialchars($cellText, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $shd = $isHeader ? '<w:shd w:val="clear" w:color="auto" w:fill="E5E7EB"/>' : '';
                $rPr = $isHeader ? '<w:rPr><w:b/><w:sz w:val="18"/></w:rPr>' : '<w:rPr><w:sz w:val="18"/></w:rPr>';
                $cellsXml .= '<w:tc><w:tcPr>'.$shd.'</w:tcPr><w:p><w:r>'.$rPr.'<w:t xml:space="preserve">'.$escaped.'</w:t></w:r></w:p></w:tc>';
            }
            $rowsXml .= '<w:tr>'.$cellsXml.'</w:tr>';
        }

        return '<w:tbl>'.$tblPr.$rowsXml.'</w:tbl>';
    }
}
