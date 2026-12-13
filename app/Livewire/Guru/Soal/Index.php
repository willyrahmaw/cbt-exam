<?php

namespace App\Livewire\Guru\Soal;

use App\Imports\SoalsImport;
use App\Livewire\Guru\Soal\Concerns\HandlesWordImportAndPaste;
use App\Models\KategoriSoal;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\User;
use App\Models\Wacana;
use App\Services\ImageOptimizerService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('layouts.guru')]
#[Title('Bank Soal Guru - CBT Guru')]
class Index extends Component
{
    use AuthorizesRequests, HandlesWordImportAndPaste, WithFileUploads, WithPagination;

    public string $activeTab = 'paket'; // 'paket' (Paket UTS/UAS/Harian) atau 'semua_soal' (Daftar Global)

    public string $search = '';

    public ?int $filterMapelId = null;

    public ?int $filterKategoriId = null;

    public string $filterTipe = '';

    // Modal Paket Bank Soal (Create / Edit)
    public bool $isPaketModalOpen = false;

    public ?int $editingPaketId = null;

    public string $paketNama = '';

    public ?int $paketMapelId = null;

    public string $paketDeskripsi = '';

    // Modal Import State
    public bool $isImportModalOpen = false;

    public $importFile = null;

    public array $importErrors = [];

    public int $importedCount = 0;

    // Modal Wacana Terpadu Multisoal (Create / Edit)
    public bool $isWacanaModalOpen = false;

    public ?int $editingWacanaId = null;

    public string $wacanaJudul = '';

    public ?int $wacanaMapelId = null;

    public ?int $wacanaKategoriId = null;

    public string $wacanaKonten = '';

    public $wacanaMediaFile = null;

    public ?string $existingWacanaMediaPath = null;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterMapelId(): void
    {
        $this->resetPage();
    }

    public function updatingFilterKategoriId(): void
    {
        $this->resetPage();
    }

    public function updatingFilterTipe(): void
    {
        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
        $this->resetPage();
    }

    // --- Manajemen Wacana Terpadu Multisoal ---
    public function openCreateWacanaModal(): void
    {
        $this->reset([
            'editingWacanaId', 'wacanaJudul', 'wacanaMapelId', 'wacanaKategoriId',
            'wacanaKonten', 'wacanaMediaFile', 'existingWacanaMediaPath',
        ]);
        $firstMapel = MataPelajaran::whereHas('guruMapels', fn ($q) => $q->where('guru_id', Auth::id()))->first()
            ?? MataPelajaran::first();
        $this->wacanaMapelId = $this->filterMapelId ?: $firstMapel?->id;
        $this->wacanaKategoriId = $this->filterKategoriId;
        $this->isWacanaModalOpen = true;
    }

    public function openEditWacanaModal(int $id): void
    {
        $wacana = Wacana::where('guru_id', Auth::id())->findOrFail($id);
        $this->editingWacanaId = $wacana->id;
        $this->wacanaJudul = $wacana->judul;
        $this->wacanaMapelId = $wacana->mata_pelajaran_id;
        $this->wacanaKategoriId = $wacana->kategori_soal_id;
        $this->wacanaKonten = $wacana->konten;
        $this->wacanaMediaFile = null;
        $this->existingWacanaMediaPath = $wacana->media_path;
        $this->isWacanaModalOpen = true;
    }

    public function closeWacanaModal(): void
    {
        $this->isWacanaModalOpen = false;
        $this->reset([
            'editingWacanaId', 'wacanaJudul', 'wacanaMapelId', 'wacanaKategoriId',
            'wacanaKonten', 'wacanaMediaFile', 'existingWacanaMediaPath',
        ]);
    }

    public function removeWacanaMedia(): void
    {
        if ($this->existingWacanaMediaPath && Storage::disk('public')->exists($this->existingWacanaMediaPath)) {
            Storage::disk('public')->delete($this->existingWacanaMediaPath);
        }
        $this->existingWacanaMediaPath = null;
        $this->wacanaMediaFile = null;

        if ($this->editingWacanaId) {
            Wacana::where('guru_id', Auth::id())->where('id', $this->editingWacanaId)->update(['media_path' => null]);
        }
    }

