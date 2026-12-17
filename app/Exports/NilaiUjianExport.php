<?php

namespace App\Exports;

use App\Models\ExamAttempt;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class NilaiUjianExport implements FromCollection, WithHeadings
{
    protected int $ujianId;

    protected ?int $kelasId;

    /** @var array<int, int>|null */
    protected ?array $allowedKelasIds;

    /**
     * @param  array<int, int>|null  $allowedKelasIds
     */
    public function __construct(int $ujianId, ?int $kelasId = null, ?array $allowedKelasIds = null)
    {
        $this->ujianId = $ujianId;
        $this->kelasId = $kelasId;
        $this->allowedKelasIds = $allowedKelasIds;
    }

    public function headings(): array
    {
        return [
            'No',
            'Nama Siswa',
            'NISN',
            'Kelas',
            'Judul Ujian',
            'Mata Pelajaran',
            'Skor Objektif',
            'Skor Essay',
            'Nilai Akhir',
            'KKM',
            'Status Kelulusan',
            'Jumlah Pelanggaran',
            'Status Koreksi',
        ];
    }

    public function collection(): Collection
    {
        $ujian = Ujian::with(['mataPelajaran', 'kelas'])->findOrFail($this->ujianId);
        $targetKelasIds = $this->kelasId ? [$this->kelasId] : $ujian->kelas->pluck('id')->all();
        if ($this->allowedKelasIds !== null) {
            $targetKelasIds = array_values(array_intersect($targetKelasIds, $this->allowedKelasIds));
        }

        $students = User::with('kelas:id,nama')
            ->where('role', 'siswa')
            ->where('is_active', true)
            ->whereIn('kelas_id', $targetKelasIds ?: [0])
            ->when($ujian->is_mapel_agama && ! empty($ujian->target_agama), fn ($q) => $q->where('agama', $ujian->target_agama))
            ->orderBy('kelas_id')
            ->orderBy('name')
            ->get(['id', 'name', 'nomor_induk', 'kelas_id']);

        $attemptsByUser = ExamAttempt::where('ujian_id', $this->ujianId)
            ->whereIn('status', ['selesai', 'waktu_habis', 'dilanggar'])
            ->latest('id')
            ->get()
            ->unique('user_id')
            ->keyBy('user_id');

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
                    'Judul Ujian' => $ujian->judul,
                    'Mata Pelajaran' => $ujian->mataPelajaran->nama ?? '-',
                    'Skor Objektif' => '-',
                    'Skor Essay' => '-',
                    'Nilai Akhir' => '-',
                    'KKM' => number_format($ujian->kkm, 2),
                    'Status Kelulusan' => 'Belum Ujian',
                    'Jumlah Pelanggaran' => '-',
                    'Status Koreksi' => 'Belum Ujian',
                ];

                continue;
            }

            $isTuntas = $attempt->score_total >= (float) $ujian->kkm;

            $rows[] = [
                'No' => $no++,
                'Nama Siswa' => $user->name ?? '-',
                'NISN' => $user->nomor_induk ?? '-',
                'Kelas' => $user->kelas->nama ?? '-',
                'Judul Ujian' => $ujian->judul,
                'Mata Pelajaran' => $ujian->mataPelajaran->nama ?? '-',
                'Skor Objektif' => number_format($attempt->score_auto, 2),
                'Skor Essay' => number_format($attempt->score_essay, 2),
                'Nilai Akhir' => number_format($attempt->score_total, 2),
                'KKM' => number_format($ujian->kkm, 2),
                'Status Kelulusan' => $isTuntas ? 'Tuntas' : 'Belum Tuntas',
                'Jumlah Pelanggaran' => $attempt->violation_count,
                'Status Koreksi' => $attempt->needs_grading ? 'Menunggu Koreksi' : 'Selesai Dinilai',
            ];
        }

        return collect($rows);
    }
}
