<?php

namespace App\Livewire\Admin\Kelas;

use App\Models\Kelas;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $isModalOpen = false;

    public ?int $kelasId = null;

    public string $nama = '';

    public string $tingkat = '';

    public string $deskripsi = '';

    protected function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'tingkat' => ['nullable', 'string', 'max:20'],
            'deskripsi' => ['nullable', 'string'],
        ];
    }

    protected function messages(): array
    {
        return [
            'nama.required' => 'Nama kelas wajib diisi.',
            'nama.max' => 'Nama kelas maksimal 100 karakter.',
        ];
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function openCreateModal()
    {
        $this->reset(['kelasId', 'nama', 'tingkat', 'deskripsi']);
        $this->resetErrorBag();
        $this->isModalOpen = true;
    }

    public function edit(int $id)
    {
        $kelas = Kelas::findOrFail($id);
        $this->kelasId = $kelas->id;
        $this->nama = $kelas->nama;
        $this->tingkat = $kelas->tingkat ?? '';
        $this->deskripsi = $kelas->deskripsi ?? '';
        $this->resetErrorBag();
        $this->isModalOpen = true;
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->reset(['kelasId', 'nama', 'tingkat', 'deskripsi']);
        $this->resetErrorBag();
    }

    public function save()
    {
        $this->validate();

        Kelas::updateOrCreate(
            ['id' => $this->kelasId],
            [
                'nama' => $this->nama,
                'tingkat' => $this->tingkat ?: null,
                'deskripsi' => $this->deskripsi ?: null,
            ]
        );

        $action = $this->kelasId ? 'diperbarui' : 'ditambahkan';
        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Berhasil!',
            'message' => "Data kelas berhasil {$action}.",
        ]);

        $this->closeModal();
    }

    public function delete(int $id)
    {
        $kelas = Kelas::findOrFail($id);
        $nama = $kelas->nama;
        $kelas->delete();

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Terhapus!',
            'message' => "Kelas {$nama} berhasil dihapus.",
        ]);
    }

    #[Layout('layouts.admin')]
    #[Title('Data Kelas - CBT Admin')]
    public function render()
    {
        $kelasList = Kelas::withCount('siswas')
            ->when($this->search, function ($query) {
                $query->where('nama', 'like', '%'.$this->search.'%')
                    ->orWhere('tingkat', 'like', '%'.$this->search.'%');
            })
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->paginate(10);

        return view('livewire.admin.kelas.index', compact('kelasList'));
    }
}
