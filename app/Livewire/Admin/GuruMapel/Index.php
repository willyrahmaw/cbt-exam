<?php

namespace App\Livewire\Admin\GuruMapel;

use App\Models\GuruMapel;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $filterGuruId = null;

    public ?int $filterMapelId = null;

    public bool $isModalOpen = false;

    public ?int $guruMapelId = null;

    public ?int $guru_id = null;

    public ?int $mata_pelajaran_id = null;

    public ?int $kelas_id = null;

    protected function rules(): array
    {
        return [
            'guru_id' => ['required', 'exists:users,id'],
            'mata_pelajaran_id' => ['required', 'exists:mata_pelajaran,id'],
            'kelas_id' => ['nullable', 'exists:kelas,id'],
        ];
    }

    protected function messages(): array
    {
        return [
            'guru_id.required' => 'Guru pengampu wajib dipilih.',
            'mata_pelajaran_id.required' => 'Mata pelajaran wajib dipilih.',
        ];
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function openCreateModal()
    {
        $this->reset(['guruMapelId', 'guru_id', 'mata_pelajaran_id', 'kelas_id']);
        $this->resetErrorBag();
        $this->isModalOpen = true;
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->reset(['guruMapelId', 'guru_id', 'mata_pelajaran_id', 'kelas_id']);
        $this->resetErrorBag();
    }

    public function save()
    {
        $this->validate();

        // Validasi duplikasi penugasan
        $exists = GuruMapel::where('guru_id', $this->guru_id)
            ->where('mata_pelajaran_id', $this->mata_pelajaran_id)
            ->where('kelas_id', $this->kelas_id ?: null)
            ->where('id', '!=', $this->guruMapelId)
            ->exists();

        if ($exists) {
            $this->addError('guru_id', 'Penugasan untuk guru, mata pelajaran, dan kelas ini sudah ada.');

            return;
        }

        GuruMapel::updateOrCreate(
            ['id' => $this->guruMapelId],
            [
                'guru_id' => $this->guru_id,
                'mata_pelajaran_id' => $this->mata_pelajaran_id,
                'kelas_id' => $this->kelas_id ?: null,
            ]
        );

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Berhasil!',
            'message' => 'Penugasan guru berhasil disimpan.',
        ]);

        $this->closeModal();
    }

    public function delete(int $id)
    {
        $assignment = GuruMapel::findOrFail($id);
        $assignment->delete();

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Terhapus!',
            'message' => 'Penugasan guru berhasil dihapus.',
        ]);
    }

    #[Layout('layouts.admin')]
    #[Title('Penugasan Guru - CBT Admin')]
    public function render()
    {
        $assignments = GuruMapel::with(['guru', 'mataPelajaran', 'kelas'])
            ->when($this->filterGuruId, fn ($q) => $q->where('guru_id', $this->filterGuruId))
            ->when($this->filterMapelId, fn ($q) => $q->where('mata_pelajaran_id', $this->filterMapelId))
            ->when($this->search, function ($query) {
                $query->whereHas('guru', fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
                    ->orWhereHas('mataPelajaran', fn ($q) => $q->where('nama', 'like', '%'.$this->search.'%'));
            })
            ->latest()
            ->paginate(10);

        $gurus = User::where('role', 'guru')->orderBy('name')->get();
        $mapels = MataPelajaran::orderBy('nama')->get();
        $kelasList = Kelas::orderBy('nama')->get();

        return view('livewire.admin.guru-mapel.index', compact('assignments', 'gurus', 'mapels', 'kelasList'));
    }
}
