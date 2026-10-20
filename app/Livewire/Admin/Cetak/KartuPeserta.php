<?php

namespace App\Livewire\Admin\Cetak;

use App\Models\Kelas;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
#[Title('Cetak Kartu Peserta Ujian - CBT Admin')]
class KartuPeserta extends Component
{
    use WithPagination;

    public ?int $selectedKelasId = null;

    public string $search = '';

    public array $selectedStudentIds = [];

    public bool $selectAll = false;

    public bool $showPassword = true;

    public function mount(): void
    {
        $firstKelas = Kelas::orderBy('tingkat')->orderBy('nama')->first();
        $this->selectedKelasId = $firstKelas?->id;
    }

    public function updatedSelectedKelasId(): void
    {
        $this->resetPage();
        $this->selectedStudentIds = [];
        $this->selectAll = false;
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedSelectAll(bool $value): void
    {
        if ($value) {
            $this->selectedStudentIds = $this->getCurrentQuery()
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->toArray();
        } else {
            $this->selectedStudentIds = [];
        }
    }

    private function getCurrentQuery()
    {
        return User::where('role', 'siswa')
            ->when($this->selectedKelasId, fn ($q) => $q->where('kelas_id', $this->selectedKelasId))
            ->when(! empty($this->search), function ($q) {
                $q->where(function ($sub) {
                    $sub->where('name', 'like', "%{$this->search}%")
                        ->orWhere('nomor_induk', 'like', "%{$this->search}%")
                        ->orWhere('email', 'like', "%{$this->search}%");
                });
            })
            ->orderBy('name');
    }

    public function render()
    {
        $kelasList = Kelas::withCount(['users' => fn ($q) => $q->where('role', 'siswa')])
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get();

        $selectedKelas = Kelas::find($this->selectedKelasId);

        $students = $this->getCurrentQuery()->paginate(15);

        return view('livewire.admin.cetak.kartu-peserta', compact('kelasList', 'selectedKelas', 'students'));
    }
}
