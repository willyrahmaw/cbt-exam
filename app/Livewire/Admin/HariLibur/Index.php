<?php

namespace App\Livewire\Admin\HariLibur;

use App\Models\HariLibur;
use App\Models\User;
use App\Services\IndonesianHolidayService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Hari Libur & Kalender Sekolah - CBT Admin')]
class Index extends Component
{
    public string $search = '';

    public int $filterTahun;

    public string $filterTipe = '';

    public string $filterStatus = '';

    public bool $isModalOpen = false;

    public ?int $editingId = null;

    public string $tanggal = '';

    public string $nama = '';

    public string $tipe = 'nasional';

    public bool $is_active = true;

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('jadwal_piket', 'read'), 403, 'Peran Anda tidak memiliki izin mengakses Hari Libur.');
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('jadwal_piket', 'read'), 403, 'Peran Anda tidak memiliki izin mengakses Hari Libur.');
        $this->filterTahun = (int) now()->format('Y');
        $this->tanggal = now()->format('Y-m-d');
    }

    public function openCreateModal(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->tanggal = now()->format('Y-m-d');
        $this->nama = '';
        $this->tipe = 'nasional';
        $this->is_active = true;
        $this->isModalOpen = true;
    }

    public function openEditModal(int $id): void
    {
        $this->resetValidation();
        $libur = HariLibur::findOrFail($id);
        $this->editingId = $libur->id;
        $this->tanggal = Carbon::parse($libur->tanggal)->format('Y-m-d');
        $this->nama = $libur->nama;
        $this->tipe = $libur->tipe;
        $this->is_active = (bool) $libur->is_active;
        $this->isModalOpen = true;
    }

    public function closeModal(): void
    {
        $this->isModalOpen = false;
        $this->resetValidation();
    }

    public function save(): void
    {
        $uniqueRule = 'unique:hari_libur,tanggal'.($this->editingId ? ','.$this->editingId : '');

        $this->validate([
            'tanggal' => ['required', 'date', $uniqueRule],
            'nama' => ['required', 'string', 'max:150'],
            'tipe' => ['required', 'in:nasional,cuti_bersama,libur_sekolah'],
            'is_active' => ['boolean'],
        ], [
            'tanggal.required' => 'Tanggal wajib diisi.',
            'tanggal.unique' => 'Tanggal libur ini sudah terdaftar.',
            'nama.required' => 'Nama hari libur wajib diisi.',
        ]);

        $payload = [
            'tanggal' => $this->tanggal,
            'nama' => trim($this->nama),
            'tipe' => $this->tipe,
            'is_active' => $this->is_active,
        ];

        if ($this->editingId) {
            HariLibur::findOrFail($this->editingId)->update($payload);
        } else {
            HariLibur::create($payload);
        }

        $this->isModalOpen = false;
        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Tersimpan!',
            'message' => 'Data hari libur berhasil disimpan ke kalender sekolah.',
        ]);
    }

    public function importBuiltInForYear(IndonesianHolidayService $service): void
    {
        $items = $service->getBuiltInHolidaysForYear($this->filterTahun);
        $count = 0;

        foreach ($items as $ymd => $nama) {
            $created = HariLibur::firstOrCreate(
                ['tanggal' => $ymd],
                ['nama' => $nama, 'tipe' => 'nasional', 'is_active' => true]
            );
            if ($created->wasRecentlyCreated) {
                $count++;
            }
        }

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Import Selesai',
            'message' => "Berhasil menambahkan {$count} hari libur nasional bawaan untuk tahun {$this->filterTahun}.",
        ]);
    }

    public function delete(int $id): void
    {
        HariLibur::findOrFail($id)->delete();

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Dihapus',
            'message' => 'Hari libur berhasil dihapus dari kalender.',
        ]);
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'filterTipe', 'filterStatus']);
    }

    public function render()
    {
        $search = trim($this->search);
        $holidays = HariLibur::query()
            ->whereYear('tanggal', $this->filterTahun)
            ->when($this->filterTipe !== '', fn ($q) => $q->where('tipe', $this->filterTipe))
            ->when($this->filterStatus === 'active', fn ($q) => $q->where('is_active', true))
            ->when($this->filterStatus === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($search !== '', fn ($q) => $q->where('nama', 'like', "%{$search}%"))
            ->orderBy('tanggal')
            ->get();

        $yearOptions = range((int) now()->format('Y') - 1, (int) now()->format('Y') + 5);

        return view('livewire.admin.hari-libur.index', compact('holidays', 'yearOptions'));
    }
}
