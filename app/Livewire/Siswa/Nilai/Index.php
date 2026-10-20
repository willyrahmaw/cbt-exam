<?php

namespace App\Livewire\Siswa\Nilai;

use App\Models\ExamAttempt;
use App\Models\MataPelajaran;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

class Index extends Component
{
    public string $search = '';

    public ?int $filterMapelId = null;

    public string $filterStatus = ''; // 'lulus', 'remidi', 'menunggu', ''

    public function mount(): void
    {
        abort_if(! Auth::check() || Auth::user()->role !== 'siswa', 403);
    }

    #[Layout('layouts.siswa')]
    #[Title('Riwayat Nilai & Transkrip - CBT Siswa')]
    public function render()
    {
        $siswa = Auth::user();

        // Query attempt milik siswa yang sudah selesai / waktu habis / dilanggar
        $query = ExamAttempt::with(['ujian.mataPelajaran', 'ujian.guru'])
            ->where('user_id', $siswa->id)
            ->whereIn('status', ['selesai', 'waktu_habis', 'dilanggar'])
            ->when($this->search, function ($q) {
                $q->whereHas('ujian', function ($u) {
                    $u->where('judul', 'like', '%'.$this->search.'%')
                        ->orWhereHas('mataPelajaran', fn ($m) => $m->where('nama', 'like', '%'.$this->search.'%'));
                });
            })
            ->when($this->filterMapelId, function ($q) {
                $q->whereHas('ujian', fn ($u) => $u->where('mata_pelajaran_id', $this->filterMapelId));
            })
            ->orderBy('finished_at', 'desc');

        $attempts = $query->get();

        // Hitung statistik seluruh riwayat (tanpa filter pencarian agar ringkasan tetap komprehensif)
        $allAttempts = ExamAttempt::with('ujian')
            ->where('user_id', $siswa->id)
            ->whereIn('status', ['selesai', 'waktu_habis', 'dilanggar'])
            ->get();

        $totalSelesai = $allAttempts->count();
        $avgScore = $totalSelesai > 0 ? round((float) $allAttempts->avg('score_total'), 1) : 0;
        $maxScore = $totalSelesai > 0 ? round((float) $allAttempts->max('score_total'), 1) : 0;

        $tuntasCount = $allAttempts->filter(function ($att) {
            $kkm = (float) ($att->ujian->kkm ?? 75);

            return $att->score_total >= $kkm && ! $att->needs_grading && $att->status !== 'dilanggar';
        })->count();

        $tuntasPercent = $totalSelesai > 0 ? round(($tuntasCount / $totalSelesai) * 100) : 0;

        $stats = [
            'total_selesai' => $totalSelesai,
            'avg_score' => $avgScore,
            'max_score' => $maxScore,
            'tuntas_percent' => $tuntasPercent,
        ];

        // Filter status kelulusan di memori koleksi jika dipilih
        if ($this->filterStatus === 'lulus') {
            $attempts = $attempts->filter(fn ($att) => $att->score_total >= (float) ($att->ujian->kkm ?? 75) && ! $att->needs_grading && $att->status !== 'dilanggar');
        } elseif ($this->filterStatus === 'remidi') {
            $attempts = $attempts->filter(fn ($att) => $att->score_total < (float) ($att->ujian->kkm ?? 75) && ! $att->needs_grading && $att->status !== 'dilanggar');
        } elseif ($this->filterStatus === 'menunggu') {
            $attempts = $attempts->filter(fn ($att) => $att->needs_grading);
        }

        $mapels = MataPelajaran::orderBy('nama')->get();

        return view('livewire.siswa.nilai.index', compact('siswa', 'attempts', 'stats', 'mapels'));
    }
}
