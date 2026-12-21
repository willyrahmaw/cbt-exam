<?php

namespace App\Livewire\Guru\BukuPoin;

use App\Models\AuditLog;
use App\Models\CatatanPoinSiswa;
use App\Models\Kelas;
use App\Models\MasterPoinSiswa;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.guru')]
class Index extends Component
{
    use WithPagination;

    // Filters
    public string $search = '';

    public string $filterJenis = '';

    public string $filterKelasId = '';

    public string $filterDari = '';

    public string $filterSampai = '';

    // Form Modal
    public bool $isModalOpen = false;

    public ?int $editingId = null;

    public string $formKelasId = '';

    public string $formSiswaSearch = '';

    public string $formSiswaId = '';

    public string $jenis = 'pelanggaran';

    public string $masterPoinId = '';

    public bool $isManual = false;

    public string $judul = '';

    public int $poin = 5;

    public string $tanggal = '';

    public string $keterangan = '';

    public function mount(): void
    {
        $this->tanggal = now()->toDateString();
        $this->filterDari = now()->startOfMonth()->toDateString();
        $this->filterSampai = now()->toDateString();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterJenis(): void
    {
        $this->resetPage();
    }

    public function updatingFilterKelasId(): void
    {
        $this->resetPage();
    }

    public function updatedFormKelasId(): void
    {
        $this->formSiswaId = '';
        $this->formSiswaSearch = '';
    }

    public function updatedJenis(): void
    {
        $this->masterPoinId = '';
        if (! $this->isManual) {
            $this->judul = '';
            $this->poin = 5;
        }
    }

    public function updatedMasterPoinId(string $value): void
    {
        if ($value === '') {
            return;
        }
        $item = MasterPoinSiswa::find((int) $value);
        if ($item) {
            $this->jenis = $item->jenis;
            $this->judul = $item->nama;
            $this->poin = $item->poin;
            $this->isManual = false;
        }
    }

    public function selectSiswa(int $id, string $label): void
    {
        $this->formSiswaId = (string) $id;
        $this->formSiswaSearch = $label;
    }

    public function openCreate(string $defaultJenis = 'pelanggaran'): void
    {
        $this->reset(['editingId', 'formKelasId', 'formSiswaSearch', 'formSiswaId', 'masterPoinId', 'judul', 'keterangan']);
        $this->jenis = in_array($defaultJenis, ['pelanggaran', 'reward'], true) ? $defaultJenis : 'pelanggaran';
        $this->isManual = false;
        $this->poin = 5;
        $this->tanggal = now()->toDateString();
        $this->resetErrorBag();
        $this->isModalOpen = true;
    }

    public function openEdit(int $id): void
    {
        $user = Auth::user();
        $record = CatatanPoinSiswa::with('siswa')->findOrFail($id);

        abort_unless(
            $user && ($user->isAdmin() || ($record->pencatat_id === $user->id && $record->status === 'aktif')),
            403,
            'Anda hanya dapat mengedit catatan yang Anda buat sendiri dan belum diproses BK.'
        );

        $this->editingId = $record->id;
        $this->formKelasId = $record->kelas_id ? (string) $record->kelas_id : '';
        $this->formSiswaId = (string) $record->siswa_id;
        $this->formSiswaSearch = $record->siswa?->name ?? '';
        $this->jenis = $record->jenis;
        $this->masterPoinId = $record->master_poin_id ? (string) $record->master_poin_id : '';
        $this->isManual = $record->master_poin_id === null;
        $this->judul = $record->judul;
        $this->poin = $record->poin;
        $this->tanggal = $record->tanggal?->toDateString() ?? now()->toDateString();
        $this->keterangan = (string) ($record->keterangan ?? '');
        $this->resetErrorBag();
        $this->isModalOpen = true;
    }

    public function save(): void
    {
        $user = Auth::user();
        abort_unless($user && ($user->role === 'guru' || $user->isAdmin()), 403);

        $this->validate([
            'formSiswaId' => ['required', 'integer', 'exists:users,id'],
            'jenis' => ['required', 'in:pelanggaran,reward'],
            'masterPoinId' => [$this->isManual ? 'nullable' : 'required', 'nullable', 'integer', 'exists:master_poin_siswa,id'],
            'judul' => ['required', 'string', 'max:180'],
            'poin' => ['required', 'integer', 'min:1', 'max:500'],
            'tanggal' => ['required', 'date'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ], [
            'formSiswaId.required' => 'Pilih siswa terlebih dahulu.',
            'masterPoinId.required' => 'Pilih item dari katalog atau centang input manual.',
        ]);

        $siswa = User::where('role', 'siswa')->findOrFail((int) $this->formSiswaId);

        $payload = [
            'siswa_id' => $siswa->id,
            'kelas_id' => $siswa->kelas_id,
            'master_poin_id' => (! $this->isManual && $this->masterPoinId !== '') ? (int) $this->masterPoinId : null,
            'jenis' => $this->jenis,
            'judul' => trim($this->judul),
            'poin' => $this->poin,
            'tanggal' => $this->tanggal,
            'keterangan' => trim($this->keterangan) !== '' ? trim($this->keterangan) : null,
            'tampil_di_ortu' => true,
        ];

        if ($this->editingId) {
            $record = CatatanPoinSiswa::findOrFail($this->editingId);
            abort_unless(
                $user->isAdmin() || ($record->pencatat_id === $user->id && $record->status === 'aktif'),
                403
            );
            $record->update($payload);
            $msg = "Catatan poin untuk {$siswa->name} berhasil diperbarui.";
        } else {
            $payload['pencatat_id'] = $user->id;
            $payload['status'] = 'aktif';
            $record = CatatanPoinSiswa::create($payload);
            $msg = ($this->jenis === 'reward' ? 'Reward' : 'Pelanggaran')." ({$this->poin} poin) untuk {$siswa->name} berhasil dicatat.";
        }

        AuditLog::record(
            'poin.recorded',
            ($this->editingId ? 'Memperbarui' : 'Mencatat')." {$record->jenis} \"{$record->judul}\" ({$record->poin} poin) untuk siswa {$siswa->name}",
            'catatan_poin_siswa',
            $record->id
        );

        $this->isModalOpen = false;
        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Tersimpan',
            'message' => $msg,
        ]);
    }

