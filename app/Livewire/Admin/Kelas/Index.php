<?php

namespace App\Livewire\Admin\Kelas;

use App\Exports\KelasExport;
use App\Models\Kelas;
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

    public ?int $kelasId = null;

    public string $nama = '';

    public string $tingkat = '';

    public string $deskripsi = '';

    public string $wali_kelas_id = '';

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
            'nama' => ['required', 'string', 'max:100'],
            'tingkat' => ['nullable', 'string', 'max:20'],
            'deskripsi' => ['nullable', 'string'],
            'wali_kelas_id' => ['nullable', 'exists:users,id'],
        ];
    }

    protected function messages(): array
    {
        return [
            'nama.required' => 'Nama kelas wajib diisi.',
            'nama.max' => 'Nama kelas maksimal 100 karakter.',
        ];
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function openCreateModal()
    {
        $this->reset(['kelasId', 'nama', 'tingkat', 'deskripsi', 'wali_kelas_id']);
        $this->resetErrorBag();
        $this->isModalOpen = true;
    }

    public function edit(int $id)
    {
        $kelas = Kelas::findOrFail($id);
        $this->kelasId = $kelas->id;
        $this->nama = $kelas->nama;
        $this->tingkat = $kelas->tingkat ?? '';
        $this->deskripsi = $kelas->deskripsi ?? '';
        $this->wali_kelas_id = $kelas->wali_kelas_id ? (string) $kelas->wali_kelas_id : '';
        $this->resetErrorBag();
        $this->isModalOpen = true;
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->reset(['kelasId', 'nama', 'tingkat', 'deskripsi', 'wali_kelas_id']);
        $this->resetErrorBag();
    }

    public function save()
    {
        $this->validate();

        Kelas::updateOrCreate(
            ['id' => $this->kelasId],
            [
                'nama' => $this->nama,
                'tingkat' => $this->tingkat ?: null,
                'deskripsi' => $this->deskripsi ?: null,
                'wali_kelas_id' => $this->wali_kelas_id !== '' ? (int) $this->wali_kelas_id : null,
            ]
        );

        $action = $this->kelasId ? 'diperbarui' : 'ditambahkan';
        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Berhasil!',
            'message' => "Data kelas berhasil {$action}.",
        ]);

        $this->closeModal();
    }

    public function exportExcel()
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('data_master', 'read'), 403);

        return Excel::download(new KelasExport, 'data-kelas-'.date('Ymd-His').'.xlsx');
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
        ]);

        try {
            $rows = IOFactory::load($this->importFile->getRealPath())->getActiveSheet()->toArray(null, true, false, false);
        } catch (\Throwable $e) {
            $this->dispatch('swal:alert', ['type' => 'error', 'title' => 'Gagal Membaca File', 'message' => $e->getMessage()]);

            return;
        }

        if (count($rows) < 2) {
            $this->dispatch('swal:alert', ['type' => 'warning', 'title' => 'File Kosong', 'message' => 'Tidak ada baris data kelas di bawah header.']);

            return;
        }

        $headerMap = [];
        foreach ((array) ($rows[0] ?? []) as $idx => $h) {
            $key = str_replace([' ', '-', '.'], '_', strtolower(trim((string) ($h ?? ''))));
            if ($key !== '') {
                $headerMap[$key] = $idx;
            }
        }

        $namaIdx = $headerMap['nama'] ?? $headerMap['nama_kelas'] ?? $headerMap['kelas'] ?? null;
        $tingkatIdx = $headerMap['tingkat'] ?? $headerMap['level'] ?? null;
        $waliIdx = $headerMap['wali_email'] ?? $headerMap['email_wali'] ?? null;
        $deskIdx = $headerMap['deskripsi'] ?? $headerMap['keterangan'] ?? null;

        if ($namaIdx === null) {
            $this->dispatch('swal:alert', ['type' => 'error', 'title' => 'Header Tidak Sesuai', 'message' => 'File wajib memiliki kolom NAMA.']);

            return;
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use ($rows, $namaIdx, $tingkatIdx, $waliIdx, $deskIdx, &$created, &$updated, &$skipped): void {
            for ($i = 1; $i < count($rows); $i++) {
                $row = (array) $rows[$i];
                $nama = trim((string) ($row[$namaIdx] ?? ''));
                if ($nama === '') {
                    $skipped++;

                    continue;
                }

                $tingkat = $tingkatIdx !== null ? trim((string) ($row[$tingkatIdx] ?? '')) : '';
                $desk = $deskIdx !== null ? trim((string) ($row[$deskIdx] ?? '')) : '';
                $waliEmail = $waliIdx !== null ? trim((string) ($row[$waliIdx] ?? '')) : '';
                $waliId = $waliEmail !== '' ? User::where('email', $waliEmail)->value('id') : null;

                $existing = Kelas::whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])->first();
                if ($existing) {
                    $existing->update([
                        'tingkat' => $tingkat !== '' ? $tingkat : $existing->tingkat,
                        'deskripsi' => $desk !== '' ? $desk : $existing->deskripsi,
                        'wali_kelas_id' => $waliId ?? $existing->wali_kelas_id,
                    ]);
                    $updated++;
                } else {
                    Kelas::create([
                        'nama' => $nama,
                        'tingkat' => $tingkat !== '' ? $tingkat : null,
                        'deskripsi' => $desk !== '' ? $desk : null,
                        'wali_kelas_id' => $waliId,
                    ]);
                    $created++;
                }
            }
        });

        $this->closeImportModal();
        $this->resetPage();

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Import Data Kelas Selesai',
            'message' => "{$created} kelas baru, {$updated} diperbarui, {$skipped} baris kosong dilewati.",
        ]);
    }

    public function delete(int $id)
    {
        $kelas = Kelas::findOrFail($id);
        $nama = $kelas->nama;
        $kelas->delete();

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Terhapus!',
            'message' => "Kelas {$nama} berhasil dihapus.",
        ]);
    }

    #[Layout('layouts.admin')]
    #[Title('Data Kelas - CBT Admin')]
    public function render()
    {
        $kelasList = Kelas::with('waliKelas:id,name,nomor_induk,role')
            ->withCount('siswas')
            ->when($this->search, function ($query) {
                $query->where('nama', 'like', '%'.$this->search.'%')
                    ->orWhere('tingkat', 'like', '%'.$this->search.'%');
            })
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->paginate($this->perPage);

        $waliKelasOptions = User::whereIn('role', ['guru', 'wali_kelas'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'nomor_induk', 'role']);

        return view('livewire.admin.kelas.index', compact('kelasList', 'waliKelasOptions'));
    }
}
