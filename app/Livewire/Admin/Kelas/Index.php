<?php

namespace App\Livewire\Admin\Kelas;

use App\Models\Kelas;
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

    public ?int $kelasId = null;

    public string $nama = '';

    public string $tingkat = '';

    public string $deskripsi = '';

    public string $wali_kelas_id = '';

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('data_master', 'read'), 403, 'Peran Anda tidak memiliki izin mengakses Data Master.');
    }

    protected function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'tingkat' => ['nullable', 'string', 'max:20'],
            'deskripsi' => ['nullable', 'string'],
            'wali_kelas_id' => ['nullable', 'exists:users,id'],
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
        $this->reset(['kelasId', 'nama', 'tingkat', 'deskripsi', 'wali_kelas_id']);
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
        $this->wali_kelas_id = $kelas->wali_kelas_id ? (string) $kelas->wali_kelas_id : '';
        $this->resetErrorBag();
        $this->isModalOpen = true;
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->reset(['kelasId', 'nama', 'tingkat', 'deskripsi', 'wali_kelas_id']);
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
                'wali_kelas_id' => $this->wali_kelas_id !== '' ? (int) $this->wali_kelas_id : null,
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
        $kelasList = Kelas::with('waliKelas:id,name,nomor_induk,role')
            ->withCount('siswas')
            ->when($this->search, function ($query) {
                $query->where('nama', 'like', '%'.$this->search.'%')
                    ->orWhere('tingkat', 'like', '%'.$this->search.'%');
            })
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->paginate($this->perPage);

        $waliKelasOptions = User::whereIn('role', ['guru', 'wali_kelas'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'nomor_induk', 'role']);

        return view('livewire.admin.kelas.index', compact('kelasList', 'waliKelasOptions'));
    }
}
