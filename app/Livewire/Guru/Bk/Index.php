<?php

namespace App\Livewire\Guru\Bk;

use App\Models\AbsensiPiketDetail;
use App\Models\CatatanBk;
use App\Models\CatatanPoinSiswa;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.guru')]
class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public string $filterKelasId = '';

    public string $filterKategori = '';

    public string $filterStatus = '';

    public string $filterDari = '';

    public string $filterSampai = '';

    public int $perPage = 15;

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, [10, 15, 25, 50, 100], true)) {
            $this->perPage = 15;
        }
        $this->resetPage();
    }

    public bool $isModalOpen = false;

    public ?int $editingId = null;

    public string $formKelasId = '';

    public string $formSiswaId = '';

    public string $tanggal = '';

    public string $jenis_layanan = 'individu';

    public string $kategori = 'pribadi';

    public string $permasalahan = '';

    public string $tindak_lanjut = '';

    public string $status = 'proses';

    public bool $tampil_di_kesiswaan = true;

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless(
            $user && ($user->isAdmin() || $user->isBk()) && $user->canModule('bk_konseling', 'read'),
            403,
            'Halaman ini khusus Guru BK (Bimbingan Konseling) dengan izin akses BK.'
        );
        $this->tanggal = now()->toDateString();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterKelasId(): void
    {
        $this->resetPage();
    }

    public function updatingFilterKategori(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    public function updatingFilterDari(): void
    {
        $this->resetPage();
    }

    public function updatingFilterSampai(): void
    {
        $this->resetPage();
    }

    public function updatedFormKelasId(): void
    {
        $this->formSiswaId = '';
    }

    public function openCreate(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('bk_konseling', 'create'), 403, 'Peran Anda tidak memiliki izin membuat catatan konseling BK.');

        $this->reset(['editingId', 'formKelasId', 'formSiswaId', 'permasalahan', 'tindak_lanjut']);
        $this->tanggal = now()->toDateString();
        $this->jenis_layanan = 'individu';
        $this->kategori = 'pribadi';
        $this->status = 'proses';
        $this->tampil_di_kesiswaan = true;
        $this->resetErrorBag();
        $this->isModalOpen = true;
    }

    public function openCreateForStudent(int $siswaId, ?int $kelasId, int $alpaCount): void
    {
        $this->reset(['editingId', 'tindak_lanjut']);
        $this->formKelasId = $kelasId ? (string) $kelasId : '';
        $this->formSiswaId = (string) $siswaId;
        $this->tanggal = now()->toDateString();
        $this->jenis_layanan = 'individu';
        $this->kategori = 'kedisiplinan';
        $this->status = 'pantau';
        $this->permasalahan = "Tindak lanjut ketidakhadiran: tercatat {$alpaCount} kali Alpa (A) pada rekap absensi piket.";
        $this->tampil_di_kesiswaan = true;
        $this->resetErrorBag();
        $this->isModalOpen = true;
    }

    public function openCreateForRestitusiAlert(int $siswaId, ?int $kelasId, string $judul): void
    {
        $this->reset(['editingId', 'tindak_lanjut']);
        $this->formKelasId = $kelasId ? (string) $kelasId : '';
        $this->formSiswaId = (string) $siswaId;
        $this->tanggal = now()->toDateString();
        $this->jenis_layanan = 'individu';
        $this->kategori = 'kedisiplinan';
        $this->status = 'pantau';
        $this->permasalahan = "Tindak lanjut Catatan Restitusi: {$judul}";
        $this->tampil_di_kesiswaan = true;
        $this->resetErrorBag();
        $this->isModalOpen = true;
    }

    public function openEdit(int $id): void
    {
        $record = CatatanBk::findOrFail($id);
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('bk_konseling', 'update') && ($user->isAdmin() || $record->guru_bk_id === $user->id), 403);

        $this->editingId = $record->id;
        $this->formKelasId = (string) ($record->kelas_id ?? '');
        $this->formSiswaId = (string) $record->siswa_id;
        $this->tanggal = $record->tanggal?->toDateString() ?? now()->toDateString();
        $this->jenis_layanan = $record->jenis_layanan;
        $this->kategori = $record->kategori;
        $this->permasalahan = $record->permasalahan;
        $this->tindak_lanjut = (string) ($record->tindak_lanjut ?? '');
        $this->status = $record->status;
        $this->tampil_di_kesiswaan = (bool) $record->tampil_di_kesiswaan;
        $this->resetErrorBag();
        $this->isModalOpen = true;
    }

    public function closeModal(): void
    {
        $this->isModalOpen = false;
        $this->resetErrorBag();
    }

    public function save(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        $requiredAction = $this->editingId ? 'update' : 'create';
        abort_unless($user && $user->canModule('bk_konseling', $requiredAction), 403, 'Peran Anda tidak memiliki izin menyimpan catatan konseling BK.');

        $this->validate([
            'formSiswaId' => ['required', 'exists:users,id'],
            'tanggal' => ['required', 'date'],
            'jenis_layanan' => ['required', 'in:'.implode(',', array_keys(CatatanBk::JENIS_LAYANAN_OPTIONS))],
            'kategori' => ['required', 'in:'.implode(',', array_keys(CatatanBk::KATEGORI_OPTIONS))],
            'permasalahan' => ['required', 'string', 'min:3'],
            'tindak_lanjut' => ['nullable', 'string'],
            'status' => ['required', 'in:'.implode(',', array_keys(CatatanBk::STATUS_OPTIONS))],
            'tampil_di_kesiswaan' => ['boolean'],
        ], [
            'formSiswaId.required' => 'Pilih siswa terlebih dahulu.',
            'permasalahan.required' => 'Uraian permasalahan / catatan konseling wajib diisi.',
        ]);

        $siswa = User::where('role', 'siswa')->findOrFail((int) $this->formSiswaId);

        $payload = [
            'siswa_id' => $siswa->id,
            'kelas_id' => $this->formKelasId !== '' ? (int) $this->formKelasId : $siswa->kelas_id,
            'tanggal' => $this->tanggal,
            'jenis_layanan' => $this->jenis_layanan,
            'kategori' => $this->kategori,
            'permasalahan' => trim($this->permasalahan),
            'tindak_lanjut' => trim($this->tindak_lanjut) !== '' ? trim($this->tindak_lanjut) : null,
            'status' => $this->status,
            'tampil_di_kesiswaan' => $this->tampil_di_kesiswaan,
        ];

        if ($this->editingId) {
            $record = CatatanBk::findOrFail($this->editingId);
            /** @var User|null $user */
            $user = Auth::user();
            abort_unless($user && ($user->isAdmin() || $record->guru_bk_id === $user->id), 403);
            $record->update($payload);
            $this->dispatch('swal:alert', [
                'type' => 'success',
                'title' => 'Berhasil',
                'message' => 'Catatan konseling berhasil diperbarui.',
            ]);
        } else {
            $payload['guru_bk_id'] = (int) Auth::id();
            CatatanBk::create($payload);
            $this->dispatch('swal:alert', [
                'type' => 'success',
                'title' => 'Berhasil',
                'message' => 'Catatan konseling baru berhasil disimpan.',
            ]);
        }

        $this->closeModal();
    }

    public function delete(int $id): void
    {
        $record = CatatanBk::findOrFail($id);
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('bk_konseling', 'delete') && ($user->isAdmin() || $record->guru_bk_id === $user->id), 403);

        $record->delete();
        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Terhapus',
            'message' => 'Catatan konseling berhasil dihapus.',
        ]);
    }

    public function render(): View
    {
        $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get(['id', 'nama', 'tingkat']);

        $siswaOptions = User::where('role', 'siswa')
            ->where('is_active', true)
            ->when($this->formKelasId !== '', fn ($q) => $q->where('kelas_id', (int) $this->formKelasId))
            ->orderBy('name')
            ->get(['id', 'name', 'nomor_induk', 'kelas_id']);

        $baseQuery = CatatanBk::with(['siswa:id,name,nomor_induk', 'kelas:id,nama', 'guruBk:id,name'])
            ->withCount('surats')
            ->when($this->filterKelasId !== '', fn ($q) => $q->where('kelas_id', (int) $this->filterKelasId))
            ->when($this->filterKategori !== '', fn ($q) => $q->where('kategori', $this->filterKategori))
            ->when($this->filterStatus !== '', fn ($q) => $q->where('status', $this->filterStatus))
            ->when($this->filterDari !== '', fn ($q) => $q->whereDate('tanggal', '>=', $this->filterDari))
            ->when($this->filterSampai !== '', fn ($q) => $q->whereDate('tanggal', '<=', $this->filterSampai))
            ->when(trim($this->search) !== '', function ($q): void {
                $term = '%'.trim($this->search).'%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('permasalahan', 'like', $term)
                        ->orWhere('tindak_lanjut', 'like', $term)
                        ->orWhereHas('siswa', fn ($s) => $s->where('name', 'like', $term)->orWhere('nomor_induk', 'like', $term));
                });
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('id');

        $allFiltered = (clone $baseQuery)->get();
        $records = $baseQuery->paginate($this->perPage);

        $highAlpaAlerts = AbsensiPiketDetail::query()
            ->select('siswa_id', DB::raw('COUNT(*) as alpa_count'))
            ->where('status', 'A')
            ->when($this->filterDari !== '', fn ($q) => $q->whereHas('header', fn ($h) => $h->whereDate('tanggal', '>=', $this->filterDari)))
            ->when($this->filterSampai !== '', fn ($q) => $q->whereHas('header', fn ($h) => $h->whereDate('tanggal', '<=', $this->filterSampai)))
            ->groupBy('siswa_id')
            ->havingRaw('COUNT(*) >= 3')
            ->orderByDesc('alpa_count')
            ->with('siswa:id,name,nomor_induk,kelas_id', 'siswa.kelas:id,nama')
            ->take(12)
            ->get();

        $highPointAlerts = CatatanPoinSiswa::query()
            ->where('jenis', 'pelanggaran')
            ->where(function ($q) {
                $q->where('status_restitusi', 'perlu_tindak_lanjut')
                    ->orWhere('tingkat_kasus', 'berat');
            })
            ->when($this->filterDari !== '', fn ($q) => $q->whereDate('tanggal', '>=', $this->filterDari))
            ->when($this->filterSampai !== '', fn ($q) => $q->whereDate('tanggal', '<=', $this->filterSampai))
            ->with('siswa:id,name,nomor_induk,kelas_id', 'siswa.kelas:id,nama')
            ->orderByDesc('tanggal')
            ->take(12)
            ->get();

        $summaryStats = [
            'total' => $allFiltered->count(),
            'proses' => $allFiltered->where('status', 'proses')->count(),
            'pantau' => $allFiltered->where('status', 'pantau')->count(),
            'selesai' => $allFiltered->where('status', 'selesai')->count(),
        ];

        $selectedKelasName = $this->filterKelasId !== ''
            ? ($kelasList->firstWhere('id', (int) $this->filterKelasId)?->nama ?? 'Semua Kelas')
            : 'Semua Kelas';

        $selectedKategoriLabel = $this->filterKategori !== ''
            ? (CatatanBk::KATEGORI_OPTIONS[$this->filterKategori] ?? $this->filterKategori)
            : 'Semua Kategori';

        $selectedStatusLabel = $this->filterStatus !== ''
            ? (CatatanBk::STATUS_OPTIONS[$this->filterStatus] ?? $this->filterStatus)
            : 'Semua Status';

        return view('livewire.guru.bk.index', [
            'records' => $records,
            'printRecords' => $allFiltered,
            'highAlpaAlerts' => $highAlpaAlerts,
            'highPointAlerts' => $highPointAlerts,
            'summaryStats' => $summaryStats,
            'selectedKelasName' => $selectedKelasName,
            'selectedKategoriLabel' => $selectedKategoriLabel,
            'selectedStatusLabel' => $selectedStatusLabel,
            'kelasList' => $kelasList,
            'siswaOptions' => $siswaOptions,
            'jenisOptions' => CatatanBk::JENIS_LAYANAN_OPTIONS,
            'kategoriOptions' => CatatanBk::KATEGORI_OPTIONS,
            'statusOptions' => CatatanBk::STATUS_OPTIONS,
        ])->with('title', 'Bimbingan Konseling (BK) - CBT Guru');
    }
}
