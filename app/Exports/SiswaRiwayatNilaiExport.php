<?php

namespace App\Exports;

use App\Models\ExamAttempt;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class SiswaRiwayatNilaiExport implements FromCollection, WithHeadings
{
    protected int $userId;

    protected ?int $mapelId;

    public function __construct(int $userId, ?int $mapelId = null)
    {
        $this->userId = $userId;
        $this->mapelId = $mapelId;
    }

    public function headings(): array
    {
        return [
            'No',
            'Mata Pelajaran',
            'Judul Ujian',
            'Guru Pengampu',
            'Tanggal Selesai',
            'KKM',
            'Skor Objektif',
            'Skor Essay',
            'Nilai Akhir',
            'Status Kelulusan',
            'Keterangan',
        ];
    }

    public function collection(): Collection
    {
        $attempts = ExamAttempt::with(['ujian.mataPelajaran', 'ujian.guru'])
            ->where('user_id', $this->userId)
            ->whereIn('status', ['selesai', 'waktu_habis', 'dilanggar'])
            ->when($this->mapelId, function ($q) {
                $q->whereHas('ujian', fn ($u) => $u->where('mata_pelajaran_id', $this->mapelId));
            })
            ->orderBy('finished_at', 'desc')
            ->get();

        $rows = [];
        $no = 1;

        foreach ($attempts as $attempt) {
            $ujian = $attempt->ujian;
            $kkm = (float) ($ujian->kkm ?? 75);
            $nilai = (float) $attempt->score_total;

            $statusLulus = 'Tuntas / Lulus';
            if ($attempt->status === 'dilanggar') {
                $statusLulus = 'DILANGGAR';
            } elseif ($attempt->needs_grading) {
                $statusLulus = 'Menunggu Koreksi Essay';
            } elseif ($nilai < $kkm) {
                $statusLulus = 'Belum Tuntas (Remidi)';
            }

            $rows[] = [
                'No' => $no++,
                'Mata Pelajaran' => $ujian->mataPelajaran->nama ?? '-',
                'Judul Ujian' => $ujian->judul ?? '-',
                'Guru Pengampu' => $ujian->guru->name ?? '-',
                'Tanggal Selesai' => $attempt->finished_at ? $attempt->finished_at->format('d/m/Y H:i') : '-',
                'KKM' => $kkm,
                'Skor Objektif' => number_format($attempt->score_auto, 2),
                'Skor Essay' => number_format($attempt->score_essay, 2),
                'Nilai Akhir' => number_format($nilai, 2),
                'Status Kelulusan' => $statusLulus,
                'Keterangan' => $ujian->tampilkan_nilai ? 'Nilai Dipublikasi' : 'Disembunyikan Guru',
            ];
        }

        return collect($rows);
    }
}
