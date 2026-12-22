<?php

namespace App\Livewire\Guru\Soal;

use App\Enums\KategoriEvaluasi;
use App\Imports\SoalsImport;
use App\Livewire\Guru\Soal\Concerns\HandlesWordImportAndPaste;
use App\Models\GuruMapel;
use App\Models\KategoriSoal;
use App\Models\Soal;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class PaketDetail extends Component
{
    use AuthorizesRequests, HandlesWordImportAndPaste, WithFileUploads, WithPagination;

    public KategoriSoal $paket;

    public string $search = '';

    public string $filterTipe = '';

    // Modal Import State khusus paket ini
    public bool $isImportModalOpen = false;

    public mixed $importFile = null;

    public array $importErrors = [];

    public int $importedCount = 0;

    public function mount(KategoriSoal $kategoriSoal): void
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('bank_soal', 'read'), 403, 'Peran Anda tidak memiliki izin melihat Bank Soal.');
        $isOwner = $kategoriSoal->guru_id === $user->id;
        $isCentralPacket = KategoriEvaluasi::isCentralValue($kategoriSoal->kategori_evaluasi);
        $isCentralAllowed = $user->canManageCentralExam() && $isCentralPacket;
        $isAssignedMapelViewer = $isCentralPacket && GuruMapel::where('guru_id', $user->id)
            ->where('mata_pelajaran_id', $kategoriSoal->mata_pelajaran_id)
            ->exists();

        if (! $isOwner && ! $user->canAccessAllMapel() && ! $isCentralAllowed && ! $isAssignedMapelViewer) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat paket bank soal ini.');
        }

        $this->paket = $kategoriSoal->load('mataPelajaran');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterTipe(): void
    {
        $this->resetPage();
    }

    public function openImportModal(): void
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('bank_soal', 'create'), 403, 'Peran Anda tidak memiliki izin mengimport soal.');
        if ($this->paket->guru_id !== $user->id && ! $user->isAdmin() && ! $user->canAccessAllMapel()) {
            abort(403, 'Anda hanya memiliki akses lihat pada paket bank soal ini.');
        }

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
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('bank_soal', 'create'), 403, 'Peran Anda tidak memiliki izin mengimport soal.');
        if ($this->paket->guru_id !== $user->id && ! $user->isAdmin() && ! $user->canAccessAllMapel()) {
            abort(403, 'Anda hanya memiliki akses lihat pada paket bank soal ini.');
        }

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

        // Kaitkan soal-soal yang baru diimpor ke paket ini jika belum memiliki kategori
        $this->importedCount = $importer->importedCount;
        $this->importErrors = $importer->errors;

        if ($this->importedCount > 0) {
            Soal::where('guru_id', $guruId)
                ->whereNull('kategori_soal_id')
                ->where('created_at', '>=', now()->subMinutes(2))
                ->update(['kategori_soal_id' => $this->paket->id]);

            if (empty($this->importErrors)) {
                $this->dispatch('swal:alert', [
                    'type' => 'success',
                    'title' => 'Import Sukses',
                    'message' => "Berhasil mengimpor {$this->importedCount} butir soal ke paket '{$this->paket->nama}'.",
                ]);
                $this->closeImportModal();
            } else {
                $this->dispatch('swal:alert', [
                    'type' => 'warning',
                    'title' => 'Import Sebagian Berhasil',
                    'message' => "{$this->importedCount} soal berhasil diimpor. Terdapat ".count($this->importErrors).' baris yang gagal diproses.',
                ]);
            }
        }
    }

    public function deleteSoal(int $id): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('bank_soal', 'delete'), 403, 'Peran Anda tidak memiliki izin menghapus soal.');

        $soal = Soal::where('kategori_soal_id', $this->paket->id)->findOrFail($id);
        $this->authorize('delete', $soal);

        $soal->delete();

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Terhapus!',
            'message' => 'Butir soal berhasil dihapus dari paket bank soal ini.',
        ]);
    }

    #[Layout('layouts.guru')]
    #[Title('Detail Paket Bank Soal - CBT Guru')]
    public function render()
    {
        $soals = Soal::with(['opsis', 'wacana'])
            ->where('kategori_soal_id', $this->paket->id)
            ->when($this->filterTipe, fn ($q) => $q->where('tipe', $this->filterTipe))
            ->when($this->search, fn ($q) => $q->where('pertanyaan', 'like', '%'.$this->search.'%'))
            ->latest('id')
            ->paginate(15);

        // Statistik butir soal di paket ini (1 query agregat)
        $statRow = Soal::where('kategori_soal_id', $this->paket->id)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN tipe = 'pilihan_ganda' THEN 1 ELSE 0 END) as pg")
            ->selectRaw("SUM(CASE WHEN tipe = 'pilihan_ganda_kompleks' THEN 1 ELSE 0 END) as pg_kompleks")
            ->selectRaw("SUM(CASE WHEN tipe = 'benar_salah' THEN 1 ELSE 0 END) as benar_salah")
            ->selectRaw("SUM(CASE WHEN tipe = 'isian_singkat' THEN 1 ELSE 0 END) as isian")
            ->selectRaw("SUM(CASE WHEN tipe = 'essay' THEN 1 ELSE 0 END) as essay")
            ->selectRaw('COALESCE(SUM(poin), 0) as total_poin')
            ->first();

        $stats = [
            'total' => (int) ($statRow->total ?? 0),
            'pg' => (int) ($statRow->pg ?? 0),
            'pg_kompleks' => (int) ($statRow->pg_kompleks ?? 0),
            'benar_salah' => (int) ($statRow->benar_salah ?? 0),
            'isian' => (int) ($statRow->isian ?? 0),
            'essay' => (int) ($statRow->essay ?? 0),
            'total_poin' => (float) ($statRow->total_poin ?? 0.0),
        ];

        /** @var User $user */
        $user = Auth::user();
        $isOwnerOrLead = $this->paket->guru_id === $user->id || $user->isAdmin() || $user->canAccessAllMapel();
        $canCreateSoal = $isOwnerOrLead && $user->canModule('bank_soal', 'create');
        $canUpdateSoal = $isOwnerOrLead && $user->canModule('bank_soal', 'update');
        $canDeleteSoal = $isOwnerOrLead && $user->canModule('bank_soal', 'delete');
        $canManagePaket = $canCreateSoal;

        return view('livewire.guru.soal.paket-detail', compact('soals', 'stats', 'canManagePaket', 'canCreateSoal', 'canUpdateSoal', 'canDeleteSoal'));
    }
}
