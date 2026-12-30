<?php

namespace App\Livewire\Admin\Rekap;

use App\Models\ExamAttempt;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Ujian;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

class Index extends Component
{
    public string $search = '';

    public ?int $filterUjianId = null;

    public ?int $filterMapelId = null;

    public ?int $filterKelasId = null;

    public string $filterStatus = ''; // 'lulus', 'tidak_lulus', ''

    public bool $isDetailModalOpen = false;

    public ?int $selectedUjianId = null;

    public function mount(): void
    {
        abort_if(! Auth::check() || Auth::user()->role !== 'admin', 403);
    }

    public function openDetail(int $ujianId): void
    {
        $this->selectedUjianId = $ujianId;
        $this->isDetailModalOpen = true;
    }

    public function closeDetail(): void
    {
        $this->isDetailModalOpen = false;
        $this->selectedUjianId = null;
    }

    #[Layout('layouts.admin')]
    #[Title('Statistik & Rekapitulasi Nilai - CBT Admin')]
    public function render()
    {
        // Query Attempt Selesai (untuk statistik agregat & pengelompokan per ujian)
        $attempts = ExamAttempt::with(['user.kelas', 'ujian.mataPelajaran', 'ujian.guru'])
            ->whereIn('status', ['selesai', 'waktu_habis'])
            ->when($this->search, function ($q) {
                $term = '%'.$this->search.'%';
                $q->where(function ($sub) use ($term) {
                    $sub->whereHas('user', fn ($u) => $u->where('name', 'like', $term)->orWhere('nomor_induk', 'like', $term))
                        ->orWhereHas('ujian', fn ($uj) => $uj->where('judul', 'like', $term)->orWhereHas('guru', fn ($g) => $g->where('name', 'like', $term)));
                });
            })
            ->when($this->filterUjianId, fn ($q) => $q->where('ujian_id', $this->filterUjianId))
            ->when($this->filterMapelId, function ($q) {
                $q->whereHas('ujian', fn ($u) => $u->where('mata_pelajaran_id', $this->filterMapelId));
            })
            ->when($this->filterKelasId, function ($q) {
                $q->whereHas('user', fn ($u) => $u->where('kelas_id', $this->filterKelasId));
            })
            ->orderBy('finished_at', 'desc')
            ->get();

        // Statistik Agregat
        $totalSelesai = $attempts->count();
        $avgScore = $totalSelesai > 0 ? round((float) $attempts->avg('score_total'), 1) : 0;
        $maxScore = $totalSelesai > 0 ? $attempts->max('score_total') : 0;
        $minScore = $totalSelesai > 0 ? $attempts->min('score_total') : 0;

        // Kelompokkan per Ujian (gaya Monitoring)
        $examGroups = $attempts
            ->groupBy('ujian_id')
            ->map(function ($group) {
                /** @var ExamAttempt $first */
                $first = $group->first();
                $ujian = $first->ujian;
                $count = $group->count();

                return [
                    'ujian' => $ujian,
                    'ujian_id' => $first->ujian_id,
                    'peserta_count' => $count,
                    'avg_score' => $count > 0 ? round((float) $group->avg('score_total'), 1) : 0,
                    'max_score' => $count > 0 ? $group->max('score_total') : 0,
                    'min_score' => $count > 0 ? $group->min('score_total') : 0,
                    'pending_essay' => $group->where('needs_grading', true)->count(),
                    'last_finished' => $group->max('finished_at'),
                ];
            })
            ->sortByDesc('last_finished')
            ->values();

        // Detail modal per ujian
        $selectedUjian = null;
        $selectedAttempts = collect();
        if ($this->selectedUjianId) {
            $selectedUjian = Ujian::with(['mataPelajaran', 'guru', 'kelas'])->find($this->selectedUjianId);
            $selectedAttempts = $attempts->where('ujian_id', $this->selectedUjianId)->sortByDesc('score_total')->values();
        }

        // Data untuk Filter
        $ujians = Ujian::orderBy('judul')->get();
        $mapels = MataPelajaran::orderBy('nama')->get();
        $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get();

        return view('livewire.admin.rekap.index', compact(
            'examGroups',
            'selectedUjian',
            'selectedAttempts',
            'totalSelesai',
            'avgScore',
            'maxScore',
            'minScore',
            'ujians',
            'mapels',
            'kelasList'
        ));
    }
}
