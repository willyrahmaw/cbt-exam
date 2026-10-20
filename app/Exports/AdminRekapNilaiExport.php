<?php

namespace App\Exports;

use App\Models\ExamAttempt;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class AdminRekapNilaiExport implements FromCollection, WithHeadings
{
    protected ?int $ujianId;

    protected ?int $mapelId;

    protected ?int $kelasId;

    protected ?string $search;

    public function __construct(?int $ujianId = null, ?int $mapelId = null, ?int $kelasId = null, ?string $search = null)
    {
        $this->ujianId = $ujianId;
        $this->mapelId = $mapelId;
        $this->kelasId = $kelasId;
        $this->search = $search;
    }

    public function headings(): array
    {
        return [
            'No',
            'Nama Siswa',
            'NISN',
            'Kelas',
            'Mata Pelajaran',
            'Judul Ujian',
            'Guru Pengampu',
            'Tanggal Selesai',
            'KKM',
            'Skor Objektif',
            'Skor Essay',
            'Nilai Akhir',
            'Status Kelulusan',
            'Status Koreksi',
        ];
    }

    public function collection(): Collection
    {
        $query = ExamAttempt::with(['user.kelas', 'ujian.mataPelajaran', 'ujian.guru'])
            ->whereIn('status', ['selesai', 'waktu_habis'])
            ->when($this->search, function ($q) {
                $q->whereHas('user', function ($u) {
                    $u->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('nomor_induk', 'like', '%'.$this->search.'%');
                });
            })
            ->when($this->ujianId, fn ($q) => $q->where('ujian_id', $this->ujianId))
            ->when($this->mapelId, function ($q) {
                $q->whereHas('ujian', fn ($u) => $u->where('mata_pelajaran_id', $this->mapelId));
            })
            ->when($this->kelasId, function ($q) {
                $q->whereHas('user', fn ($u) => $u->where('kelas_id', $this->kelasId));
            })
            ->orderBy('finished_at', 'desc');

        $attempts = $query->get();

        $rows = [];
        $no = 1;

        foreach ($attempts as $attempt) {
            $user = $attempt->user;
            $ujian = $attempt->ujian;
            $kkm = (float) ($ujian->kkm ?? 75);
            $nilai = (float) $attempt->score_total;

            $statusLulus = ($nilai >= $kkm) ? 'Lulus / Tuntas' : 'Belum Tuntas (Remidi)';

            $rows[] = [
                'No' => $no++,
                'Nama Siswa' => $user->name ?? '-',
                'NISN' => $user->nomor_induk ?? '-',
                'Kelas' => $user->kelas->nama ?? '-',
                'Mata Pelajaran' => $ujian->mataPelajaran->nama ?? '-',
                'Judul Ujian' => $ujian->judul ?? '-',
                'Guru Pengampu' => $ujian->guru->name ?? '-',
                'Tanggal Selesai' => $attempt->finished_at ? $attempt->finished_at->format('d/m/Y H:i') : '-',
                'KKM' => $kkm,
                'Skor Objektif' => number_format($attempt->score_auto, 2),
                'Skor Essay' => number_format($attempt->score_essay, 2),
                'Nilai Akhir' => number_format($nilai, 2),
                'Status Kelulusan' => $statusLulus,
                'Status Koreksi' => $attempt->needs_grading ? 'Menunggu Essay' : 'Tuntas Dinilai',
            ];
        }

        return collect($rows);
    }
}
