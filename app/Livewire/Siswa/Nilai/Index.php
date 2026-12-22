<?php

namespace App\Livewire\Siswa\Nilai;

use App\Models\CbtSetting;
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

        // Ambil seluruh riwayat attempt siswa dalam 1 query (digunakan baik untuk statistik maupun daftar)
        $allAttempts = ExamAttempt::with(['ujian.mataPelajaran', 'ujian.guru'])
            ->where('user_id', $siswa->id)
            ->whereIn('status', ['selesai', 'waktu_habis', 'dilanggar'])
            ->orderBy('finished_at', 'desc')
            ->get();

        $attempts = $allAttempts;

        if ($this->search !== '') {
            $keyword = mb_strtolower($this->search);
            $attempts = $attempts->filter(function ($att) use ($keyword) {
                $judul = mb_strtolower((string) ($att->ujian->judul ?? ''));
                $mapel = mb_strtolower((string) ($att->ujian->mataPelajaran->nama ?? ''));

                return str_contains($judul, $keyword) || str_contains($mapel, $keyword);
            });
        }

        if ($this->filterMapelId) {
            $attempts = $attempts->filter(fn ($att) => (int) ($att->ujian->mata_pelajaran_id ?? 0) === (int) $this->filterMapelId);
        }

        $globalShowScore = (bool) CbtSetting::get('show_score_after_exam', true);
        $visibleAttempts = $allAttempts->filter(fn ($att) => $att->ujian && $att->ujian->isScoreVisibleToStudent($globalShowScore));

        $totalSelesai = $allAttempts->count();
        $visibleCount = $visibleAttempts->count();
        $avgScore = $visibleCount > 0 ? round((float) $visibleAttempts->avg('score_total'), 1) : 0;
        $maxScore = $visibleCount > 0 ? round((float) $visibleAttempts->max('score_total'), 1) : 0;

        $tuntasCount = $visibleAttempts->filter(function ($att) {
            $kkm = (float) ($att->ujian->kkm ?? 75);

            return $att->score_total >= $kkm && ! $att->needs_grading && $att->status !== 'dilanggar';
        })->count();

        $tuntasPercent = $visibleCount > 0 ? round(($tuntasCount / $visibleCount) * 100) : 0;

        $stats = [
            'total_selesai' => $totalSelesai,
            'visible_count' => $visibleCount,
            'avg_score' => $avgScore,
            'max_score' => $maxScore,
            'tuntas_percent' => $tuntasPercent,
        ];

        // Filter status kelulusan hanya untuk ujian yang nilainya boleh dilihat siswa
        if ($this->filterStatus === 'lulus') {
            $attempts = $attempts->filter(fn ($att) => $att->ujian && $att->ujian->isScoreVisibleToStudent($globalShowScore) && $att->score_total >= (float) ($att->ujian->kkm ?? 75) && ! $att->needs_grading && $att->status !== 'dilanggar');
        } elseif ($this->filterStatus === 'remidi') {
            $attempts = $attempts->filter(fn ($att) => $att->ujian && $att->ujian->isScoreVisibleToStudent($globalShowScore) && $att->score_total < (float) ($att->ujian->kkm ?? 75) && ! $att->needs_grading && $att->status !== 'dilanggar');
        } elseif ($this->filterStatus === 'menunggu') {
            $attempts = $attempts->filter(fn ($att) => $att->needs_grading);
        }

        $mapels = MataPelajaran::orderBy('nama')->get();

        return view('livewire.siswa.nilai.index', compact('siswa', 'attempts', 'stats', 'mapels', 'globalShowScore'));
    }
}
