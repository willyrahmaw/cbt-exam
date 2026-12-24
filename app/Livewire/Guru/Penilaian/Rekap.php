<?php

namespace App\Livewire\Guru\Penilaian;

use App\Models\ExamAttempt;
use App\Models\Kelas;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.guru')]
#[Title('Rekap Nilai Siswa - CBT Guru')]
class Rekap extends Component
{
    use WithPagination;

    public ?int $filterUjianId = null;

    public ?int $filterKelasId = null;

    public string $filterKelulusan = ''; // '', 'tuntas', 'belum_tuntas'

    public string $search = '';

    public int $perPage = 15;

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, [10, 15, 25, 50, 100], true)) {
            $this->perPage = 15;
        }
        $this->resetPage();
    }

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('koreksi_nilai', 'read'), 403, 'Peran Anda tidak memiliki izin melihat Rekap Nilai.');

        $guruId = Auth::id();
        $firstUjian = Ujian::accessibleForGuru(Auth::user())->latest('id')->first();
        if ($firstUjian) {
            $this->filterUjianId = $firstUjian->id;
        }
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

    public function updatingFilterKelulusan(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $guru = Auth::user();
        $ujians = Ujian::accessibleForGuru($guru)->orderBy('judul')->get();
        $selectedUjian = $this->filterUjianId
            ? Ujian::accessibleForGuru($guru)->with('kelas')->find($this->filterUjianId)
            : null;
        $allowedKelasIds = $selectedUjian?->assignedKelasIdsForGuru($guru);
        $kelasList = $selectedUjian
            ? $selectedUjian->kelas->when($allowedKelasIds !== null, fn ($c) => $c->whereIn('id', $allowedKelasIds))->values()
            : Kelas::orderBy('tingkat')->orderBy('nama')->get();

        $rekapData = $selectedUjian
            ? $this->buildRekapData($selectedUjian, $allowedKelasIds, $kelasList)
            : ['stats' => $this->emptyStats(), 'attempts' => collect()];

        return view('livewire.guru.penilaian.rekap', [
            'ujians' => $ujians,
            'selectedUjian' => $selectedUjian,
            'kelasList' => $kelasList,
            'stats' => $rekapData['stats'],
            'attempts' => $rekapData['attempts'],
        ]);
    }

    /**
     * @return array<string, float|int>
     */
    private function emptyStats(): array
    {
        return [
            'total_peserta' => 0,
            'rata_rata' => 0.0,
            'tertinggi' => 0.0,
            'terendah' => 0.0,
            'tuntas' => 0,
            'belum_tuntas' => 0,
            'belum_ikut' => 0,
            'menunggu_koreksi' => 0,
        ];
    }

    /**
     * @param  array<int, int>|null  $allowedKelasIds
     * @return array{stats: array<string, float|int>, attempts: mixed}
     */
    private function buildRekapData(Ujian $selectedUjian, ?array $allowedKelasIds, $kelasList): array
    {
        $stats = $this->emptyStats();
        $baseQuery = ExamAttempt::query()
            ->where('ujian_id', $this->filterUjianId)
            ->whereIn('status', ['selesai', 'waktu_habis', 'dilanggar']);

        if ($allowedKelasIds !== null) {
            $baseQuery->whereHas('user', fn ($u) => $u->whereIn('kelas_id', $allowedKelasIds));
        }

        if ($this->filterKelasId) {
            $baseQuery->whereHas('user', fn ($u) => $u->where('kelas_id', $this->filterKelasId));
        }

        $allCompleted = (clone $baseQuery)->get(['score_total', 'needs_grading']);
        $kkm = (float) $selectedUjian->kkm;

        if ($allCompleted->isNotEmpty()) {
            $scores = $allCompleted->pluck('score_total');
            $stats['total_peserta'] = $allCompleted->count();
            $stats['rata_rata'] = (float) $scores->average();
            $stats['tertinggi'] = (float) $scores->max();
            $stats['terendah'] = (float) $scores->min();
            $stats['tuntas'] = $allCompleted->filter(fn ($a) => $a->score_total >= $kkm)->count();
            $stats['belum_tuntas'] = $allCompleted->filter(fn ($a) => $a->score_total < $kkm)->count();
            $stats['menunggu_koreksi'] = $allCompleted->where('needs_grading', true)->count();
        }

        $targetKelasIds = $this->filterKelasId
            ? [(int) $this->filterKelasId]
            : $kelasList->pluck('id')->map(fn ($id) => (int) $id)->all();

        if (! empty($targetKelasIds)) {
            $attemptedIds = ExamAttempt::where('ujian_id', $this->filterUjianId)->pluck('user_id')->all();
            $stats['belum_ikut'] = User::query()
                ->where('role', 'siswa')
                ->where('is_active', true)
                ->whereIn('kelas_id', $targetKelasIds)
                ->when($selectedUjian->is_mapel_agama && ! empty($selectedUjian->target_agama), fn ($q) => $q->where('agama', $selectedUjian->target_agama))
                ->when(! empty($attemptedIds), fn ($q) => $q->whereNotIn('id', $attemptedIds))
                ->count();
        }

        $paginatedQuery = (clone $baseQuery)->with(['user.kelas', 'ujian']);
        if ($this->search) {
            $paginatedQuery->whereHas('user', function ($u): void {
                $u->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('nomor_induk', 'like', '%'.$this->search.'%');
            });
        }
        if ($this->filterKelulusan === 'tuntas') {
            $paginatedQuery->where('score_total', '>=', $kkm);
        } elseif ($this->filterKelulusan === 'belum_tuntas') {
            $paginatedQuery->where('score_total', '<', $kkm);
        }

        return [
            'stats' => $stats,
            'attempts' => $paginatedQuery->latest('id')->paginate($this->perPage),
        ];
    }
}