    public function delete(int $id): void
    {
        $user = Auth::user();
        $record = CatatanPoinSiswa::with('siswa')->findOrFail($id);

        abort_unless(
            $user && ($user->isAdmin() || ($record->pencatat_id === $user->id && $record->status === 'aktif')),
            403,
            'Anda hanya dapat menghapus catatan yang Anda buat sendiri dan belum diproses BK.'
        );

        $siswaNama = $record->siswa?->name ?? 'Siswa';
        $judul = $record->judul;
        $jenis = $record->jenis;
        $record->delete();

        AuditLog::record(
            'poin.deleted',
            "Menghapus catatan {$jenis} \"{$judul}\" milik siswa {$siswaNama}",
            'catatan_poin_siswa',
            $id
        );

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Terhapus',
            'message' => "Catatan poin {$siswaNama} berhasil dihapus.",
        ]);
    }

    public function render(): View
    {
        $user = Auth::user();
        $canViewAll = $user && ($user->isAdmin() || $user->isBk() || $user->isKesiswaan());

        $baseQuery = CatatanPoinSiswa::query()
            ->with(['siswa:id,name,nomor_induk,kelas_id', 'kelas:id,nama', 'pencatat:id,name'])
            ->when(! $canViewAll && $user, fn ($q) => $q->where('pencatat_id', $user->id))
            ->when($this->filterJenis !== '', fn ($q) => $q->where('jenis', $this->filterJenis))
            ->when($this->filterKelasId !== '', fn ($q) => $q->where('kelas_id', (int) $this->filterKelasId))
            ->when($this->filterDari !== '', fn ($q) => $q->whereDate('tanggal', '>=', $this->filterDari))
            ->when($this->filterSampai !== '', fn ($q) => $q->whereDate('tanggal', '<=', $this->filterSampai))
            ->when(trim($this->search) !== '', function ($q) {
                $s = '%'.trim($this->search).'%';
                $q->where(function ($sub) use ($s) {
                    $sub->where('judul', 'like', $s)
                        ->orWhere('keterangan', 'like', $s)
                        ->orWhereHas('siswa', fn ($sq) => $sq->where('name', 'like', $s)->orWhere('nomor_induk', 'like', $s));
                });
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('id');

        $allStats = (clone $baseQuery)->get(['jenis', 'poin']);

        $records = $baseQuery->paginate(15);

        $siswaSuggestions = User::query()
            ->where('role', 'siswa')
            ->where('is_active', true)
            ->when($this->formKelasId !== '', fn ($q) => $q->where('kelas_id', (int) $this->formKelasId))
            ->when(trim($this->formSiswaSearch) !== '', function ($q) {
                $s = '%'.trim($this->formSiswaSearch).'%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $s)->orWhere('nomor_induk', 'like', $s));
            })
            ->with('kelas:id,nama')
            ->orderBy('name')
            ->take(20)
            ->get(['id', 'name', 'nomor_induk', 'kelas_id']);

        $masterOptions = MasterPoinSiswa::query()
            ->where('is_active', true)
            ->where('jenis', $this->jenis)
            ->orderBy('kategori')
            ->orderBy('poin')
            ->get();

        return view('livewire.guru.buku-poin.index', [
            'records' => $records,
            'kelasList' => Kelas::orderBy('tingkat')->orderBy('nama')->get(['id', 'nama']),
            'siswaSuggestions' => $siswaSuggestions,
            'masterOptions' => $masterOptions,
            'canViewAll' => $canViewAll,
            'stats' => [
                'total' => $allStats->count(),
                'pelanggaran' => $allStats->where('jenis', 'pelanggaran')->count(),
                'reward' => $allStats->where('jenis', 'reward')->count(),
                'total_poin_pelanggaran' => $allStats->where('jenis', 'pelanggaran')->sum('poin'),
                'total_poin_reward' => $allStats->where('jenis', 'reward')->sum('poin'),
            ],
        ]);
    }
}
