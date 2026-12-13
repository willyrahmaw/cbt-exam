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

class AnalisisButirSheet implements FromArray, ShouldAutoSize, WithStyles, WithTitle
{
    /**
     * @param  array<string, mixed>  $analysis
     */
    public function __construct(protected array $analysis) {}

    public function title(): string
    {
        return 'Analisis Butir Soal';
    }

    public function array(): array
    {
        $rows = [];
        $rows[] = [
            'No Soal',
            'Tipe Soal',
            'Bobot',
            'Peserta',
            'Benar (1)',
            'Salah (0)',
            'Tingkat Kesukaran (P)',
            'Kategori Kesukaran',
            'P Kelompok Atas',
            'P Kelompok Bawah',
            'Daya Pembeda (D)',
            'Kategori Daya Pembeda',
            'Rekomendasi',
            'Ringkasan Pertanyaan',
        ];

        foreach ($this->analysis['items'] as $item) {
            $rows[] = [
                $item['nomor'],
                $item['tipe_label'],
                $item['bobot'],
                $item['total_peserta'],
                $item['jumlah_benar'],
                $item['jumlah_salah'],
                $item['p'],
                $item['kesukaran_kategori'],
                $item['p_atas'],
                $item['p_bawah'],
                $item['d'],
                $item['daya_pembeda_kategori'],
                $item['rekomendasi'],
                $item['pertanyaan_ringkas'],
            ];
        }

        return $rows;
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = max(1, count($this->analysis['items']) + 1);
        $sheet->getStyle('A1:N1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getStyle("A1:N{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CBD5E1'],
                ],
            ],
        ]);

        return [];
    }
}
