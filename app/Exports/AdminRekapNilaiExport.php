<?php

namespace App\Exports;

use App\Models\ExamAttempt;
use App\Models\Ujian;
use App\Models\User;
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
        if ($this->ujianId) {
            return $this->collectionForSingleUjian();
        }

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

    private function collectionForSingleUjian(): Collection
    {
        $ujian = Ujian::with(['mataPelajaran', 'guru', 'kelas'])->findOrFail($this->ujianId);
        $targetKelasIds = $this->kelasId ? [$this->kelasId] : $ujian->kelas->pluck('id')->all();

        $students = User::with('kelas:id,nama')
            ->where('role', 'siswa')
            ->where('is_active', true)
            ->whereIn('kelas_id', $targetKelasIds ?: [0])
            ->when($ujian->is_mapel_agama && ! empty($ujian->target_agama), fn ($q) => $q->where('agama', $ujian->target_agama))
            ->when($this->search, function ($q): void {
                $q->where(function ($sub): void {
                    $sub->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('nomor_induk', 'like', '%'.$this->search.'%');
                });
            })
            ->orderBy('kelas_id')
            ->orderBy('name')
            ->get(['id', 'name', 'nomor_induk', 'kelas_id']);

        $attemptsByUser = ExamAttempt::where('ujian_id', $ujian->id)
            ->whereIn('status', ['selesai', 'waktu_habis', 'dilanggar'])
            ->latest('id')
            ->get()
            ->unique('user_id')
            ->keyBy('user_id');

        $kkm = (float) ($ujian->kkm ?? 75);
        $rows = [];
        $no = 1;

        foreach ($students as $user) {
            $attempt = $attemptsByUser->get($user->id);
            if (! $attempt) {
                $rows[] = [
                    'No' => $no++,
                    'Nama Siswa' => $user->name ?? '-',
                    'NISN' => $user->nomor_induk ?? '-',
                    'Kelas' => $user->kelas->nama ?? '-',
                    'Mata Pelajaran' => $ujian->mataPelajaran->nama ?? '-',
                    'Judul Ujian' => $ujian->judul ?? '-',
                    'Guru Pengampu' => $ujian->guru->name ?? '-',
                    'Tanggal Selesai' => '-',
                    'KKM' => $kkm,
                    'Skor Objektif' => '-',
                    'Skor Essay' => '-',
                    'Nilai Akhir' => '-',
                    'Status Kelulusan' => 'Belum Ujian',
                    'Status Koreksi' => 'Belum Ujian',
                ];

                continue;
            }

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
