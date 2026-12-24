<?php

namespace App\Livewire\Admin\MasterPoin;

use App\Models\AuditLog;
use App\Models\CatatanPoinSiswa;
use App\Models\CbtSetting;
use App\Models\MasterPoinSiswa;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public string $filterJenis = '';

    public int $perPage = 15;

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, [10, 15, 25, 50, 100], true)) {
            $this->perPage = 15;
        }
        $this->resetPage();
    }

    // Pengaturan ambang batas SP (dapat diatur Admin)
    public int $thresholdSp1 = 25;

    public int $thresholdSp2 = 50;

    public int $thresholdSp3 = 75;

    // Modal form master poin
    public bool $isModalOpen = false;

    public ?int $editingId = null;

    public string $kode = '';

    public string $jenis = 'pelanggaran';

    public string $kategori = 'Kedisiplinan';

    public string $nama = '';

    public int $poin = 5;

    public string $keterangan = '';

    public bool $is_active = true;

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('pengaturan_sistem', 'read'), 403, 'Peran Anda tidak memiliki izin mengakses Master Poin.');
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('pengaturan_sistem', 'read'), 403, 'Peran Anda tidak memiliki izin mengakses Master Poin.');
        $thresholds = CatatanPoinSiswa::thresholds();
        $this->thresholdSp1 = $thresholds['sp1'];
        $this->thresholdSp2 = $thresholds['sp2'];
        $this->thresholdSp3 = $thresholds['sp3'];
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterJenis(): void
    {
        $this->resetPage();
    }

    public function saveThresholds(): void
    {
        $this->validate([
            'thresholdSp1' => ['required', 'integer', 'min:1', 'max:999'],
            'thresholdSp2' => ['required', 'integer', 'gt:thresholdSp1', 'max:999'],
            'thresholdSp3' => ['required', 'integer', 'gt:thresholdSp2', 'max:999'],
        ], [
            'thresholdSp2.gt' => 'Ambang SP 2 harus lebih besar dari SP 1.',
            'thresholdSp3.gt' => 'Ambang SP 3 harus lebih besar dari SP 2.',
        ]);

        CbtSetting::set('poin_threshold_sp1', $this->thresholdSp1, 'buku_poin', 'integer');
        CbtSetting::set('poin_threshold_sp2', $this->thresholdSp2, 'buku_poin', 'integer');
        CbtSetting::set('poin_threshold_sp3', $this->thresholdSp3, 'buku_poin', 'integer');

        AuditLog::record(
            'poin.threshold_update',
            "Memperbarui ambang batas peringatan poin (SP 1: {$this->thresholdSp1}, SP 2: {$this->thresholdSp2}, SP 3: {$this->thresholdSp3})",
            'cbt_setting',
            null,
            ['sp1' => $this->thresholdSp1, 'sp2' => $this->thresholdSp2, 'sp3' => $this->thresholdSp3]
        );

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Ambang Batas Tersimpan',
            'message' => "Pengaturan peringatan diperbarui: SP 1 ≥ {$this->thresholdSp1}, SP 2 ≥ {$this->thresholdSp2}, SP 3 ≥ {$this->thresholdSp3}.",
        ]);
    }

    public function openCreate(): void
    {
        $this->reset(['editingId', 'kode', 'nama', 'keterangan']);
        $this->jenis = 'pelanggaran';
        $this->kategori = 'Kedisiplinan';
        $this->poin = 5;
        $this->is_active = true;
        $this->resetErrorBag();
        $this->isModalOpen = true;
    }

    public function openEdit(int $id): void
    {
        $item = MasterPoinSiswa::findOrFail($id);
        $this->editingId = $item->id;
        $this->kode = (string) ($item->kode ?? '');
        $this->jenis = $item->jenis;
        $this->kategori = $item->kategori;
        $this->nama = $item->nama;
        $this->poin = $item->poin;
        $this->keterangan = (string) ($item->keterangan ?? '');
        $this->is_active = $item->is_active;
        $this->resetErrorBag();
        $this->isModalOpen = true;
    }

    public function save(): void
    {
        $uniqueRule = $this->editingId
            ? 'unique:master_poin_siswa,kode,'.$this->editingId
            : 'unique:master_poin_siswa,kode';

        $this->validate([
            'kode' => ['nullable', 'string', 'max:20', $uniqueRule],
            'jenis' => ['required', 'in:pelanggaran,reward'],
            'kategori' => ['required', 'string', 'max:60'],
            'nama' => ['required', 'string', 'max:180'],
            'poin' => ['required', 'integer', 'min:1', 'max:500'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'is_active' => ['boolean'],
        ]);

        $payload = [
            'kode' => trim($this->kode) !== '' ? strtoupper(trim($this->kode)) : null,
            'jenis' => $this->jenis,
            'kategori' => trim($this->kategori),
            'nama' => trim($this->nama),
            'poin' => $this->poin,
            'keterangan' => trim($this->keterangan) !== '' ? trim($this->keterangan) : null,
            'is_active' => $this->is_active,
        ];

        if ($this->editingId) {
            $item = MasterPoinSiswa::findOrFail($this->editingId);
            $item->update($payload);
            $msg = 'Item master poin berhasil diperbarui.';
        } else {
            $item = MasterPoinSiswa::create($payload);
            $msg = 'Item master poin baru berhasil ditambahkan.';
        }

        AuditLog::record(
            'poin.master_saved',
            ($this->editingId ? 'Memperbarui' : 'Menambahkan').' master '.$item->jenis." \"{$item->nama}\" ({$item->poin} poin)",
            'master_poin_siswa',
            $item->id
        );

        $this->isModalOpen = false;
        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Tersimpan',
            'message' => $msg,
        ]);
    }

    public function toggleActive(int $id): void
    {
        $item = MasterPoinSiswa::findOrFail($id);
        $item->update(['is_active' => ! $item->is_active]);

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Status Diperbarui',
            'message' => "Item \"{$item->nama}\" sekarang ".($item->is_active ? 'Aktif' : 'Nonaktif').'.',
        ]);
    }

    public function delete(int $id): void
    {
        $item = MasterPoinSiswa::findOrFail($id);
        $name = $item->nama;
        $item->delete();

        AuditLog::record(
            'poin.master_deleted',
            "Menghapus master {$item->jenis} \"{$name}\"",
            'master_poin_siswa',
            $id
        );

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Terhapus',
            'message' => "Item \"{$name}\" berhasil dihapus dari master.",
        ]);
    }

    public function render(): View
    {
        $items = MasterPoinSiswa::query()
            ->when($this->filterJenis !== '', fn ($q) => $q->where('jenis', $this->filterJenis))
            ->when(trim($this->search) !== '', function ($q) {
                $s = '%'.trim($this->search).'%';
                $q->where(fn ($sub) => $sub->where('nama', 'like', $s)
                    ->orWhere('kode', 'like', $s)
                    ->orWhere('kategori', 'like', $s));
            })
            ->orderBy('jenis')
            ->orderBy('kategori')
            ->orderBy('poin')
            ->paginate($this->perPage);

        return view('livewire.admin.master-poin.index', [
            'items' => $items,
            'jenisOptions' => MasterPoinSiswa::JENIS_OPTIONS,
            'kategoriOptions' => MasterPoinSiswa::KATEGORI_OPTIONS,
            'totalPelanggaran' => MasterPoinSiswa::where('jenis', 'pelanggaran')->count(),
            'totalReward' => MasterPoinSiswa::where('jenis', 'reward')->count(),
        ]);
    }
}
