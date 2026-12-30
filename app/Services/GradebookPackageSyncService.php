<?php

namespace App\Services;

use App\Models\CbtSetting;
use App\Models\Gradebook;
use App\Models\GradebookEntry;
use App\Models\GuruMapel;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class GradebookPackageSyncService
{
    public const SCHEMA = 'cbtv3.gradebook_package';

    public const VERSION = 1;

    public function __construct(
        protected GradebookCalculatorService $calculator,
        protected GradeLockService $lockService
    ) {}

    /**
     * Bangun paket JSON portabel (tanpa bergantung ID database) untuk 1 sekolah / filter kelas & mapel.
     *
     * @return array<string, mixed>
     */
    public function exportPackage(
        ?string $semester = null,
        ?string $tahunPelajaran = null,
        ?int $kelasId = null,
        ?int $mataPelajaranId = null
    ): array {
        $gradebooks = Gradebook::query()
            ->with(['kelas:id,nama', 'mataPelajaran:id,kode,nama', 'guru:id,name,email', 'entries.siswa:id,name,nomor_induk,nis,nomor_peserta'])
            ->when($semester !== null && trim($semester) !== '', fn ($q) => $q->where('semester', trim($semester)))
            ->when($tahunPelajaran !== null && trim($tahunPelajaran) !== '', fn ($q) => $q->where('tahun_pelajaran', trim($tahunPelajaran)))
            ->when($kelasId !== null, fn ($q) => $q->where('kelas_id', $kelasId))
            ->when($mataPelajaranId !== null, fn ($q) => $q->where('mata_pelajaran_id', $mataPelajaranId))
            ->orderBy('tahun_pelajaran')
            ->orderBy('semester')
            ->orderBy('kelas_id')
            ->orderBy('mata_pelajaran_id')
            ->get();

        $serializedGradebooks = [];

        foreach ($gradebooks as $gradebook) {
            if (! $gradebook->kelas || ! $gradebook->mataPelajaran) {
                continue;
            }

            $entries = [];
            foreach ($gradebook->entries as $entry) {
                $siswa = $entry->siswa;
                if (! $siswa) {
                    continue;
                }

                $entries[] = [
                    'nisn' => (string) ($siswa->nomor_induk ?? ''),
                    'nis' => (string) ($siswa->nis ?? ''),
                    'nomor_peserta' => (string) ($siswa->nomor_peserta ?? ''),
                    'nama' => (string) $siswa->name,
                    'sumatif_data' => (array) ($entry->sumatif_data ?? []),
                    'sas_nontes_prkt' => $entry->sas_nontes_prkt,
                    'sas_nontes_rp' => $entry->sas_nontes_rp,
                    'sas_tes_ttls' => $entry->sas_tes_ttls,
                    'sas_tes_rp' => $entry->sas_tes_rp,
                    'sas_tes_source' => (string) ($entry->sas_tes_source ?? 'manual'),
                ];
            }

            $serializedGradebooks[] = [
                'kelas_nama' => (string) $gradebook->kelas->nama,
                'mapel_kode' => (string) ($gradebook->mataPelajaran->kode ?? ''),
                'mapel_nama' => (string) $gradebook->mataPelajaran->nama,
                'semester' => (string) $gradebook->semester,
                'tahun_pelajaran' => (string) $gradebook->tahun_pelajaran,
                'kktp' => (string) ($gradebook->kktp ?: '(66 - 85) %'),
                'target_agama' => $gradebook->target_agama,
                'guru_email' => (string) ($gradebook->guru?->email ?? ''),
                'guru_nama' => (string) ($gradebook->guru?->name ?? ''),
                'entries' => $entries,
            ];
        }

        return [
            'schema' => self::SCHEMA,
            'version' => self::VERSION,
            'exported_at' => now()->toIso8601String(),
            'source_school' => (string) CbtSetting::get('school_name', 'CBT Sekolah'),
            'filters' => [
                'semester' => $semester ?: 'all',
                'tahun_pelajaran' => $tahunPelajaran ?: 'all',
                'kelas_id' => $kelasId,
                'mata_pelajaran_id' => $mataPelajaranId,
            ],
            'gradebooks' => $serializedGradebooks,
        ];
    }

    /**
     * Preview sinkronisasi paket JSON tanpa mengubah database.
     *
     * @param  array<string, mixed>  $payload
     * @param  array{sas_tes?: bool, sas_nontes?: bool, sumatif?: bool}  $groups
     * @return array<string, mixed>
     */
    public function previewPackage(
        array $payload,
        array $groups = ['sas_tes' => true, 'sas_nontes' => false, 'sumatif' => false],
        string $conflictMode = 'fill_empty'
    ): array {
        $validationError = $this->validatePayload($payload);
        if ($validationError !== null) {
            return $this->emptyPreview([$validationError]);
        }

        $selectedFields = $this->resolveSelectedFields($groups);
        $isOverwrite = $conflictMode === 'overwrite';

        $kelasLookup = Kelas::query()->get(['id', 'nama'])->keyBy(fn (Kelas $k) => $this->normText($k->nama));
        $mapels = MataPelajaran::query()->get(['id', 'kode', 'nama']);
        $mapelByKode = [];
        $mapelByNama = [];
        foreach ($mapels as $m) {
            if (trim((string) $m->kode) !== '') {
                $mapelByKode[$this->normText((string) $m->kode)] = $m;
            }
            $mapelByNama[$this->normText((string) $m->nama)] = $m;
        }

        $totalGradebooks = 0;
        $matchedGradebooks = 0;
        $newGradebooks = 0;
        $lockedGradebooks = 0;
        $unmatchedGradebooks = 0;
        $totalStudents = 0;
        $matchedStudents = 0;
        $unmatchedStudents = 0;
        $willUpdateStudents = 0;
        $willUpdateFields = 0;
        $summaries = [];
        $warnings = [];

        foreach ((array) $payload['gradebooks'] as $gbPayload) {
            $totalGradebooks++;
            $kelasNama = trim((string) ($gbPayload['kelas_nama'] ?? ''));
            $mapelKode = trim((string) ($gbPayload['mapel_kode'] ?? ''));
            $mapelNama = trim((string) ($gbPayload['mapel_nama'] ?? ''));
            $semester = trim((string) ($gbPayload['semester'] ?? '1(Ganjil)'));
            $tahun = trim((string) ($gbPayload['tahun_pelajaran'] ?? '2026/2027'));
            $entries = (array) ($gbPayload['entries'] ?? []);
            $totalStudents += count($entries);

            $kelas = $kelasLookup->get($this->normText($kelasNama));
            $mapel = ($mapelKode !== '' && isset($mapelByKode[$this->normText($mapelKode)]))
                ? $mapelByKode[$this->normText($mapelKode)]
                : ($mapelByNama[$this->normText($mapelNama)] ?? null);

            if (! $kelas || ! $mapel) {
                $unmatchedGradebooks++;
                $unmatchedStudents += count($entries);
                $summaries[] = [
                    'kelas_nama' => $kelasNama ?: '-',
                    'mapel_nama' => $mapelNama ?: ($mapelKode ?: '-'),
                    'semester' => $semester,
                    'tahun_pelajaran' => $tahun,
                    'status' => 'unmatched',
                    'status_label' => ! $kelas ? 'Kelas Tidak Ditemukan' : 'Mapel Tidak Ditemukan',
                    'total_entries' => count($entries),
                    'matched_entries' => 0,
                    'unmatched_entries' => count($entries),
                    'will_update_entries' => 0,
                    'will_update_fields' => 0,
                ];

                continue;
            }

            $gradebook = Gradebook::query()
                ->where('kelas_id', $kelas->id)
                ->where('mata_pelajaran_id', $mapel->id)
                ->where('semester', $semester)
                ->where('tahun_pelajaran', $tahun)
                ->latest('id')
                ->first();

            if ($gradebook && $gradebook->is_locked) {
                $lockedGradebooks++;
                $summaries[] = [
                    'kelas_nama' => $kelas->nama,
                    'mapel_nama' => $mapel->nama,
                    'semester' => $semester,
                    'tahun_pelajaran' => $tahun,
                    'status' => 'locked',
                    'status_label' => 'Terkunci (Dilewati)',
                    'total_entries' => count($entries),
                    'matched_entries' => 0,
                    'unmatched_entries' => 0,
                    'will_update_entries' => 0,
                    'will_update_fields' => 0,
                ];

                continue;
            }

            if ($gradebook) {
                $matchedGradebooks++;
                $existingEntries = $gradebook->entries()->get()->keyBy('siswa_id');
            } else {
                $newGradebooks++;
                $existingEntries = collect();
            }

            $targetAgama = $gradebook?->target_agama ?? ($gbPayload['target_agama'] ?? null);
            $students = User::query()
                ->where('role', 'siswa')
                ->where('kelas_id', $kelas->id)
                ->where('is_active', true)
                ->when(! empty($targetAgama), fn ($q) => $q->where('agama', $targetAgama))
                ->get(['id', 'name', 'nomor_induk', 'nis', 'nomor_peserta']);

            $lookup = $this->buildStudentLookup($students);
            $gbMatched = 0;
            $gbUnmatched = 0;
            $gbUpdateStudents = 0;
            $gbUpdateFields = 0;

            foreach ($entries as $entryPayload) {
                $nisn = $this->normIdentifier($entryPayload['nisn'] ?? null);
                $nis = $this->normIdentifier($entryPayload['nis'] ?? null);
                $noPeserta = $this->normIdentifier($entryPayload['nomor_peserta'] ?? null);
                $student = $this->matchStudent($lookup, $nisn, $nis, $noPeserta);

                if (! $student) {
                    $gbUnmatched++;
                    $unmatchedStudents++;

                    continue;
                }

                $gbMatched++;
                $matchedStudents++;
                /** @var GradebookEntry|null $existing */
                $existing = $existingEntries->get($student->id);
                $changes = $this->computeEntryChanges($existing, (array) $entryPayload, $selectedFields, $isOverwrite);

                if (count($changes) > 0) {
                    $gbUpdateStudents++;
                    $gbUpdateFields += count($changes);
                    $willUpdateStudents++;
                    $willUpdateFields += count($changes);
                }
            }

            $summaries[] = [
                'kelas_nama' => $kelas->nama,
                'mapel_nama' => $mapel->nama,
                'semester' => $semester,
                'tahun_pelajaran' => $tahun,
                'status' => $gradebook ? 'matched' : 'new',
                'status_label' => $gradebook ? 'Buku Nilai Ada' : 'Akan Dibuat Baru',
                'total_entries' => count($entries),
                'matched_entries' => $gbMatched,
                'unmatched_entries' => $gbUnmatched,
                'will_update_entries' => $gbUpdateStudents,
                'will_update_fields' => $gbUpdateFields,
            ];
        }

        if (empty($selectedFields)) {
            $warnings[] = 'Tidak ada kelompok kolom nilai yang dicentang untuk diimpor.';
        }

        return [
            'schema_ok' => true,
            'source_school' => (string) ($payload['source_school'] ?? '-'),
            'exported_at' => (string) ($payload['exported_at'] ?? '-'),
            'total_gradebooks' => $totalGradebooks,
            'matched_gradebooks' => $matchedGradebooks,
            'new_gradebooks' => $newGradebooks,
            'locked_gradebooks' => $lockedGradebooks,
            'unmatched_gradebooks' => $unmatchedGradebooks,
            'total_students' => $totalStudents,
            'matched_students' => $matchedStudents,
            'unmatched_students' => $unmatchedStudents,
            'will_update_students' => $willUpdateStudents,
            'will_update_fields' => $willUpdateFields,
            'gradebook_summaries' => $summaries,
            'warnings' => $warnings,
        ];
    }

    /**
     * Terapkan paket JSON ke database dengan proteksi level kolom & skip otomatis buku nilai terkunci.
     *
     * @param  array<string, mixed>  $payload
     * @param  array{sas_tes?: bool, sas_nontes?: bool, sumatif?: bool}  $groups
     * @return array{updated_gradebooks: int, updated_students: int, updated_fields: int, skipped_locked: int, unmatched_gradebooks: int, unmatched_students: int}
     */
    public function applyPackage(
        array $payload,
        array $groups,
        string $conflictMode,
        ?User $actor,
        string $reason = ''
    ): array {
        $validationError = $this->validatePayload($payload);
        if ($validationError !== null) {
            throw new \InvalidArgumentException($validationError);
        }

        $selectedFields = $this->resolveSelectedFields($groups);
        $isOverwrite = $conflictMode === 'overwrite';

        $kelasLookup = Kelas::query()->get(['id', 'nama'])->keyBy(fn (Kelas $k) => $this->normText($k->nama));
        $mapels = MataPelajaran::query()->get(['id', 'kode', 'nama']);
        $mapelByKode = [];
        $mapelByNama = [];
        foreach ($mapels as $m) {
            if (trim((string) $m->kode) !== '') {
                $mapelByKode[$this->normText((string) $m->kode)] = $m;
            }
            $mapelByNama[$this->normText((string) $m->nama)] = $m;
        }

        $updatedGradebooks = 0;
        $updatedStudents = 0;
        $updatedFields = 0;
        $skippedLocked = 0;
        $unmatchedGradebooks = 0;
        $unmatchedStudents = 0;

        DB::transaction(function () use (
            $payload,
            $selectedFields,
            $isOverwrite,
            $kelasLookup,
            $mapelByKode,
            $mapelByNama,
            $actor,
            $reason,
            &$updatedGradebooks,
            &$updatedStudents,
            &$updatedFields,
            &$skippedLocked,
            &$unmatchedGradebooks,
            &$unmatchedStudents
        ): void {
            foreach ((array) $payload['gradebooks'] as $gbPayload) {
                $kelasNama = trim((string) ($gbPayload['kelas_nama'] ?? ''));
                $mapelKode = trim((string) ($gbPayload['mapel_kode'] ?? ''));
                $mapelNama = trim((string) ($gbPayload['mapel_nama'] ?? ''));
                $semester = trim((string) ($gbPayload['semester'] ?? '1(Ganjil)'));
                $tahun = trim((string) ($gbPayload['tahun_pelajaran'] ?? '2026/2027'));
                $entries = (array) ($gbPayload['entries'] ?? []);

                $kelas = $kelasLookup->get($this->normText($kelasNama));
                $mapel = ($mapelKode !== '' && isset($mapelByKode[$this->normText($mapelKode)]))
                    ? $mapelByKode[$this->normText($mapelKode)]
                    : ($mapelByNama[$this->normText($mapelNama)] ?? null);

                if (! $kelas || ! $mapel) {
                    $unmatchedGradebooks++;
                    $unmatchedStudents += count($entries);

                    continue;
                }

                $gradebook = Gradebook::query()
                    ->where('kelas_id', $kelas->id)
                    ->where('mata_pelajaran_id', $mapel->id)
                    ->where('semester', $semester)
                    ->where('tahun_pelajaran', $tahun)
                    ->latest('id')
                    ->first();

                if ($gradebook && $gradebook->is_locked) {
                    $skippedLocked++;

                    continue;
                }

                if (! $gradebook) {
                    $guruEmail = trim((string) ($gbPayload['guru_email'] ?? ''));
                    $guruId = null;
                    if ($guruEmail !== '') {
                        $guruId = User::where('email', $guruEmail)->value('id');
                    }
                    if (! $guruId) {
                        $guruId = GuruMapel::where('mata_pelajaran_id', $mapel->id)
                            ->where(fn ($q) => $q->where('kelas_id', $kelas->id)->orWhereNull('kelas_id'))
                            ->value('guru_id');
                    }
                    $guruId = $guruId ?: ($actor?->id ?? User::where('role', 'admin')->value('id'));

                    $gradebook = Gradebook::create([
                        'guru_id' => $guruId,
                        'mata_pelajaran_id' => $mapel->id,
                        'kelas_id' => $kelas->id,
                        'semester' => $semester,
                        'tahun_pelajaran' => $tahun,
                        'kktp' => trim((string) ($gbPayload['kktp'] ?? '(66 - 85) %')) ?: '(66 - 85) %',
                        'target_agama' => $gbPayload['target_agama'] ?? null,
                        'nama_guru' => User::whereKey($guruId)->value('name') ?: ($gbPayload['guru_nama'] ?? null),
                    ]);
                }

                $targetAgama = $gradebook->target_agama;
                $students = User::query()
                    ->where('role', 'siswa')
                    ->where('kelas_id', $kelas->id)
                    ->where('is_active', true)
                    ->when(! empty($targetAgama), fn ($q) => $q->where('agama', $targetAgama))
                    ->get(['id', 'name', 'nomor_induk', 'nis', 'nomor_peserta']);

                $lookup = $this->buildStudentLookup($students);
                $existingEntries = $gradebook->entries()->get()->keyBy('siswa_id');
                $gbTouched = false;

                foreach ($entries as $entryPayload) {
                    $nisn = $this->normIdentifier($entryPayload['nisn'] ?? null);
                    $nis = $this->normIdentifier($entryPayload['nis'] ?? null);
                    $noPeserta = $this->normIdentifier($entryPayload['nomor_peserta'] ?? null);
                    $student = $this->matchStudent($lookup, $nisn, $nis, $noPeserta);

                    if (! $student) {
                        $unmatchedStudents++;

                        continue;
                    }

                    /** @var GradebookEntry|null $existing */
                    $existing = $existingEntries->get($student->id);
                    $changes = $this->computeEntryChanges($existing, (array) $entryPayload, $selectedFields, $isOverwrite);
                    if (empty($changes)) {
                        continue;
                    }

                    $beforeSnapshot = $this->lockService->snapshotEntry($existing);
                    $sumatifs = (array) ($existing?->sumatif_data ?? []);
                    $sasNonTesPrkt = $existing?->sas_nontes_prkt;
                    $sasNonTesRp = $existing?->sas_nontes_rp;
                    $sasTesTtls = $existing?->sas_tes_ttls;
                    $sasTesRp = $existing?->sas_tes_rp;
                    $sasTesSource = (string) ($existing?->sas_tes_source ?? 'manual');

                    foreach ($changes as $change) {
                        $field = (string) $change['field'];
                        $newVal = $change['new'];

                        if (preg_match('/^s([1-8])\.(ttls|rp|tgs)$/', $field, $m)) {
                            $sumatifs[$m[1]] = (array) ($sumatifs[$m[1]] ?? []);
                            $sumatifs[$m[1]][$m[2]] = $newVal;
                            if ($m[2] === 'ttls') {
                                $sumatifs[$m[1]]['source'] = 'manual';
                            }
                        } elseif ($field === 'sas_nontes_prkt') {
                            $sasNonTesPrkt = $newVal;
                        } elseif ($field === 'sas_nontes_rp') {
                            $sasNonTesRp = $newVal;
                        } elseif ($field === 'sas_tes_ttls') {
                            $sasTesTtls = $newVal;
                            $sasTesSource = (string) ($entryPayload['sas_tes_source'] ?? 'cbt');
                        } elseif ($field === 'sas_tes_rp') {
                            $sasTesRp = $newVal;
                        }

                        $updatedFields++;
                    }

                    $savedEntry = $this->calculator->upsertStudentEntry(
                        $gradebook,
                        $student->id,
                        $sumatifs,
                        $sasNonTesPrkt,
                        $sasNonTesRp,
                        $sasTesTtls,
                        $sasTesRp,
                        $sasTesSource
                    );

                    $this->lockService->recordEntryChanges(
                        $gradebook,
                        $savedEntry,
                        $beforeSnapshot,
                        $actor,
                        $reason !== '' ? $reason : 'Sinkron Paket JSON Antar Server'
                    );

                    $updatedStudents++;
                    $gbTouched = true;
                }

                if ($gbTouched) {
                    $updatedGradebooks++;
                }
            }
        });

        return [
            'updated_gradebooks' => $updatedGradebooks,
            'updated_students' => $updatedStudents,
            'updated_fields' => $updatedFields,
            'skipped_locked' => $skippedLocked,
            'unmatched_gradebooks' => $unmatchedGradebooks,
            'unmatched_students' => $unmatchedStudents,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function validatePayload(array $payload): ?string
    {
        if (($payload['schema'] ?? null) !== self::SCHEMA) {
            return 'Format file tidak dikenali. Pastikan file adalah Paket Nilai resmi (.json) hasil export dari CBTv3.';
        }

        if ((int) ($payload['version'] ?? 0) !== self::VERSION) {
            return 'Versi skema paket nilai tidak kompatibel.';
        }

        if (! isset($payload['gradebooks']) || ! is_array($payload['gradebooks'])) {
            return 'Struktur data gradebooks tidak valid atau kosong.';
        }

        return null;
    }

    /**
     * @param  array{sas_tes?: bool, sas_nontes?: bool, sumatif?: bool}  $groups
     * @return array<int, string>
     */
    protected function resolveSelectedFields(array $groups): array
    {
        $fields = [];

        if (! empty($groups['sumatif'])) {
            for ($i = 1; $i <= GradebookCalculatorService::SUMATIF_SLOTS; $i++) {
                $fields[] = "s{$i}.ttls";
                $fields[] = "s{$i}.rp";
                $fields[] = "s{$i}.tgs";
            }
        }

        if (! empty($groups['sas_nontes'])) {
            $fields[] = 'sas_nontes_prkt';
            $fields[] = 'sas_nontes_rp';
        }

        if (! empty($groups['sas_tes'])) {
            $fields[] = 'sas_tes_ttls';
            $fields[] = 'sas_tes_rp';
        }

        return $fields;
    }

    /**
     * @param  array<string, mixed>  $entryPayload
     * @param  array<int, string>  $selectedFields
     * @return array<int, array{field: string, old: float|null, new: float|null}>
     */
    protected function computeEntryChanges(
        ?GradebookEntry $existing,
        array $entryPayload,
        array $selectedFields,
        bool $isOverwrite
    ): array {
        $changes = [];
        $oldSumatifs = (array) ($existing?->sumatif_data ?? []);
        $inSumatifs = (array) ($entryPayload['sumatif_data'] ?? []);

        foreach ($selectedFields as $field) {
            $incoming = $this->readIncomingValue($entryPayload, $inSumatifs, $field);
            if ($incoming === null) {
                continue;
            }

            $current = $this->readCurrentValue($existing, $oldSumatifs, $field);
            if ($current !== null && ! $isOverwrite) {
                continue;
            }

            if ($current !== null && abs($current - $incoming) < 0.001) {
                continue;
            }

            $changes[] = [
                'field' => $field,
                'old' => $current,
                'new' => $incoming,
            ];
        }

        return $changes;
    }

    /**
     * @param  array<string, mixed>  $entryPayload
     * @param  array<string|int, mixed>  $inSumatifs
     */
    protected function readIncomingValue(array $entryPayload, array $inSumatifs, string $field): ?float
    {
        if (preg_match('/^s([1-8])\.(ttls|rp|tgs)$/', $field, $m)) {
            $slot = (array) ($inSumatifs[$m[1]] ?? $inSumatifs[(int) $m[1]] ?? []);

            return $this->calculator->sanitizeScore($slot[$m[2]] ?? null);
        }

        return $this->calculator->sanitizeScore($entryPayload[$field] ?? null);
    }

    /**
     * @param  array<string|int, mixed>  $oldSumatifs
     */
    protected function readCurrentValue(?GradebookEntry $existing, array $oldSumatifs, string $field): ?float
    {
        if (! $existing) {
            return null;
        }

        if (preg_match('/^s([1-8])\.(ttls|rp|tgs)$/', $field, $m)) {
            $slot = (array) ($oldSumatifs[$m[1]] ?? $oldSumatifs[(int) $m[1]] ?? []);

            return $this->calculator->sanitizeScore($slot[$m[2]] ?? null);
        }

        return match ($field) {
            'sas_nontes_prkt' => $this->calculator->sanitizeScore($existing->sas_nontes_prkt),
            'sas_nontes_rp' => $this->calculator->sanitizeScore($existing->sas_nontes_rp),
            'sas_tes_ttls' => $this->calculator->sanitizeScore($existing->sas_tes_ttls),
            'sas_tes_rp' => $this->calculator->sanitizeScore($existing->sas_tes_rp),
            default => null,
        };
    }

    /**
     * @param  Collection<int, User>  $students
     * @return array{nisn: array<string, User>, nis: array<string, User>, nomor_peserta: array<string, User>}
     */
    protected function buildStudentLookup($students): array
    {
        $lookup = ['nisn' => [], 'nis' => [], 'nomor_peserta' => []];

        foreach ($students as $student) {
            $nisn = $this->normIdentifier($student->nomor_induk);
            if ($nisn !== '') {
                $lookup['nisn'][$nisn] = $student;
            }
            $nis = $this->normIdentifier($student->nis);
            if ($nis !== '') {
                $lookup['nis'][$nis] = $student;
            }
            $noPeserta = $this->normIdentifier($student->nomor_peserta);
            if ($noPeserta !== '') {
                $lookup['nomor_peserta'][$noPeserta] = $student;
            }
        }

        return $lookup;
    }

    /**
     * @param  array{nisn: array<string, User>, nis: array<string, User>, nomor_peserta: array<string, User>}  $lookup
     */
    protected function matchStudent(array $lookup, string $nisn, string $nis, string $noPeserta): ?User
    {
        if ($nisn !== '' && isset($lookup['nisn'][$nisn])) {
            return $lookup['nisn'][$nisn];
        }
        if ($nis !== '' && isset($lookup['nis'][$nis])) {
            return $lookup['nis'][$nis];
        }
        if ($noPeserta !== '' && isset($lookup['nomor_peserta'][$noPeserta])) {
            return $lookup['nomor_peserta'][$noPeserta];
        }

        return null;
    }

    protected function normText(string $raw): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/', ' ', $raw) ?? $raw));
    }

    protected function normIdentifier(mixed $raw): string
    {
        if ($raw === null) {
            return '';
        }
        $str = trim((string) $raw);
        if ($str === '' || $str === '-') {
            return '';
        }

        return mb_strtolower($str);
    }

    /**
     * @param  array<int, string>  $warnings
     * @return array<string, mixed>
     */
    protected function emptyPreview(array $warnings): array
    {
        return [
            'schema_ok' => false,
            'source_school' => '-',
            'exported_at' => '-',
            'total_gradebooks' => 0,
            'matched_gradebooks' => 0,
            'new_gradebooks' => 0,
            'locked_gradebooks' => 0,
            'unmatched_gradebooks' => 0,
            'total_students' => 0,
            'matched_students' => 0,
            'unmatched_students' => 0,
            'will_update_students' => 0,
            'will_update_fields' => 0,
            'gradebook_summaries' => [],
            'warnings' => $warnings,
        ];
    }
}
