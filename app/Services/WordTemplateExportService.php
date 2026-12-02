<?php

namespace App\Services;

use ZipArchive;

/**
 * Membuat template resmi Microsoft Word (.docx) secara native menggunakan ZipArchive
 * agar guru dapat mengunduh contoh tabel & format teks Word siap import.
 */
class WordTemplateExportService
{
    public function buildTemplateFile(): string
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
        $zip->addFromString('word/document.xml', $this->documentXml());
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

    protected function documentXml(): string
    {
        $paragraphs = [
            $this->p('TEMPLATE IMPORT SOAL WORD (.DOCX) - CBT SYSTEM', true),
            $this->p('Petunjuk Pengisian:'),
            $this->p('1. Anda dapat mengisi soal di dalam tabel di bawah ini. Gambar dapat disisipkan (Insert Picture) langsung ke dalam sel Pertanyaan atau sel Opsi A-E.'),
            $this->p('2. Kolom Tipe boleh diisi: pilihan_ganda, pilihan_ganda_kompleks, benar_salah, isian_singkat, atau essay (boleh dikosongkan jika PG biasa).'),
            $this->p('3. Kolom Kunci untuk PG Kompleks dipisahkan koma (contoh: A,C). Rumus matematika mendukung sintaks KaTeX $...$.'),
            $this->p(''),
        ];

        $rows = [
            ['No', 'Tipe', 'Pertanyaan', 'Opsi A', 'Opsi B', 'Opsi C', 'Opsi D', 'Opsi E', 'Kunci', 'Poin', 'Pembahasan'],
            ['1', 'pilihan_ganda', 'Hasil dari $\int 2x \, dx$ adalah ...', '$x^2 + C$', '$2x^2 + C$', '$x + C$', '$2 + C$', '$x^3 + C$', 'A', '2', 'Integral pangkat: pangkat ditambah 1 lalu dibagi pangkat baru.'],
            ['2', 'pilihan_ganda_kompleks', 'Pilih dua bilangan prima di bawah ini:', '2', '4', '5', '9', '10', 'A,C', '3', '2 dan 5 hanya memiliki dua faktor yaitu 1 dan dirinya sendiri.'],
            ['3', 'essay', 'Jelaskan bunyi Hukum II Newton beserta rumusnya!', '', '', '', '', '', 'Percepatan berbanding lurus dengan resultan gaya ($\Sigma F = m \cdot a$).', '5', ''],
        ];

        $tableXml = $this->table($rows);

        $body = implode('', $paragraphs).$tableXml.$this->p('');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:body>'.$body.'<w:sectPr><w:pgSz w:w="16838" w:h="11906" w:orient="landscape"/></w:sectPr></w:body>'
            .'</w:document>';
    }

    protected function p(string $text, bool $bold = false): string
    {
        $escaped = htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $rPr = $bold ? '<w:rPr><w:b/><w:sz w:val="28"/></w:rPr>' : '<w:rPr><w:sz w:val="20"/></w:rPr>';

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
