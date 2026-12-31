<?php

namespace App\Livewire\Admin\GuruMapel;

use App\Exports\GuruMapelExport;
use App\Models\AuditLog;
use App\Models\GuruMapel;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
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

    public ?int $filterGuruId = null;

    public ?int $filterMapelId = null;

    public string $filterDuty = '';

    public bool $isModalOpen = false;

    public ?int $editingGuruId = null;

    public ?int $editingMapelId = null;

    public ?int $guru_id = null;

    public ?int $mata_pelajaran_id = null;

    /** @var array<int, int|string> */
    public array $selectedKelasIds = [];

    public bool $assignAllKelas = false;

    public bool $isImportModalOpen = false;

    /** @var TemporaryUploadedFile|null */
    public $importFile = null;

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('data_master', 'read'), 403, 'Peran Anda tidak memiliki izin mengakses Data Master.');
    }

    public function exportExcel()
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('data_master', 'read'), 403);

        return Excel::download(new GuruMapelExport, 'penugasan-guru-'.date('Ymd-His').'.xlsx');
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
            $this->dispatch('swal:alert', ['type' => 'warning', 'title' => 'File Kosong', 'message' => 'Tidak ada data penugasan di bawah header.']);

            return;
        }

        $headerMap = [];
        foreach ((array) ($rows[0] ?? []) as $idx => $h) {
            $key = str_replace([' ', '-', '.'], '_', strtolower(trim((string) ($h ?? ''))));
            if ($key !== '') {
                $headerMap[$key] = $idx;
            }
        }

        $emailIdx = $headerMap['guru_email'] ?? $headerMap['email_guru'] ?? $headerMap['email'] ?? null;
        $mapelIdx = $headerMap['mapel_kode'] ?? $headerMap['kode_mapel'] ?? $headerMap['mapel'] ?? null;
        $kelasIdx = $headerMap['kelas_nama'] ?? $headerMap['nama_kelas'] ?? $headerMap['kelas'] ?? null;

        if ($emailIdx === null || $mapelIdx === null) {
            $this->dispatch('swal:alert', ['type' => 'error', 'title' => 'Header Tidak Sesuai', 'message' => 'File wajib memiliki kolom GURU_EMAIL dan MAPEL_KODE.']);

            return;
        }

        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($rows, $emailIdx, $mapelIdx, $kelasIdx, &$created, &$skipped): void {
            for ($i = 1; $i < count($rows); $i++) {
                $row = (array) $rows[$i];
                $email = strtolower(trim((string) ($row[$emailIdx] ?? '')));
                $mapelKode = strtoupper(trim((string) ($row[$mapelIdx] ?? '')));
                $kelasNama = $kelasIdx !== null ? trim((string) ($row[$kelasIdx] ?? '*')) : '*';

                if ($email === '' || $mapelKode === '') {
                    $skipped++;

                    continue;
                }

                $guru = User::whereRaw('LOWER(email) = ?', [$email])->first();
                $mapel = MataPelajaran::whereRaw('UPPER(kode) = ?', [$mapelKode])->first();
                if (! $guru || ! $mapel) {
                    $skipped++;

                    continue;
                }

                $kelasId = null;
                if ($kelasNama !== '' && $kelasNama !== '*') {
                    $kelas = Kelas::whereRaw('LOWER(nama) = ?', [mb_strtolower($kelasNama)])->first();
                    if (! $kelas) {
                        $skipped++;

                        continue;
                    }
                    $kelasId = $kelas->id;
                }

                $exists = GuruMapel::where('guru_id', $guru->id)
                    ->where('mata_pelajaran_id', $mapel->id)
                    ->where('kelas_id', $kelasId)
                    ->exists();

                if (! $exists) {
                    GuruMapel::create([
                        'guru_id' => $guru->id,
                        'mata_pelajaran_id' => $mapel->id,
                        'kelas_id' => $kelasId,
                    ]);
                    $created++;
                }
            }
        });

        $this->closeImportModal();
        $this->resetPage();

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Import Penugasan Selesai',
            'message' => "{$created} penugasan baru ditambahkan, {$skipped} baris tidak cocok/kosong dilewati.",
        ]);
    }

    public bool $can_manage_central_exam = false;

    public bool $can_access_all_mapel = false;

    public ?int $quickCoordinatorGuruId = null;

    public ?int $quickDutyGuruId = null;

    public string $quickDutyKey = 'is_waka_akademik';

    public bool $is_kepala_sekolah = false;

    public bool $is_waka_akademik = false;

    public bool $is_waka_kesiswaan = false;

    public bool $is_panitia_pemilos = false;

    /**
     * @var array<string, string>
     */
    public const STRUCTURAL_DUTY_OPTIONS = [
        'is_kepala_sekolah' => 'Kepala Sekolah',
        'is_waka_akademik' => 'Waka Akademik',
        'is_waka_kesiswaan' => 'Waka Kesiswaan',
        'is_panitia_pemilos' => 'Panitia Pemilos',
    ];

    protected function rules(): array
    {
        return [
            'guru_id' => ['required', 'exists:users,id'],
            'mata_pelajaran_id' => ['required', 'exists:mata_pelajaran,id'],
            'assignAllKelas' => ['boolean'],
            'selectedKelasIds' => ['array'],
            'selectedKelasIds.*' => ['integer', 'exists:kelas,id'],
        ];
    }

    protected function messages(): array
    {
        return [
            'guru_id.required' => 'Guru pengampu wajib dipilih.',
            'mata_pelajaran_id.required' => 'Mata pelajaran wajib dipilih.',
        ];
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterGuruId(): void
    {
        $this->resetPage();
    }

    public function updatingFilterMapelId(): void
    {
        $this->resetPage();
    }

    public function updatingFilterDuty(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->reset(['editingGuruId', 'editingMapelId', 'guru_id', 'mata_pelajaran_id', 'selectedKelasIds', 'assignAllKelas', 'can_manage_central_exam', 'can_access_all_mapel', 'is_kepala_sekolah', 'is_waka_akademik', 'is_waka_kesiswaan', 'is_panitia_pemilos']);
        $this->resetErrorBag();
        $this->isModalOpen = true;
    }

    public function openEditGroup(int $guruId, int $mapelId): void
    {
        $rows = GuruMapel::where('guru_id', $guruId)
            ->where('mata_pelajaran_id', $mapelId)
            ->get();

        $guru = User::find($guruId);

        $this->editingGuruId = $guruId;
        $this->editingMapelId = $mapelId;
        $this->guru_id = $guruId;
        $this->mata_pelajaran_id = $mapelId;
        $this->assignAllKelas = $rows->contains(fn ($r): bool => $r->kelas_id === null);
        $this->selectedKelasIds = $this->assignAllKelas
            ? []
            : $rows->pluck('kelas_id')->filter()->map(fn ($id) => (int) $id)->values()->all();
        $this->can_manage_central_exam = (bool) ($guru?->can_manage_central_exam ?? false);
        $this->can_access_all_mapel = (bool) ($guru?->can_access_all_mapel ?? false);
        $this->is_kepala_sekolah = (bool) ($guru?->is_kepala_sekolah ?? false);
        $this->is_waka_akademik = (bool) ($guru?->is_waka_akademik ?? false);
        $this->is_waka_kesiswaan = (bool) ($guru?->is_waka_kesiswaan ?? false);
        $this->is_panitia_pemilos = (bool) ($guru?->is_panitia_pemilos ?? false);

        $this->resetErrorBag();
        $this->isModalOpen = true;
    }

    public function closeModal(): void
    {
        $this->isModalOpen = false;
        $this->reset(['editingGuruId', 'editingMapelId', 'guru_id', 'mata_pelajaran_id', 'selectedKelasIds', 'assignAllKelas', 'can_manage_central_exam', 'can_access_all_mapel', 'is_kepala_sekolah', 'is_waka_akademik', 'is_waka_kesiswaan', 'is_panitia_pemilos']);
        $this->resetErrorBag();
    }

    public function selectAllKelasInForm(): void
    {
        $this->assignAllKelas = false;
        $this->selectedKelasIds = Kelas::orderBy('tingkat')->orderBy('nama')->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    public function clearSelectedKelasInForm(): void
    {
        $this->assignAllKelas = false;
        $this->selectedKelasIds = [];
    }

    public function save(): void
    {
        $this->validate();

        $kelasIds = array_values(array_unique(array_map('intval', $this->selectedKelasIds)));
        if (! $this->assignAllKelas && empty($kelasIds)) {
            $this->addError('selectedKelasIds', 'Pilih minimal satu kelas atau centang Semua Kelas.');

            return;
        }

        DB::transaction(function () use ($kelasIds): void {
            if ($this->editingGuruId && $this->editingMapelId) {
                GuruMapel::where('guru_id', $this->editingGuruId)
                    ->where('mata_pelajaran_id', $this->editingMapelId)
                    ->delete();
            }

            if ($this->assignAllKelas) {
                GuruMapel::where('guru_id', $this->guru_id)
                    ->where('mata_pelajaran_id', $this->mata_pelajaran_id)
                    ->delete();

                GuruMapel::create([
                    'guru_id' => $this->guru_id,
                    'mata_pelajaran_id' => $this->mata_pelajaran_id,
                    'kelas_id' => null,
                ]);
            } else {
                GuruMapel::where('guru_id', $this->guru_id)
                    ->where('mata_pelajaran_id', $this->mata_pelajaran_id)
                    ->whereNull('kelas_id')
                    ->delete();

                foreach ($kelasIds as $kelasId) {
                    GuruMapel::firstOrCreate([
                        'guru_id' => $this->guru_id,
                        'mata_pelajaran_id' => $this->mata_pelajaran_id,
                        'kelas_id' => $kelasId,
                    ]);
                }
            }

            User::where('id', $this->guru_id)
                ->where('role', 'guru')
                ->update([
                    'can_access_all_mapel' => $this->can_access_all_mapel,
                    'can_manage_central_exam' => $this->can_manage_central_exam || $this->can_access_all_mapel,
                    'is_kepala_sekolah' => $this->is_kepala_sekolah,
                    'is_waka_akademik' => $this->is_waka_akademik,
                    'is_waka_kesiswaan' => $this->is_waka_kesiswaan,
                    'is_panitia_pemilos' => $this->is_panitia_pemilos,
                ]);
        });

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Berhasil!',
            'message' => 'Penugasan guru berhasil disimpan.',
        ]);

        $this->closeModal();
    }

    public function removeKelas(int $assignmentId): void
    {
        GuruMapel::findOrFail($assignmentId)->delete();

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Kelas Dihapus',
            'message' => 'Kelas berhasil dilepas dari penugasan guru.',
        ]);
    }

    public function toggleCentralExam(int $guruId): void
    {
        $guru = User::where('role', 'guru')->findOrFail($guruId);
        $next = ! (bool) $guru->can_manage_central_exam;
        $guru->update([
            'can_manage_central_exam' => $next,
            'can_access_all_mapel' => $next ? $guru->can_access_all_mapel : false,
        ]);

        AuditLog::record(
            $next ? 'duty.koordinator_mgmp_assigned' : 'duty.koordinator_mgmp_revoked',
            ($next ? 'Menunjuk ' : 'Mencabut izin Koordinator MGMP dari ').$guru->name,
            'users',
            $guru->id
        );

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Tugas Guru Diperbarui',
            'message' => $next
                ? "{$guru->name} kini ditunjuk sebagai Koordinator MGMP / Ujian Bersama."
                : "Izin Ujian Bersama untuk {$guru->name} dinonaktifkan.",
        ]);
    }

    public function appointMainCoordinator(): void
    {
        if (! $this->quickCoordinatorGuruId) {
            return;
        }

        $guru = User::where('role', 'guru')->findOrFail($this->quickCoordinatorGuruId);
        $guru->update([
            'can_access_all_mapel' => true,
            'can_manage_central_exam' => true,
        ]);

        AuditLog::record(
            'duty.koordinator_utama_assigned',
            "Menetapkan {$guru->name} sebagai Koordinator Utama (Semua Mapel & Jenjang)",
            'users',
            $guru->id
        );

        $this->quickCoordinatorGuruId = null;

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Koordinator Utama Ditetapkan',
            'message' => "{$guru->name} kini memiliki akses buat & upload bank soal untuk semua mapel dan jenjang.",
        ]);
    }

    public function revokeMainCoordinator(int $guruId): void
    {
        $guru = User::where('role', 'guru')->findOrFail($guruId);
        $guru->update(['can_access_all_mapel' => false]);

        AuditLog::record(
            'duty.koordinator_utama_revoked',
            "Mencabut akses Koordinator Utama dari {$guru->name}",
            'users',
            $guru->id
        );

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Akses Semua Mapel Dicabut',
            'message' => "{$guru->name} tidak lagi menjadi Koordinator Semua Mapel.",
        ]);
    }

    public function assignStructuralDuty(): void
    {
        if (! $this->quickDutyGuruId || ! array_key_exists($this->quickDutyKey, self::STRUCTURAL_DUTY_OPTIONS)) {
            return;
        }

        $guru = User::where('role', 'guru')->findOrFail($this->quickDutyGuruId);
        $guru->update([$this->quickDutyKey => true]);
        $label = self::STRUCTURAL_DUTY_OPTIONS[$this->quickDutyKey];

        AuditLog::record(
            'duty.tugas_tambahan_assigned',
            "Menetapkan tugas tambahan {$label} kepada {$guru->name}",
            'users',
            $guru->id,
            ['duty' => $this->quickDutyKey, 'label' => $label]
        );

        $this->quickDutyGuruId = null;

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Tugas Tambahan Ditetapkan',
            'message' => "{$guru->name} kini merangkap tugas sebagai {$label} sekaligus Guru Mapel.",
        ]);
    }

    public function revokeStructuralDuty(int $guruId, string $dutyKey): void
    {
        if (! array_key_exists($dutyKey, self::STRUCTURAL_DUTY_OPTIONS)) {
            return;
        }

        $guru = User::where('role', 'guru')->findOrFail($guruId);
        $guru->update([$dutyKey => false]);
        $label = self::STRUCTURAL_DUTY_OPTIONS[$dutyKey];

        AuditLog::record(
            'duty.tugas_tambahan_revoked',
            "Mencabut tugas tambahan {$label} dari {$guru->name}",
            'users',
            $guru->id,
            ['duty' => $dutyKey, 'label' => $label]
        );

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Tugas Tambahan Dicabut',
            'message' => "Tugas {$label} untuk {$guru->name} telah dicabut.",
        ]);
    }

    public function deleteGroup(int $guruId, int $mapelId): void
    {
        GuruMapel::where('guru_id', $guruId)
            ->where('mata_pelajaran_id', $mapelId)
            ->delete();

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Terhapus!',
            'message' => 'Penugasan guru untuk mata pelajaran ini berhasil dihapus.',
        ]);
    }

    #[Layout('layouts.admin')]
    #[Title('Penugasan Guru - CBT Admin')]
    public function render()
    {
        $gurus = User::where('role', 'guru')->where('is_active', true)->orderBy('name')->get();

        return view('livewire.admin.guru-mapel.index', [
            'assignments' => $this->buildAssignmentsPaginator(),
            'gurus' => $gurus,
            'mainCoordinators' => $gurus->where('can_access_all_mapel', true)->values(),
            'dutyOptions' => self::STRUCTURAL_DUTY_OPTIONS,
            'structuralOfficers' => $gurus->filter(fn (User $g): bool => $g->structuralDutyLabels() !== [])->values(),
            'mapels' => MataPelajaran::where('is_active', true)->orderBy('nama')->get(),
            'kelasList' => Kelas::orderBy('tingkat')->orderBy('nama')->get(),
        ]);
    }

    private function buildAssignmentsPaginator(): LengthAwarePaginator
    {
        $allRows = GuruMapel::with(['guru', 'mataPelajaran', 'kelas'])
            ->when($this->filterGuruId, fn ($q) => $q->where('guru_id', $this->filterGuruId))
            ->when($this->filterMapelId, fn ($q) => $q->where('mata_pelajaran_id', $this->filterMapelId))
            ->when($this->filterDuty !== '', function ($q): void {
                $duty = $this->filterDuty;
                $allowedDutyCols = [
                    'is_kepala_sekolah',
                    'is_waka_akademik',
                    'is_waka_kesiswaan',
                    'is_panitia_pemilos',
                    'is_bk',
                    'is_sekretaris_akademik',
                    'is_anggota_kesiswaan',
                    'can_access_all_mapel',
                    'can_manage_central_exam',
                ];
                if (in_array($duty, $allowedDutyCols, true)) {
                    $q->whereHas('guru', fn ($gq) => $gq->where($duty, true));
                }
            })
            ->when($this->search, function ($query): void {
                $query->where(function ($sub): void {
                    $sub->whereHas('guru', fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
                        ->orWhereHas('mataPelajaran', fn ($q) => $q->where('nama', 'like', '%'.$this->search.'%'));
                });
            })
            ->get();

        $grouped = $allRows
            ->groupBy(fn (GuruMapel $item): string => $item->guru_id.'-'.$item->mata_pelajaran_id)
            ->map(function ($items) {
                $first = $items->first();
                $sortedItems = $items->sortBy(fn (GuruMapel $i): string => sprintf('%03d-%s', $i->kelas?->tingkat ?? 0, $i->kelas?->nama ?? ''))->values();

                return (object) [
                    'guru_id' => $first->guru_id,
                    'mata_pelajaran_id' => $first->mata_pelajaran_id,
                    'guru' => $first->guru,
                    'mataPelajaran' => $first->mataPelajaran,
                    'is_all_kelas' => $items->contains(fn (GuruMapel $i): bool => $i->kelas_id === null),
                    'items' => $sortedItems,
                    'latest_id' => $items->max('id'),
                ];
            })
            ->sortBy(fn (object $g): string => strtolower((string) ($g->guru?->name ?? '')).'|'.strtolower((string) ($g->mataPelajaran?->nama ?? '')))
            ->values();

        $perPage = 10;
        $currentPage = $this->getPage();

        return new LengthAwarePaginator(
            $grouped->slice(($currentPage - 1) * $perPage, $perPage)->values(),
            $grouped->count(),
            $perPage,
            $currentPage,
            ['path' => request()->url(), 'pageName' => 'page']
        );
    }
}
