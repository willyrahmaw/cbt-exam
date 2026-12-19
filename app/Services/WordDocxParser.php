<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use ZipArchive;

/**
 * Parser dokumen Microsoft Word (.docx) native PHP (ZipArchive + DOMDocument).
 * Mendukung format Tabel Word dan format Paragraf/List (termasuk numbering otomatis Word),
 * serta mengekstrak gambar tertanam (word/media/*) pada pertanyaan maupun opsi jawaban.
 */
class WordDocxParser
{
    protected const W_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    protected const R_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    protected const A_NS = 'http://schemas.openxmlformats.org/drawingml/2006/main';

    protected const V_NS = 'urn:schemas-microsoft-com:vml';

    protected const MAX_XML_BYTES = 10 * 1024 * 1024; // 10MB

    protected const MAX_IMAGE_BYTES = 5 * 1024 * 1024; // 5MB

    protected const MAX_IMAGES = 150;

    public function __construct(
        protected WordTextQuestionParser $textParser
    ) {}

    /**
     * @return array{
     *     mode: string,
     *     items: array<int, array<string, mixed>>,
     *     media_binaries: array<string, string>,
     *     errors: array<int, string>
     * }
     */
    public function parse(string $docxPath, float $defaultPoin = 2.0): array
    {
        if (! is_file($docxPath)) {
            return ['mode' => 'unknown', 'items' => [], 'media_binaries' => [], 'errors' => ['Berkas .docx tidak ditemukan.']];
        }

        $zip = new ZipArchive;
        if ($zip->open($docxPath) !== true) {
            return ['mode' => 'unknown', 'items' => [], 'media_binaries' => [], 'errors' => ['Gagal membuka berkas .docx. Pastikan format file valid (bukan .doc lama).']];
        }

        try {
            $documentXml = $this->readZipEntrySafe($zip, 'word/document.xml', self::MAX_XML_BYTES);
            if ($documentXml === null) {
                return ['mode' => 'unknown', 'items' => [], 'media_binaries' => [], 'errors' => ['Struktur word/document.xml tidak ditemukan atau terlalu besar.']];
            }

            $relsMap = $this->parseRelationships($zip);
            $mediaBinaries = $this->extractMediaBinaries($zip, $relsMap);
            $numberingMap = $this->parseNumbering($zip);

            $dom = new DOMDocument;
            if (! @$dom->loadXML($documentXml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
                return ['mode' => 'unknown', 'items' => [], 'media_binaries' => [], 'errors' => ['XML di dalam berkas .docx rusak atau tidak dapat dibaca.']];
            }

            $xpath = new DOMXPath($dom);
            $xpath->registerNamespace('w', self::W_NS);
            $xpath->registerNamespace('r', self::R_NS);
            $xpath->registerNamespace('a', self::A_NS);
            $xpath->registerNamespace('v', self::V_NS);

            // 1. Cek apakah ada tabel berformat soal
            $tableResult = $this->tryParseQuestionTables($xpath, $mediaBinaries, $defaultPoin);
            if ($tableResult !== null) {
                return [
                    'mode' => 'table',
                    'items' => $tableResult['items'],
                    'media_binaries' => $mediaBinaries,
                    'errors' => $tableResult['errors'],
                ];
            }

            // 2. Fallback ke mode Paragraf / List bernomor Word
            $paragraphResult = $this->parseParagraphMode($xpath, $mediaBinaries, $numberingMap, $defaultPoin);

            return [
                'mode' => 'paragraph',
                'items' => $paragraphResult['items'],
                'media_binaries' => $mediaBinaries,
                'errors' => $paragraphResult['errors'],
            ];
        } finally {
            $zip->close();
        }
    }

    protected function readZipEntrySafe(ZipArchive $zip, string $entryName, int $maxBytes): ?string
    {
        $index = $zip->locateName($entryName);
        if ($index === false) {
            return null;
        }

        $stat = $zip->statIndex($index);
        if (is_array($stat) && isset($stat['size']) && (int) $stat['size'] > $maxBytes) {
            return null;
        }

        $content = $zip->getFromIndex($index);

        return is_string($content) ? $content : null;
    }

    /**
     * @return array<string, string> rId => zipEntryPath
     */
    protected function parseRelationships(ZipArchive $zip): array
    {
        $relsXml = $this->readZipEntrySafe($zip, 'word/_rels/document.xml.rels', self::MAX_XML_BYTES);
        if ($relsXml === null) {
            return [];
        }

        $dom = new DOMDocument;
        if (! @$dom->loadXML($relsXml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            return [];
        }

        $map = [];
        foreach ($dom->getElementsByTagName('Relationship') as $rel) {
            if (! $rel instanceof DOMElement) {
                continue;
            }
            $id = $rel->getAttribute('Id');
            $target = $rel->getAttribute('Target');
            $targetMode = $rel->getAttribute('TargetMode');

            if ($id === '' || $target === '' || strtolower($targetMode) === 'external') {
                continue;
            }

            // Normalisasi path relatif di bawah word/
            $normalized = ltrim(str_replace('\\', '/', $target), '/');
            if (! str_starts_with($normalized, 'word/')) {
                $normalized = 'word/'.ltrim($normalized, './');
            }
            $map[$id] = $normalized;
        }

        return $map;
    }

    /**
     * Ekstrak biner gambar dari word/media/* berdasarkan relasi document.xml.rels.
     *
     * @param  array<string, string>  $relsMap
     * @return array<string, string> rId => binary
     */
    protected function extractMediaBinaries(ZipArchive $zip, array $relsMap): array
    {
        $binaries = [];
        $count = 0;

        foreach ($relsMap as $rId => $entryPath) {
            if ($count >= self::MAX_IMAGES) {
                break;
            }
            if (! str_starts_with($entryPath, 'word/media/')) {
                continue;
            }
            $data = $this->readZipEntrySafe($zip, $entryPath, self::MAX_IMAGE_BYTES);
            if ($data !== null && @getimagesizefromstring($data) !== false) {
                $binaries[$rId] = $data;
                $count++;
            }
        }

        return $binaries;
    }

    /**
     * Parse word/numbering.xml agar list bernomor otomatis Word (1., A., dst.) terbaca teksnya.
     *
     * @return array<string, array<int, string>> numId => [ilvl => numFmt]
     */
    protected function parseNumbering(ZipArchive $zip): array
    {
        $xml = $this->readZipEntrySafe($zip, 'word/numbering.xml', self::MAX_XML_BYTES);
        if ($xml === null) {
            return [];
        }

        $dom = new DOMDocument;
        if (! @$dom->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) {
            return [];
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('w', self::W_NS);

        $abstractFormats = [];
        foreach ($xpath->query('//w:abstractNum') as $absNode) {
            if (! $absNode instanceof DOMElement) {
                continue;
            }
            $absId = $absNode->getAttributeNS(self::W_NS, 'abstractNumId') ?: $absNode->getAttribute('w:abstractNumId');
            if ($absId === '') {
                continue;
            }
            foreach ($xpath->query('.//w:lvl', $absNode) as $lvlNode) {
                if (! $lvlNode instanceof DOMElement) {
                    continue;
                }
                $ilvl = (int) ($lvlNode->getAttributeNS(self::W_NS, 'ilvl') ?: $lvlNode->getAttribute('w:ilvl'));
                $fmtNode = $xpath->query('./w:numFmt', $lvlNode)->item(0);
                if ($fmtNode instanceof DOMElement) {
                    $fmt = $fmtNode->getAttributeNS(self::W_NS, 'val') ?: $fmtNode->getAttribute('w:val');
                    $abstractFormats[$absId][$ilvl] = $fmt;
                }
            }
        }

        $numMap = [];
        foreach ($xpath->query('//w:num') as $numNode) {
            if (! $numNode instanceof DOMElement) {
                continue;
            }
            $numId = $numNode->getAttributeNS(self::W_NS, 'numId') ?: $numNode->getAttribute('w:numId');
            $absRefNode = $xpath->query('./w:abstractNumId', $numNode)->item(0);
            if ($numId !== '' && $absRefNode instanceof DOMElement) {
                $absId = $absRefNode->getAttributeNS(self::W_NS, 'val') ?: $absRefNode->getAttribute('w:val');
                if (isset($abstractFormats[$absId])) {
                    $numMap[$numId] = $abstractFormats[$absId];
                }
            }
        }

        return $numMap;
    }

    /**
     * Coba parse tabel berstruktur soal di dalam dokumen.
     *
     * @param  array<string, string>  $mediaBinaries
     * @return array{items: array<int, array<string, mixed>>, errors: array<int, string>}|null
     */
    protected function tryParseQuestionTables(DOMXPath $xpath, array $mediaBinaries, float $defaultPoin): ?array
    {
        $tables = $xpath->query('/w:document/w:body/w:tbl');
        if (! $tables || $tables->length === 0) {
            return null;
        }

        $items = [];
        $errors = [];
        $foundQuestionTable = false;

        foreach ($tables as $tbl) {
            $rows = $xpath->query('./w:tr', $tbl);
            if (! $rows || $rows->length < 2) {
                continue;
            }

            // Deteksi kolom header pada baris pertama tabel
            $headerRow = $rows->item(0);
            $colMap = $this->detectTableHeaderColumns($xpath, $headerRow);
            if ($colMap === null) {
                continue;
            }

            $foundQuestionTable = true;

            for ($r = 1; $r < $rows->length; $r++) {
                $cells = $xpath->query('./w:tc', $rows->item($r));
                if (! $cells) {
                    continue;
                }

                $getCell = function (string $key) use ($colMap, $cells, $xpath, $mediaBinaries): array {
                    if (! isset($colMap[$key])) {
                        return ['text' => '', 'media' => []];
                    }
                    $cellNode = $cells->item($colMap[$key]);
                    if (! $cellNode) {
                        return ['text' => '', 'media' => []];
                    }

                    return $this->extractCellContent($xpath, $cellNode, $mediaBinaries);
                };

                $qCell = $getCell('pertanyaan');
                $optACell = $getCell('opsi_a');
                $optBCell = $getCell('opsi_b');
                $optCCell = $getCell('opsi_c');
                $optDCell = $getCell('opsi_d');
                $optECell = $getCell('opsi_e');
                $kunciCell = $getCell('kunci');
                $tipeCell = $getCell('tipe');
                $poinCell = $getCell('poin');
                $pembahasanCell = $getCell('pembahasan');
                $noCell = $getCell('no');

                // Abaikan baris kosong total
                $allEmpty = trim($qCell['text']) === ''
                    && empty($qCell['media'])
                    && trim($optACell['text']) === ''
                    && empty($optACell['media']);
                if ($allEmpty) {
                    continue;
                }

                $options = [];
                foreach (['A' => $optACell, 'B' => $optBCell, 'C' => $optCCell, 'D' => $optDCell, 'E' => $optECell] as $lbl => $cData) {
                    if (trim($cData['text']) !== '' || ! empty($cData['media'])) {
                        $lines = trim($cData['text']) !== ''
                            ? array_values(array_filter(array_map('trim', explode("\n", str_replace("\r", '', $cData['text']))), fn ($l) => $l !== ''))
                            : [];
                        $options[$lbl] = [
                            'label' => $lbl,
                            'teks_lines' => $lines,
                            'media' => $cData['media'],
                        ];
                    }
                }

                $poinRaw = str_replace(',', '.', trim($poinCell['text']));
                $poin = is_numeric($poinRaw) && (float) $poinRaw > 0 ? (float) $poinRaw : $defaultPoin;
                $nomor = is_numeric(trim($noCell['text'])) ? (int) trim($noCell['text']) : (count($items) + 1);

                $items[] = $this->textParser->finalizeQuestionItem([
                    'nomor' => $nomor,
                    'tipe_explicit' => trim($tipeCell['text']),
                    'pertanyaan' => trim($qCell['text']),
                    'poin' => $poin,
                    'options' => $options,
                    'kunci_raw' => trim($kunciCell['text']),
                    'pembahasan' => trim($pembahasanCell['text']),
                    'media' => $qCell['media'][0] ?? null,
                ]);
            }
        }

        if (! $foundQuestionTable) {
            return null;
        }

        if (empty($items)) {
            $errors[] = 'Tabel soal ditemukan, tetapi belum ada baris soal yang terisi.';
        }

        return ['items' => $items, 'errors' => $errors];
    }

    /**
     * @return array<string, int>|null
     */
    protected function detectTableHeaderColumns(DOMXPath $xpath, \DOMNode $headerRow): ?array
    {
        $cells = $xpath->query('./w:tc', $headerRow);
        if (! $cells) {
            return null;
        }

        $colMap = [];
        for ($i = 0; $i < $cells->length; $i++) {
            $raw = strtolower(trim($this->extractPlainText($xpath, $cells->item($i))));
            $norm = preg_replace('/[^a-z0-9]+/', '_', $raw) ?? '';
            $norm = trim($norm, '_');

            if (in_array($norm, ['no', 'nomor', 'num'], true)) {
                $colMap['no'] = $i;
            } elseif (in_array($norm, ['pertanyaan', 'soal', 'butir_soal', 'teks_soal'], true)) {
                $colMap['pertanyaan'] = $i;
            } elseif (in_array($norm, ['tipe', 'jenis', 'tipe_soal'], true)) {
                $colMap['tipe'] = $i;
            } elseif (in_array($norm, ['opsi_a', 'pilihan_a', 'a', 'jawaban_a'], true)) {
                $colMap['opsi_a'] = $i;
            } elseif (in_array($norm, ['opsi_b', 'pilihan_b', 'b', 'jawaban_b'], true)) {
                $colMap['opsi_b'] = $i;
            } elseif (in_array($norm, ['opsi_c', 'pilihan_c', 'c', 'jawaban_c'], true)) {
                $colMap['opsi_c'] = $i;
            } elseif (in_array($norm, ['opsi_d', 'pilihan_d', 'd', 'jawaban_d'], true)) {
                $colMap['opsi_d'] = $i;
            } elseif (in_array($norm, ['opsi_e', 'pilihan_e', 'e', 'jawaban_e'], true)) {
                $colMap['opsi_e'] = $i;
            } elseif (in_array($norm, ['kunci', 'kunci_jawaban', 'jawaban', 'jawaban_benar'], true)) {
                $colMap['kunci'] = $i;
            } elseif (in_array($norm, ['poin', 'bobot', 'skor'], true)) {
                $colMap['poin'] = $i;
            } elseif (in_array($norm, ['pembahasan', 'solusi', 'penjelasan'], true)) {
                $colMap['pembahasan'] = $i;
            }
        }

        if (! isset($colMap['pertanyaan'])) {
            return null;
        }

        if (! isset($colMap['opsi_a']) && ! isset($colMap['kunci']) && ! isset($colMap['tipe'])) {
            return null;
        }

        return $colMap;
    }

    /**
     * Parse mode paragraf / list bernomor Word beserta gambar inline.
     *
     * @param  array<string, string>  $mediaBinaries
     * @param  array<string, array<int, string>>  $numberingMap
     * @return array{items: array<int, array<string, mixed>>, errors: array<int, string>}
     */
    protected function parseParagraphMode(DOMXPath $xpath, array $mediaBinaries, array $numberingMap, float $defaultPoin): array
    {
        $paragraphs = $xpath->query('/w:document/w:body/w:p');
        if (! $paragraphs) {
            return ['items' => [], 'errors' => ['Dokumen tidak memiliki paragraf soal.']];
        }

        $lines = [];
        $paragraphMediaMap = [];
        $listCounters = [];

        foreach ($paragraphs as $pNode) {
            $text = $this->extractParagraphText($xpath, $pNode);
            $prefix = $this->resolveNumberingPrefix($xpath, $pNode, $numberingMap, $listCounters);

            if ($prefix !== '' && trim($text) !== '') {
                $text = $prefix.$text;
            }

            $mediaIds = $this->extractImageRelationIds($xpath, $pNode, $mediaBinaries);
            if ($text === '' && empty($mediaIds)) {
                $lines[] = '';

                continue;
            }

            $lineIdx = count($lines);
            $lines[] = $text;
            if (! empty($mediaIds)) {
                $paragraphMediaMap[$lineIdx] = $mediaIds;
            }
        }

        return $this->textParser->parse(implode("\n", $lines), $defaultPoin, $paragraphMediaMap);
    }

    /**
     * @param  array<string, array<int, string>>  $numberingMap
     * @param  array<string, int>  $listCounters
     */
    protected function resolveNumberingPrefix(DOMXPath $xpath, \DOMNode $pNode, array $numberingMap, array &$listCounters): string
    {
        $numPr = $xpath->query('./w:pPr/w:numPr', $pNode)->item(0);
        if (! $numPr) {
            return '';
        }

        $numIdNode = $xpath->query('./w:numId', $numPr)->item(0);
        $ilvlNode = $xpath->query('./w:ilvl', $numPr)->item(0);

        $numId = ($numIdNode instanceof DOMElement)
            ? ($numIdNode->getAttributeNS(self::W_NS, 'val') ?: $numIdNode->getAttribute('w:val'))
            : '';
        $ilvl = ($ilvlNode instanceof DOMElement)
            ? (int) ($ilvlNode->getAttributeNS(self::W_NS, 'val') ?: $ilvlNode->getAttribute('w:val'))
            : 0;

        if ($numId === '' || $numId === '0') {
            return '';
        }

        // Reset sub-level counters when returning to level 0
        if ($ilvl === 0) {
            foreach (array_keys($listCounters) as $key) {
                if (str_starts_with($key, $numId.':') && $key !== "{$numId}:0") {
                    unset($listCounters[$key]);
                }
            }
        }

        $counterKey = "{$numId}:{$ilvl}";
        $listCounters[$counterKey] = ($listCounters[$counterKey] ?? 0) + 1;
        $seq = $listCounters[$counterKey];

        $fmt = $numberingMap[$numId][$ilvl] ?? ($ilvl > 0 ? 'upperLetter' : 'decimal');

        return match ($fmt) {
            'upperLetter' => chr(64 + (($seq - 1) % 26) + 1).'. ',
            'lowerLetter' => strtoupper(chr(96 + (($seq - 1) % 26) + 1)).'. ',
            'decimal' => $seq.'. ',
            default => '',
        };
    }

    /**
     * @param  array<string, string>  $mediaBinaries
     * @return array{text: string, media: array<int, string>}
     */
    protected function extractCellContent(DOMXPath $xpath, \DOMNode $cellNode, array $mediaBinaries): array
    {
        $paragraphs = $xpath->query('./w:p', $cellNode);
        $lines = [];
        $media = [];

        if ($paragraphs) {
            foreach ($paragraphs as $pNode) {
                $t = trim($this->extractParagraphText($xpath, $pNode));
                if ($t !== '') {
                    $lines[] = $t;
                }
                $media = array_merge($media, $this->extractImageRelationIds($xpath, $pNode, $mediaBinaries));
            }
        }

        return [
            'text' => implode("\n", $lines),
            'media' => array_values(array_unique($media)),
        ];
    }

    protected function extractPlainText(DOMXPath $xpath, \DOMNode $node): string
    {
        $paragraphs = $xpath->query('.//w:p', $node);
        if (! $paragraphs || $paragraphs->length === 0) {
            return '';
        }

        $lines = [];
        foreach ($paragraphs as $p) {
            $lines[] = $this->extractParagraphText($xpath, $p);
        }

        return trim(implode(' ', $lines));
    }

    protected function extractParagraphText(DOMXPath $xpath, \DOMNode $pNode): string
    {
        $parts = [];
        $runs = $xpath->query('.//w:r', $pNode);
        if (! $runs) {
            return '';
        }

        foreach ($runs as $run) {
            foreach ($run->childNodes as $child) {
                if (! $child instanceof DOMElement) {
                    continue;
                }
                if ($child->namespaceURI !== self::W_NS) {
                    continue;
                }
                if ($child->localName === 't' || $child->localName === 'delText') {
                    $parts[] = $child->textContent;
                } elseif ($child->localName === 'tab') {
                    $parts[] = "\t";
                } elseif ($child->localName === 'br' || $child->localName === 'cr') {
                    $parts[] = "\n";
                }
            }
        }

        return implode('', $parts);
    }

    /**
     * @param  array<string, string>  $mediaBinaries
     * @return array<int, string>
     */
    protected function extractImageRelationIds(DOMXPath $xpath, \DOMNode $node, array $mediaBinaries): array
    {
        $ids = [];

        // DrawingML modern (<a:blip r:embed="rId..."/>)
        $blips = $xpath->query('.//a:blip', $node);
        if ($blips) {
            foreach ($blips as $blip) {
                if (! $blip instanceof DOMElement) {
                    continue;
                }
                $rId = $blip->getAttributeNS(self::R_NS, 'embed') ?: $blip->getAttribute('r:embed');
                if ($rId !== '' && isset($mediaBinaries[$rId])) {
                    $ids[] = $rId;
                }
            }
        }

        // VML legacy (<v:imagedata r:id="rId..."/>)
        $vmlImages = $xpath->query('.//v:imagedata', $node);
        if ($vmlImages) {
            foreach ($vmlImages as $img) {
                if (! $img instanceof DOMElement) {
                    continue;
                }
                $rId = $img->getAttributeNS(self::R_NS, 'id') ?: $img->getAttribute('r:id');
                if ($rId !== '' && isset($mediaBinaries[$rId])) {
                    $ids[] = $rId;
                }
            }
        }

        return array_values(array_unique($ids));
    }
}
