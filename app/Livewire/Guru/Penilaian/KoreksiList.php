<?php

namespace App\Livewire\Guru\Penilaian;

use App\Models\ExamAttempt;
use App\Models\GuruMapel;
use App\Models\Kelas;
use App\Models\Ujian;
use App\Models\User;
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

    public int $perPage = 10;

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, [10, 15, 25, 50, 100], true)) {
            $this->perPage = 10;
        }
        $this->resetPage();
    }

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('koreksi_nilai', 'read'), 403, 'Peran Anda tidak memiliki izin melihat Koreksi Nilai.');
    }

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

        /** @var User|null $guru */
        $guru = Auth::user();

        $query = ExamAttempt::query()
            ->whereHas('ujian', fn ($q) => $q->accessibleForGuru($guru))
            ->where(function ($q) use ($guru): void {
                $q->whereHas('ujian', fn ($uq) => $uq->where('guru_id', $guru->id));
                if ($guru->canAccessAllMapel()) {
                    $q->orWhereRaw('1 = 1');

                    return;
                }
                $assignments = GuruMapel::where('guru_id', $guru->id)->get(['mata_pelajaran_id', 'kelas_id']);
                foreach ($assignments as $asg) {
                    $q->orWhere(function ($sub) use ($asg): void {
                        $sub->whereHas('ujian', fn ($uq) => $uq->where('mata_pelajaran_id', $asg->mata_pelajaran_id));
                        if ($asg->kelas_id) {
                            $sub->whereHas('user', fn ($us) => $us->where('kelas_id', $asg->kelas_id));
                        }
                    });
                }
            })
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

        $attempts = $query->paginate($this->perPage);

        $ujians = Ujian::accessibleForGuru($guru)->orderBy('judul')->get();
        $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get();

        return view('livewire.guru.penilaian.koreksi-list', compact('attempts', 'ujians', 'kelasList'));
    }
}
