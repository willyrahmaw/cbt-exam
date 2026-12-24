<?php

namespace App\Livewire\Guru\Prestasi;

use App\Exports\PrestasiSiswaExport;
use App\Models\AuditLog;
use App\Models\CbtSetting;
use App\Models\Kelas;
use App\Models\PrestasiSiswa;
use App\Models\User;
use App\Services\ImageOptimizerService;
use App\Services\PrestasiPoinService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class Index extends Component
{
    use WithFileUploads, WithPagination;

    public string $search = '';

    public string $filterKategori = '';

    public string $filterTingkat = '';

    public string $filterTahun = '';

    public ?int $filterKelasId = null;

    public int $perPage = 15;

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, [10, 15, 25, 50, 100], true)) {
            $this->perPage = 15;
        }
        $this->resetPage();
    }

    // Modal Form State
    public bool $isModalOpen = false;

    public ?int $editingId = null;

    public ?int $siswa_id = null;

    public string $tahun_pelajaran = '';

    public string $semester = 'Ganjil';

    public string $kategori_lomba = 'OSN';

    public string $penyelenggara_tipe = 'dinas_pendidikan';

    public string $nama_penyelenggara = '';

    public string $nama_lomba = '';

    public string $tingkat = 'Kabupaten';

    public string $peringkat = '';

    public string $tanggal_lomba = '';

    public string $catatan = '';

    public bool $tampil_di_ortu = true;

    public bool $auto_sync_poin = true;

    /** @var array<int, string|int> */
    public array $selectedIds = [];

    public bool $selectAll = false;

    /** @var TemporaryUploadedFile|null */
    public $foto = null;

    public ?string $current_foto_path = null;

    /** @var TemporaryUploadedFile|null */
    public $bukti = null;

    public ?string $current_bukti_path = null;

    public ?string $previewFotoUrl = null;

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless(
            $user && $this->canAccessPage($user),
            403,
            'Hanya Guru BK, Anggota Kesiswaan, Waka Kesiswaan, atau Admin yang dapat mengakses pendataan anak berprestasi.'
        );

        $this->tahun_pelajaran = (string) CbtSetting::get('academic_year', '2026/2027');
        $this->semester = (string) CbtSetting::get('semester', 'Ganjil');
        $this->tanggal_lomba = now()->toDateString();
    }

    public function updatingSearch(): void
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

    public function updatingFilterTahun(): void
    {
        $this->resetPage();
    }

    public function updatingFilterKelasId(): void
    {
        $this->resetPage();
    }

    public function updatedKategoriLomba(string $value): void
    {
        $this->penyelenggara_tipe = $value === 'Luar Dinas' ? 'luar_dinas' : 'dinas_pendidikan';
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'filterKategori', 'filterTingkat', 'filterTahun', 'filterKelasId']);
        $this->resetPage();
    }

    public function openCreate(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('prestasi_siswa', 'create'), 403, 'Anda tidak memiliki izin menambah data prestasi.');

        $this->resetValidation();
        $this->reset([
            'editingId',
            'siswa_id',
            'nama_penyelenggara',
            'nama_lomba',
            'peringkat',
            'catatan',
            'foto',
            'current_foto_path',
            'bukti',
            'current_bukti_path',
        ]);
        $this->tahun_pelajaran = (string) CbtSetting::get('academic_year', '2026/2027');
        $this->semester = (string) CbtSetting::get('semester', 'Ganjil');
        $this->kategori_lomba = 'OSN';
        $this->penyelenggara_tipe = 'dinas_pendidikan';
        $this->tingkat = 'Kabupaten';
        $this->tanggal_lomba = now()->toDateString();
        $this->tampil_di_ortu = true;
        $this->auto_sync_poin = true;
        $this->isModalOpen = true;
    }

    public function openEdit(int $id): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('prestasi_siswa', 'update'), 403, 'Anda tidak memiliki izin mengubah data prestasi.');

        $this->resetValidation();
        $item = PrestasiSiswa::findOrFail($id);

        $this->editingId = $item->id;
        $this->siswa_id = (int) $item->siswa_id;
        $this->tahun_pelajaran = $item->tahun_pelajaran;
        $this->semester = $item->semester;
        $this->kategori_lomba = $item->kategori_lomba;
        $this->penyelenggara_tipe = $item->penyelenggara_tipe;
        $this->nama_penyelenggara = $item->nama_penyelenggara;
        $this->nama_lomba = $item->nama_lomba;
        $this->tingkat = $item->tingkat;
        $this->peringkat = $item->peringkat;
        $this->tanggal_lomba = $item->tanggal_lomba ? Carbon::parse($item->tanggal_lomba)->toDateString() : now()->toDateString();
        $this->catatan = (string) ($item->catatan ?? '');
        $this->tampil_di_ortu = (bool) $item->tampil_di_ortu;
        $this->auto_sync_poin = $item->catatan_poin_id !== null;
        $this->foto = null;
        $this->current_foto_path = $item->foto_path;
        $this->bukti = null;
        $this->current_bukti_path = $item->bukti_path;
        $this->isModalOpen = true;
    }

    public function closeModal(): void
    {
        $this->isModalOpen = false;
        $this->resetValidation();
    }

    public function removeFoto(): void
    {
        if ($this->editingId && $this->current_foto_path) {
            Storage::disk('public')->delete($this->current_foto_path);
            PrestasiSiswa::whereKey($this->editingId)->update(['foto_path' => null]);
        }
        $this->current_foto_path = null;
        $this->foto = null;
    }

    public function removeBukti(): void
    {
        if ($this->editingId && $this->current_bukti_path) {
            Storage::disk('public')->delete($this->current_bukti_path);
            PrestasiSiswa::whereKey($this->editingId)->update(['bukti_path' => null]);
        }
        $this->current_bukti_path = null;
        $this->bukti = null;
    }

    public function save(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        $action = $this->editingId ? 'update' : 'create';
        abort_unless($user && $user->canModule('prestasi_siswa', $action), 403, 'Anda tidak memiliki izin menyimpan data prestasi.');

        $this->validate([
            'siswa_id' => ['required', 'exists:users,id'],
            'tahun_pelajaran' => ['required', 'string', 'max:20'],
            'semester' => ['required', Rule::in(['Ganjil', 'Genap'])],
            'kategori_lomba' => ['required', Rule::in(array_keys(PrestasiSiswa::KATEGORI_OPTIONS))],
            'penyelenggara_tipe' => ['required', Rule::in(array_keys(PrestasiSiswa::PENYELENGGARA_OPTIONS))],
            'nama_penyelenggara' => ['required', 'string', 'max:200'],
            'nama_lomba' => ['required', 'string', 'max:200'],
            'tingkat' => ['required', Rule::in(PrestasiSiswa::TINGKAT_OPTIONS)],
            'peringkat' => ['required', 'string', 'max:100'],
            'tanggal_lomba' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'tampil_di_ortu' => ['boolean'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:3072'],
        ], [
            'siswa_id.required' => 'Pilih siswa terlebih dahulu.',
            'nama_penyelenggara.required' => 'Nama penyelenggara wajib diisi.',
            'nama_lomba.required' => 'Nama / cabang lomba wajib diisi.',
            'peringkat.required' => 'Peringkat / capaian wajib diisi.',
            'foto.image' => 'Foto dokumentasi harus berupa gambar.',
            'foto.max' => 'Ukuran foto maksimal 3 MB.',
            'bukti.max' => 'Ukuran sertifikat maksimal 3 MB.',
        ]);

        $siswa = User::findOrFail($this->siswa_id);
        $fotoPath = $this->current_foto_path;
        $optimizer = app(ImageOptimizerService::class);
        if ($this->foto) {
            if ($fotoPath && Storage::disk('public')->exists($fotoPath)) {
                Storage::disk('public')->delete($fotoPath);
            }
            $fotoPath = $optimizer->convertToWebp($this->foto, 'prestasi/foto', 1200, 84, 'public');
        }

        $buktiPath = $this->current_bukti_path;
        if ($this->bukti) {
            if ($buktiPath && Storage::disk('public')->exists($buktiPath)) {
                Storage::disk('public')->delete($buktiPath);
            }
            $ext = strtolower($this->bukti->getClientOriginalExtension());
            $buktiPath = $ext === 'pdf'
                ? $this->bukti->store('prestasi/bukti', 'public')
                : $optimizer->convertToWebp($this->bukti, 'prestasi/bukti', 1600, 85, 'public');
        }

        $payload = [
            'siswa_id' => $siswa->id,
            'kelas_id' => $siswa->kelas_id,
            'tahun_pelajaran' => trim($this->tahun_pelajaran),
            'semester' => $this->semester,
            'kategori_lomba' => $this->kategori_lomba,
            'penyelenggara_tipe' => $this->penyelenggara_tipe,
            'nama_penyelenggara' => trim($this->nama_penyelenggara),
            'nama_lomba' => trim($this->nama_lomba),
            'tingkat' => $this->tingkat,
            'peringkat' => trim($this->peringkat),
            'tanggal_lomba' => $this->tanggal_lomba,
            'foto_path' => $fotoPath,
            'bukti_path' => $buktiPath,
            'catatan' => trim($this->catatan) !== '' ? trim($this->catatan) : null,
            'tampil_di_ortu' => $this->tampil_di_ortu,
        ];

        if ($this->editingId) {
            $item = PrestasiSiswa::findOrFail($this->editingId);
            $item->update($payload);
            $msg = "Data prestasi {$siswa->name} berhasil diperbarui.";
            $auditAction = 'prestasi.updated';
        } else {
            $item = PrestasiSiswa::create($payload + ['pencatat_id' => Auth::id()]);
            $msg = "Prestasi {$siswa->name} ({$item->kategori_lomba} - {$item->tingkat}) berhasil ditambahkan.";
            $auditAction = 'prestasi.created';
        }

        if ($this->auto_sync_poin) {
            $catatan = PrestasiPoinService::syncToBukuPoin($item, (int) Auth::id());
            $msg .= " Poin apresiasi +{$catatan->poin} disinkronkan ke Buku Poin / Rapor Karakter.";
        } elseif ($this->editingId && $item->catatan_poin_id) {
            PrestasiPoinService::removeFromBukuPoin($item);
        }

        AuditLog::record($auditAction, $msg, 'prestasi_siswas', $item->id);

        $this->closeModal();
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
        abort_unless($user && $user->canModule('prestasi_siswa', 'delete'), 403, 'Anda tidak memiliki izin menghapus data prestasi.');

        $item = PrestasiSiswa::with('siswa:id,name')->findOrFail($id);
        if ($item->foto_path && Storage::disk('public')->exists($item->foto_path)) {
            Storage::disk('public')->delete($item->foto_path);
        }
        if ($item->bukti_path && Storage::disk('public')->exists($item->bukti_path)) {
            Storage::disk('public')->delete($item->bukti_path);
        }

        $label = ($item->siswa?->name ?? 'Siswa')." - {$item->nama_lomba}";
        PrestasiPoinService::removeFromBukuPoin($item);
        $item->delete();

        $this->selectedIds = array_values(array_filter(
            $this->selectedIds,
            fn (string|int $selectedId): bool => (int) $selectedId !== $id
        ));

        AuditLog::record('prestasi.deleted', "Menghapus data prestasi: {$label}", 'prestasi_siswas', $id);

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Terhapus',
            'message' => "Data prestasi {$label} berhasil dihapus.",
        ]);
    }

    public function updatedSelectAll(bool $value): void
    {
        if (! $value) {
            $this->selectedIds = [];

            return;
        }

        $search = trim($this->search);
        $this->selectedIds = PrestasiSiswa::query()
            ->when($this->filterKategori !== '', fn ($q) => $q->where('kategori_lomba', $this->filterKategori))
            ->when($this->filterTingkat !== '', fn ($q) => $q->where('tingkat', $this->filterTingkat))
            ->when($this->filterTahun !== '', fn ($q) => $q->where('tahun_pelajaran', $this->filterTahun))
            ->when($this->filterKelasId, fn ($q) => $q->where('kelas_id', $this->filterKelasId))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('nama_lomba', 'like', "%{$search}%")
                        ->orWhere('nama_penyelenggara', 'like', "%{$search}%")
                        ->orWhere('peringkat', 'like', "%{$search}%")
                        ->orWhereHas('siswa', fn ($sq) => $sq->where('name', 'like', "%{$search}%")->orWhere('nis', 'like', "%{$search}%")->orWhere('nomor_induk', 'like', "%{$search}%"));
                });
            })
            ->limit(50)
            ->pluck('id')
            ->map(fn (int $id): string => (string) $id)
            ->all();
    }

    public function updatedSelectedIds(): void
    {
        $this->selectAll = false;
    }

    public function clearSelection(): void
    {
        $this->selectedIds = [];
        $this->selectAll = false;
    }

    public function exportExcel(): BinaryFileResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('prestasi_siswa', 'read'), 403);

        $fileName = 'Daftar_Anak_Berprestasi_'.now()->format('Ymd_His').'.xlsx';

        return Excel::download(new PrestasiSiswaExport([
            'search' => $this->search,
            'kategori' => $this->filterKategori,
            'tingkat' => $this->filterTingkat,
            'tahun' => $this->filterTahun,
            'kelas_id' => $this->filterKelasId,
        ]), $fileName);
    }

    public function render(): View
    {
        /** @var User $user */
        $user = Auth::user();

        $search = trim($this->search);
        $query = PrestasiSiswa::with(['siswa:id,name,nis,nomor_induk', 'kelas:id,nama', 'pencatat:id,name'])
            ->when($this->filterKategori !== '', fn ($q) => $q->where('kategori_lomba', $this->filterKategori))
            ->when($this->filterTingkat !== '', fn ($q) => $q->where('tingkat', $this->filterTingkat))
            ->when($this->filterTahun !== '', fn ($q) => $q->where('tahun_pelajaran', $this->filterTahun))
            ->when($this->filterKelasId, fn ($q) => $q->where('kelas_id', $this->filterKelasId))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('nama_lomba', 'like', "%{$search}%")
                        ->orWhere('nama_penyelenggara', 'like', "%{$search}%")
                        ->orWhere('peringkat', 'like', "%{$search}%")
                        ->orWhereHas('siswa', fn ($sq) => $sq->where('name', 'like', "%{$search}%")->orWhere('nis', 'like', "%{$search}%")->orWhere('nomor_induk', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('tanggal_lomba')
            ->orderByDesc('id');

        $stats = [
            'total' => PrestasiSiswa::count(),
            'kabupaten' => PrestasiSiswa::where('tingkat', 'Kabupaten')->count(),
            'provinsi' => PrestasiSiswa::where('tingkat', 'Provinsi')->count(),
            'nasional' => PrestasiSiswa::whereIn('tingkat', ['Nasional', 'Internasional'])->count(),
            'luar_dinas' => PrestasiSiswa::where('penyelenggara_tipe', 'luar_dinas')->count(),
        ];

        $students = User::with('kelas:id,nama')
            ->where('role', 'siswa')
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'nis', 'nomor_induk', 'kelas_id']);

        $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get(['id', 'nama']);
        $tahunOptions = CbtSetting::academicYearOptions(
            PrestasiSiswa::query()->distinct()->pluck('tahun_pelajaran')->all()
        );

        $layout = match ($user->role) {
            'admin' => 'layouts.admin',
            'kesiswaan', 'waka_akademik', 'kepala_sekolah', 'wali_kelas' => 'layouts.portal',
            default => 'layouts.guru',
        };

        $navLinks = [];
        if ($layout === 'layouts.portal') {
            $navLinks = [
                ['label' => 'Rekap Absen', 'url' => route('kesiswaan.rekap-absen'), 'active' => false],
                ['label' => 'Catatan Restitusi', 'url' => route('kesiswaan.buku-poin'), 'active' => false],
                ['label' => 'Anak Berprestasi', 'url' => route('kesiswaan.prestasi'), 'active' => true],
            ];
        }

        /** @var mixed $view */
        $view = view('livewire.guru.prestasi.index', [
            'items' => $query->paginate($this->perPage),
            'stats' => $stats,
            'students' => $students,
            'kelasList' => $kelasList,
            'tahunOptions' => $tahunOptions,
            'kategoriOptions' => PrestasiSiswa::KATEGORI_OPTIONS,
            'tingkatOptions' => PrestasiSiswa::TINGKAT_OPTIONS,
            'penyelenggaraOptions' => PrestasiSiswa::PENYELENGGARA_OPTIONS,
            'canCreate' => $user->canModule('prestasi_siswa', 'create'),
            'canUpdate' => $user->canModule('prestasi_siswa', 'update'),
            'canDelete' => $user->canModule('prestasi_siswa', 'delete'),
            'previewPoinApresiasi' => PrestasiPoinService::calculatePoints($this->tingkat, $this->peringkat),
        ]);

        return $view->layout($layout, [
            'title' => 'Data Anak Berprestasi - CBT',
            'portalTitle' => 'Portal Kesiswaan',
            'portalSubtitle' => 'Pendataan Daftar Anak Berprestasi',
            'navLinks' => $navLinks,
        ]);
    }

    private function canAccessPage(User $user): bool
    {
        if ($user->isAdmin() || $user->isKesiswaan() || $user->isBk() || $user->isAnggotaKesiswaan()) {
            return $user->canModule('prestasi_siswa', 'read');
        }

        return $user->canModule('prestasi_siswa', 'read') && in_array($user->role, ['wali_kelas', 'waka_akademik', 'kepala_sekolah'], true);
    }
}
