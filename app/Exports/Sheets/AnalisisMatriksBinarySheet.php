<?php

namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AnalisisMatriksBinarySheet implements FromArray, ShouldAutoSize, WithColumnFormatting, WithStyles, WithTitle
{
    /**
     * @param  array<string, mixed>  $analysis
     */
    public function __construct(protected array $analysis) {}

    public function title(): string
    {
        return 'Matriks 0 dan 1';
    }

    public function columnFormats(): array
    {
        return [
            'B' => NumberFormat::FORMAT_TEXT,
        ];
    }

    public function array(): array
    {
        $ujian = $this->analysis['ujian'];
        $summary = $this->analysis['summary'];
        $items = $this->analysis['items'];
        $rows = $this->analysis['rows'];
        $totalSoal = count($items);
        $totalPeserta = count($rows);

        $sheetRows = [];
        $sheetRows[] = ['ANALISIS BUTIR SOAL BINER (0 DAN 1)'];
        $sheetRows[] = [
            'Ujian: '.$ujian->judul,
            'Mapel: '.($ujian->mataPelajaran->nama ?? '-'),
            'Peserta: '.$totalPeserta,
            'KR-20: '.($summary['reliabilitas_kr20'] !== null ? number_format($summary['reliabilitas_kr20'], 3) : '-'),
        ];
        $sheetRows[] = ['Keterangan: Nilai 1 = Benar (skor penuh), Nilai 0 = Salah / Kosong. Kelompok: '.$summary['group_method']];

        $headers = ['No', 'NISN', 'Nama Siswa', 'Kelas', 'Kelompok'];
        foreach ($items as $item) {
            $headers[] = 'S'.$item['nomor'];
        }
        $headers[] = 'Total Benar (0/1)';
        $headers[] = 'Skor CBT';
        $sheetRows[] = $headers; // Row 4

        $firstDataRow = 5;
        $firstSoalColIdx = 6; // F
        $lastSoalColIdx = $firstSoalColIdx + max(0, $totalSoal - 1);
        $firstSoalCol = Coordinate::stringFromColumnIndex($firstSoalColIdx);
        $lastSoalCol = Coordinate::stringFromColumnIndex(max($firstSoalColIdx, $lastSoalColIdx));

        foreach ($rows as $idx => $row) {
            $excelRowNum = $firstDataRow + $idx;
            $line = [
                $idx + 1,
                (string) ($row['nomor_induk'] ?? '-'),
                $row['name'],
                $row['kelas_nama'],
                $row['kelompok'],
            ];

            foreach ($items as $item) {
                $line[] = (int) ($row['binaries'][$item['soal_id']] ?? 0);
            }

            if ($totalSoal > 0) {
                $line[] = "=SUM({$firstSoalCol}{$excelRowNum}:{$lastSoalCol}{$excelRowNum})";
            } else {
                $line[] = 0;
            }
            $line[] = $row['score_total'];

            $sheetRows[] = $line;
        }

        if ($totalPeserta > 0 && $totalSoal > 0) {
            $lastDataRow = $firstDataRow + $totalPeserta - 1;

            $sumRow = ['', '', 'Jumlah Benar (B)', '', ''];
            $pRow = ['', '', 'Tingkat Kesukaran (P)', '', ''];
            $catPRow = ['', '', 'Kategori Kesukaran', '', ''];
            $dRow = ['', '', 'Daya Pembeda (D)', '', ''];
            $catDRow = ['', '', 'Kategori Daya Pembeda', '', ''];

            foreach ($items as $iIdx => $item) {
                $col = Coordinate::stringFromColumnIndex($firstSoalColIdx + $iIdx);
                $sumRow[] = "=SUM({$col}{$firstDataRow}:{$col}{$lastDataRow})";
                $pRow[] = "=ROUND(AVERAGE({$col}{$firstDataRow}:{$col}{$lastDataRow}),3)";
                $catPRow[] = $item['kesukaran_kategori'];
                $dRow[] = $item['d'];
                $catDRow[] = $item['daya_pembeda_kategori'];
            }

            $totalBenarCol = Coordinate::stringFromColumnIndex($firstSoalColIdx + $totalSoal);
            $sumRow[] = "=SUM({$totalBenarCol}{$firstDataRow}:{$totalBenarCol}{$lastDataRow})";
            $pRow[] = "=ROUND(AVERAGE({$totalBenarCol}{$firstDataRow}:{$totalBenarCol}{$lastDataRow}),2)";

            $sheetRows[] = $sumRow;
            $sheetRows[] = $pRow;
            $sheetRows[] = $catPRow;
            $sheetRows[] = $dRow;
            $sheetRows[] = $catDRow;
        }

        return $sheetRows;
    }

    public function styles(Worksheet $sheet): array
    {
        $totalSoal = count($this->analysis['items']);
        $totalPeserta = count($this->analysis['rows']);
        $lastCol = Coordinate::stringFromColumnIndex(6 + $totalSoal + 1);
        $lastDataRow = 4 + $totalPeserta;

        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle("A4:{$lastCol}4")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F766E']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        if ($totalPeserta > 0) {
            $endRow = $totalSoal > 0 ? $lastDataRow + 5 : $lastDataRow;
            $sheet->getStyle("A4:{$lastCol}{$endRow}")->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'CBD5E1'],
                    ],
                ],
            ]);

            if ($totalSoal > 0) {
                $footerStart = $lastDataRow + 1;
                $footerEnd = $lastDataRow + 5;
                $sheet->getStyle("A{$footerStart}:{$lastCol}{$footerEnd}")->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
                ]);
            }
        }

        return [];
    }
}
