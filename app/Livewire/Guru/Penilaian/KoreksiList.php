<?php

namespace App\Livewire\Guru\Penilaian;

use App\Models\ExamAttempt;
use App\Models\Kelas;
use App\Models\Ujian;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.guru')]
#[Title('Koreksi Essay - CBT Guru')]
class KoreksiList extends Component
{
    use WithPagination;

    public ?int $filterUjianId = null;

    public ?int $filterKelasId = null;

    public string $filterStatus = 'menunggu'; // 'menunggu', 'selesai', 'semua'

    public string $search = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterUjianId(): void
    {
        $this->resetPage();
    }

    public function updatingFilterKelasId(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $guruId = Auth::id();

        $query = ExamAttempt::query()
            ->whereHas('ujian', fn ($q) => $q->where('guru_id', $guruId))
            ->whereIn('status', ['selesai', 'waktu_habis'])
            ->with(['user.kelas', 'ujian.mataPelajaran', 'activityLogs'])
            ->when($this->filterUjianId, fn ($q) => $q->where('ujian_id', $this->filterUjianId))
            ->when($this->filterKelasId, fn ($q) => $q->whereHas('user', fn ($u) => $u->where('kelas_id', $this->filterKelasId)))
            ->when($this->filterStatus === 'menunggu', fn ($q) => $q->where('needs_grading', true))
            ->when($this->filterStatus === 'selesai', fn ($q) => $q->where('needs_grading', false))
            ->when($this->search, function ($q) {
                $q->whereHas('user', function ($u) {
                    $u->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('nomor_induk', 'like', '%'.$this->search.'%');
                });
            })
            ->latest('id');

        $attempts = $query->paginate(10);

        $ujians = Ujian::where('guru_id', $guruId)->orderBy('judul')->get();
        $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get();

        return view('livewire.guru.penilaian.koreksi-list', compact('attempts', 'ujians', 'kelasList'));
    }
}
