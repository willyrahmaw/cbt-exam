<?php

namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AnalisisPengecohSheet implements FromArray, ShouldAutoSize, WithStyles, WithTitle
{
    /**
     * @param  array<string, mixed>  $analysis
     */
    public function __construct(protected array $analysis) {}

    public function title(): string
    {
        return 'Analisis Pengecoh';
    }

    public function array(): array
    {
        $rows = [];
        $rows[] = [
            'No Soal',
            'Tipe Soal',
            'Label Opsi',
            'Teks Opsi',
            'Kunci Jawaban',
            'Jumlah Pemilih',
            'Persentase (%)',
            'Status Pengecoh',
        ];

        foreach ($this->analysis['items'] as $item) {
            foreach ($item['distractors'] as $dist) {
                $rows[] = [
                    $item['nomor'],
                    $item['tipe_label'],
                    $dist['label'],
                    $dist['teks'],
                    $dist['is_benar'] ? 'KUNCI' : '-',
                    $dist['count'],
                    $dist['percentage'],
                    $dist['status'],
                ];
            }
        }

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        $rowCount = 1;
        foreach ($this->analysis['items'] as $item) {
            $rowCount += count($item['distractors']);
        }

        $sheet->getStyle('A1:H1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '334155']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        if ($rowCount > 1) {
            $sheet->getStyle("A1:H{$rowCount}")->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'CBD5E1'],
                    ],
                ],
            ]);
        }

        return [];
    }
}