    public function saveWacana(): void
    {
        $this->validate([
            'wacanaJudul' => ['required', 'string', 'max:200'],
            'wacanaMapelId' => ['required', 'exists:mata_pelajaran,id'],
            'wacanaKategoriId' => ['nullable', 'exists:kategori_soal,id'],
            'wacanaKonten' => ['required', 'string'],
            'wacanaMediaFile' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:3072'],
        ], [
            'wacanaJudul.required' => 'Judul wacana wajib diisi.',
            'wacanaMapelId.required' => 'Mata pelajaran wajib dipilih.',
            'wacanaKonten.required' => 'Isi bacaan wacana wajib diisi.',
        ]);

        $guruId = Auth::id();
        $mediaPath = $this->existingWacanaMediaPath;
        if ($this->wacanaMediaFile) {
            if ($mediaPath && Storage::disk('public')->exists($mediaPath)) {
                Storage::disk('public')->delete($mediaPath);
            }
            $mediaPath = app(ImageOptimizerService::class)->convertToWebp($this->wacanaMediaFile, 'soal_images', 1200, 82, 'public');
        }

        if ($this->editingWacanaId) {
            $wacana = Wacana::where('guru_id', $guruId)->findOrFail($this->editingWacanaId);
            $wacana->update([
                'judul' => trim($this->wacanaJudul),
                'mata_pelajaran_id' => $this->wacanaMapelId,
                'kategori_soal_id' => $this->wacanaKategoriId ?: null,
                'konten' => trim($this->wacanaKonten),
                'media_path' => $mediaPath,
            ]);
            $msg = 'Wacana terpadu berhasil diperbarui.';
        } else {
            Wacana::create([
                'guru_id' => $guruId,
                'mata_pelajaran_id' => $this->wacanaMapelId,
                'kategori_soal_id' => $this->wacanaKategoriId ?: null,
                'judul' => trim($this->wacanaJudul),
                'konten' => trim($this->wacanaKonten),
                'media_path' => $mediaPath,
            ]);
            $msg = 'Wacana terpadu baru berhasil dibuat. Silakan tambahkan soal anak ke wacana ini.';
        }

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Berhasil!',
            'message' => $msg,
        ]);

        $this->closeWacanaModal();
    }

    public function deleteWacana(int $id): void
    {
        $wacana = Wacana::where('guru_id', Auth::id())->findOrFail($id);
        $childCount = $wacana->soals()->count();
        if ($wacana->media_path && Storage::disk('public')->exists($wacana->media_path)) {
            Storage::disk('public')->delete($wacana->media_path);
        }
        $wacana->delete();

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Wacana Terhapus',
            'message' => "Wacana '{$wacana->judul}' dihapus ({$childCount} soal anak menjadi soal mandiri).",
        ]);
    }

    // --- Manajemen Paket Bank Soal ---
    public function openCreatePaketModal(): void
    {
        $this->reset(['editingPaketId', 'paketNama', 'paketMapelId', 'paketDeskripsi']);
        $firstMapel = MataPelajaran::whereHas('guruMapels', fn ($q) => $q->where('guru_id', Auth::id()))->first()
            ?? MataPelajaran::first();
        $this->paketMapelId = $firstMapel?->id;
        $this->isPaketModalOpen = true;
    }

    public function openEditPaketModal(int $id): void
    {
        $paket = KategoriSoal::where('guru_id', Auth::id())->findOrFail($id);
        $this->editingPaketId = $paket->id;
        $this->paketNama = $paket->nama;
        $this->paketMapelId = $paket->mata_pelajaran_id;
        $this->paketDeskripsi = $paket->deskripsi ?? '';
        $this->isPaketModalOpen = true;
    }

    public function closePaketModal(): void
    {
        $this->isPaketModalOpen = false;
        $this->reset(['editingPaketId', 'paketNama', 'paketMapelId', 'paketDeskripsi']);
    }

    public function savePaket(): void
    {
        $this->validate([
            'paketNama' => ['required', 'string', 'max:100'],
            'paketMapelId' => ['required', 'exists:mata_pelajaran,id'],
            'paketDeskripsi' => ['nullable', 'string', 'max:500'],
        ], [
            'paketNama.required' => 'Nama paket bank soal wajib diisi (misal: Bank Soal UTS Matematika X).',
            'paketMapelId.required' => 'Mata pelajaran wajib dipilih.',
        ]);

        $guruId = Auth::id();

        if ($this->editingPaketId) {
            $paket = KategoriSoal::where('guru_id', $guruId)->findOrFail($this->editingPaketId);
            $paket->update([
                'nama' => trim($this->paketNama),
                'mata_pelajaran_id' => $this->paketMapelId,
                'deskripsi' => trim($this->paketDeskripsi) ?: null,
            ]);
            $msg = 'Paket bank soal berhasil diperbarui.';
        } else {
            KategoriSoal::create([
                'guru_id' => $guruId,
                'nama' => trim($this->paketNama),
                'mata_pelajaran_id' => $this->paketMapelId,
                'deskripsi' => trim($this->paketDeskripsi) ?: null,
            ]);
            $msg = 'Paket bank soal baru berhasil dibuat.';
        }

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Berhasil!',
            'message' => $msg,
        ]);

        $this->closePaketModal();
    }

    public function deletePaket(int $id): void
    {
        $paket = KategoriSoal::where('guru_id', Auth::id())->findOrFail($id);

        $soalCount = Soal::where('kategori_soal_id', $paket->id)->count();
        // Hapus soal di dalam paket
        Soal::where('kategori_soal_id', $paket->id)->delete();
        $paket->delete();

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Paket Terhapus',
            'message' => "Paket '{$paket->nama}' beserta {$soalCount} butir soal di dalamnya berhasil dihapus.",
        ]);
    }

    // --- Import Modal ---
    public function openImportModal(): void
    {
        $this->reset(['importFile', 'importErrors', 'importedCount']);
        $this->isImportModalOpen = true;
    }

    public function closeImportModal(): void
    {
        $this->isImportModalOpen = false;
        $this->reset(['importFile', 'importErrors', 'importedCount']);
    }

    public function processImport(): void
    {
        $this->validate([
            'importFile' => ['required', 'file', 'mimes:xlsx,csv,xls', 'max:5120'],
        ], [
            'importFile.required' => 'Pilih berkas Excel/CSV soal terlebih dahulu.',
            'importFile.mimes' => 'Format berkas harus .xlsx, .xls, atau .csv.',
            'importFile.max' => 'Ukuran berkas maksimal 5MB.',
        ]);

        $guruId = Auth::id();
        $importer = new SoalsImport($guruId);
        Excel::import($importer, $this->importFile->getRealPath());

        $this->importedCount = $importer->importedCount;
        $this->importErrors = $importer->errors;

        if ($this->importedCount > 0 && empty($this->importErrors)) {
            $this->dispatch('swal:alert', [
                'type' => 'success',
                'title' => 'Import Sukses',
                'message' => "Berhasil mengimpor {$this->importedCount} butir soal ke bank soal.",
            ]);
            $this->closeImportModal();
        } elseif ($this->importedCount > 0 && ! empty($this->importErrors)) {
            $this->dispatch('swal:alert', [
                'type' => 'warning',
                'title' => 'Import Sebagian Berhasil',
                'message' => "{$this->importedCount} soal berhasil diimpor. Terdapat ".count($this->importErrors).' baris yang gagal diproses.',
            ]);
        }
    }

    public function delete(int $id): void
    {
        $soal = Soal::findOrFail($id);
        $this->authorize('delete', $soal);

        $soal->delete();

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Terhapus!',
            'message' => 'Butir soal berhasil dihapus dari bank soal.',
        ]);
    }

    public function render()
    {
        $guruId = Auth::id();

        // 1. Daftar Paket Bank Soal (UTS, UAS, Ulangan Harian, dll.)
        $paketsQuery = KategoriSoal::with(['mataPelajaran'])
            ->withCount([
                'soals as total_soal',
                'soals as pg_count' => fn ($q) => $q->where('tipe', 'pilihan_ganda'),
                'soals as pgk_count' => fn ($q) => $q->where('tipe', 'pilihan_ganda_kompleks'),
                'soals as bs_count' => fn ($q) => $q->where('tipe', 'benar_salah'),
                'soals as isian_count' => fn ($q) => $q->where('tipe', 'isian_singkat'),
                'soals as essay_count' => fn ($q) => $q->where('tipe', 'essay'),
            ])
            ->where('guru_id', $guruId);

        if ($this->filterMapelId) {
            $paketsQuery->where('mata_pelajaran_id', $this->filterMapelId);
        }

        if ($this->search && $this->activeTab === 'paket') {
            $paketsQuery->where('nama', 'like', '%'.$this->search.'%');
        }

        $pakets = $paketsQuery->latest('id')->paginate(9, ['*'], 'paket_page');

        // 2. Daftar Semua Butir Soal (Global)
        $soalsQuery = Soal::with(['mataPelajaran', 'kategoriSoal', 'wacana', 'opsis'])
            ->where('guru_id', $guruId);

        if ($this->filterMapelId) {
            $soalsQuery->where('mata_pelajaran_id', $this->filterMapelId);
        }

        if ($this->filterKategoriId) {
            $soalsQuery->where('kategori_soal_id', $this->filterKategoriId);
        }

        if ($this->filterTipe) {
            $soalsQuery->where('tipe', $this->filterTipe);
        }

        if ($this->search && $this->activeTab === 'semua_soal') {
            $soalsQuery->where('pertanyaan', 'like', '%'.$this->search.'%');
        }

        $soals = $soalsQuery->latest('id')->paginate(10, ['*'], 'soal_page');

        // 3. Daftar Wacana Terpadu Multisoal
        $wacanasQuery = Wacana::with(['mataPelajaran', 'kategoriSoal'])
            ->withCount('soals')
            ->where('guru_id', $guruId);

        if ($this->filterMapelId) {
            $wacanasQuery->where('mata_pelajaran_id', $this->filterMapelId);
        }

        if ($this->search && $this->activeTab === 'wacana') {
            $wacanasQuery->where(function ($q) {
                $q->where('judul', 'like', '%'.$this->search.'%')
                    ->orWhere('konten', 'like', '%'.$this->search.'%');
            });
        }

        $wacanas = $wacanasQuery->latest('id')->paginate(10, ['*'], 'wacana_page');

        $mapels = MataPelajaran::orderBy('nama')->get();
        $kategoris = KategoriSoal::where('guru_id', $guruId)->orderBy('nama')->get();

        return view('livewire.guru.soal.index', compact('pakets', 'soals', 'wacanas', 'mapels', 'kategoris'));
    }
}
