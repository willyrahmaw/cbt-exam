<?php

namespace App\Services;

use App\Models\Gradebook;
use App\Models\GradebookEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class GradebookExcelSyncService
{
    public function __construct(
        protected GradebookCalculatorService $calculator,
        protected GradeLockService $lockService
    ) {}

    /**
     * Parse file Excel dan hasilkan preview perubahan per siswa & per field tanpa mengubah database.
     *
     * @param  array{sas_tes?: bool, sas_nontes?: bool, sumatif?: bool}  $groups
     * @return array{
     *   total_rows: int,
     *   matched_count: int,
     *   unmatched_count: int,
     *   will_update_count: int,
     *   skipped_count: int,
     *   unmatched_samples: array<int, array{row: int, identifier: string, nama: string}>,
     *   preview_rows: array<int, array<string, mixed>>,
     *   detected_columns: array<int, string>,
     *   warnings: array<int, string>
     * }
     */
    public function previewImport(
        Gradebook $gradebook,
        string $filePath,
        array $groups = ['sas_tes' => true, 'sas_nontes' => false, 'sumatif' => false],
        string $conflictMode = 'fill_empty'
    ): array {
        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $rawRows = $sheet->toArray(null, true, false, false);

        if (count($rawRows) < 2) {
            return $this->emptyPreview(['File Excel kosong atau tidak memiliki baris data.']);
        }

        $headerRow = array_map(fn ($v) => $this->normalizeHeader((string) ($v ?? '')), $rawRows[0] ?? []);
        $colMap = $this->mapHeaders($headerRow);

        $warnings = [];
        if (! isset($colMap['nisn']) && ! isset($colMap['nis']) && ! isset($colMap['nomor_peserta'])) {
            return $this->emptyPreview([
                'Kolom identitas siswa (NISN, NIS, atau NO_PESERTA) tidak ditemukan pada baris header.',
            ]);
        }

        $students = $this->eligibleStudents($gradebook);
        $lookup = $this->buildStudentLookup($students);
        $existingEntries = $gradebook->entries()->get()->keyBy('siswa_id');

        $selectedFields = $this->resolveSelectedFields($groups);
        $isOverwrite = $conflictMode === 'overwrite';

        $totalRows = 0;
        $matchedCount = 0;
        $unmatchedCount = 0;
        $willUpdateCount = 0;
        $skippedCount = 0;
        $unmatchedSamples = [];
        $previewRows = [];

        for ($i = 1; $i < count($rawRows); $i++) {
            $row = $rawRows[$i];
            if ($this->isRowEmpty($row)) {
                continue;
            }

            $totalRows++;
            $nisn = isset($colMap['nisn']) ? $this->normalizeIdentifier($row[$colMap['nisn']] ?? null) : '';
            $nis = isset($colMap['nis']) ? $this->normalizeIdentifier($row[$colMap['nis']] ?? null) : '';
            $noPeserta = isset($colMap['nomor_peserta']) ? $this->normalizeIdentifier($row[$colMap['nomor_peserta']] ?? null) : '';
            $rawName = isset($colMap['nama']) ? trim((string) ($row[$colMap['nama']] ?? '')) : '';

            [$student, $matchedBy] = $this->matchStudent($lookup, $nisn, $nis, $noPeserta);
            if (! $student) {
                $unmatchedCount++;
                if (count($unmatchedSamples) < 15) {
                    $unmatchedSamples[] = [
                        'row' => $i + 1,
                        'identifier' => $nisn !== '' ? $nisn : ($nis !== '' ? $nis : ($noPeserta !== '' ? $noPeserta : '-')),
                        'nama' => $rawName !== '' ? $rawName : '-',
                    ];
                }

                continue;
            }

            $matchedCount++;
            /** @var GradebookEntry|null $existing */
            $existing = $existingEntries->get($student->id);
            $changes = $this->computeFieldChanges($existing, $row, $colMap, $selectedFields, $isOverwrite);

            if (count($changes) > 0) {
                $willUpdateCount++;
            } else {
                $skippedCount++;
            }

            $previewRows[] = [
                'row' => $i + 1,
                'siswa_id' => $student->id,
                'name' => $student->name,
                'matched_by' => $matchedBy,
                'matched_value' => $matchedBy === 'NISN' ? $nisn : ($matchedBy === 'NIS' ? $nis : $noPeserta),
                'changes' => $changes,
                'will_update' => count($changes) > 0,
            ];
        }

        if (empty($selectedFields)) {
            $warnings[] = 'Tidak ada kelompok kolom nilai yang dicentang untuk diimpor.';
        }

        return [
            'total_rows' => $totalRows,
            'matched_count' => $matchedCount,
            'unmatched_count' => $unmatchedCount,
            'will_update_count' => $willUpdateCount,
            'skipped_count' => $skippedCount,
            'unmatched_samples' => $unmatchedSamples,
            'preview_rows' => $previewRows,
            'detected_columns' => array_keys($colMap),
            'warnings' => $warnings,
        ];
    }

    /**
     * Terapkan import Excel ke database dengan proteksi level kolom (field-level protection).
     *
     * @param  array{sas_tes?: bool, sas_nontes?: bool, sumatif?: bool}  $groups
     * @return array{updated_students: int, updated_fields: int, unmatched_count: int, skipped_count: int}
     */
    public function applyImport(
        Gradebook $gradebook,
        string $filePath,
        array $groups,
        string $conflictMode,
        ?User $actor,
        string $reason = ''
    ): array {
        $preview = $this->previewImport($gradebook, $filePath, $groups, $conflictMode);
        $updatedStudents = 0;
        $updatedFields = 0;

        DB::transaction(function () use ($gradebook, $preview, $actor, $reason, &$updatedStudents, &$updatedFields): void {
            $existingEntries = $gradebook->entries()->get()->keyBy('siswa_id');

            foreach ($preview['preview_rows'] as $rowPreview) {
                if (! $rowPreview['will_update'] || empty($rowPreview['changes'])) {
                    continue;
                }

                $siswaId = (int) $rowPreview['siswa_id'];
                /** @var GradebookEntry|null $existing */
                $existing = $existingEntries->get($siswaId);
                $beforeSnapshot = $this->lockService->snapshotEntry($existing);

                // Mulai dari nilai DB saat ini agar kolom yang TIDAK dicentang tetap utuh 100%
                $sumatifs = (array) ($existing?->sumatif_data ?? []);
                $sasNonTesPrkt = $existing?->sas_nontes_prkt;
                $sasNonTesRp = $existing?->sas_nontes_rp;
                $sasTesTtls = $existing?->sas_tes_ttls;
                $sasTesRp = $existing?->sas_tes_rp;
                $sasTesSource = (string) ($existing?->sas_tes_source ?? 'manual');

                foreach ($rowPreview['changes'] as $change) {
                    $field = (string) $change['field'];
                    $newVal = $change['new'];

                    if (preg_match('/^s([1-8])\.(ttls|rp|tgs)$/', $field, $m)) {
                        $slotKey = $m[1];
                        $colKey = $m[2];
                        $sumatifs[$slotKey] = (array) ($sumatifs[$slotKey] ?? []);
                        $sumatifs[$slotKey][$colKey] = $newVal;
                        if ($colKey === 'ttls') {
                            $sumatifs[$slotKey]['source'] = 'manual';
                        }
                    } elseif ($field === 'sas_nontes_prkt') {
                        $sasNonTesPrkt = $newVal;
                    } elseif ($field === 'sas_nontes_rp') {
                        $sasNonTesRp = $newVal;
                    } elseif ($field === 'sas_tes_ttls') {
                        $sasTesTtls = $newVal;
                        $sasTesSource = 'manual';
                    } elseif ($field === 'sas_tes_rp') {
                        $sasTesRp = $newVal;
                    }

                    $updatedFields++;
                }

                $savedEntry = $this->calculator->upsertStudentEntry(
                    $gradebook,
                    $siswaId,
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
                    $reason !== '' ? $reason : 'Import Excel Buku Nilai'
                );

                $updatedStudents++;
            }
        });

        return [
            'updated_students' => $updatedStudents,
            'updated_fields' => $updatedFields,
            'unmatched_count' => $preview['unmatched_count'],
            'skipped_count' => $preview['skipped_count'],
        ];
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
     * @param  array<int, mixed>  $row
     * @param  array<string, int>  $colMap
     * @param  array<int, string>  $selectedFields
     * @return array<int, array{field: string, label: string, old: float|null, new: float|null}>
     */
    protected function computeFieldChanges(
        ?GradebookEntry $existing,
        array $row,
        array $colMap,
        array $selectedFields,
        bool $isOverwrite
    ): array {
        $changes = [];
        $oldSumatifs = (array) ($existing?->sumatif_data ?? []);

        foreach ($selectedFields as $field) {
            if (! isset($colMap[$field])) {
                continue;
            }

            $incoming = $this->calculator->sanitizeScore($row[$colMap[$field]] ?? null);
            // Sel kosong pada Excel tidak pernah menghapus nilai lama di database
            if ($incoming === null) {
                continue;
            }

            $current = $this->readCurrentFieldValue($existing, $oldSumatifs, $field);

            if ($current !== null && ! $isOverwrite) {
                continue;
            }

            if ($current !== null && abs($current - $incoming) < 0.001) {
                continue;
            }

            $changes[] = [
                'field' => $field,
                'label' => $this->fieldLabel($field),
                'old' => $current,
                'new' => $incoming,
            ];
        }

        return $changes;
    }

    /**
     * @param  array<string|int, array<string, mixed>>  $oldSumatifs
     */
    protected function readCurrentFieldValue(?GradebookEntry $existing, array $oldSumatifs, string $field): ?float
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

    protected function fieldLabel(string $field): string
    {
        if (preg_match('/^s([1-8])\.(ttls|rp|tgs)$/', $field, $m)) {
            return "S{$m[1]} ".strtoupper($m[2]);
        }

        return match ($field) {
            'sas_nontes_prkt' => 'SAS Non-Tes (Prkt)',
            'sas_nontes_rp' => 'SAS Non-Tes (R/P)',
            'sas_tes_ttls' => 'SAS Tes (Ttls)',
            'sas_tes_rp' => 'SAS Tes (R/P)',
            default => $field,
        };
    }

    /**
     * @return Collection<int, User>
     */
    protected function eligibleStudents(Gradebook $gradebook)
    {
        return User::query()
            ->where('role', 'siswa')
            ->where('kelas_id', $gradebook->kelas_id)
            ->where('is_active', true)
            ->when(! empty($gradebook->target_agama), fn ($q) => $q->where('agama', $gradebook->target_agama))
            ->get(['id', 'name', 'nomor_induk', 'nis', 'nomor_peserta']);
    }

    /**
     * @param  Collection<int, User>  $students
     * @return array{nisn: array<string, User>, nis: array<string, User>, nomor_peserta: array<string, User>}
     */
    protected function buildStudentLookup($students): array
    {
        $lookup = ['nisn' => [], 'nis' => [], 'nomor_peserta' => []];

        foreach ($students as $student) {
            $nisn = $this->normalizeIdentifier($student->nomor_induk);
            if ($nisn !== '') {
                $lookup['nisn'][$nisn] = $student;
            }

            $nis = $this->normalizeIdentifier($student->nis);
            if ($nis !== '') {
                $lookup['nis'][$nis] = $student;
            }

            $noPeserta = $this->normalizeIdentifier($student->nomor_peserta);
            if ($noPeserta !== '') {
                $lookup['nomor_peserta'][$noPeserta] = $student;
            }
        }

        return $lookup;
    }

    /**
     * @param  array{nisn: array<string, User>, nis: array<string, User>, nomor_peserta: array<string, User>}  $lookup
     * @return array{0: User|null, 1: string|null}
     */
    protected function matchStudent(array $lookup, string $nisn, string $nis, string $noPeserta): array
    {
        if ($nisn !== '' && isset($lookup['nisn'][$nisn])) {
            return [$lookup['nisn'][$nisn], 'NISN'];
        }
        if ($nis !== '' && isset($lookup['nis'][$nis])) {
            return [$lookup['nis'][$nis], 'NIS'];
        }
        if ($noPeserta !== '' && isset($lookup['nomor_peserta'][$noPeserta])) {
            return [$lookup['nomor_peserta'][$noPeserta], 'No. Peserta'];
        }

        return [null, null];
    }

    /**
     * @param  array<int, string>  $headers
     * @return array<string, int>
     */
    protected function mapHeaders(array $headers): array
    {
        $map = [];

        foreach ($headers as $idx => $h) {
            if ($h === '') {
                continue;
            }

            if (in_array($h, ['nisn', 'nomor_induk'], true)) {
                $map['nisn'] = $idx;
            } elseif ($h === 'nis') {
                $map['nis'] = $idx;
            } elseif (in_array($h, ['no_peserta', 'nomor_peserta', 'nopes'], true)) {
                $map['nomor_peserta'] = $idx;
            } elseif (in_array($h, ['nama', 'nama_siswa', 'name'], true)) {
                $map['nama'] = $idx;
            } elseif (preg_match('/^s([1-8])_(ttls|rp|tgs)$/', $h, $m)) {
                $map["s{$m[1]}.{$m[2]}"] = $idx;
            } elseif (in_array($h, ['sas_nontes_prkt', 'sas_nontes_praktik', 'sas_prkt'], true)) {
                $map['sas_nontes_prkt'] = $idx;
            } elseif (in_array($h, ['sas_nontes_rp', 'sas_nontes_r_p'], true)) {
                $map['sas_nontes_rp'] = $idx;
            } elseif (in_array($h, ['sas_tes_ttls', 'sas_ttls'], true)) {
                $map['sas_tes_ttls'] = $idx;
            } elseif (in_array($h, ['sas_tes_rp', 'sas_tes_r_p'], true)) {
                $map['sas_tes_rp'] = $idx;
            }
        }

        return $map;
    }

    protected function normalizeHeader(string $raw): string
    {
        $clean = strtolower(trim($raw));
        $clean = str_replace(['/', '-', '.', ' '], '_', $clean);
        $clean = preg_replace('/_+/', '_', $clean) ?? $clean;

        return trim($clean, '_');
    }

    protected function normalizeIdentifier(mixed $raw): string
    {
        if ($raw === null) {
            return '';
        }

        $str = trim((string) $raw);
        if ($str === '' || $str === '-') {
            return '';
        }

        // Hindari format float `.0` bila Excel membaca NISN/NIS sebagai angka
        if (preg_match('/^(\d+)\.0+$/', $str, $m)) {
            $str = $m[1];
        }

        return mb_strtolower($str);
    }

    /**
     * @param  array<int, mixed>  $row
     */
    protected function isRowEmpty(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) ($cell ?? '')) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, string>  $warnings
     * @return array{
     *   total_rows: int,
     *   matched_count: int,
     *   unmatched_count: int,
     *   will_update_count: int,
     *   skipped_count: int,
     *   unmatched_samples: array<int, array{row: int, identifier: string, nama: string}>,
     *   preview_rows: array<int, array<string, mixed>>,
     *   detected_columns: array<int, string>,
     *   warnings: array<int, string>
     * }
     */
    protected function emptyPreview(array $warnings): array
    {
        return [
            'total_rows' => 0,
            'matched_count' => 0,
            'unmatched_count' => 0,
            'will_update_count' => 0,
            'skipped_count' => 0,
            'unmatched_samples' => [],
            'preview_rows' => [],
            'detected_columns' => [],
            'warnings' => $warnings,
        ];
    }
}
