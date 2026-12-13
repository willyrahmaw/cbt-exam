<?php

namespace App\Services;

use App\Models\ExamAttempt;
use App\Models\Gradebook;
use App\Models\GradebookEntry;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class GradebookCalculatorService
{
    public const SUMATIF_SLOTS = 8;

    /**
     * Hitung seluruh komponen E-Bantu untuk satu baris siswa.
     *
     * Rumus sesuai E-BANTU:
     * - Sumatif i: EffTes = R/P ?? Ttls
     *   NASi = jika salah satu EffTes/Tgs kosong -> nilai yang terisi; jika keduanya ada -> (EffTes*6 + Tgs*4)/10
     * - NR(AS) = rata-rata NAS1..NAS8 yang terisi
     * - SAS: NonTesEff = R/P ?? Prkt; TesEff = R/P ?? Ttls
     *   NA(SAS) = jika salah satu kosong -> nilai yang terisi; jika keduanya ada -> (NonTesEff + TesEff)/2
     * - N Rapor = ROUND(((NR(AS) * 3) + NA(SAS)) / 4, 0) saat keduanya terisi
     *
     * @param  array<string|int, array<string, mixed>>  $sumatifData
     * @return array<string, mixed>
     */
    public function calculateEntry(
        array $sumatifData,
        ?float $sasNonTesPrkt,
        ?float $sasNonTesRp,
        ?float $sasTesTtls,
        ?float $sasTesRp,
        string $sasTesSource = 'manual'
    ): array {
        $slots = [];
        $nasValues = [];

        for ($i = 1; $i <= self::SUMATIF_SLOTS; $i++) {
            $raw = $sumatifData[(string) $i] ?? $sumatifData[$i] ?? [];
            $ttls = $this->sanitizeScore($raw['ttls'] ?? null);
            $rp = $this->sanitizeScore($raw['rp'] ?? null);
            $tgs = $this->sanitizeScore($raw['tgs'] ?? null);
            $source = ($raw['source'] ?? 'manual') === 'cbt' ? 'cbt' : 'manual';

            $effTes = $rp ?? $ttls;
            $nas = null;
            if ($effTes !== null && $tgs !== null) {
                $nas = round((($effTes * 6.0) + ($tgs * 4.0)) / 10.0, 2);
            } elseif ($effTes !== null) {
                $nas = round($effTes, 2);
            } elseif ($tgs !== null) {
                $nas = round($tgs, 2);
            }

            if ($nas !== null) {
                $nasValues[] = $nas;
            }

            $slots[$i] = [
                'ttls' => $ttls,
                'rp' => $rp,
                'eff_tes' => $effTes,
                'tgs' => $tgs,
                'nas' => $nas,
                'source' => $source,
            ];
        }

        $nrAs = count($nasValues) > 0
            ? round(array_sum($nasValues) / count($nasValues), 2)
            : null;

        $nonTesPrkt = $this->sanitizeScore($sasNonTesPrkt);
        $nonTesRp = $this->sanitizeScore($sasNonTesRp);
        $nonTesEff = $nonTesRp ?? $nonTesPrkt;

        $tesTtls = $this->sanitizeScore($sasTesTtls);
        $tesRp = $this->sanitizeScore($sasTesRp);
        $tesEff = $tesRp ?? $tesTtls;

        $naSas = null;
        if ($nonTesEff !== null && $tesEff !== null) {
            $naSas = round(($nonTesEff + $tesEff) / 2.0, 2);
        } elseif ($nonTesEff !== null) {
            $naSas = round($nonTesEff, 2);
        } elseif ($tesEff !== null) {
            $naSas = round($tesEff, 2);
        }

        $nilaiRapor = ($nrAs !== null && $naSas !== null)
            ? (int) round((($nrAs * 3.0) + $naSas) / 4.0, 0, PHP_ROUND_HALF_UP)
            : null;

        return [
            'slots' => $slots,
            'nr_as' => $nrAs,
            'sas_nontes_prkt' => $nonTesPrkt,
            'sas_nontes_rp' => $nonTesRp,
            'sas_nontes_eff' => $nonTesEff,
            'sas_tes_ttls' => $tesTtls,
            'sas_tes_rp' => $tesRp,
            'sas_tes_eff' => $tesEff,
            'sas_tes_source' => $sasTesSource === 'cbt' ? 'cbt' : 'manual',
            'na_sas' => $naSas,
            'nilai_rapor' => $nilaiRapor,
        ];
    }

    /**
     * Sinkronkan dan kembalikan daftar baris siswa terurut abjad beserta hasil hitung dan statistik footer.
     *
     * @param  array<int, array<string, mixed>>|null  $draftEntries
     * @return array{
     *   rows: array<int, array<string, mixed>>,
     *   summary: array<string, array{sum: float, avg: float|null, max: float|null, min: float|null, daya_serap: float|null}>
     * }
     */
    public function buildBookViewData(Gradebook $gradebook, ?array $draftEntries = null): array
    {
        $studentsQuery = User::query()
            ->where('role', 'siswa')
            ->where('kelas_id', $gradebook->kelas_id)
            ->where('is_active', true);

        if (! empty($gradebook->target_agama)) {
            $studentsQuery->where('agama', $gradebook->target_agama);
        }

        $students = $studentsQuery
            ->orderBy('name')
            ->orderBy('id')
            ->get(['id', 'name', 'nomor_induk', 'agama']);

        $entriesBySiswa = $draftEntries === null
            ? $gradebook->entries()->get()->keyBy('siswa_id')
            : collect();

        $rows = [];
        foreach ($students as $index => $student) {
            $entry = null;
            if ($draftEntries !== null && isset($draftEntries[$student->id])) {
                $draft = $draftEntries[$student->id];
                $calc = $this->calculateEntry(
                    (array) ($draft['sumatifs'] ?? []),
                    $this->sanitizeScore($draft['sas_nontes_prkt'] ?? null),
                    $this->sanitizeScore($draft['sas_nontes_rp'] ?? null),
                    $this->sanitizeScore($draft['sas_tes_ttls'] ?? null),
                    $this->sanitizeScore($draft['sas_tes_rp'] ?? null),
                    (string) ($draft['sas_tes_source'] ?? 'manual')
                );
            } else {
                /** @var GradebookEntry|null $entry */
                $entry = $entriesBySiswa->get($student->id);
                $calc = $this->calculateEntry(
                    (array) ($entry?->sumatif_data ?? []),
                    $entry?->sas_nontes_prkt,
                    $entry?->sas_nontes_rp,
                    $entry?->sas_tes_ttls,
                    $entry?->sas_tes_rp,
                    (string) ($entry?->sas_tes_source ?? 'manual')
                );
            }

            $rows[] = [
                'no' => $index + 1,
                'siswa_id' => $student->id,
                'name' => $student->name,
                'nomor_induk' => $student->nomor_induk ?? '-',
                'agama' => $student->agama,
                'entry_id' => $entry?->id,
                'calc' => $calc,
            ];
        }

        return [
            'rows' => $rows,
            'summary' => $this->summarizeColumns($rows),
        ];
    }

    /**
     * Simpan nilai satu kolom entry siswa lalu hitung ulang agregat pada model.
     *
     * @param  array<string|int, array<string, mixed>>  $sumatifData
     */
    public function upsertStudentEntry(
        Gradebook $gradebook,
        int $siswaId,
        array $sumatifData,
        ?float $sasNonTesPrkt,
        ?float $sasNonTesRp,
        ?float $sasTesTtls,
        ?float $sasTesRp,
        string $sasTesSource = 'manual'
    ): GradebookEntry {
        $normalizedSumatifs = $this->normalizeSumatifPayload($sumatifData);
        $calc = $this->calculateEntry(
            $normalizedSumatifs,
            $sasNonTesPrkt,
            $sasNonTesRp,
            $sasTesTtls,
            $sasTesRp,
            $sasTesSource
        );

        return GradebookEntry::updateOrCreate(
            [
                'gradebook_id' => $gradebook->id,
                'siswa_id' => $siswaId,
            ],
            [
                'sumatif_data' => $normalizedSumatifs,
                'sas_nontes_prkt' => $calc['sas_nontes_prkt'],
                'sas_nontes_rp' => $calc['sas_nontes_rp'],
                'sas_tes_ttls' => $calc['sas_tes_ttls'],
                'sas_tes_rp' => $calc['sas_tes_rp'],
                'sas_tes_source' => $calc['sas_tes_source'],
                'nr_as' => $calc['nr_as'],
                'na_sas' => $calc['na_sas'],
                'nilai_rapor' => $calc['nilai_rapor'],
            ]
        );
    }

    /**
     * Ambil skor CBT per siswa [siswa_id => float] untuk satu ujian pada kelas & filter agama buku nilai.
     *
     * @return array<int, float>
     */
    public function resolveScoresByUjian(Gradebook $gradebook, Ujian $ujian, string $strategy = 'highest'): array
    {
        $studentsQuery = User::query()
            ->where('role', 'siswa')
            ->where('kelas_id', $gradebook->kelas_id)
            ->where('is_active', true);

        if (! empty($gradebook->target_agama)) {
            $studentsQuery->where('agama', $gradebook->target_agama);
        } elseif ($ujian->is_mapel_agama && ! empty($ujian->target_agama)) {
            $studentsQuery->where('agama', $ujian->target_agama);
        }

        $studentIds = $studentsQuery->pluck('id')->all();
        if (empty($studentIds)) {
            return [];
        }

        $attempts = ExamAttempt::query()
            ->where('ujian_id', $ujian->id)
            ->whereIn('user_id', $studentIds)
            ->whereIn('status', ['selesai', 'waktu_habis', 'dilanggar'])
            ->orderByDesc('id')
            ->get(['user_id', 'score_total']);

        $scoreByUser = [];
        foreach ($attempts->groupBy('user_id') as $userId => $userAttempts) {
            $score = $strategy === 'latest'
                ? (float) $userAttempts->first()->score_total
                : (float) $userAttempts->max('score_total');
            $scoreByUser[(int) $userId] = round(min(100.0, max(0.0, $score)), 2);
        }

        return $scoreByUser;
    }

    /**
     * Tarik nilai siswa dari ujian CBT ke slot Sumatif 1..8 (Ttls) atau SAS Tes (Ttls).
     */
    public function pullFromUjian(
        Gradebook $gradebook,
        string $slotKey,
        Ujian $ujian,
        string $strategy = 'highest',
        bool $overwriteManual = true
    ): int {
        $scoreByUser = $this->resolveScoresByUjian($gradebook, $ujian, $strategy);
        if (empty($scoreByUser)) {
            return 0;
        }

        $updatedCount = 0;

        DB::transaction(function () use ($gradebook, $slotKey, $ujian, $scoreByUser, $overwriteManual, &$updatedCount): void {
            $existingEntries = $gradebook->entries()->get()->keyBy('siswa_id');

            foreach ($scoreByUser as $siswaId => $score) {
                /** @var GradebookEntry|null $entry */
                $entry = $existingEntries->get($siswaId);
                $sumatifData = (array) ($entry?->sumatif_data ?? []);
                $nonTesPrkt = $entry?->sas_nontes_prkt;
                $nonTesRp = $entry?->sas_nontes_rp;
                $tesTtls = $entry?->sas_tes_ttls;
                $tesRp = $entry?->sas_tes_rp;
                $tesSource = (string) ($entry?->sas_tes_source ?? 'manual');

                if ($slotKey === 'sas_tes') {
                    if (! $overwriteManual && $tesTtls !== null && $tesSource === 'manual') {
                        continue;
                    }
                    $tesTtls = $score;
                    $tesSource = 'cbt';
                } else {
                    $slotNum = (int) str_replace('s', '', $slotKey);
                    if ($slotNum < 1 || $slotNum > self::SUMATIF_SLOTS) {
                        continue;
                    }
                    $currentSlot = (array) ($sumatifData[(string) $slotNum] ?? []);
                    $hasManual = array_key_exists('ttls', $currentSlot)
                        && $currentSlot['ttls'] !== null
                        && ($currentSlot['source'] ?? 'manual') === 'manual';

                    if (! $overwriteManual && $hasManual) {
                        continue;
                    }

                    $currentSlot['ttls'] = $score;
                    $currentSlot['source'] = 'cbt';
                    $sumatifData[(string) $slotNum] = $currentSlot;
                }

                $this->upsertStudentEntry(
                    $gradebook,
                    $siswaId,
                    $sumatifData,
                    $nonTesPrkt,
                    $nonTesRp,
                    $tesTtls,
                    $tesRp,
                    $tesSource
                );
                $updatedCount++;
            }

            $map = (array) ($gradebook->sumatif_ujian_map ?? []);
            $map[$slotKey] = [
                'ujian_id' => $ujian->id,
                'ujian_judul' => $ujian->judul,
                'synced_at' => now()->toDateTimeString(),
            ];
            $gradebook->update(['sumatif_ujian_map' => $map]);
        });

        return $updatedCount;
    }

    /**
     * Hitung statistik footer (Jumlah, Rata-rata, Tertinggi, Terendah, % Daya Serap) untuk setiap kolom utama.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<string, array{sum: float, avg: float|null, max: float|null, min: float|null, daya_serap: float|null}>
     */
    public function summarizeColumns(array $rows): array
    {
        $keys = [];
        for ($i = 1; $i <= self::SUMATIF_SLOTS; $i++) {
            $keys[] = "s{$i}_ttls";
            $keys[] = "s{$i}_nas";
        }
        $keys[] = 'nr_as';
        $keys[] = 'sas_nontes_prkt';
        $keys[] = 'sas_tes_ttls';
        $keys[] = 'na_sas';
        $keys[] = 'nilai_rapor';

        $buckets = array_fill_keys($keys, []);

        foreach ($rows as $row) {
            $calc = $row['calc'];
            for ($i = 1; $i <= self::SUMATIF_SLOTS; $i++) {
                if ($calc['slots'][$i]['ttls'] !== null) {
                    $buckets["s{$i}_ttls"][] = (float) $calc['slots'][$i]['ttls'];
                }
                if ($calc['slots'][$i]['nas'] !== null) {
                    $buckets["s{$i}_nas"][] = (float) $calc['slots'][$i]['nas'];
                }
            }

            foreach (['nr_as', 'sas_nontes_prkt', 'sas_tes_ttls', 'na_sas', 'nilai_rapor'] as $col) {
                if ($calc[$col] !== null) {
                    $buckets[$col][] = (float) $calc[$col];
                }
            }
        }

        $summary = [];
        foreach ($buckets as $key => $vals) {
            if (empty($vals)) {
                $summary[$key] = [
                    'sum' => 0.0,
                    'avg' => null,
                    'max' => null,
                    'min' => null,
                    'daya_serap' => null,
                ];

                continue;
            }

            $sum = round(array_sum($vals), 2);
            $avg = round($sum / count($vals), 2);
            $summary[$key] = [
                'sum' => $sum,
                'avg' => $avg,
                'max' => round((float) max($vals), 2),
                'min' => round((float) min($vals), 2),
                'daya_serap' => round($avg, 1),
            ];
        }

        return $summary;
    }

    public function sanitizeScore(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_numeric($value)) {
            return null;
        }

        $num = (float) $value;
        if ($num < 0) {
            $num = 0.0;
        } elseif ($num > 100) {
            $num = 100.0;
        }

        return round($num, 2);
    }

    /**
     * Normalisasi payload JSON sumatif 1..8 agar konsisten saat disimpan.
     *
     * @param  array<string|int, array<string, mixed>>  $raw
     * @return array<string, array{ttls: float|null, rp: float|null, tgs: float|null, source: string}>
     */
    public function normalizeSumatifPayload(array $raw): array
    {
        $normalized = [];
        for ($i = 1; $i <= self::SUMATIF_SLOTS; $i++) {
            $slot = (array) ($raw[(string) $i] ?? $raw[$i] ?? []);
            $normalized[(string) $i] = [
                'ttls' => $this->sanitizeScore($slot['ttls'] ?? null),
                'rp' => $this->sanitizeScore($slot['rp'] ?? null),
                'tgs' => $this->sanitizeScore($slot['tgs'] ?? null),
                'source' => ($slot['source'] ?? 'manual') === 'cbt' ? 'cbt' : 'manual',
            ];
        }

        return $normalized;
    }
}
