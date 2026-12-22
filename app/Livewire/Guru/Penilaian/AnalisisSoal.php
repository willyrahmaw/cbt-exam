<?php

namespace App\Livewire\Guru\Penilaian;

use App\Models\Kelas;
use App\Models\Ujian;
use App\Models\User;
use App\Services\ItemAnalysisService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guru')]
#[Title('Analisis Soal & Butir Soal 0 dan 1 - CBT Guru')]
class AnalisisSoal extends Component
{
    public ?int $filterUjianId = null;

    public ?int $filterKelasId = null;

    public string $sortBy = 'name'; // 'name' | 'score_desc'

    public string $activeTab = 'butir'; // 'butir' | 'matriks' | 'pengecoh'

    public function mount(): void
    {
        /** @var User|null $guru */
        /** @var User|null $guru */
        $guru = Auth::user();
        abort_unless($guru && $guru->canModule('koreksi_nilai', 'read'), 403, 'Peran Anda tidak memiliki izin melihat Analisis Soal.');
        $requestedUjianId = (int) request()->query('ujian', 0);

        if ($requestedUjianId > 0) {
            $ujian = Ujian::accessibleForGuru($guru)->find($requestedUjianId);
            if ($ujian) {
                $this->filterUjianId = $ujian->id;

                return;
            }
        }

        $firstUjian = Ujian::accessibleForGuru($guru)->latest('id')->first();
        if ($firstUjian) {
            $this->filterUjianId = $firstUjian->id;
        }
    }

    public function updatedFilterUjianId(): void
    {
        $this->filterKelasId = null;
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['butir', 'matriks', 'pengecoh'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function render(ItemAnalysisService $service)
    {
        $guru = Auth::user();
        $ujians = Ujian::accessibleForGuru($guru)
            ->with('mataPelajaran')
            ->latest('id')
            ->get();

        $selectedUjian = $this->filterUjianId
            ? Ujian::accessibleForGuru($guru)->with(['kelas', 'mataPelajaran'])->find($this->filterUjianId)
            : null;

        $allowedKelasIds = $selectedUjian?->assignedKelasIdsForGuru($guru);
        $kelasList = $selectedUjian
            ? $selectedUjian->kelas->when($allowedKelasIds !== null, fn ($c) => $c->whereIn('id', $allowedKelasIds))->values()
            : Kelas::orderBy('tingkat')->orderBy('nama')->get();

        $analysis = $selectedUjian
            ? $service->analyze($selectedUjian, $this->filterKelasId, $this->sortBy)
            : null;

        return view('livewire.guru.penilaian.analisis-soal', [
            'ujians' => $ujians,
            'selectedUjian' => $selectedUjian,
            'kelasList' => $kelasList,
            'analysis' => $analysis,
        ]);
    }
}
