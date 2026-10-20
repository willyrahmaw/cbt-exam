<?php

namespace App\Livewire\Admin\Monitoring;

use App\Models\ExamAttempt;
use App\Models\MataPelajaran;
use App\Models\Ujian;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

class Index extends Component
{
    public string $search = '';

    public ?int $filterMapelId = null;

    public ?int $filterGuruId = null;

    public string $filterStatus = ''; // 'berlangsung', 'akan_datang', 'selesai', ''

    // Modal Detail Peserta Ujian
    public bool $isModalOpen = false;

    public ?int $selectedUjianId = null;

    public function mount(): void
    {
        abort_if(! Auth::check() || Auth::user()->role !== 'admin', 403);
    }

    public function viewPeserta(int $ujianId): void
    {
        $this->selectedUjianId = $ujianId;
        $this->isModalOpen = true;
    }

    public function closeModal(): void
    {
        $this->isModalOpen = false;
        $this->selectedUjianId = null;
    }

    #[Layout('layouts.admin')]
    #[Title('Monitoring Ujian Global - CBT Admin')]
    public function render()
    {
        $now = Carbon::now();

        // Query Ujian
        $ujianQuery = Ujian::with(['guru', 'mataPelajaran', 'kelas', 'attempts'])
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('judul', 'like', '%'.$this->search.'%')
                        ->orWhereHas('guru', fn ($g) => $g->where('name', 'like', '%'.$this->search.'%'));
                });
            })
            ->when($this->filterMapelId, fn ($q) => $q->where('mata_pelajaran_id', $this->filterMapelId))
            ->when($this->filterGuruId, fn ($q) => $q->where('guru_id', $this->filterGuruId))
            ->when($this->filterStatus === 'berlangsung', fn ($q) => $q->where('waktu_mulai', '<=', $now)->where('waktu_selesai', '>=', $now))
            ->when($this->filterStatus === 'akan_datang', fn ($q) => $q->where('waktu_mulai', '>', $now))
            ->when($this->filterStatus === 'selesai', fn ($q) => $q->where('waktu_selesai', '<', $now))
            ->orderBy('waktu_mulai', 'desc');

        $ujians = $ujianQuery->get();

        // Kartu Statistik Global
        $stats = [
            'ujian_berlangsung' => Ujian::where('waktu_mulai', '<=', $now)->where('waktu_selesai', '>=', $now)->where('is_active', true)->count(),
            'peserta_aktif' => ExamAttempt::where('status', 'berlangsung')->count(),
            'total_selesai' => ExamAttempt::whereIn('status', ['selesai', 'waktu_habis'])->count(),
            'total_pelanggaran' => ExamAttempt::where('status', 'dilanggar')->count(),
        ];

        // Data untuk dropdown filter
        $mapels = MataPelajaran::orderBy('nama')->get();
        $gurus = User::where('role', 'guru')->orderBy('name')->get();

        // Detail Ujian jika modal dibuka
        $selectedUjian = null;
        $selectedAttempts = collect();
        if ($this->selectedUjianId) {
            $selectedUjian = Ujian::with(['mataPelajaran', 'guru', 'kelas'])->find($this->selectedUjianId);
            $selectedAttempts = ExamAttempt::with(['user', 'activityLogs'])
                ->where('ujian_id', $this->selectedUjianId)
                ->latest('updated_at')
                ->get();
        }

        return view('livewire.admin.monitoring.index', compact(
            'ujians',
            'stats',
            'mapels',
            'gurus',
            'selectedUjian',
            'selectedAttempts'
        ));
    }
}
