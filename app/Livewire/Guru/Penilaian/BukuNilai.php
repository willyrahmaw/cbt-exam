<?php

namespace App\Livewire\Guru\Penilaian;

use App\Models\AuditLog;
use App\Models\CbtSetting;
use App\Models\GradeAuditLog;
use App\Models\Gradebook;
use App\Models\GuruMapel;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Ujian;
use App\Models\User;
use App\Services\GradebookCalculatorService;
use App\Services\GradebookExcelSyncService;
use App\Services\GradeLockService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class BukuNilai extends Component
{
    use AuthorizesRequests;
    use WithFileUploads;

    public ?int $mataPelajaranId = null;

    public ?int $kelasId = null;

    public string $semester = '1(Ganjil)';

    public string $tahunPelajaran = '2026/2027';

    public string $targetAgama = '';

    public string $kktp = '(66 - 85) %';

    public string $kepalaSekolah = '';

    public string $namaGuru = '';

    public string $tempatTanggal = '';

    public ?int $gradebookId = null;

    public bool $isMapelLocked = false;

    public string $visibleRange = '1-4'; // '1-4' | '5-8' | 'all' | 'sas'

    public string $search = '';

    // Modal Riwayat Revisi Nilai (Read-Only)
    public bool $isRevisionModalOpen = false;

    public string $revisionReason = '';

    /**
     * State input draft untuk semua siswa pada buku nilai aktif (disimpan ke DB saat klik Simpan).
     *
     * @var array<int, array<string, mixed>>
     */
    public array $entries = [];

    public bool $hasUnsavedChanges = false;

    /** @var array<string, array<string, mixed>> */
    public array $pendingUjianMap = [];

    // Modal Tarik Nilai CBT
    public bool $isPullModalOpen = false;

    public string $pullSlot = 's1';

    public ?int $pullUjianId = null;

    public string $pullStrategy = 'highest'; // 'highest' | 'latest'

    public bool $pullOverwriteManual = true;

    // Modal Paste Kolom PBT
    public bool $isPasteModalOpen = false;

    public string $pasteField = 's1.ttls';

    public string $pasteText = '';

    // Modal Copy Siap Paste e-Rapor
    public bool $isEraporModalOpen = false;

    public string $eraporCopyMode = 'nilai_only'; // 'nilai_only' | 'full_tsv'

    // Modal Import Excel (Field-Level Protection)
    public bool $isImportModalOpen = false;

    /** @var TemporaryUploadedFile|null */
    public $importFile = null;

    public bool $importIncludeSasTes = true;

    public bool $importIncludeSasNonTes = false;

    public bool $importIncludeSumatif = false;

    public string $importConflictMode = 'fill_empty'; // 'fill_empty' | 'overwrite'

    /** @var array<string, mixed>|null */
    public ?array $importPreview = null;

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('koreksi_nilai', 'read'), 403, 'Peran Anda tidak memiliki izin melihat Buku Nilai.');
        $defaultYear = (string) CbtSetting::get('academic_year', '2026/2027');
        $rawSemester = strtolower((string) CbtSetting::get('semester', 'Ganjil'));

        $this->tahunPelajaran = $defaultYear !== '' ? $defaultYear : '2026/2027';
        $this->semester = str_contains($rawSemester, 'genap') || $rawSemester === '2'
            ? '2(Genap)'
            : '1(Ganjil)';
        $this->kepalaSekolah = (string) CbtSetting::get('headmaster_name', 'Kepala Sekolah');
        $this->namaGuru = $user?->name ?? 'Guru Mata Pelajaran';
        $defaultTempatTtd = (string) (CbtSetting::get('school_tempat_ttd', '') ?: (CbtSetting::get('school_kabupaten', '') ?: 'Wonosari'));
        $this->tempatTanggal = $defaultTempatTtd.', '.date('d F Y');

        $assignedMapels = $user->isAdmin() ? collect() : $this->assignedMapelsForGuru((int) Auth::id());
        if ($assignedMapels->isNotEmpty()) {
            $this->mataPelajaranId = $assignedMapels->first()->id;
            $this->isMapelLocked = $assignedMapels->count() === 1;
            $assignedKelasId = GuruMapel::where('guru_id', Auth::id())
                ->where('mata_pelajaran_id', $this->mataPelajaranId)
                ->whereNotNull('kelas_id')
                ->value('kelas_id');
            $this->kelasId = $assignedKelasId ?: Kelas::orderBy('tingkat')->orderBy('nama')->value('id');
        } else {
            $this->isMapelLocked = false;
            $this->mataPelajaranId = MataPelajaran::where('is_active', true)->orderBy('nama')->value('id');
            $this->kelasId = Kelas::orderBy('tingkat')->orderBy('nama')->value('id');
        }

        $this->syncGradebookContext();
    }

    public function updatedMataPelajaranId(): void
    {
        $this->syncGradebookContext();
    }

    public function updatedKelasId(): void
    {
        $this->syncGradebookContext();
    }

    public function updatedSemester(): void
    {
        $this->syncGradebookContext();
    }

    public function updatedTahunPelajaran(): void
    {
        $this->syncGradebookContext();
    }

    public function saveMetadata(): void
    {
        if (! $this->gradebookId) {
            return;
        }

        $gradebook = Gradebook::findOrFail($this->gradebookId);
        $this->authorize('manage', $gradebook);
        if ($gradebook->is_locked) {
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Nilai Terkunci',
                'message' => 'Buku nilai ini sedang dikunci oleh Waka Akademik/Admin. Perubahan tidak dapat disimpan.',
            ]);

            return;
        }

        $gradebook->update([
            'kktp' => trim($this->kktp) !== '' ? trim($this->kktp) : '(66 - 85) %',
            'kepala_sekolah' => trim($this->kepalaSekolah) !== '' ? trim($this->kepalaSekolah) : null,
            'nama_guru' => trim($this->namaGuru) !== '' ? trim($this->namaGuru) : null,
            'tempat_tanggal' => trim($this->tempatTanggal) !== '' ? trim($this->tempatTanggal) : null,
        ]);

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Pengaturan Buku Nilai Disimpan',
            'message' => 'KKTP dan identitas kop/tanda tangan berhasil diperbarui.',
        ]);
    }

    public function saveAll(GradebookCalculatorService $calculator, GradeLockService $lockService): void
    {
        if (! $this->gradebookId) {
            return;
        }

        $gradebook = Gradebook::findOrFail($this->gradebookId);
        $this->authorize('manage', $gradebook);
        if ($gradebook->is_locked) {
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Nilai Terkunci',
                'message' => 'Buku nilai ini telah dikunci pasca rapat pleno. Hubungi Admin/Waka Akademik untuk membuka kunci sementara.',
            ]);

            return;
        }

        /** @var User|null $actor */
        $actor = Auth::user();
        $reason = trim($this->revisionReason);
        if ($gradebook->was_reopened && $reason === '') {
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Alasan Revisi Wajib Diisi',
                'message' => 'Buku nilai ini dibuka kembali setelah dikunci. Mohon isi alasan revisi sebelum menyimpan perubahan.',
            ]);

            return;
        }

        $changedCount = 0;

        DB::transaction(function () use ($gradebook, $calculator, $lockService, $actor, $reason, &$changedCount): void {
            $existingEntries = $gradebook->entries()->get()->keyBy('siswa_id');

            foreach ($this->entries as $siswaId => $state) {
                $existing = $existingEntries->get((int) $siswaId);
                $beforeSnapshot = $lockService->snapshotEntry($existing);
                $sumatifs = (array) ($state['sumatifs'] ?? []);
                $rowChanged = $existing === null;

                // Jika sel Ttls diubah nilainya secara manual dari nilai sebelumnya yang berasal dari CBT, tandai manual
                if ($existing) {
                    $oldSumatifs = (array) ($existing->sumatif_data ?? []);
                    for ($i = 1; $i <= GradebookCalculatorService::SUMATIF_SLOTS; $i++) {
                        $slotKey = (string) $i;
                        $newTtls = $calculator->sanitizeScore($sumatifs[$slotKey]['ttls'] ?? null);
                        $oldTtls = $calculator->sanitizeScore($oldSumatifs[$slotKey]['ttls'] ?? null);
                        if ($newTtls !== $oldTtls) {
                            $rowChanged = true;
                            if (! isset($this->pendingUjianMap["s{$i}"])) {
                                $sumatifs[$slotKey]['source'] = 'manual';
                            }
                        }
                    }

                    $newSasTtls = $calculator->sanitizeScore($state['sas_tes_ttls'] ?? null);
                    $oldSasTtls = $calculator->sanitizeScore($existing->sas_tes_ttls);
                    if ($newSasTtls !== $oldSasTtls) {
                        $rowChanged = true;
                        if (! isset($this->pendingUjianMap['sas_tes'])) {
                            $state['sas_tes_source'] = 'manual';
                        }
                    }
                }

                if ($rowChanged) {
                    $changedCount++;
                }

                $savedEntry = $calculator->upsertStudentEntry(
                    $gradebook,
                    (int) $siswaId,
                    $sumatifs,
                    $calculator->sanitizeScore($state['sas_nontes_prkt'] ?? null),
                    $calculator->sanitizeScore($state['sas_nontes_rp'] ?? null),
                    $calculator->sanitizeScore($state['sas_tes_ttls'] ?? null),
                    $calculator->sanitizeScore($state['sas_tes_rp'] ?? null),
                    (string) ($state['sas_tes_source'] ?? 'manual')
                );

                $loggedChanges = $lockService->recordEntryChanges($gradebook, $savedEntry, $beforeSnapshot, $actor, $reason);
                if ($loggedChanges > 0 && ! $rowChanged) {
                    $changedCount++;
                }
            }

            if (! empty($this->pendingUjianMap)) {
                $mergedMap = array_merge((array) ($gradebook->sumatif_ujian_map ?? []), $this->pendingUjianMap);
                $gradebook->update(['sumatif_ujian_map' => $mergedMap]);
            }
        });

        if ($changedCount > 0) {
            AuditLog::record(
                'nilai.buku_nilai_updated',
                "Memperbarui {$changedCount} baris nilai pada Buku Nilai (Kelas ".($gradebook->kelas?->nama ?? '-').', Mapel '.($gradebook->mataPelajaran?->nama ?? '-').')',
                'gradebooks',
                $gradebook->id,
                ['updated_students' => $changedCount, 'semester' => $gradebook->semester, 'tahun_pelajaran' => $gradebook->tahun_pelajaran, 'reason' => $reason !== '' ? $reason : null]
            );
        }

        $this->pendingUjianMap = [];
        $this->hasUnsavedChanges = false;
        $this->revisionReason = '';
        $this->loadEntriesState();

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Nilai Berhasil Disimpan',
            'message' => 'Seluruh perubahan nilai pada buku nilai telah tersimpan ke database.',
        ]);
    }

    public function openRevisionModal(): void
    {
        $this->isRevisionModalOpen = true;
    }

    public function closeRevisionModal(): void
    {
        $this->isRevisionModalOpen = false;
    }

    public function discardChanges(): void
    {
        $this->pendingUjianMap = [];
        $this->hasUnsavedChanges = false;
        $this->loadEntriesState();
    }

    public function setDraftCell(int $siswaId, string $field, mixed $value, GradebookCalculatorService $calculator): void
    {
        if ($this->gradebookId && Gradebook::whereKey($this->gradebookId)->value('is_locked')) {
            return;
        }
        $cleanVal = $calculator->sanitizeScore($value);
        $state = $this->entries[$siswaId] ?? $this->emptyStudentState();

        if (preg_match('/^s([1-8])\.(ttls|rp|tgs)$/', $field, $m)) {
            $slotKey = $m[1];
            $colKey = $m[2];
            $state['sumatifs'][$slotKey][$colKey] = $cleanVal;
            if ($colKey === 'ttls') {
                $state['sumatifs'][$slotKey]['source'] = 'manual';
            }
        } elseif (in_array($field, ['sas_nontes_prkt', 'sas_nontes_rp', 'sas_tes_ttls', 'sas_tes_rp'], true)) {
            $state[$field] = $cleanVal;
            if ($field === 'sas_tes_ttls') {
                $state['sas_tes_source'] = 'manual';
            }
        } else {
            return;
        }

        $this->entries[$siswaId] = $state;
        $this->hasUnsavedChanges = true;
    }

    public function openPullModal(string $slotKey): void
    {
        $this->pullSlot = $slotKey;
        $this->pullUjianId = Ujian::accessibleForGuru(Auth::user())
            ->when($this->mataPelajaranId, fn ($q) => $q->where('mata_pelajaran_id', $this->mataPelajaranId))
            ->latest('id')
            ->value('id');

        $this->isPullModalOpen = true;
    }

    public function closePullModal(): void
    {
        $this->isPullModalOpen = false;
    }

    public function executePullFromCbt(GradebookCalculatorService $calculator): void
    {
        if (! $this->gradebookId || ! $this->pullUjianId) {
            return;
        }

        $gradebook = Gradebook::findOrFail($this->gradebookId);
        $this->authorize('manage', $gradebook);

        $ujian = Ujian::findOrFail($this->pullUjianId);
        $this->authorize('view', $ujian);

        $scoreByUser = $calculator->resolveScoresByUjian($gradebook, $ujian, $this->pullStrategy);
        $updated = 0;

        foreach ($scoreByUser as $siswaId => $score) {
            $state = $this->entries[$siswaId] ?? $this->emptyStudentState();

            if ($this->pullSlot === 'sas_tes') {
                $hasManual = $state['sas_tes_ttls'] !== null && ($state['sas_tes_source'] ?? 'manual') === 'manual';
                if (! $this->pullOverwriteManual && $hasManual) {
                    continue;
                }
                $state['sas_tes_ttls'] = $score;
                $state['sas_tes_source'] = 'cbt';
            } else {
                $slotNum = (int) str_replace('s', '', $this->pullSlot);
                if ($slotNum < 1 || $slotNum > GradebookCalculatorService::SUMATIF_SLOTS) {
                    continue;
                }
                $slotKey = (string) $slotNum;
                $currentSlot = (array) ($state['sumatifs'][$slotKey] ?? []);
                $hasManual = array_key_exists('ttls', $currentSlot)
                    && $currentSlot['ttls'] !== null
                    && ($currentSlot['source'] ?? 'manual') === 'manual';

                if (! $this->pullOverwriteManual && $hasManual) {
                    continue;
                }

                $state['sumatifs'][$slotKey]['ttls'] = $score;
                $state['sumatifs'][$slotKey]['source'] = 'cbt';
            }

            $this->entries[$siswaId] = $state;
            $updated++;
        }

        if ($updated > 0) {
            $this->pendingUjianMap[$this->pullSlot] = [
                'ujian_id' => $ujian->id,
                'ujian_judul' => $ujian->judul,
                'synced_at' => now()->toDateTimeString(),
            ];
            $this->hasUnsavedChanges = true;
        }

        $this->closePullModal();

        $slotLabel = $this->pullSlot === 'sas_tes'
            ? 'SAS Tes Tulis'
            : 'Sumatif '.str_replace('s', '', $this->pullSlot).' (Ttls)';

        $this->dispatch('swal:alert', [
            'type' => $updated > 0 ? 'success' : 'info',
            'title' => $updated > 0 ? 'Nilai CBT Dimuat ke Tabel' : 'Tidak Ada Nilai Baru',
            'message' => $updated > 0
                ? "{$updated} nilai siswa dari ujian \"{$ujian->judul}\" dimuat ke {$slotLabel}. Klik \"Simpan Nilai\" untuk menyimpan permanen."
                : "Belum ditemukan peserta kelas ini yang menyelesaikan ujian \"{$ujian->judul}\".",
        ]);
    }

    public function openPasteModal(string $field): void
    {
        $this->pasteField = $field;
        $this->pasteText = '';
        $this->isPasteModalOpen = true;
    }

    public function closePasteModal(): void
    {
        $this->isPasteModalOpen = false;
    }

    public function applyPasteColumn(GradebookCalculatorService $calculator): void
    {
        if (! $this->gradebookId) {
            return;
        }

        $gradebook = Gradebook::findOrFail($this->gradebookId);
        $this->authorize('manage', $gradebook);

        $lines = preg_split('/\r\n|\r|\n/', trim($this->pasteText)) ?: [];
        $siswaIds = array_keys($this->entries);
        $applied = 0;

        foreach ($siswaIds as $idx => $siswaId) {
            if (! array_key_exists($idx, $lines)) {
                break;
            }
            $rawLine = trim((string) $lines[$idx]);
            if ($rawLine === '' || $rawLine === '-') {
                continue;
            }
            $parts = preg_split('/[\t,;]+/', $rawLine) ?: [$rawLine];
            $candidate = str_replace(',', '.', trim((string) end($parts)));
            if (! is_numeric($candidate)) {
                continue;
            }

            $this->setDraftCell((int) $siswaId, $this->pasteField, $candidate, $calculator);
            $applied++;
        }

        $this->closePasteModal();

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Nilai Kolom Diterapkan ke Tabel',
            'message' => "{$applied} baris nilai diterapkan pada {$this->pasteField}. Jangan lupa klik \"Simpan Nilai\".",
        ]);
    }

    public function openEraporModal(): void
    {
        $this->isEraporModalOpen = true;
    }

    public function closeEraporModal(): void
    {
        $this->isEraporModalOpen = false;
    }

    public function openImportModal(): void
    {
        $this->resetImportModalState();
        $this->isImportModalOpen = true;
    }

    public function closeImportModal(): void
    {
        $this->isImportModalOpen = false;
        $this->resetImportModalState();
    }

    public function updatedImportFile(): void
    {
        $this->importPreview = null;
        $this->generateImportPreview(app(GradebookExcelSyncService::class));
    }

    public function updatedImportIncludeSasTes(): void
    {
        if ($this->importFile) {
            $this->generateImportPreview(app(GradebookExcelSyncService::class));
        }
    }

    public function updatedImportIncludeSasNonTes(): void
    {
        if ($this->importFile) {
            $this->generateImportPreview(app(GradebookExcelSyncService::class));
        }
    }

    public function updatedImportIncludeSumatif(): void
    {
        if ($this->importFile) {
            $this->generateImportPreview(app(GradebookExcelSyncService::class));
        }
    }

    public function updatedImportConflictMode(): void
    {
        if ($this->importFile) {
            $this->generateImportPreview(app(GradebookExcelSyncService::class));
        }
    }

    public function generateImportPreview(GradebookExcelSyncService $syncService): void
    {
        if (! $this->gradebookId || ! $this->importFile) {
            return;
        }

        $this->validate([
            'importFile' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ], [
            'importFile.mimes' => 'Format file harus .xlsx, .xls, atau .csv.',
            'importFile.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $gradebook = Gradebook::findOrFail($this->gradebookId);
        $this->authorize('manage', $gradebook);

        try {
            $this->importPreview = $syncService->previewImport(
                $gradebook,
                $this->importFile->getRealPath(),
                [
                    'sas_tes' => $this->importIncludeSasTes,
                    'sas_nontes' => $this->importIncludeSasNonTes,
                    'sumatif' => $this->importIncludeSumatif,
                ],
                $this->importConflictMode
            );
        } catch (\Throwable $e) {
            $this->importPreview = null;
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Gagal Membaca File Excel',
                'message' => 'Pastikan file valid dan tidak rusak: '.$e->getMessage(),
            ]);
        }
    }

    public function applyImportExcel(GradebookExcelSyncService $syncService): void
    {
        if (! $this->gradebookId || ! $this->importFile) {
            return;
        }

        $gradebook = Gradebook::findOrFail($this->gradebookId);
        $this->authorize('manage', $gradebook);

        if ($gradebook->is_locked) {
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Nilai Terkunci',
                'message' => 'Buku nilai ini sedang dikunci. Hubungi Admin/Waka Akademik untuk membuka kunci sementara.',
            ]);

            return;
        }

        $reason = trim($this->revisionReason);
        if ($gradebook->was_reopened && $reason === '') {
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Alasan Revisi Wajib Diisi',
                'message' => 'Buku nilai ini dibuka kembali setelah dikunci. Mohon isi alasan revisi di banner biru sebelum mengimpor nilai.',
            ]);

            return;
        }

        if (! $this->importIncludeSasTes && ! $this->importIncludeSasNonTes && ! $this->importIncludeSumatif) {
            $this->dispatch('swal:alert', [
                'type' => 'warning',
                'title' => 'Belum Ada Kolom Dipilih',
                'message' => 'Centang minimal satu kelompok kolom nilai yang ingin diimpor.',
            ]);

            return;
        }

        $this->validate([
            'importFile' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ]);

        /** @var User|null $actor */
        $actor = Auth::user();
        $groups = [
            'sas_tes' => $this->importIncludeSasTes,
            'sas_nontes' => $this->importIncludeSasNonTes,
            'sumatif' => $this->importIncludeSumatif,
        ];

        $result = $syncService->applyImport(
            $gradebook,
            $this->importFile->getRealPath(),
            $groups,
            $this->importConflictMode,
            $actor,
            $reason
        );

        AuditLog::record(
            'nilai.buku_nilai_imported',
            "Import Excel Buku Nilai ({$result['updated_students']} siswa, {$result['updated_fields']} kolom diperbarui) pada Kelas ".($gradebook->kelas?->nama ?? '-').', Mapel '.($gradebook->mataPelajaran?->nama ?? '-'),
            'gradebooks',
            $gradebook->id,
            array_merge($result, [
                'groups' => $groups,
                'conflict_mode' => $this->importConflictMode,
                'reason' => $reason !== '' ? $reason : null,
            ])
        );

        $this->closeImportModal();
        $this->revisionReason = '';
        $this->loadEntriesState();

        $this->dispatch('swal:alert', [
            'type' => $result['updated_students'] > 0 ? 'success' : 'info',
            'title' => $result['updated_students'] > 0 ? 'Import Excel Berhasil' : 'Tidak Ada Nilai Baru',
            'message' => "{$result['updated_students']} siswa ({$result['updated_fields']} sel nilai) berhasil diperbarui. Kolom yang dilindungi tetap aman. Dilewati: {$result['skipped_count']}, tidak cocok: {$result['unmatched_count']}.",
        ]);
    }

    protected function resetImportModalState(): void
    {
        $this->importFile = null;
        $this->importIncludeSasTes = true;
        $this->importIncludeSasNonTes = false;
        $this->importIncludeSumatif = false;
        $this->importConflictMode = 'fill_empty';
        $this->importPreview = null;
        $this->resetValidation('importFile');
    }

    protected function syncGradebookContext(): void
    {
        if (! $this->mataPelajaranId || ! $this->kelasId) {
            $this->gradebookId = null;
            $this->entries = [];
            $this->targetAgama = '';

            return;
        }

        /** @var User|null $authUser */
        $authUser = Auth::user();
        $isAdmin = $authUser?->isAdmin() ?? false;
        $guruId = (int) Auth::id();
        $assignedMapels = $isAdmin ? collect() : $this->assignedMapelsForGuru($guruId);
        if (! $isAdmin && $assignedMapels->isNotEmpty()) {
            $this->isMapelLocked = $assignedMapels->count() === 1;
            if (! $assignedMapels->contains('id', (int) $this->mataPelajaranId)) {
                abort(403, 'Anda hanya dapat mengelola buku nilai untuk mata pelajaran yang Anda ampu.');
            }
        }

        $year = trim($this->tahunPelajaran) !== '' ? trim($this->tahunPelajaran) : '2026/2027';

        if ($isAdmin) {
            $existing = Gradebook::where('mata_pelajaran_id', $this->mataPelajaranId)
                ->where('kelas_id', $this->kelasId)
                ->where('semester', $this->semester)
                ->where('tahun_pelajaran', $year)
                ->latest('id')
                ->first();

            if ($existing) {
                $gradebook = $existing;
                $effectiveGuruId = (int) $existing->guru_id;
            } else {
                $assignedGuruId = GuruMapel::where('mata_pelajaran_id', $this->mataPelajaranId)
                    ->where(fn ($q) => $q->where('kelas_id', $this->kelasId)->orWhereNull('kelas_id'))
                    ->value('guru_id');
                $effectiveGuruId = $assignedGuruId ? (int) $assignedGuruId : $guruId;
                $autoAgama = $this->resolveAutoAgama($effectiveGuruId, $this->mataPelajaranId);

                $gradebook = Gradebook::firstOrCreate(
                    [
                        'guru_id' => $effectiveGuruId,
                        'mata_pelajaran_id' => $this->mataPelajaranId,
                        'kelas_id' => $this->kelasId,
                        'semester' => $this->semester,
                        'tahun_pelajaran' => $year,
                    ],
                    [
                        'kktp' => '(66 - 85) %',
                        'target_agama' => $autoAgama,
                        'kepala_sekolah' => $this->kepalaSekolah !== '' ? $this->kepalaSekolah : null,
                        'nama_guru' => User::whereKey($effectiveGuruId)->value('name') ?: ($this->namaGuru !== '' ? $this->namaGuru : null),
                        'tempat_tanggal' => $this->tempatTanggal !== '' ? $this->tempatTanggal : null,
                    ]
                );
            }

            $autoAgama = $this->resolveAutoAgama($effectiveGuruId, $this->mataPelajaranId);
        } else {
            $autoAgama = $this->resolveAutoAgama($guruId, $this->mataPelajaranId);

            $gradebook = Gradebook::firstOrCreate(
                [
                    'guru_id' => $guruId,
                    'mata_pelajaran_id' => $this->mataPelajaranId,
                    'kelas_id' => $this->kelasId,
                    'semester' => $this->semester,
                    'tahun_pelajaran' => $year,
                ],
                [
                    'kktp' => '(66 - 85) %',
                    'target_agama' => $autoAgama,
                    'kepala_sekolah' => $this->kepalaSekolah !== '' ? $this->kepalaSekolah : null,
                    'nama_guru' => $this->namaGuru !== '' ? $this->namaGuru : null,
                    'tempat_tanggal' => $this->tempatTanggal !== '' ? $this->tempatTanggal : null,
                ]
            );
        }

        if ($gradebook->target_agama !== $autoAgama) {
            $gradebook->update(['target_agama' => $autoAgama]);
        }

        $this->gradebookId = $gradebook->id;
        $this->kktp = $gradebook->kktp ?: '(66 - 85) %';
        $this->targetAgama = (string) ($gradebook->target_agama ?? '');
        if (! empty($gradebook->kepala_sekolah)) {
            $this->kepalaSekolah = $gradebook->kepala_sekolah;
        }
        if (! empty($gradebook->nama_guru)) {
            $this->namaGuru = $gradebook->nama_guru;
        }
        if (! empty($gradebook->tempat_tanggal)) {
            $this->tempatTanggal = $gradebook->tempat_tanggal;
        }

        $this->loadEntriesState();
    }

    protected function loadEntriesState(): void
    {
        if (! $this->gradebookId) {
            $this->entries = [];

            return;
        }

        $gradebook = Gradebook::find($this->gradebookId);
        if (! $gradebook) {
            $this->entries = [];

            return;
        }

        $calculator = app(GradebookCalculatorService::class);
        $data = $calculator->buildBookViewData($gradebook);

        $hydrated = [];
        foreach ($data['rows'] as $row) {
            $calc = $row['calc'];
            $sumatifs = [];
            for ($i = 1; $i <= GradebookCalculatorService::SUMATIF_SLOTS; $i++) {
                $sumatifs[(string) $i] = [
                    'ttls' => $calc['slots'][$i]['ttls'],
                    'rp' => $calc['slots'][$i]['rp'],
                    'tgs' => $calc['slots'][$i]['tgs'],
                    'source' => $calc['slots'][$i]['source'],
                ];
            }

            $hydrated[(int) $row['siswa_id']] = [
                'sumatifs' => $sumatifs,
                'sas_nontes_prkt' => $calc['sas_nontes_prkt'],
                'sas_nontes_rp' => $calc['sas_nontes_rp'],
                'sas_tes_ttls' => $calc['sas_tes_ttls'],
                'sas_tes_rp' => $calc['sas_tes_rp'],
                'sas_tes_source' => $calc['sas_tes_source'],
            ];
        }

        $this->entries = $hydrated;
        $this->hasUnsavedChanges = false;
        $this->pendingUjianMap = [];
    }

    /**
     * @return array<string, mixed>
     */
    protected function emptyStudentState(): array
    {
        $sumatifs = [];
        for ($i = 1; $i <= GradebookCalculatorService::SUMATIF_SLOTS; $i++) {
            $sumatifs[(string) $i] = [
                'ttls' => null,
                'rp' => null,
                'tgs' => null,
                'source' => 'manual',
            ];
        }

        return [
            'sumatifs' => $sumatifs,
            'sas_nontes_prkt' => null,
            'sas_nontes_rp' => null,
            'sas_tes_ttls' => null,
            'sas_tes_rp' => null,
            'sas_tes_source' => 'manual',
        ];
    }

    public function render(GradebookCalculatorService $calculator)
    {
        /** @var User|null $authUser */
        $authUser = Auth::user();
        $isAdmin = $authUser?->isAdmin() ?? false;
        $isAdminRoute = request()->routeIs('admin.*');
        $guruId = (int) Auth::id();
        $assignedMapels = $isAdmin ? collect() : $this->assignedMapelsForGuru($guruId);
        $this->isMapelLocked = ! $isAdmin && $assignedMapels->count() === 1;

        $mapels = $assignedMapels->isNotEmpty()
            ? $assignedMapels
            : MataPelajaran::where('is_active', true)->orderBy('nama')->get();

        $kelasList = $isAdmin
            ? Kelas::orderBy('tingkat')->orderBy('nama')->get()
            : $this->availableKelasForGuruMapel($guruId, $this->mataPelajaranId);

        $gradebook = $this->gradebookId ? Gradebook::with(['mataPelajaran', 'kelas'])->find($this->gradebookId) : null;
        $bookData = $gradebook
            ? $calculator->buildBookViewData($gradebook, $this->entries)
            : ['rows' => [], 'summary' => []];

        $search = mb_strtolower(trim($this->search));
        if ($search !== '' && ! empty($bookData['rows'])) {
            $bookData['rows'] = array_values(array_filter(
                $bookData['rows'],
                fn (array $row): bool => str_contains(mb_strtolower((string) ($row['nama'] ?? $row['name'] ?? '')), $search)
                    || str_contains(mb_strtolower((string) ($row['nis'] ?? $row['nomor_induk'] ?? '')), $search)
            ));
        }

        $availableUjians = Ujian::accessibleForGuru(Auth::user())
            ->with('mataPelajaran')
            ->latest('id')
            ->get();

        $tahunPelajaranOptions = CbtSetting::academicYearOptions(array_merge(
            Gradebook::query()->distinct()->pluck('tahun_pelajaran')->all(),
            [$this->tahunPelajaran],
        ));

        $revisionLogs = $gradebook
            ? GradeAuditLog::query()
                ->with(['siswa:id,name,nomor_induk', 'user:id,name,role'])
                ->where('gradebook_id', $gradebook->id)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->limit(100)
                ->get()
            : collect();

        /** @var mixed $view */
        $view = view('livewire.guru.penilaian.buku-nilai', [
            'mapels' => $mapels,
            'kelasList' => $kelasList,
            'gradebook' => $gradebook,
            'bookData' => $bookData,
            'availableUjians' => $availableUjians,
            'tahunPelajaranOptions' => $tahunPelajaranOptions,
            'revisionLogs' => $revisionLogs,
            'exportRoutePrefix' => $isAdminRoute ? 'admin.akademik.buku-nilai' : 'guru.penilaian.buku-nilai',
        ]);

        return $view->layout($isAdminRoute ? 'layouts.admin' : 'layouts.guru', [
            'title' => $isAdminRoute ? 'Buku Nilai E-Bantu & e-Rapor - CBT Admin' : 'Buku Nilai E-Bantu & e-Rapor - CBT Guru',
        ]);
    }

    /**
     * Ambil daftar mata pelajaran aktif yang diampu guru sesuai penugasan Admin.
     *
     * @return Collection<int, MataPelajaran>
     */
    protected function assignedMapelsForGuru(int $guruId)
    {
        return MataPelajaran::where('is_active', true)
            ->whereHas('guruMapels', fn ($q) => $q->where('guru_id', $guruId))
            ->orderBy('nama')
            ->get();
    }

    /**
     * Ambil daftar kelas yang dapat dipilih guru pada mapel aktif.
     *
     * @return Collection<int, Kelas>
     */
    protected function availableKelasForGuruMapel(int $guruId, ?int $mapelId)
    {
        if ($mapelId) {
            $assignments = GuruMapel::where('guru_id', $guruId)
                ->where('mata_pelajaran_id', $mapelId)
                ->get();

            if ($assignments->isNotEmpty() && ! $assignments->contains(fn ($a) => $a->kelas_id === null)) {
                $kelasIds = $assignments->pluck('kelas_id')->filter()->all();

                return Kelas::whereIn('id', $kelasIds)->orderBy('tingkat')->orderBy('nama')->get();
            }
        }

        return Kelas::orderBy('tingkat')->orderBy('nama')->get();
    }

    /**
     * Deteksi otomatis agama sasaran dari pengaturan MataPelajaran (atau fallback dari ujian milik guru).
     */
    protected function resolveAutoAgama(int $guruId, ?int $mapelId): ?string
    {
        if (! $mapelId) {
            return null;
        }

        $mapel = MataPelajaran::find($mapelId);
        if (! $mapel) {
            return null;
        }

        if (! empty($mapel->agama)) {
            $normalized = User::normalizeAgama((string) $mapel->agama);
            if ($normalized !== null) {
                return $normalized;
            }
        }

        $explicitMapelAgama = MataPelajaran::detectAgamaFromNameOrCode($mapel->kode, $mapel->nama);
        if ($explicitMapelAgama !== null) {
            return $explicitMapelAgama;
        }

        $detectedValues = [];
        $examAgamas = Ujian::where('guru_id', $guruId)
            ->where('mata_pelajaran_id', $mapelId)
            ->where('is_mapel_agama', true)
            ->pluck('target_agama');

        foreach ($examAgamas as $v) {
            $norm = User::normalizeAgama((string) $v);
            if ($norm !== null) {
                $detectedValues[$norm] = true;
            }
        }

        $uniqueAgamas = array_keys($detectedValues);

        return count($uniqueAgamas) === 1 ? $uniqueAgamas[0] : null;
    }
}
