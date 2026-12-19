<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class UserTemplateExport implements FromCollection, ShouldAutoSize, WithColumnFormatting, WithHeadings, WithStyles, WithTitle
{
    protected string $type;

    public function __construct(string $type = 'siswa')
    {
        $this->type = strtolower($type);
    }

    public function title(): string
    {
        return $this->type === 'siswa' ? 'Template Siswa' : 'Template Pengguna';
    }

    public function headings(): array
    {
        return [
            'nama',
            'email',
            'role',
            'nomor_induk',
            'nomor_peserta',
            'kelas',
            'agama',
            'jenis_kelamin',
            'telepon',
            'password',
        ];
    }

    public function columnFormats(): array
    {
        return [
            'D' => NumberFormat::FORMAT_TEXT, // nomor_induk / NISN tetap berformat teks
            'E' => NumberFormat::FORMAT_TEXT, // nomor_peserta fleksibel (huruf, angka, strip, misal SAT967-001)
            'I' => NumberFormat::FORMAT_TEXT, // telepon berformat teks
            'J' => NumberFormat::FORMAT_TEXT, // password berformat teks
        ];
    }

    public function collection(): Collection
    {
        if ($this->type === 'siswa') {
            return collect([
                [
                    'nama' => 'Budi Siswa Pratama',
                    'email' => 'budi.siswa@sekolah.sch.id',
                    'role' => 'siswa',
                    'nomor_induk' => '0054321981',
                    'nomor_peserta' => 'SAT967-001',
                    'kelas' => 'XII MIPA 1',
                    'agama' => 'Islam',
                    'jenis_kelamin' => 'L',
                    'telepon' => '081234567890',
                    'password' => '0054321981',
                ],
                [
                    'nama' => 'Siti Siswi Rahmawati',
                    'email' => 'siti.siswi@sekolah.sch.id',
                    'role' => 'siswa',
                    'nomor_induk' => '0054321982',
                    'nomor_peserta' => 'SAT967-002',
                    'kelas' => 'XII MIPA 1',
                    'agama' => 'Kristen',
                    'jenis_kelamin' => 'P',
                    'telepon' => '081234567891',
                    'password' => '0054321982',
                ],
                [
                    'nama' => 'Ahmad Rian Hidayat',
                    'email' => 'ahmad.rian@sekolah.sch.id',
                    'role' => 'siswa',
                    'nomor_induk' => '0054321983',
                    'nomor_peserta' => 'SAT967-003',
                    'kelas' => 'XI MIPA 1',
                    'agama' => 'Hindu',
                    'jenis_kelamin' => 'L',
                    'telepon' => '081234567892',
                    'password' => '0054321983',
                ],
            ]);
        }

        return collect([
            [
                'nama' => 'Budi Siswa Pratama',
                'email' => 'budi.siswa@sekolah.sch.id',
                'role' => 'siswa',
                'nomor_induk' => '0054321981',
                'nomor_peserta' => 'SAT967-001',
                'kelas' => 'XII MIPA 1',
                'agama' => 'Islam',
                'jenis_kelamin' => 'L',
                'telepon' => '081234567890',
                'password' => '0054321981',
            ],
            [
                'nama' => 'Dra. Hartini',
                'email' => 'hartini@sekolah.sch.id',
                'role' => 'guru',
                'nomor_induk' => '198001012005012001',
                'nomor_peserta' => '',
                'kelas' => '',
                'agama' => '',
                'jenis_kelamin' => 'P',
                'telepon' => '081398765432',
                'password' => 'guru12345',
            ],
        ]);
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                    'size' => 11,
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1E40AF'], // Warna Primary CBT (solid blue)
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
        ];
    }
}
