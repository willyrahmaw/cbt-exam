<?php

namespace App\Exports;

use App\Models\MataPelajaran;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class MataPelajaranExport implements FromArray, ShouldAutoSize, WithEvents, WithHeadings, WithTitle
{
    public function title(): string
    {
        return 'Mata_Pelajaran';
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return ['KODE', 'NAMA', 'AGAMA', 'DESKRIPSI', 'IS_ACTIVE'];
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        return MataPelajaran::query()
            ->orderBy('kode')
            ->get(['kode', 'nama', 'agama', 'deskripsi', 'is_active'])
            ->map(fn (MataPelajaran $m): array => [
                (string) $m->kode,
                (string) $m->nama,
                (string) ($m->agama ?? ''),
                (string) ($m->deskripsi ?? ''),
                $m->is_active ? 1 : 0,
            ])
            ->all();
    }

    /**
     * @return array<string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $lastRow = max(1, $sheet->getHighestRow());

                $sheet->getStyle('A1:E1')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F172A']],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                $sheet->getStyle("A1:E{$lastRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'CBD5E1'],
                        ],
                    ],
                ]);

                $sheet->getRowDimension(1)->setRowHeight(24);
                $sheet->freezePane('A2');
            },
        ];
    }
}
