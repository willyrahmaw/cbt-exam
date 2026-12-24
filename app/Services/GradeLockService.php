<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\GradeAuditLog;
use App\Models\Gradebook;
use App\Models\GradebookEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class GradeLockService
{
    /**
     * @var array<int, string>
     */
    private const TRACKED_FIELDS = [
        'sas_nontes_prkt',
        'sas_nontes_rp',
        'sas_tes_ttls',
        'sas_tes_rp',
        'nr_as',
        'na_sas',
        'nilai_rapor',
    ];

    public function lockGradebook(Gradebook $gradebook, User $actor, ?string $note = null): void
    {
        $cleanNote = trim((string) $note) !== '' ? trim((string) $note) : 'Terkunci oleh '.$actor->name;

        DB::transaction(function () use ($gradebook, $actor, $cleanNote): void {
            $gradebook->update([
                'is_locked' => true,
                'locked_at' => now(),
                'locked_by' => $actor->id,
                'lock_note' => $cleanNote,
                'was_reopened' => false,
            ]);

            GradeAuditLog::create([
                'gradebook_id' => $gradebook->id,
                'user_id' => $actor->id,
                'action' => 'lock',
                'field' => null,
                'old_value' => 'terbuka',
                'new_value' => 'terkunci',
                'reason' => $cleanNote,
            ]);
        });

        AuditLog::record(
            'nilai.locked',
            "Mengunci Buku Nilai kelas {$gradebook->kelas?->nama} mapel {$gradebook->mataPelajaran?->nama} ({$gradebook->semester} {$gradebook->tahun_pelajaran})",
            'gradebooks',
            $gradebook->id,
            ['note' => $cleanNote]
        );
    }

    public function unlockGradebook(Gradebook $gradebook, User $actor, ?string $reason = null): void
    {
        $cleanReason = trim((string) $reason) !== '' ? trim((string) $reason) : 'Dibuka sementara untuk revisi';

        DB::transaction(function () use ($gradebook, $actor, $cleanReason): void {
            $gradebook->update([
                'is_locked' => false,
                'locked_at' => null,
                'locked_by' => null,
                'lock_note' => $cleanReason,
                'was_reopened' => true,
            ]);

            GradeAuditLog::create([
                'gradebook_id' => $gradebook->id,
                'user_id' => $actor->id,
                'action' => 'unlock',
                'field' => null,
                'old_value' => 'terkunci',
                'new_value' => 'terbuka',
                'reason' => $cleanReason,
            ]);
        });

        AuditLog::record(
            'nilai.unlocked',
            "Membuka kunci Buku Nilai kelas {$gradebook->kelas?->nama} mapel {$gradebook->mataPelajaran?->nama} ({$gradebook->semester} {$gradebook->tahun_pelajaran})",
            'gradebooks',
            $gradebook->id,
            ['reason' => $cleanReason]
        );
    }

    public function lockSemester(string $semester, string $tahunPelajaran, User $actor, ?string $note = null): int
    {
        $gradebooks = Gradebook::query()
            ->with(['kelas:id,nama', 'mataPelajaran:id,nama'])
            ->where('semester', $semester)
            ->where('tahun_pelajaran', $tahunPelajaran)
            ->where('is_locked', false)
            ->get();

        foreach ($gradebooks as $gb) {
            $this->lockGradebook($gb, $actor, $note ?: "Terkunci massal Semester {$semester} ({$tahunPelajaran})");
        }

        return $gradebooks->count();
    }

    public function unlockSemester(string $semester, string $tahunPelajaran, User $actor, ?string $reason = null): int
    {
        $gradebooks = Gradebook::query()
            ->with(['kelas:id,nama', 'mataPelajaran:id,nama'])
            ->where('semester', $semester)
            ->where('tahun_pelajaran', $tahunPelajaran)
            ->where('is_locked', true)
            ->get();

        foreach ($gradebooks as $gb) {
            $this->unlockGradebook($gb, $actor, $reason ?: "Dibuka massal Semester {$semester} ({$tahunPelajaran})");
        }

        return $gradebooks->count();
    }

    /**
     * Rekam perubahan nilai per kolom untuk satu siswa.
     *
     * @param  array<string, mixed>  $before
     */
    public function recordEntryChanges(
        Gradebook $gradebook,
        GradebookEntry $entry,
        array $before,
        ?User $actor,
        ?string $reason = null
    ): int {
        $changes = 0;
        $cleanReason = trim((string) $reason) !== '' ? trim((string) $reason) : null;

        foreach (self::TRACKED_FIELDS as $field) {
            $oldVal = $before[$field] ?? null;
            $newVal = $entry->{$field};

            if ($this->valuesAreEqual($oldVal, $newVal)) {
                continue;
            }

            GradeAuditLog::create([
                'gradebook_id' => $gradebook->id,
                'gradebook_entry_id' => $entry->id,
                'siswa_id' => $entry->siswa_id,
                'user_id' => $actor?->id,
                'action' => 'update',
                'field' => $field,
                'old_value' => $this->formatValue($oldVal),
                'new_value' => $this->formatValue($newVal),
                'reason' => $cleanReason,
            ]);
            $changes++;
        }

        $oldSumatif = $this->normalizeSumatif($before['sumatif_data'] ?? []);
        $newSumatif = $this->normalizeSumatif($entry->sumatif_data ?? []);
        if ($oldSumatif !== $newSumatif) {
            foreach ($this->diffSumatifSlots($oldSumatif, $newSumatif) as $diff) {
                GradeAuditLog::create([
                    'gradebook_id' => $gradebook->id,
                    'gradebook_entry_id' => $entry->id,
                    'siswa_id' => $entry->siswa_id,
                    'user_id' => $actor?->id,
                    'action' => 'update',
                    'field' => $diff['field'],
                    'old_value' => $diff['old'],
                    'new_value' => $diff['new'],
                    'reason' => $cleanReason,
                ]);
                $changes++;
            }
        }

        return $changes;
    }

    /**
     * Ambil snapshot nilai lama sebelum upsert.
     *
     * @return array<string, mixed>
     */
    public function snapshotEntry(?GradebookEntry $entry): array
    {
        if (! $entry) {
            return [];
        }

        $snapshot = ['sumatif_data' => (array) ($entry->sumatif_data ?? [])];
        foreach (self::TRACKED_FIELDS as $field) {
            $snapshot[$field] = $entry->{$field};
        }

        return $snapshot;
    }

    private function valuesAreEqual(mixed $old, mixed $new): bool
    {
        if ($old === null && $new === null) {
            return true;
        }
        if ($old === null || $new === null) {
            return false;
        }

        return abs((float) $old - (float) $new) < 0.0001;
    }

    private function formatValue(mixed $val): ?string
    {
        if ($val === null || $val === '') {
            return null;
        }

        return rtrim(rtrim(number_format((float) $val, 2, '.', ''), '0'), '.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, array<string, string|null>>
     */
    private function normalizeSumatif(array $data): array
    {
        $normalized = [];
        for ($i = 1; $i <= GradebookCalculatorService::SUMATIF_SLOTS; $i++) {
            $slotKey = (string) $i;
            $slot = (array) ($data[$slotKey] ?? []);
            $normalized[$slotKey] = [
                'ttls' => $this->formatValue($slot['ttls'] ?? null),
                'rp' => $this->formatValue($slot['rp'] ?? null),
                'tgs' => $this->formatValue($slot['tgs'] ?? null),
            ];
        }

        return $normalized;
    }

    /**
     * @param  array<string, array<string, string|null>>  $old
     * @param  array<string, array<string, string|null>>  $new
     * @return array<int, array{field: string, old: string|null, new: string|null}>
     */
    private function diffSumatifSlots(array $old, array $new): array
    {
        $diffs = [];
        foreach ($new as $slotKey => $cols) {
            foreach (['ttls', 'rp', 'tgs'] as $col) {
                $oldVal = $old[$slotKey][$col] ?? null;
                $newVal = $cols[$col] ?? null;
                if ($oldVal !== $newVal) {
                    $diffs[] = [
                        'field' => "s{$slotKey}_{$col}",
                        'old' => $oldVal,
                        'new' => $newVal,
                    ];
                }
            }
        }

        return $diffs;
    }
}
