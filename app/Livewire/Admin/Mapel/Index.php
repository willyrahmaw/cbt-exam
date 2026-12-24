<?php

namespace App\Livewire\Admin\Mapel;

use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public int $perPage = 10;

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, [10, 15, 25, 50, 100], true)) {
            $this->perPage = 10;
        }
        $this->resetPage();
    }

    public bool $isModalOpen = false;

    public ?int $mapelId = null;

    public string $kode = '';

    public string $nama = '';

    public string $agama = '';

    public string $deskripsi = '';

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('data_master', 'read'), 403, 'Peran Anda tidak memiliki izin mengakses Data Master.');
    }

    protected function rules(): array
    {
        return [
            'kode' => ['required', 'string', 'max:30', 'unique:mata_pelajaran,kode,'.$this->mapelId],
            'nama' => ['required', 'string', 'max:100'],
            'agama' => ['nullable', 'in:'.implode(',', User::AGAMA_OPTIONS)],
            'deskripsi' => ['nullable', 'string'],
        ];
    }

    protected function messages(): array
    {
        return [
            'kode.required' => 'Kode mata pelajaran wajib diisi.',
            'kode.unique' => 'Kode mata pelajaran sudah digunakan.',
            'nama.required' => 'Nama mata pelajaran wajib diisi.',
        ];
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function openCreateModal()
    {
        $this->reset(['mapelId', 'kode', 'nama', 'agama', 'deskripsi']);
        $this->resetErrorBag();
        $this->isModalOpen = true;
    }

    public function edit(int $id)
    {
        $mapel = MataPelajaran::findOrFail($id);
        $this->mapelId = $mapel->id;
        $this->kode = $mapel->kode;
        $this->nama = $mapel->nama;
        $this->agama = (string) ($mapel->agama ?? '');
        $this->deskripsi = $mapel->deskripsi ?? '';
        $this->resetErrorBag();
        $this->isModalOpen = true;
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->reset(['mapelId', 'kode', 'nama', 'agama', 'deskripsi']);
        $this->resetErrorBag();
    }

    public function save()
    {
        $this->validate();

        MataPelajaran::updateOrCreate(
            ['id' => $this->mapelId],
            [
                'kode' => strtoupper(trim($this->kode)),
                'nama' => $this->nama,
                'agama' => $this->agama !== '' ? $this->agama : null,
                'deskripsi' => $this->deskripsi ?: null,
            ]
        );

        $action = $this->mapelId ? 'diperbarui' : 'ditambahkan';
        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Berhasil!',
            'message' => "Mata pelajaran berhasil {$action}.",
        ]);

        $this->closeModal();
    }

    public function delete(int $id)
    {
        $mapel = MataPelajaran::findOrFail($id);
        $nama = $mapel->nama;
        $mapel->delete();

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Terhapus!',
            'message' => "Mata pelajaran {$nama} berhasil dihapus.",
        ]);
    }

    #[Layout('layouts.admin')]
    #[Title('Mata Pelajaran - CBT Admin')]
    public function render()
    {
        $mapelList = MataPelajaran::withCount(['gurus', 'soals'])
            ->when($this->search, function ($query) {
                $query->where('nama', 'like', '%'.$this->search.'%')
                    ->orWhere('kode', 'like', '%'.$this->search.'%');
            })
            ->orderBy('nama')
            ->paginate($this->perPage);

        return view('livewire.admin.mapel.index', compact('mapelList'));
    }
}
