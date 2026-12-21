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
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.guru')]
class Index extends Component
{
    use WithPagination;

    // Filters
    public string $search = '';

    public string $filterStatusRestitusi = '';

    public string $filterKategori = '';

    public string $filterTingkat = '';

    public string $filterKelasId = '';

    public string $filterDari = '';

    public string $filterSampai = '';

    // Form Modal Catatan Perilaku & Restitusi
    public bool $isModalOpen = false;

    public ?int $editingId = null;

    public string $formKelasId = '';

    public string $formSiswaSearch = '';

    public string $formSiswaId = '';

    public string $tanggal = '';

    public string $kategori_masalah = 'Kedisiplinan';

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

    public function updatedKategoriMasalah(): void
    {
        $this->masalahPreset = '';
    }

    public function updatedMasalahPreset(string $value): void
    {
        if ($value === '') {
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

    public function openCreate(): void
    {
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
        $this->kategori_masalah = 'Kedisiplinan';
        $this->tingkat_kasus = 'ringan';
        $this->status_restitusi = 'dalam_pemantauan';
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
            $user && ($user->isAdmin() || ($record->pencatat_id === $user->id && $record->status === 'aktif')),
            403,
            'Anda hanya dapat mengedit catatan yang Anda buat sendiri dan belum diproses BK.'
        );

        $this->editingId = $record->id;
        $this->formKelasId = $record->kelas_id ? (string) $record->kelas_id : '';
        $this->formSiswaId = (string) $record->siswa_id;
        $this->formSiswaSearch = $record->siswa?->name ?? '';
        $this->tanggal = $record->tanggal ? Carbon::parse($record->tanggal)->toDateString() : now()->toDateString();
        $this->kategori_masalah = (string) ($record->kategori_masalah ?: 'Kedisiplinan');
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
        abort_unless($user && ($user->role === 'guru' || $user->role === 'wali_kelas' || $user->isKesiswaan() || $user->isAdmin()), 403);

        $this->validate([
            'formSiswaId' => ['required', 'integer', 'exists:users,id'],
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
            'deskripsi_kejadian.required' => 'Tuliskan deskripsi kejadian secara objektif.',
        ]);

        $siswa = User::where('role', 'siswa')->findOrFail((int) $this->formSiswaId);
        $allowedLevels = CatatanPoinSiswa::allowedTingkatKasus($user, $siswa->kelas_id);
        abort_unless(
            in_array($this->tingkat_kasus, $allowedLevels, true),
            403,
            'Peran Anda tidak berwenang mencatat kasus dengan tingkat tersebut.'
        );
        $rawDeskripsi = trim($this->deskripsi_kejadian);
        $lines = preg_split("/\r\n|\r|\n/", $rawDeskripsi, 2);
        $judul = mb_substr(trim($lines[0] ?? $rawDeskripsi), 0, 180);
        $keterangan = isset($lines[1]) && trim($lines[1]) !== '' ? trim($lines[1]) : null;

        $payload = [
            'siswa_id' => $siswa->id,
            'kelas_id' => $siswa->kelas_id,
            'master_poin_id' => null,
            'jenis' => 'pelanggaran',
            'kategori_masalah' => $this->kategori_masalah,
            'tingkat_kasus' => $this->tingkat_kasus,
            'judul' => $judul,
            'poin' => 0,
            'tanggal' => $this->tanggal,
            'keterangan' => $keterangan,
            'keyakinan_kelas' => trim($this->keyakinan_kelas) !== '' ? trim($this->keyakinan_kelas) : null,
            'alasan_validasi' => trim($this->alasan_validasi) !== '' ? trim($this->alasan_validasi) : null,
            'solusi_komitmen' => trim($this->solusi_komitmen) !== '' ? trim($this->solusi_komitmen) : null,
            'langkah_pencegahan' => trim($this->langkah_pencegahan) !== '' ? trim($this->langkah_pencegahan) : null,
            'status_restitusi' => $this->status_restitusi,
            'tampil_di_ortu' => true,
        ];

        if ($this->editingId) {
            $record = CatatanPoinSiswa::findOrFail($this->editingId);
            abort_unless(
                $user->isAdmin() || ($record->pencatat_id === $user->id && $record->status === 'aktif'),
                403
            );
            $record->update($payload);
            $msg = "Catatan restitusi untuk {$siswa->name} berhasil diperbarui.";
        } else {
            $payload['pencatat_id'] = $user->id;
            $payload['status'] = 'aktif';
            $record = CatatanPoinSiswa::create($payload);
            $msg = "Catatan perilaku & restitusi untuk {$siswa->name} berhasil disimpan.";
        }

        AuditLog::record(
            'restitusi.saved',
            ($this->editingId ? 'Memperbarui' : 'Mencatat')." restitusi siswa {$siswa->name}: \"{$record->judul}\"",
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
            $user && ($user->isAdmin() || ($record->pencatat_id === $user->id && $record->status === 'aktif')),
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
            $user && ($user->isAdmin() || $user->isBk() || $user->isKesiswaan() || $user->isWaliKelas() || $record->pencatat_id === $user->id),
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
        abort_unless($user && ($user->role === 'guru' || $user->isAdmin()), 403);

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

        $baseQuery = CatatanPoinSiswa::query()
            ->with(['siswa:id,name,nomor_induk,kelas_id', 'kelas:id,nama', 'pencatat:id,name', 'evaluasiBy:id,name'])
            ->when(! $canViewAll && $user, function ($q) use ($user, $waliKelasIds) {
                $q->where(function ($sub) use ($user, $waliKelasIds) {
                    $sub->where('pencatat_id', $user->id);
                    if ($waliKelasIds !== []) {
                        $sub->orWhereIn('kelas_id', $waliKelasIds);
                    }
                });
            })
            ->when($this->filterStatusRestitusi !== '', fn ($q) => $q->where('status_restitusi', $this->filterStatusRestitusi))
            ->when($this->filterKategori !== '', fn ($q) => $q->where('kategori_masalah', $this->filterKategori))
            ->when($this->filterTingkat !== '', fn ($q) => $q->where('tingkat_kasus', $this->filterTingkat))
            ->when($this->filterKelasId !== '', fn ($q) => $q->where('kelas_id', (int) $this->filterKelasId))
            ->when($this->filterDari !== '', fn ($q) => $q->whereDate('tanggal', '>=', $this->filterDari))
            ->when($this->filterSampai !== '', fn ($q) => $q->whereDate('tanggal', '<=', $this->filterSampai))
            ->when(trim($this->search) !== '', function ($q) {
                $s = '%'.trim($this->search).'%';
                $q->where(function ($sub) use ($s) {
                    $sub->where('judul', 'like', $s)
                        ->orWhere('keterangan', 'like', $s)
                        ->orWhere('keyakinan_kelas', 'like', $s)
                        ->orWhere('solusi_komitmen', 'like', $s)
                        ->orWhereHas('siswa', fn ($sq) => $sq->where('name', 'like', $s)->orWhere('nomor_induk', 'like', $s));
                });
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('id');

        $allStats = (clone $baseQuery)->get(['status_restitusi']);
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

        $kolabSuggestions = User::query()
            ->where('role', 'siswa')
            ->where('is_active', true)
            ->when(trim($this->kolabSiswaSearch) !== '', function ($q) {
                $s = '%'.trim($this->kolabSiswaSearch).'%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $s)->orWhere('nomor_induk', 'like', $s));
            })
            ->with('kelas:id,nama')
            ->orderBy('name')
            ->take(15)
            ->get(['id', 'name', 'nomor_induk', 'kelas_id']);

        $kolabQuery = KolaborasiOrtu::query()
            ->with(['siswa:id,name', 'kelas:id,nama'])
            ->when(! $canViewAll && $user, fn ($q) => $q->where('pencatat_id', $user->id))
            ->when($this->filterDari !== '', fn ($q) => $q->whereDate('tanggal', '>=', $this->filterDari))
            ->when($this->filterSampai !== '', fn ($q) => $q->whereDate('tanggal', '<=', $this->filterSampai))
            ->orderByDesc('tanggal')
            ->orderByDesc('id');

        $totalKolaborasi = (clone $kolabQuery)->count();
        $recentKolaborasi = $kolabQuery->take(8)->get();

        $allowedTingkatForm = CatatanPoinSiswa::allowedTingkatKasus($user, $this->resolveSelectedKelasId());
        $presetOptions = collect(CatatanPoinSiswa::MASALAH_PRESETS[$this->kategori_masalah] ?? [])
            ->filter(fn ($p) => in_array($p['tingkat'], $allowedTingkatForm, true))
            ->values()
            ->all();

        $roleAccessLabel = match (true) {
            $user?->isAdmin() || $user?->isKesiswaan() || $user?->isBk() => 'Akses Penuh (Ringan, Sedang, Berat)',
            $user?->isWaliKelas() => 'Wali Kelas (Ringan & Sedang)',
            default => 'Guru Mapel (Kasus Ringan saja)',
        };

        return view('livewire.guru.buku-poin.index', [
            'records' => $records,
            'kelasList' => Kelas::orderBy('tingkat')->orderBy('nama')->get(['id', 'nama']),
            'siswaSuggestions' => $siswaSuggestions,
            'kolabSuggestions' => $kolabSuggestions,
            'recentKolaborasi' => $recentKolaborasi,
            'canViewAll' => $canViewAll,
            'allowedTingkatForm' => $allowedTingkatForm,
            'presetOptions' => $presetOptions,
            'roleAccessLabel' => $roleAccessLabel,
            'stats' => [
                'total' => $allStats->count(),
                'selesai' => $allStats->where('status_restitusi', 'selesai')->count(),
                'dalam_pemantauan' => $allStats->where('status_restitusi', 'dalam_pemantauan')->count(),
                'perlu_tindak_lanjut' => $allStats->where('status_restitusi', 'perlu_tindak_lanjut')->count(),
                'kolaborasi' => $totalKolaborasi,
            ],
        ]);
    }
}
