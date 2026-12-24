<?php

namespace App\Livewire\Pengawas;

use App\Models\ExamAttempt;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Ujian;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.pengawas')]
#[Title('Dashboard Pengawas Ruang Ujian - CBT System')]
class Dashboard extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $filterMapelId = null;

    public ?int $filterKelasId = null;

    public string $filterStatus = ''; // '', 'berlangsung', 'akan_datang', 'selesai'

    public int $perPage = 15;

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, [10, 15, 25, 50, 100], true)) {
            $this->perPage = 15;
        }
        $this->resetPage();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterMapelId(): void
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
        $now = Carbon::now();
        $user = Auth::user();
        $userId = (int) $user->id;
        $isGuru = $user->role === 'guru';

        $ujians = Ujian::with([
            'guru:id,name',
            'mataPelajaran:id,nama,kode',
            'kelas:id,nama',
            'ruangs' => fn ($q) => $q->with('ruangUjian:id,kode,nama,jenis')->withCount('siswaAllocations')->where('pengawas_id', $userId),
        ])
            ->withCount([
                'attempts as active_attempts_count' => fn ($q) => $q->where('status', 'berlangsung'),
                'attempts as violated_attempts_count' => fn ($q) => $q->where('status', 'dilanggar'),
                'attempts as done_attempts_count' => fn ($q) => $q->whereIn('status', ['selesai', 'waktu_habis']),
            ])
            ->where(function ($q) use ($userId, $isGuru): void {
                $q->whereHas('ruangs', fn ($rq) => $rq->where('pengawas_id', $userId));
                if (! $isGuru) {
                    $q->orWhereDoesntHave('ruangs');
                }
            })
            ->when($this->search, function ($q): void {
                $q->where(function ($sub): void {
                    $sub->where('judul', 'like', '%'.$this->search.'%')
                        ->orWhere('token', 'like', '%'.$this->search.'%')
                        ->orWhereHas('guru', fn ($g) => $g->where('name', 'like', '%'.$this->search.'%'));
                });
            })
            ->when($this->filterMapelId, fn ($q) => $q->where('mata_pelajaran_id', $this->filterMapelId))
            ->when($this->filterKelasId, fn ($q) => $q->whereHas('kelas', fn ($k) => $k->where('kelas.id', $this->filterKelasId)))
            ->when($this->filterStatus === 'berlangsung', fn ($q) => $q->where('waktu_mulai', '<=', $now)->where('waktu_selesai', '>=', $now))
            ->when($this->filterStatus === 'akan_datang', fn ($q) => $q->where('waktu_mulai', '>', $now))
            ->when($this->filterStatus === 'selesai', fn ($q) => $q->where('waktu_selesai', '<', $now))
            ->orderByDesc('is_active')
            ->orderByDesc('waktu_mulai')
            ->paginate($this->perPage);

        $attemptCounts = ExamAttempt::query()
            ->selectRaw("SUM(CASE WHEN status = 'berlangsung' THEN 1 ELSE 0 END) as peserta_aktif")
            ->selectRaw("SUM(CASE WHEN status IN ('selesai', 'waktu_habis') THEN 1 ELSE 0 END) as total_selesai")
            ->selectRaw("SUM(CASE WHEN status = 'dilanggar' THEN 1 ELSE 0 END) as total_pelanggaran")
            ->first();

        $stats = [
            'ujian_berlangsung' => Ujian::where('waktu_mulai', '<=', $now)->where('waktu_selesai', '>=', $now)->where('is_active', true)->count(),
            'peserta_aktif' => (int) ($attemptCounts->peserta_aktif ?? 0),
            'total_selesai' => (int) ($attemptCounts->total_selesai ?? 0),
            'total_pelanggaran' => (int) ($attemptCounts->total_pelanggaran ?? 0),
        ];

        $mapels = MataPelajaran::orderBy('nama')->get(['id', 'nama', 'kode']);
        $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get(['id', 'nama']);

        return view('livewire.pengawas.dashboard', compact('ujians', 'stats', 'mapels', 'kelasList'));
    }
}
