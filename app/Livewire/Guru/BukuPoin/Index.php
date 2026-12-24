<?php

namespace App\Livewire\Guru\BukuPoin;

use App\Models\AuditLog;
use App\Models\CatatanPoinSiswa;
use App\Models\Kelas;
use App\Models\KolaborasiOrtu;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    // Filters
    public string $search = '';

    public string $filterStatusRestitusi = '';

    public string $filterJenis = '';

    public string $filterKategori = '';

    public string $filterTingkat = '';

    public string $filterKelasId = '';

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

    // Form Modal Catatan Perilaku & Restitusi
    public bool $isModalOpen = false;

    public ?int $editingId = null;

    public string $formKelasId = '';

    public string $formSiswaSearch = '';

    public string $formSiswaId = '';

    public string $tanggal = '';

    public string $jenis = 'pelanggaran';

    public string $kategori_masalah = 'Kedisiplinan';

    public string $bentuk_apresiasi = 'Pujian / Apresiasi langsung';

    public string $masalahPreset = '';

    public string $tingkat_kasus = 'ringan';

    public string $deskripsi_kejadian = '';

    public string $keyakinan_kelas = '';

    public string $alasan_validasi = '';

    public string $solusi_komitmen = '';

    public string $langkah_pencegahan = '';

    public string $status_restitusi = 'dalam_pemantauan';

    // Modal Panduan Guru
    public bool $isPanduanOpen = false;

    // Modal Kolaborasi Orang Tua
    public bool $isKolaborasiOpen = false;

    public string $kolabSiswaId = '';

    public string $kolabSiswaSearch = '';

    public string $kolabTanggal = '';

    public string $kolabBentuk = 'wa';

    public string $kolabDiskusi = '';

    public string $kolabKesepakatan = '';

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('restitusi', 'read'), 403, 'Peran Anda tidak memiliki izin melihat Catatan Restitusi.');

        $this->tanggal = now()->toDateString();
        $this->kolabTanggal = now()->toDateString();
        $this->filterDari = now()->startOfMonth()->toDateString();
        $this->filterSampai = now()->toDateString();
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStatusRestitusi(): void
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

    public function updatingFilterTingkat(): void
    {
        $this->resetPage();
    }

    public function updatingFilterJenis(): void
    {
        $this->resetPage();
    }

    public function updatedJenis(string $value): void
    {
        $this->masalahPreset = '';
        if ($value === 'reward') {
            $this->kategori_masalah = 'Sikap & Karakter';
            $this->tingkat_kasus = 'ringan';
            $this->status_restitusi = 'selesai';
            $this->bentuk_apresiasi = 'Pujian / Apresiasi langsung';
        } else {
            $this->kategori_masalah = 'Kedisiplinan';
            $this->status_restitusi = 'dalam_pemantauan';
        }
    }

    public function updatedKategoriMasalah(): void
    {
        $this->masalahPreset = '';
    }

    public function updatedMasalahPreset(string $value): void
    {
        if ($value === '') {
            return;
        }
        if ($this->jenis === 'reward') {
            $this->deskripsi_kejadian = $value;

            return;
        }
        $presets = CatatanPoinSiswa::MASALAH_PRESETS[$this->kategori_masalah] ?? [];
        foreach ($presets as $p) {
            if ($p['label'] === $value) {
                $this->deskripsi_kejadian = $p['label'];
                $allowed = CatatanPoinSiswa::allowedTingkatKasus(Auth::user(), $this->resolveSelectedKelasId());
                if (in_array($p['tingkat'], $allowed, true)) {
                    $this->tingkat_kasus = $p['tingkat'];
                }
                break;
            }
        }
    }

    private function resolveSelectedKelasId(): ?int
    {
        if ($this->formSiswaId !== '') {
            return User::whereKey((int) $this->formSiswaId)->value('kelas_id');
        }

        return $this->formKelasId !== '' ? (int) $this->formKelasId : null;
    }

    public function updatedFormKelasId(): void
    {
        $this->formSiswaId = '';
        $this->formSiswaSearch = '';
    }

    public function selectSiswa(int $id, string $label): void
    {
        $this->formSiswaId = (string) $id;
        $this->formSiswaSearch = $label;
    }

    public function openCreate(string $defaultJenis = 'pelanggaran'): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('restitusi', 'create'), 403, 'Peran Anda tidak memiliki izin menambah Catatan Restitusi.');

        $this->reset([
            'editingId',
            'formKelasId',
            'formSiswaSearch',
            'formSiswaId',
            'masalahPreset',
            'deskripsi_kejadian',
            'keyakinan_kelas',
            'alasan_validasi',
            'solusi_komitmen',
            'langkah_pencegahan',
        ]);
        $this->jenis = in_array($defaultJenis, ['pelanggaran', 'reward'], true) ? $defaultJenis : 'pelanggaran';
        $this->kategori_masalah = $this->jenis === 'reward' ? 'Sikap & Karakter' : 'Kedisiplinan';
        $this->bentuk_apresiasi = 'Pujian / Apresiasi langsung';
        $this->tingkat_kasus = 'ringan';
        $this->status_restitusi = $this->jenis === 'reward' ? 'selesai' : 'dalam_pemantauan';
        $this->tanggal = now()->toDateString();
        $this->resetErrorBag();
        $this->isModalOpen = true;
    }

    public function openEdit(int $id): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        $record = CatatanPoinSiswa::with('siswa')->findOrFail($id);

        abort_unless(
            $user && $user->canModule('restitusi', 'update') && ($user->isAdmin() || ($record->pencatat_id === $user->id && $record->status === 'aktif')),
            403,
            'Anda hanya dapat mengedit catatan yang Anda buat sendiri dan belum diproses BK.'
        );

        $this->editingId = $record->id;
        $this->formKelasId = $record->kelas_id ? (string) $record->kelas_id : '';
        $this->formSiswaId = (string) $record->siswa_id;
        $this->formSiswaSearch = $record->siswa?->name ?? '';
        $this->tanggal = $record->tanggal ? Carbon::parse($record->tanggal)->toDateString() : now()->toDateString();
        $this->jenis = in_array($record->jenis, ['pelanggaran', 'reward'], true) ? $record->jenis : 'pelanggaran';
        $this->kategori_masalah = (string) ($record->kategori_masalah ?: ($this->jenis === 'reward' ? 'Sikap & Karakter' : 'Kedisiplinan'));
        $this->bentuk_apresiasi = $this->jenis === 'reward' ? (string) ($record->solusi_komitmen ?: 'Pujian / Apresiasi langsung') : 'Pujian / Apresiasi langsung';
        $this->tingkat_kasus = (string) ($record->tingkat_kasus ?: 'ringan');
        $this->masalahPreset = '';
        $this->deskripsi_kejadian = trim($record->judul.($record->keterangan ? "\n".$record->keterangan : ''));
        $this->keyakinan_kelas = (string) ($record->keyakinan_kelas ?? '');
        $this->alasan_validasi = (string) ($record->alasan_validasi ?? '');
        $this->solusi_komitmen = (string) ($record->solusi_komitmen ?? '');
        $this->langkah_pencegahan = (string) ($record->langkah_pencegahan ?? '');
        $this->status_restitusi = (string) ($record->status_restitusi ?? 'dalam_pemantauan');
        $this->resetErrorBag();
        $this->isModalOpen = true;
    }

    public function save(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        $requiredAction = $this->editingId ? 'update' : 'create';
        abort_unless(
            $user && $user->canModule('restitusi', $requiredAction) && ($user->role === 'guru' || $user->role === 'wali_kelas' || $user->isKesiswaan() || $user->isAdmin()),
            403,
            'Peran Anda tidak memiliki izin menyimpan Catatan Restitusi.'
        );

        $isReward = $this->jenis === 'reward';

        $this->validate([
            'formSiswaId' => ['required', 'integer', 'exists:users,id'],
            'jenis' => ['required', 'in:pelanggaran,reward'],
            'tanggal' => ['required', 'date'],
            'kategori_masalah' => ['required', 'string', 'max:60'],
            'tingkat_kasus' => ['required', 'in:ringan,sedang,berat'],
            'deskripsi_kejadian' => ['required', 'string', 'max:1500'],
            'keyakinan_kelas' => ['nullable', 'string', 'max:255'],
            'alasan_validasi' => ['nullable', 'string', 'max:1000'],
            'solusi_komitmen' => ['nullable', 'string', 'max:1000'],
            'langkah_pencegahan' => ['nullable', 'string', 'max:1000'],
            'status_restitusi' => ['required', 'in:selesai,dalam_pemantauan,perlu_tindak_lanjut'],
        ], [
            'formSiswaId.required' => 'Pilih siswa terlebih dahulu.',
            'deskripsi_kejadian.required' => $isReward ? 'Tuliskan perilaku positif atau prestasi siswa.' : 'Tuliskan deskripsi kejadian secara objektif.',
        ]);

        $siswa = User::where('role', 'siswa')->findOrFail((int) $this->formSiswaId);
        if (! $isReward) {
            $allowedLevels = CatatanPoinSiswa::allowedTingkatKasus($user, $siswa->kelas_id);
            abort_unless(
                in_array($this->tingkat_kasus, $allowedLevels, true),
                403,
                'Peran Anda tidak berwenang mencatat kasus dengan tingkat tersebut.'
            );
        }

        $rawDeskripsi = trim($this->deskripsi_kejadian);
        $lines = preg_split("/\r\n|\r|\n/", $rawDeskripsi, 2);
        $judul = mb_substr(trim($lines[0] ?? $rawDeskripsi), 0, 180);
        $keterangan = isset($lines[1]) && trim($lines[1]) !== '' ? trim($lines[1]) : null;

        $payload = [
            'siswa_id' => $siswa->id,
            'kelas_id' => $siswa->kelas_id,
            'master_poin_id' => null,
            'jenis' => $isReward ? 'reward' : 'pelanggaran',
            'kategori_masalah' => $this->kategori_masalah,
            'tingkat_kasus' => $isReward ? 'ringan' : $this->tingkat_kasus,
            'judul' => $judul,
            'poin' => 0,
            'tanggal' => $this->tanggal,
            'keterangan' => $keterangan,
            'keyakinan_kelas' => $isReward ? null : (trim($this->keyakinan_kelas) !== '' ? trim($this->keyakinan_kelas) : null),
            'alasan_validasi' => $isReward ? null : (trim($this->alasan_validasi) !== '' ? trim($this->alasan_validasi) : null),
            'solusi_komitmen' => $isReward
                ? (trim($this->bentuk_apresiasi) !== '' ? trim($this->bentuk_apresiasi) : 'Pujian / Apresiasi langsung')
                : (trim($this->solusi_komitmen) !== '' ? trim($this->solusi_komitmen) : null),
            'langkah_pencegahan' => $isReward ? null : (trim($this->langkah_pencegahan) !== '' ? trim($this->langkah_pencegahan) : null),
            'status_restitusi' => $isReward ? 'selesai' : $this->status_restitusi,
            'tampil_di_ortu' => true,
        ];

        if ($this->editingId) {
            $record = CatatanPoinSiswa::findOrFail($this->editingId);
            abort_unless(
                $user->isAdmin() || ($record->pencatat_id === $user->id && $record->status === 'aktif'),
                403
            );
            $record->update($payload);
            $msg = ($isReward ? 'Catatan apresiasi' : 'Catatan restitusi')." untuk {$siswa->name} berhasil diperbarui.";
        } else {
            $payload['pencatat_id'] = $user->id;
            $payload['status'] = 'aktif';
            $record = CatatanPoinSiswa::create($payload);
            $msg = ($isReward ? 'Apresiasi / Reward' : 'Catatan perilaku & restitusi')." untuk {$siswa->name} berhasil disimpan.";
        }

        AuditLog::record(
            $isReward ? 'apresiasi.saved' : 'restitusi.saved',
            ($this->editingId ? 'Memperbarui' : 'Mencatat').' '.($isReward ? 'apresiasi' : 'restitusi')." siswa {$siswa->name}: \"{$record->judul}\"",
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
        /** @var User|null $user */
        $user = Auth::user();
        $record = CatatanPoinSiswa::with('siswa')->findOrFail($id);

        abort_unless(
            $user && $user->canModule('restitusi', 'delete') && ($user->isAdmin() || ($record->pencatat_id === $user->id && $record->status === 'aktif')),
            403,
            'Anda hanya dapat menghapus catatan yang Anda buat sendiri dan belum diproses BK.'
        );

        $siswaNama = $record->siswa?->name ?? 'Siswa';
        $judul = $record->judul;
        $record->delete();

        AuditLog::record(
            'restitusi.deleted',
            "Menghapus catatan restitusi \"{$judul}\" milik siswa {$siswaNama}",
            'catatan_poin_siswa',
            $id
        );

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Terhapus',
            'message' => "Catatan restitusi {$siswaNama} berhasil dihapus.",
        ]);
    }

    public function eskalasiKeBk(int $id): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        $record = CatatanPoinSiswa::with('siswa')->findOrFail($id);
        abort_unless(
            $user && $user->canModule('restitusi', 'update') && ($user->isAdmin() || $user->isBk() || $user->isKesiswaan() || $user->isWaliKelas() || $record->pencatat_id === $user->id),
            403
        );

        $record->update(['status_restitusi' => 'perlu_tindak_lanjut']);

        AuditLog::record(
            'restitusi.escalated',
            'Mengeskalasi catatan restitusi siswa '.($record->siswa?->name ?? 'Siswa')." ke BK (\"{$record->judul}\")",
            'catatan_poin_siswa',
            $record->id
        );

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Dieskalasi ke BK',
            'message' => 'Catatan ditandai Perlu Tindak Lanjut dan otomatis muncul di halaman Guru BK.',
        ]);
    }

    public function openKolaborasi(?int $siswaId = null, ?string $siswaName = null): void
    {
        $this->reset(['kolabDiskusi', 'kolabKesepakatan']);
        $this->kolabSiswaId = $siswaId ? (string) $siswaId : '';
        $this->kolabSiswaSearch = $siswaName ?? '';
        $this->kolabTanggal = now()->toDateString();
        $this->kolabBentuk = 'wa';
        $this->resetErrorBag();
        $this->isKolaborasiOpen = true;
    }

    public function selectKolabSiswa(int $id, string $name): void
    {
        $this->kolabSiswaId = (string) $id;
        $this->kolabSiswaSearch = $name;
    }

    public function saveKolaborasi(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('restitusi', 'create') && ($user->role === 'guru' || $user->isAdmin()), 403, 'Peran Anda tidak memiliki izin menambah Kolaborasi Orang Tua.');

        $this->validate([
            'kolabSiswaId' => ['required', 'integer', 'exists:users,id'],
            'kolabTanggal' => ['required', 'date'],
            'kolabBentuk' => ['required', 'in:wa,telepon,tatap_muka'],
            'kolabDiskusi' => ['required', 'string', 'max:1500'],
            'kolabKesepakatan' => ['nullable', 'string', 'max:1500'],
        ], [
            'kolabSiswaId.required' => 'Pilih siswa terlebih dahulu.',
            'kolabDiskusi.required' => 'Tuliskan poin diskusi bersama orang tua.',
        ]);

        $siswa = User::where('role', 'siswa')->findOrFail((int) $this->kolabSiswaId);

        KolaborasiOrtu::create([
            'siswa_id' => $siswa->id,
            'kelas_id' => $siswa->kelas_id,
            'pencatat_id' => $user->id,
            'tanggal' => $this->kolabTanggal,
            'bentuk_komunikasi' => $this->kolabBentuk,
            'poin_diskusi' => trim($this->kolabDiskusi),
            'kesepakatan' => trim($this->kolabKesepakatan) !== '' ? trim($this->kolabKesepakatan) : null,
        ]);

        AuditLog::record(
            'restitusi.kolaborasi_ortu',
            "Mencatat kolaborasi orang tua siswa {$siswa->name} (".(KolaborasiOrtu::BENTUK_OPTIONS[$this->kolabBentuk] ?? $this->kolabBentuk).')',
            'kolaborasi_ortu',
            null
        );

        $this->isKolaborasiOpen = false;
        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Tersimpan',
            'message' => "Catatan kolaborasi orang tua {$siswa->name} berhasil disimpan.",
        ]);
    }

    public function render(): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        $canViewAll = $user && ($user->isAdmin() || $user->isBk() || $user->isKesiswaan());
        $waliKelasIds = ($user && $user->isWaliKelas() && ! $canViewAll) ? $user->waliKelasOf()->pluck('id')->all() : [];

        $baseQuery = $this->buildFilteredQuery($user, $canViewAll, $waliKelasIds);
        $allStats = (clone $baseQuery)->get(['jenis', 'status_restitusi']);
        $records = $baseQuery->paginate($this->perPage);
        $kolabQuery = $this->buildKolaborasiQuery($user, $canViewAll);

        $allowedTingkatForm = CatatanPoinSiswa::allowedTingkatKasus($user, $this->resolveSelectedKelasId());
        $kategoriFormOptions = $this->jenis === 'reward'
            ? CatatanPoinSiswa::KATEGORI_REWARD_OPTIONS
            : CatatanPoinSiswa::KATEGORI_MASALAH_OPTIONS;

        $layout = match ($user?->role) {
            'admin' => 'layouts.admin',
            'wali_kelas', 'kesiswaan', 'waka_akademik', 'kepala_sekolah' => 'layouts.portal',
            default => 'layouts.guru',
        };

        /** @var mixed $view */
        $view = view('livewire.guru.buku-poin.index', [
            'records' => $records,
            'kelasList' => Kelas::orderBy('tingkat')->orderBy('nama')->get(['id', 'nama']),
            'siswaSuggestions' => $this->querySiswaSuggestions($this->formSiswaSearch, $this->formKelasId, 20),
            'kolabSuggestions' => $this->querySiswaSuggestions($this->kolabSiswaSearch, '', 15),
            'recentKolaborasi' => (clone $kolabQuery)->take(8)->get(),
            'canViewAll' => $canViewAll,
            'allowedTingkatForm' => $allowedTingkatForm,
            'kategoriFormOptions' => $kategoriFormOptions,
            'presetOptions' => $this->buildPresetOptions($allowedTingkatForm),
            'roleAccessLabel' => match (true) {
                $user?->isAdmin() || $user?->isKesiswaan() || $user?->isBk() => 'Akses Penuh (Ringan, Sedang, Berat)',
                $user?->isWaliKelas() => 'Wali Kelas (Ringan & Sedang)',
                default => 'Guru Mapel (Kasus Ringan saja)',
            },
            'stats' => [
                'total' => $allStats->count(),
                'apresiasi' => $allStats->where('jenis', 'reward')->count(),
                'selesai' => $allStats->where('jenis', 'pelanggaran')->where('status_restitusi', 'selesai')->count(),
                'dalam_pemantauan' => $allStats->where('jenis', 'pelanggaran')->where('status_restitusi', 'dalam_pemantauan')->count(),
                'perlu_tindak_lanjut' => $allStats->where('jenis', 'pelanggaran')->where('status_restitusi', 'perlu_tindak_lanjut')->count(),
                'kolaborasi' => (clone $kolabQuery)->count(),
            ],
        ]);

        return $view->layout($layout, [
            'title' => 'Input Catatan Perilaku & Restitusi',
            'portalTitle' => $user?->role === 'kesiswaan' ? 'Portal Kesiswaan' : 'Wali Kelas',
            'portalSubtitle' => 'Input Catatan Perilaku, Restitusi & Apresiasi',
            'navLinks' => $this->buildPortalNavLinks($layout, $user),
        ]);
    }

    /**
     * @param  array<int, int>  $waliKelasIds
     */
    private function buildFilteredQuery(?User $user, bool $canViewAll, array $waliKelasIds)
    {
        return CatatanPoinSiswa::query()
            ->with(['siswa:id,name,nomor_induk,kelas_id', 'kelas:id,nama', 'pencatat:id,name', 'evaluasiBy:id,name'])
            ->when(! $canViewAll && $user, function ($q) use ($user, $waliKelasIds): void {
                $q->where(function ($sub) use ($user, $waliKelasIds): void {
                    $sub->where('pencatat_id', $user->id);
                    if ($waliKelasIds !== []) {
                        $sub->orWhereIn('kelas_id', $waliKelasIds);
                    }
                });
            })
            ->when($this->filterStatusRestitusi !== '', fn ($q) => $q->where('status_restitusi', $this->filterStatusRestitusi))
            ->when(in_array($this->filterJenis, ['pelanggaran', 'reward'], true), fn ($q) => $q->where('jenis', $this->filterJenis))
            ->when($this->filterKategori !== '', fn ($q) => $q->where('kategori_masalah', $this->filterKategori))
            ->when($this->filterTingkat !== '', fn ($q) => $q->where('tingkat_kasus', $this->filterTingkat))
            ->when($this->filterKelasId !== '', fn ($q) => $q->where('kelas_id', (int) $this->filterKelasId))
            ->when($this->filterDari !== '', fn ($q) => $q->whereDate('tanggal', '>=', $this->filterDari))
            ->when($this->filterSampai !== '', fn ($q) => $q->whereDate('tanggal', '<=', $this->filterSampai))
            ->when(trim($this->search) !== '', function ($q): void {
                $s = '%'.trim($this->search).'%';
                $q->where(function ($sub) use ($s): void {
                    $sub->where('judul', 'like', $s)
                        ->orWhere('keterangan', 'like', $s)
                        ->orWhere('keyakinan_kelas', 'like', $s)
                        ->orWhere('solusi_komitmen', 'like', $s)
                        ->orWhereHas('siswa', fn ($sq) => $sq->where('name', 'like', $s)->orWhere('nomor_induk', 'like', $s));
                });
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('id');
    }

    private function buildKolaborasiQuery(?User $user, bool $canViewAll)
    {
        return KolaborasiOrtu::query()
            ->with(['siswa:id,name', 'kelas:id,nama'])
            ->when(! $canViewAll && $user, fn ($q) => $q->where('pencatat_id', $user->id))
            ->when($this->filterDari !== '', fn ($q) => $q->whereDate('tanggal', '>=', $this->filterDari))
            ->when($this->filterSampai !== '', fn ($q) => $q->whereDate('tanggal', '<=', $this->filterSampai))
            ->orderByDesc('tanggal')
            ->orderByDesc('id');
    }

    private function querySiswaSuggestions(string $search, string $kelasId, int $limit)
    {
        return User::query()
            ->where('role', 'siswa')
            ->where('is_active', true)
            ->when($kelasId !== '', fn ($q) => $q->where('kelas_id', (int) $kelasId))
            ->when(trim($search) !== '', function ($q) use ($search): void {
                $s = '%'.trim($search).'%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $s)->orWhere('nomor_induk', 'like', $s));
            })
            ->with('kelas:id,nama')
            ->orderBy('name')
            ->take($limit)
            ->get(['id', 'name', 'nomor_induk', 'kelas_id']);
    }

    /**
     * @param  array<int, string>  $allowedTingkatForm
     * @return array<int, array<string, mixed>>
     */
    private function buildPresetOptions(array $allowedTingkatForm): array
    {
        if ($this->jenis === 'reward') {
            return collect(CatatanPoinSiswa::REWARD_PRESETS[$this->kategori_masalah] ?? [])
                ->map(fn ($label) => ['label' => $label, 'tingkat' => 'reward'])
                ->all();
        }

        return collect(CatatanPoinSiswa::MASALAH_PRESETS[$this->kategori_masalah] ?? [])
            ->filter(fn ($p) => in_array($p['tingkat'], $allowedTingkatForm, true))
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{label: string, url: string, active: bool}>
     */
    private function buildPortalNavLinks(string $layout, ?User $user): array
    {
        if ($layout !== 'layouts.portal' || $user?->role !== 'wali_kelas') {
            return [];
        }

        return array_values(array_filter([
            ['label' => 'Dashboard', 'url' => route('wali-kelas.dashboard'), 'active' => false],
            $user->canModule('rekap_nilai', 'read') ? ['label' => 'Nilai Murni', 'url' => route('wali-kelas.rekap-murni'), 'active' => false] : null,
            $user->canModule('rekap_nilai', 'read') ? ['label' => 'Leger Rapor', 'url' => route('wali-kelas.leger-rapor'), 'active' => false] : null,
            $user->canModule('rekap_nilai', 'read') ? ['label' => 'Rapor Sem 1-5 / 1-6', 'url' => route('wali-kelas.rekap-semester'), 'active' => false] : null,
            $user->canModule('nilai_ijazah', 'read') ? ['label' => 'Nilai Ijazah', 'url' => route('wali-kelas.nilai-ijazah'), 'active' => false] : null,
            $user->canModule('rapor_karakter', 'read') ? ['label' => 'Rapor Karakter', 'url' => route('wali-kelas.rapor-karakter'), 'active' => false] : null,
            $user->canModule('absen_piket', 'read') ? ['label' => 'Rekap Absen', 'url' => route('wali-kelas.rekap-absen'), 'active' => false] : null,
            $user->canModule('restitusi', 'read') ? ['label' => 'Catatan Restitusi', 'url' => route('wali-kelas.buku-poin'), 'active' => true] : null,
        ]));
    }
}
