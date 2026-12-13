<?php

namespace App\Exports;

use App\Models\CbtSetting;
use App\Models\Gradebook;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class EbantuBukuNilaiExport implements Export, WithEvents, WithTitle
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
        return substr($this->gradebook->kelas->nama ?? 'Kelas', 0, 31);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $this->populateSheet($sheet);
            },
        ];
    }

    protected function populateSheet(Worksheet $sheet): void
    {
        $schoolName = strtoupper((string) CbtSetting::get('school_name', 'SEKOLAH MENENGAH PERTAMA'));
        $mapelNama = $this->gradebook->mataPelajaran->nama ?? '-';
        if (! empty($this->gradebook->target_agama)) {
            $mapelNama .= ' ('.$this->gradebook->target_agama.')';
        }
        $kelasNama = $this->gradebook->kelas->nama ?? '-';
        $kktp = $this->gradebook->kktp ?: '(66 - 85) %';
        $semester = $this->gradebook->semester ?: '1(Ganjil)';
        $tahun = $this->gradebook->tahun_pelajaran ?: '2026/2027';
        $kepala = $this->gradebook->kepala_sekolah ?: (string) CbtSetting::get('headmaster_name', 'Kepala Sekolah');
        $guruNama = $this->gradebook->nama_guru ?: ($this->gradebook->guru->name ?? 'Guru Mata Pelajaran');
        $tempatTgl = $this->gradebook->tempat_tanggal ?: date('d F Y');

        // Header Identitas (sesuai E-BANTU)
        $sheet->setCellValue('A1', 'DAFTAR NILAI SUMATIF');
        $sheet->mergeCells('A1:AY1');
        $sheet->setCellValue('A2', $schoolName);
        $sheet->mergeCells('A2:AY2');
        $sheet->getStyle('A1:A2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $sheet->setCellValue('B3', 'Mata Pelajaran');
        $sheet->setCellValue('C3', ':');
        $sheet->setCellValue('D3', $mapelNama);
        $sheet->mergeCells('D3:V3');
        $sheet->setCellValue('AH3', 'Semester');
        $sheet->setCellValue('AR3', ':');
        $sheet->setCellValue('AS3', $semester);

        $sheet->setCellValue('B4', 'Kelas');
        $sheet->setCellValue('C4', ':');
        $sheet->setCellValue('D4', $kelasNama);
        $sheet->mergeCells('D4:V4');
        $sheet->setCellValue('AH4', 'Tahun Pelajaran');
        $sheet->setCellValue('AR4', ':');
        $sheet->setCellValue('AS4', $tahun);

        $sheet->setCellValue('B5', 'KKTP');
        $sheet->setCellValue('C5', ':');
        $sheet->setCellValue('D5', $kktp);
        $sheet->getStyle('B3:AS5')->getFont()->setBold(true);

        // Header Tabel Row 6..8
        $sheet->setCellValue('A6', 'NO');
        $sheet->mergeCells('A6:A8');
        $sheet->setCellValue('B6', 'NAMA');
        $sheet->mergeCells('B6:B8');
        $sheet->setCellValue('C6', 'SUMATIF LINGKUP MATERI');
        $sheet->mergeCells('C6:AP6');
        $sheet->setCellValue('AQ6', 'NR (AS)');
        $sheet->mergeCells('AQ6:AQ8');
        $sheet->setCellValue('AR6', 'NA SUMATIF AKHIR SEMESTER');
        $sheet->mergeCells('AR6:AX6');
        $sheet->setCellValue('AY6', 'N RAPOR');
        $sheet->mergeCells('AY6:AY8');

        $hiddenHelperCols = [];
        for ($i = 1; $i <= 8; $i++) {
            $startColIdx = 3 + (($i - 1) * 5); // C = 3, H = 8, ... AL = 38
            $cTtls = Coordinate::stringFromColumnIndex($startColIdx);
            $cRp = Coordinate::stringFromColumnIndex($startColIdx + 1);
            $cEff = Coordinate::stringFromColumnIndex($startColIdx + 2);
            $cTgs = Coordinate::stringFromColumnIndex($startColIdx + 3);
            $cNas = Coordinate::stringFromColumnIndex($startColIdx + 4);

            $sheet->setCellValue("{$cTtls}7", "SUMATIF {$i}");
            $sheet->mergeCells("{$cTtls}7:{$cNas}7");

            $sheet->setCellValue("{$cTtls}8", 'Ttls');
            $sheet->setCellValue("{$cRp}8", 'R/P');
            $sheet->setCellValue("{$cEff}8", 'Eff');
            $sheet->setCellValue("{$cTgs}8", 'Tgs');
            $sheet->setCellValue("{$cNas}8", "NAS{$i}");

            $hiddenHelperCols[] = $cEff;
        }

        $sheet->setCellValue('AR7', 'NON TES');
        $sheet->mergeCells('AR7:AS7');
        $sheet->setCellValue('AR8', 'prkt');
        $sheet->setCellValue('AS8', 'R/P');
        $sheet->setCellValue('AT8', 'Eff');
        $hiddenHelperCols[] = 'AT';

        $sheet->setCellValue('AU7', 'TES');
        $sheet->mergeCells('AU7:AV7');
        $sheet->setCellValue('AU8', 'Ttls');
        $sheet->setCellValue('AV8', 'R/P');
        $sheet->setCellValue('AW8', 'Eff');
        $hiddenHelperCols[] = 'AW';

        $sheet->setCellValue('AX7', 'NA (SAS)');
        $sheet->mergeCells('AX7:AX8');

        $sheet->getStyle('A6:AY8')->applyFromArray([
            'font' => ['bold' => true, 'size' => 10],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
        ]);

        // Isi Data Siswa mulai Row 9
        $startDataRow = 9;
        $rows = $this->bookData['rows'];
        $totalStudents = count($rows);

        foreach ($rows as $idx => $rowData) {
            $r = $startDataRow + $idx;
            $calc = $rowData['calc'];

            $sheet->setCellValue("A{$r}", $rowData['no']);
            $sheet->setCellValue("B{$r}", $rowData['name']);

            $nasCols = [];
            for ($i = 1; $i <= 8; $i++) {
                $slot = $calc['slots'][$i];
                $startColIdx = 3 + (($i - 1) * 5);
                $cTtls = Coordinate::stringFromColumnIndex($startColIdx);
                $cRp = Coordinate::stringFromColumnIndex($startColIdx + 1);
                $cEff = Coordinate::stringFromColumnIndex($startColIdx + 2);
                $cTgs = Coordinate::stringFromColumnIndex($startColIdx + 3);
                $cNas = Coordinate::stringFromColumnIndex($startColIdx + 4);

                if ($slot['ttls'] !== null) {
                    $sheet->setCellValue("{$cTtls}{$r}", $slot['ttls']);
                }
                if ($slot['rp'] !== null) {
                    $sheet->setCellValue("{$cRp}{$r}", $slot['rp']);
                }
                $sheet->setCellValue("{$cEff}{$r}", "=IF(AND({$cTtls}{$r}=\"\",{$cRp}{$r}=\"\"),\"\",IF({$cRp}{$r}=\"\",{$cTtls}{$r},{$cRp}{$r}))");

                if ($slot['tgs'] !== null) {
                    $sheet->setCellValue("{$cTgs}{$r}", $slot['tgs']);
                }
                $sheet->setCellValue("{$cNas}{$r}", "=IF(AND({$cEff}{$r}=\"\",{$cTgs}{$r}=\"\"),\"\",IF({$cEff}{$r}=\"\",{$cTgs}{$r},IF({$cTgs}{$r}=\"\",{$cEff}{$r},(({$cEff}{$r}*6)+({$cTgs}{$r}*4))/10)))");

                $nasCols[] = "{$cNas}{$r}";
            }

            // AQ: NR (AS)
            $nasEmptyChecks = implode(',', array_map(fn ($ref) => "{$ref}=\"\"", $nasCols));
            $nasList = implode(',', $nasCols);
            $sheet->setCellValue("AQ{$r}", "=IF(AND({$nasEmptyChecks}),\"\",AVERAGE({$nasList}))");

            // AR..AX: SAS Non-Tes, Tes, NA (SAS)
            if ($calc['sas_nontes_prkt'] !== null) {
                $sheet->setCellValue("AR{$r}", $calc['sas_nontes_prkt']);
            }
            if ($calc['sas_nontes_rp'] !== null) {
                $sheet->setCellValue("AS{$r}", $calc['sas_nontes_rp']);
            }
            $sheet->setCellValue("AT{$r}", "=IF(AND(AR{$r}=\"\",AS{$r}=\"\"),\"\",IF(AS{$r}=\"\",AR{$r},AS{$r}))");

            if ($calc['sas_tes_ttls'] !== null) {
                $sheet->setCellValue("AU{$r}", $calc['sas_tes_ttls']);
            }
            if ($calc['sas_tes_rp'] !== null) {
                $sheet->setCellValue("AV{$r}", $calc['sas_tes_rp']);
            }
            $sheet->setCellValue("AW{$r}", "=IF(AND(AU{$r}=\"\",AV{$r}=\"\"),\"\",IF(AV{$r}=\"\",AU{$r},AV{$r}))");

            $sheet->setCellValue("AX{$r}", "=IF(AND(AT{$r}=\"\",AW{$r}=\"\"),\"\",IF(AT{$r}=\"\",AW{$r},IF(AW{$r}=\"\",AT{$r},(AT{$r}+AW{$r})/2)))");

            // AY: N RAPOR (aman dari #VALUE! saat kosong)
            $sheet->setCellValue("AY{$r}", "=IF(OR(AQ{$r}=\"\",AX{$r}=\"\"),\"\",ROUND(((AQ{$r}*3)+AX{$r})/4,0))");
        }

        $lastStudentRow = $totalStudents > 0 ? ($startDataRow + $totalStudents - 1) : $startDataRow;
        $footerRow = $lastStudentRow + 1;

        // Footer Analisis Hasil Penilaian
        $sheet->setCellValue("A{$footerRow}", 'ANALISIS HASIL PENILAIAN');
        $sheet->mergeCells("A{$footerRow}:A".($footerRow + 4));
        $sheet->getStyle("A{$footerRow}")->getAlignment()->setTextRotation(90)->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);

        $sheet->setCellValue("B{$footerRow}", 'Jumlah');
        $sheet->setCellValue('B'.($footerRow + 1), 'Rata - rata');
        $sheet->setCellValue('B'.($footerRow + 2), 'Nilai Tertinggi');
        $sheet->setCellValue('B'.($footerRow + 3), 'Nilai Terendah');
        $sheet->setCellValue('B'.($footerRow + 4), '% Daya serap');

        $summaryCols = ['C', 'G', 'H', 'L', 'M', 'Q', 'R', 'V', 'W', 'AA', 'AB', 'AF', 'AG', 'AK', 'AL', 'AP', 'AQ', 'AR', 'AU', 'AX', 'AY'];
        if ($totalStudents > 0) {
            foreach ($summaryCols as $col) {
                $range = "{$col}{$startDataRow}:{$col}{$lastStudentRow}";
                $avgRow = $footerRow + 1;
                $sheet->setCellValue("{$col}{$footerRow}", "=SUM({$range})");
                $sheet->setCellValue("{$col}{$avgRow}", "=IFERROR(AVERAGE({$range}),\"\")");
                $sheet->setCellValue("{$col}".($footerRow + 2), "=IFERROR(MAX({$range}),\"\")");
                $sheet->setCellValue("{$col}".($footerRow + 3), "=IFERROR(MIN({$range}),\"\")");
                $sheet->setCellValue("{$col}".($footerRow + 4), "=IFERROR({$col}{$avgRow}/100,\"\")");
                $sheet->getStyle("{$col}".($footerRow + 4))->getNumberFormat()->setFormatCode('0.0%');
            }
        }

        $endTableRow = $footerRow + 4;
        $sheet->getStyle("A6:AY{$endTableRow}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '94A3B8'],
                ],
            ],
        ]);
        $sheet->getStyle("B{$footerRow}:AY{$endTableRow}")->getFont()->setBold(true);

        // Highlights untuk kolom penting (NAS, NR, NA SAS, N Rapor)
        foreach (['G', 'L', 'Q', 'V', 'AA', 'AF', 'AK', 'AP', 'AQ', 'AX', 'AY'] as $hiCol) {
            $sheet->getStyle("{$hiCol}8:{$hiCol}{$lastStudentRow}")->getFont()->setBold(true);
        }
        $sheet->getStyle("AY6:AY{$lastStudentRow}")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DCFCE7']],
        ]);

        // Blok Tanda Tangan
        $signStart = $endTableRow + 2;
        $sheet->setCellValue("C{$signStart}", 'Mengetahui');
        $sheet->setCellValue('C'.($signStart + 1), 'Kepala Sekolah');
        $sheet->setCellValue('C'.($signStart + 5), $kepala);

        $sheet->setCellValue("AQ{$signStart}", $tempatTgl);
        $sheet->setCellValue('AQ'.($signStart + 1), 'Guru Mata Pelajaran');
        $sheet->setCellValue('AQ'.($signStart + 5), $guruNama);

        // Lebar Kolom & Sembunyikan Kolom Helper E, J, O, ...
        $sheet->getColumnDimension('A')->setWidth(5);
        $sheet->getColumnDimension('B')->setWidth(34);
        for ($colIdx = 3; $colIdx <= 51; $colIdx++) {
            $colStr = Coordinate::stringFromColumnIndex($colIdx);
            if (in_array($colStr, $hiddenHelperCols, true)) {
                $sheet->getColumnDimension($colStr)->setVisible(false);
            } else {
                $sheet->getColumnDimension($colStr)->setWidth(7.5);
            }
        }
        $sheet->getColumnDimension('AQ')->setWidth(9);
        $sheet->getColumnDimension('AX')->setWidth(9);
        $sheet->getColumnDimension('AY')->setWidth(10);
    }
}
