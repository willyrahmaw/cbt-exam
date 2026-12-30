<?php

namespace App\Exports;

use App\Models\GuruMapel;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class GuruMapelExport implements FromArray, ShouldAutoSize, WithEvents, WithHeadings, WithTitle
{
    public function title(): string
    {
        return 'Penugasan_Guru';
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return ['GURU_EMAIL', 'MAPEL_KODE', 'KELAS_NAMA'];
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        return GuruMapel::query()
            ->with(['guru:id,email', 'mataPelajaran:id,kode', 'kelas:id,nama'])
            ->orderBy('guru_id')
            ->orderBy('mata_pelajaran_id')
            ->get()
            ->filter(function ($gm): bool {
                /** @var GuruMapel $gm */
                return $gm->guru !== null && $gm->mataPelajaran !== null;
            })
            ->map(function ($gm): array {
                /** @var GuruMapel $gm */
                return [
                    (string) $gm->guru->email,
                    (string) $gm->mataPelajaran->kode,
                    (string) ($gm->kelas?->nama ?? '*'),
                ];
            })
            ->values()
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
                $sheet->getStyle('A1:C1')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F172A']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getStyle("A1:C{$lastRow}")->applyFromArray([
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(24);
                $sheet->freezePane('A2');
            },
        ];
    }
}
