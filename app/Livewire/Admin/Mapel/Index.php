<?php

namespace App\Livewire\Admin\Mapel;

use App\Exports\MataPelajaranExport;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;

class Index extends Component
{
    use WithFileUploads;
    use WithPagination;

    public string $search = '';

    public int $perPage = 10;

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, [10, 15, 25, 50, 100], true)) {
            $this->perPage = 10;
        }
        $this->resetPage();
    }

    public bool $isModalOpen = false;

    public ?int $mapelId = null;

    public string $kode = '';

    public string $nama = '';

    public string $agama = '';

    public string $deskripsi = '';

    // Modal Import Excel Mata Pelajaran
    public bool $isImportModalOpen = false;

    /** @var TemporaryUploadedFile|null */
    public $importFile = null;

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('data_master', 'read'), 403, 'Peran Anda tidak memiliki izin mengakses Data Master.');
    }

    protected function rules(): array
    {
        return [
            'kode' => ['required', 'string', 'max:30', 'unique:mata_pelajaran,kode,'.$this->mapelId],
            'nama' => ['required', 'string', 'max:100'],
            'agama' => ['nullable', 'in:'.implode(',', User::AGAMA_OPTIONS)],
            'deskripsi' => ['nullable', 'string'],
        ];
    }

    protected function messages(): array
    {
        return [
            'kode.required' => 'Kode mata pelajaran wajib diisi.',
            'kode.unique' => 'Kode mata pelajaran sudah digunakan.',
            'nama.required' => 'Nama mata pelajaran wajib diisi.',
        ];
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function openCreateModal()
    {
        $this->reset(['mapelId', 'kode', 'nama', 'agama', 'deskripsi']);
        $this->resetErrorBag();
        $this->isModalOpen = true;
    }

    public function edit(int $id)
    {
        $mapel = MataPelajaran::findOrFail($id);
        $this->mapelId = $mapel->id;
        $this->kode = $mapel->kode;
        $this->nama = $mapel->nama;
        $this->agama = (string) ($mapel->agama ?? '');
        $this->deskripsi = $mapel->deskripsi ?? '';
        $this->resetErrorBag();
        $this->isModalOpen = true;
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->reset(['mapelId', 'kode', 'nama', 'agama', 'deskripsi']);
        $this->resetErrorBag();
    }

    public function save()
    {
        $this->validate();

        MataPelajaran::updateOrCreate(
            ['id' => $this->mapelId],
            [
                'kode' => strtoupper(trim($this->kode)),
                'nama' => $this->nama,
                'agama' => $this->agama !== '' ? $this->agama : null,
                'deskripsi' => $this->deskripsi ?: null,
            ]
        );

        $action = $this->mapelId ? 'diperbarui' : 'ditambahkan';
        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Berhasil!',
            'message' => "Mata pelajaran berhasil {$action}.",
        ]);

        $this->closeModal();
    }

    public function exportExcel()
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('data_master', 'read'), 403);

        return Excel::download(new MataPelajaranExport, 'mata-pelajaran-'.date('Ymd-His').'.xlsx');
    }

    public function openImportModal(): void
    {
        $this->importFile = null;
        $this->resetValidation('importFile');
        $this->isImportModalOpen = true;
    }

    public function closeImportModal(): void
    {
        $this->isImportModalOpen = false;
        $this->importFile = null;
        $this->resetValidation('importFile');
    }

    public function importExcel(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('data_master', 'create'), 403);

        $this->validate([
            'importFile' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ], [
            'importFile.required' => 'Pilih file Excel terlebih dahulu.',
            'importFile.mimes' => 'Format file harus .xlsx, .xls, atau .csv.',
            'importFile.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        try {
            $spreadsheet = IOFactory::load($this->importFile->getRealPath());
            $rows = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);
        } catch (\Throwable $e) {
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Gagal Membaca File',
                'message' => 'Pastikan file Excel valid dan tidak rusak: '.$e->getMessage(),
            ]);

            return;
        }

        if (count($rows) < 2) {
            $this->dispatch('swal:alert', [
                'type' => 'warning',
                'title' => 'File Kosong',
                'message' => 'Tidak ada baris data mata pelajaran di bawah header.',
            ]);

            return;
        }

        $headerMap = [];
        foreach ((array) ($rows[0] ?? []) as $idx => $rawHeader) {
            $key = strtolower(trim((string) ($rawHeader ?? '')));
            $key = str_replace([' ', '-', '.'], '_', $key);
            if ($key !== '') {
                $headerMap[$key] = $idx;
            }
        }

        $kodeIdx = $headerMap['kode'] ?? $headerMap['kode_mapel'] ?? null;
        $namaIdx = $headerMap['nama'] ?? $headerMap['nama_mapel'] ?? $headerMap['mata_pelajaran'] ?? null;
        $agamaIdx = $headerMap['agama'] ?? null;
        $deskripsiIdx = $headerMap['deskripsi'] ?? $headerMap['keterangan'] ?? null;
        $activeIdx = $headerMap['is_active'] ?? $headerMap['aktif'] ?? $headerMap['status'] ?? null;

        if ($kodeIdx === null || $namaIdx === null) {
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Header Tidak Sesuai',
                'message' => 'File harus memiliki kolom KODE dan NAMA. Unduh template lewat tombol Export Excel.',
            ]);

            return;
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use ($rows, $kodeIdx, $namaIdx, $agamaIdx, $deskripsiIdx, $activeIdx, &$created, &$updated, &$skipped): void {
            for ($i = 1; $i < count($rows); $i++) {
                $row = (array) $rows[$i];
                $kode = strtoupper(trim((string) ($row[$kodeIdx] ?? '')));
                $nama = trim((string) ($row[$namaIdx] ?? ''));

                if ($kode === '' || $nama === '') {
                    $skipped++;

                    continue;
                }

                $rawAgama = $agamaIdx !== null ? trim((string) ($row[$agamaIdx] ?? '')) : '';
                $agama = $rawAgama !== '' ? User::normalizeAgama($rawAgama) : null;
                $deskripsi = $deskripsiIdx !== null ? trim((string) ($row[$deskripsiIdx] ?? '')) : '';
                $isActive = true;
                if ($activeIdx !== null && trim((string) ($row[$activeIdx] ?? '')) !== '') {
                    $rawStatus = strtolower(trim((string) $row[$activeIdx]));
                    $isActive = ! in_array($rawStatus, ['0', 'false', 'tidak', 'nonaktif', 'no'], true);
                }

                $existing = MataPelajaran::where('kode', $kode)->first();
                if ($existing) {
                    $existing->update([
                        'nama' => $nama,
                        'agama' => $agama,
                        'deskripsi' => $deskripsi !== '' ? $deskripsi : $existing->deskripsi,
                        'is_active' => $isActive,
                    ]);
                    $updated++;
                } else {
                    MataPelajaran::create([
                        'kode' => $kode,
                        'nama' => $nama,
                        'agama' => $agama,
                        'deskripsi' => $deskripsi !== '' ? $deskripsi : null,
                        'is_active' => $isActive,
                    ]);
                    $created++;
                }
            }
        });

        $this->closeImportModal();
        $this->resetPage();

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Import Mata Pelajaran Selesai',
            'message' => "{$created} mapel baru ditambahkan, {$updated} mapel diperbarui (kode sama), {$skipped} baris kosong dilewati.",
        ]);
    }

    public function delete(int $id)
    {
        $mapel = MataPelajaran::findOrFail($id);
        $nama = $mapel->nama;
        $mapel->delete();

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Terhapus!',
            'message' => "Mata pelajaran {$nama} berhasil dihapus.",
        ]);
    }

    #[Layout('layouts.admin')]
    #[Title('Mata Pelajaran - CBT Admin')]
    public function render()
    {
        $mapelList = MataPelajaran::withCount(['gurus', 'soals'])
            ->when($this->search, function ($query) {
                $query->where('nama', 'like', '%'.$this->search.'%')
                    ->orWhere('kode', 'like', '%'.$this->search.'%');
            })
            ->orderBy('nama')
            ->paginate($this->perPage);

        return view('livewire.admin.mapel.index', compact('mapelList'));
    }
}
