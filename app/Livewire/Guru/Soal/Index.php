<?php

namespace App\Livewire\Guru\Soal;

use App\Imports\SoalsImport;
use App\Livewire\Guru\Soal\Concerns\HandlesWordImportAndPaste;
use App\Models\KategoriSoal;
use App\Models\MataPelajaran;
use App\Models\Soal;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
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
        $soalsQuery = Soal::with(['mataPelajaran', 'kategoriSoal', 'opsis'])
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

        $mapels = MataPelajaran::orderBy('nama')->get();
        $kategoris = KategoriSoal::where('guru_id', $guruId)->orderBy('nama')->get();

        return view('livewire.guru.soal.index', compact('pakets', 'soals', 'mapels', 'kategoris'));
    }
}
