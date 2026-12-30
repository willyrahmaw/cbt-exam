<?php

namespace App\Exports;

use App\Models\Gradebook;
use App\Models\User;
use App\Services\GradebookCalculatorService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class BukuNilaiImportTemplateExport implements FromArray, ShouldAutoSize, WithColumnFormatting, WithEvents, WithHeadings, WithTitle
{
    public function __construct(
        protected Gradebook $gradebook
    ) {}

    public function title(): string
    {
        $raw = 'Import_'.($this->gradebook->kelas->nama ?? 'Kelas');

        return substr(preg_replace('/[^A-Za-z0-9_\- ]/', '', $raw) ?: 'BukuNilai', 0, 31);
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        $headers = [
            'NISN',
            'NIS',
            'NO_PESERTA',
            'NAMA_SISWA',
        ];

        for ($i = 1; $i <= GradebookCalculatorService::SUMATIF_SLOTS; $i++) {
            $headers[] = "S{$i}_TTLS";
            $headers[] = "S{$i}_RP";
            $headers[] = "S{$i}_TGS";
        }

        $headers[] = 'SAS_NONTES_PRKT';
        $headers[] = 'SAS_NONTES_RP';
        $headers[] = 'SAS_TES_TTLS';
        $headers[] = 'SAS_TES_RP';

        return $headers;
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {
        $studentsQuery = User::query()
            ->where('role', 'siswa')
            ->where('kelas_id', $this->gradebook->kelas_id)
            ->where('is_active', true);

        if (! empty($this->gradebook->target_agama)) {
            $studentsQuery->where('agama', $this->gradebook->target_agama);
        }

        $students = $studentsQuery
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name', 'nomor_induk', 'nis', 'nomor_peserta']);

        $entriesBySiswa = $this->gradebook->entries()->get()->keyBy('siswa_id');

        $rows = [];
        foreach ($students as $student) {
            $entry = $entriesBySiswa->get($student->id);
            $sumatifData = (array) ($entry?->sumatif_data ?? []);

            $row = [
                (string) ($student->nomor_induk ?? ''),
                (string) ($student->nis ?? ''),
                (string) ($student->nomor_peserta ?? ''),
                $student->name,
            ];

            for ($i = 1; $i <= GradebookCalculatorService::SUMATIF_SLOTS; $i++) {
                $slot = (array) ($sumatifData[(string) $i] ?? $sumatifData[$i] ?? []);
                $row[] = $slot['ttls'] ?? '';
                $row[] = $slot['rp'] ?? '';
                $row[] = $slot['tgs'] ?? '';
            }

            $row[] = $entry?->sas_nontes_prkt ?? '';
            $row[] = $entry?->sas_nontes_rp ?? '';
            $row[] = $entry?->sas_tes_ttls ?? '';
            $row[] = $entry?->sas_tes_rp ?? '';

            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'A' => NumberFormat::FORMAT_TEXT,
            'B' => NumberFormat::FORMAT_TEXT,
            'C' => NumberFormat::FORMAT_TEXT,
        ];
    }

    /**
     * @return array<string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $lastColIndex = count($this->headings());
                $lastCol = Coordinate::stringFromColumnIndex($lastColIndex);
                $lastRow = max(1, $sheet->getHighestRow());

                $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F172A']],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);

                // Warna header grup SAS Tes (default diimpor)
                $sheet->getStyle('AE1:AF1')->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '059669']],
                ]);

                // Warna header grup SAS Non-Tes (dilindungi default)
                $sheet->getStyle('AC1:AD1')->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'B45309']],
                ]);

                $sheet->getStyle("A1:{$lastCol}{$lastRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'CBD5E1'],
                        ],
                    ],
                ]);

                $sheet->getRowDimension(1)->setRowHeight(24);
                $sheet->freezePane('E2');
            },
        ];
    }
}
