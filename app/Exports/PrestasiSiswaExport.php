<?php

namespace App\Exports;

use App\Models\PrestasiSiswa;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class PrestasiSiswaExport implements FromCollection, ShouldAutoSize, WithHeadings
{
    /**
     * @param  array{search?: string, kategori?: string, tingkat?: string, tahun?: string, kelas_id?: int|null}  $filters
     */
    public function __construct(private readonly array $filters = []) {}

    public function headings(): array
    {
        return [
            'No',
            'Tanggal Lomba',
            'Tahun Pelajaran',
            'Semester',
            'Nama Siswa',
            'NIS',
            'Kelas',
            'Kategori',
            'Jenis Penyelenggara',
            'Nama Penyelenggara',
            'Nama / Cabang Lomba',
            'Tingkat',
            'Peringkat / Juara',
            'Catatan',
            'Dicatat Oleh',
        ];
    }

    public function collection(): Collection
    {
        $search = trim((string) ($this->filters['search'] ?? ''));
        $kategori = (string) ($this->filters['kategori'] ?? '');
        $tingkat = (string) ($this->filters['tingkat'] ?? '');
        $tahun = (string) ($this->filters['tahun'] ?? '');
        $kelasId = $this->filters['kelas_id'] ?? null;

        $items = PrestasiSiswa::with(['siswa:id,name,nis,nomor_induk', 'kelas:id,nama', 'pencatat:id,name'])
            ->when($kategori !== '', fn ($q) => $q->where('kategori_lomba', $kategori))
            ->when($tingkat !== '', fn ($q) => $q->where('tingkat', $tingkat))
            ->when($tahun !== '', fn ($q) => $q->where('tahun_pelajaran', $tahun))
            ->when($kelasId, fn ($q) => $q->where('kelas_id', $kelasId))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('nama_lomba', 'like', "%{$search}%")
                        ->orWhere('nama_penyelenggara', 'like', "%{$search}%")
                        ->orWhere('peringkat', 'like', "%{$search}%")
                        ->orWhereHas('siswa', fn ($sq) => $sq->where('name', 'like', "%{$search}%")->orWhere('nis', 'like', "%{$search}%")->orWhere('nomor_induk', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('tanggal_lomba')
            ->orderByDesc('id')
            ->get();

        return $items->values()->map(fn (PrestasiSiswa $p, int $idx): array => [
            $idx + 1,
            $p->tanggal_lomba ? $p->tanggal_lomba->format('d/m/Y') : '-',
            $p->tahun_pelajaran,
            $p->semester,
            $p->siswa?->name ?? '-',
            $p->siswa?->nis ?: ($p->siswa?->nomor_induk ?: '-'),
            $p->kelas?->nama ?? '-',
            $p->kategori_lomba,
            $p->penyelenggara_tipe === 'luar_dinas' ? 'Di Luar Dinas Pendidikan' : 'Dinas Pendidikan',
            $p->nama_penyelenggara,
            $p->nama_lomba,
            $p->tingkat,
            $p->peringkat,
            $p->catatan ?? '',
            $p->pencatat?->name ?? '-',
        ]);
    }
}
