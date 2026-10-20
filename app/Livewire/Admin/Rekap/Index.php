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

    public function mount(): void
    {
        abort_if(! Auth::check() || Auth::user()->role !== 'admin', 403);
    }

    #[Layout('layouts.admin')]
    #[Title('Statistik & Rekapitulasi Nilai - CBT Admin')]
    public function render()
    {
        // Query Attempt Selesai
        $query = ExamAttempt::with(['user.kelas', 'ujian.mataPelajaran', 'ujian.guru'])
            ->whereIn('status', ['selesai', 'waktu_habis'])
            ->when($this->search, function ($q) {
                $q->whereHas('user', function ($u) {
                    $u->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('nomor_induk', 'like', '%'.$this->search.'%');
                });
            })
            ->when($this->filterUjianId, fn ($q) => $q->where('ujian_id', $this->filterUjianId))
            ->when($this->filterMapelId, function ($q) {
                $q->whereHas('ujian', fn ($u) => $u->where('mata_pelajaran_id', $this->filterMapelId));
            })
            ->when($this->filterKelasId, function ($q) {
                $q->whereHas('user', fn ($u) => $u->where('kelas_id', $this->filterKelasId));
            })
            ->orderBy('finished_at', 'desc');

        $attempts = $query->get();

        // Statistik Agregat
        $totalSelesai = $attempts->count();
        $avgScore = $totalSelesai > 0 ? round($attempts->avg('score_total'), 1) : 0;
        $maxScore = $totalSelesai > 0 ? $attempts->max('score_total') : 0;
        $minScore = $totalSelesai > 0 ? $attempts->min('score_total') : 0;

        // Data untuk Filter
        $ujians = Ujian::orderBy('judul')->get();
        $mapels = MataPelajaran::orderBy('nama')->get();
        $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get();

        return view('livewire.admin.rekap.index', compact(
            'attempts',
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
