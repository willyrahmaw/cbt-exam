<?php

namespace App\Exports;

use App\Models\Gradebook;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class EraporSiapPasteExport implements FromCollection, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithStyles, WithTitle
{
    /**
     * @param  array{rows: array<int, array<string, mixed>>, summary: array<string, mixed>}  $bookData
     */
    public function __construct(
        protected Gradebook $gradebook,
        protected array $bookData
    ) {}

    public function title(): string
    {
        return 'Siap Paste e-Rapor';
    }

    public function columnFormats(): array
    {
        return [
            'B' => NumberFormat::FORMAT_TEXT,
        ];
    }

    public function headings(): array
    {
        return [
            'No',
            'NISN / Nomor Induk',
            'Nama Siswa',
            'Kelas',
            'Agama',
            'Nilai Rapor (Siap Paste e-Rapor)',
            'NR Sumatif (75%)',
            'NA SAS (25%)',
            'NAS 1',
            'NAS 2',
            'NAS 3',
            'NAS 4',
            'NAS 5',
            'NAS 6',
            'NAS 7',
            'NAS 8',
            'NA Non-Tes SAS',
            'NA Tes SAS',
        ];
    }

    public function collection(): Collection
    {
        $kelasNama = $this->gradebook->kelas->nama ?? '-';

        return collect($this->bookData['rows'])->map(function (array $row) use ($kelasNama): array {
            $calc = $row['calc'];

            return [
                $row['no'],
                (string) ($row['nomor_induk'] ?? '-'),
                $row['name'],
                $kelasNama,
                $row['agama'] ?? '-',
                $calc['nilai_rapor'],
                $calc['nr_as'],
                $calc['na_sas'],
                $calc['slots'][1]['nas'],
                $calc['slots'][2]['nas'],
                $calc['slots'][3]['nas'],
                $calc['slots'][4]['nas'],
                $calc['slots'][5]['nas'],
                $calc['slots'][6]['nas'],
                $calc['slots'][7]['nas'],
                $calc['slots'][8]['nas'],
                $calc['sas_nontes_eff'],
                $calc['sas_tes_eff'],
            ];
        });
    }

    public function styles(Worksheet $sheet): array
    {
        $lastRow = max(1, count($this->bookData['rows']) + 1);

        $sheet->getStyle('A1:R1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '047857']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getStyle("F2:F{$lastRow}")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'ECFDF5']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getStyle("A1:R{$lastRow}")->applyFromArray([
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
