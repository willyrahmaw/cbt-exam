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

    public bool $showNomorInduk = true;

    // Modal Generate Nomor Peserta State
    public bool $isGenerateModalOpen = false;

    public ?int $generateKelasId = null;

    public string $generateTarget = 'kelas'; // 'kelas', 'selected', 'semua'

    public string $generatePrefix = '';

    public int $generateStartNumber = 1;

    public int $generateDigits = 3;

    public bool $generateOverwrite = false;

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
        return User::with('kelas')
            ->where('role', 'siswa')
            ->when($this->selectedKelasId, fn ($q) => $q->where('kelas_id', $this->selectedKelasId))
            ->when(! empty($this->search), function ($q) {
                $q->where(function ($sub) {
                    $sub->where('name', 'like', "%{$this->search}%")
                        ->orWhere('nomor_induk', 'like', "%{$this->search}%")
                        ->orWhere('nomor_peserta', 'like', "%{$this->search}%")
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

        $selectedKelas = $this->selectedKelasId
            ? $kelasList->firstWhere('id', $this->selectedKelasId)
            : null;

        $students = $this->getCurrentQuery()->paginate(15);

        return view('livewire.admin.cetak.kartu-peserta', compact('kelasList', 'selectedKelas', 'students'));
    }

    public function openGenerateModal(): void
    {
        $this->generateKelasId = $this->selectedKelasId;
        $this->generateTarget = count($this->selectedStudentIds) > 0 ? 'selected' : 'kelas';
        $this->generatePrefix = '';
        $this->generateStartNumber = 1;
        $this->generateDigits = 3;
        $this->generateOverwrite = false;
        $this->isGenerateModalOpen = true;
    }

    public function closeGenerateModal(): void
    {
        $this->isGenerateModalOpen = false;
    }

    public function processGenerateNomorPeserta(): void
    {
        $this->validate([
            'generatePrefix' => ['required', 'string', 'max:30'],
            'generateStartNumber' => ['required', 'integer', 'min:1'],
            'generateDigits' => ['required', 'integer', 'min:1', 'max:8'],
        ], [
            'generatePrefix.required' => 'Prefix nomor peserta wajib diisi.',
            'generateStartNumber.required' => 'Nomor mulai wajib diisi.',
            'generateDigits.required' => 'Jumlah digit wajib diisi.',
        ]);

        $query = User::where('role', 'siswa');

        if ($this->generateTarget === 'selected' && ! empty($this->selectedStudentIds)) {
            $query->whereIn('id', $this->selectedStudentIds);
        } elseif ($this->generateTarget === 'kelas' && $this->generateKelasId) {
            $query->where('kelas_id', $this->generateKelasId);
        }

        if (! $this->generateOverwrite) {
            $query->whereNull('nomor_peserta');
        }

        $students = $query->orderBy('kelas_id')->orderBy('name')->get();

        if ($students->isEmpty()) {
            $this->dispatch('swal:alert', [
                'type' => 'info',
                'title' => 'Tidak Ada Siswa',
                'message' => 'Tidak ditemukan data siswa yang perlu digenerate nomor pesertanya.',
            ]);

            return;
        }

        $currentNumber = $this->generateStartNumber;
        $updatedCount = 0;

        foreach ($students as $student) {
            $candidate = sprintf('%s%0'.$this->generateDigits.'d', $this->generatePrefix, $currentNumber);

            while (User::where('nomor_peserta', $candidate)->where('id', '!=', $student->id)->exists()) {
                $currentNumber++;
                $candidate = sprintf('%s%0'.$this->generateDigits.'d', $this->generatePrefix, $currentNumber);
            }

            $student->nomor_peserta = $candidate;
            $student->save();

            $currentNumber++;
            $updatedCount++;
        }

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Nomor Peserta Berhasil Digenerate!',
            'message' => "Berhasil mengenerate {$updatedCount} Nomor Peserta Ujian.",
        ]);

        $this->closeGenerateModal();
    }
}
