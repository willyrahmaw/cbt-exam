<?php

namespace App\Services;

use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Soal;
use App\Models\Ujian;
use Illuminate\Support\Collection;

class ItemAnalysisService
{
    /**
     * Lakukan analisis soal dan analisis butir soal biner (0 dan 1) untuk sebuah ujian.
     *
     * @return array<string, mixed>
     */
    public function analyze(Ujian $ujian, ?int $kelasId = null, string $sortBy = 'name'): array
    {
        $ujian->load(['mataPelajaran', 'soals.opsis']);
        $soals = $ujian->soals->values();

        $rawAttempts = $this->fetchLatestAttempts($ujian, $kelasId);
        $totalPeserta = count($rawAttempts);
        $totalSoal = $soals->count();

        $attemptIds = array_map(static fn (ExamAttempt $a): int => (int) $a->id, $rawAttempts);
        $answersByAttempt = $this->loadAnswersMap($attemptIds);
        $poinMap = $this->buildPoinMap($soals);
        $scoredAttempts = $this->buildScoredAttempts($rawAttempts, $soals, $answersByAttempt, $poinMap);

        [$groupSize, $groupMethod] = $this->resolveGroupSizing($totalPeserta);
        $ranked = $this->rankScoredAttempts($scoredAttempts);
        $topRows = $groupSize > 0 ? array_slice($ranked, 0, $groupSize) : [];
        $bottomRows = $groupSize > 0 ? array_slice(array_reverse($ranked), 0, $groupSize) : [];

        $topIds = array_column($topRows, 'user_id');
        $bottomIds = array_column($bottomRows, 'user_id');
        $sortedRows = $sortBy === 'score_desc' ? $ranked : $this->sortAttemptsByName($scoredAttempts);

        $itemStats = $this->computeItemsBreakdown(
            $soals,
            $scoredAttempts,
            $topRows,
            $bottomRows,
            $poinMap,
            $totalPeserta,
            $groupSize
        );

        return [
            'ujian' => $ujian,
            'summary' => $this->buildSummary($scoredAttempts, $itemStats, $totalPeserta, $totalSoal, $groupSize, $groupMethod),
            'items' => $itemStats['items'],
            'rows' => $this->formatStudentRows($sortedRows, $topIds, $bottomIds),
        ];
    }

    /**
     * Ambil satu attempt selesai terbaru per siswa pada ujian dan kelas terpilih.
     *
     * @return array<int, ExamAttempt>
     */
    protected function fetchLatestAttempts(Ujian $ujian, ?int $kelasId): array
    {
        $allAttempts = ExamAttempt::query()
            ->with(['user.kelas'])
            ->where('ujian_id', $ujian->id)
            ->whereIn('status', ['selesai', 'waktu_habis', 'dilanggar'])
            ->when($kelasId, function ($q) use ($kelasId): void {
                $q->whereHas('user', fn ($u) => $u->where('kelas_id', $kelasId));
            })
            ->orderByDesc('id')
            ->get();

        $latest = [];
        $seenUserIds = [];
        foreach ($allAttempts as $attempt) {
            /** @var ExamAttempt $attempt */
            $uid = (int) $attempt->user_id;
            if (isset($seenUserIds[$uid])) {
                continue;
            }
            $seenUserIds[$uid] = true;
            $latest[] = $attempt;
        }

        return $latest;
    }

    /**
     * Petakan poin maksimum per soal termasuk override pivot.
     *
     * @param  Collection<int, Soal>  $soals
     * @return array<int, float>
     */
    protected function buildPoinMap(Collection $soals): array
    {
        $poinMap = [];
        foreach ($soals as $soal) {
            $poinMap[$soal->id] = (float) ($soal->pivot->poin_override ?? $soal->poin);
        }

        return $poinMap;
    }

    /**
     * Urutkan attempt berdasarkan skor tertinggi lalu jumlah jawaban benar terbanyak.
     *
     * @param  array<int, array<string, mixed>>  $scoredAttempts
     * @return array<int, array<string, mixed>>
     */
    protected function rankScoredAttempts(array $scoredAttempts): array
    {
        usort($scoredAttempts, function (array $a, array $b): int {
            if ($a['score_total'] !== $b['score_total']) {
                return $b['score_total'] <=> $a['score_total'];
            }
            if ($a['total_benar'] !== $b['total_benar']) {
                return $b['total_benar'] <=> $a['total_benar'];
            }

            return $a['user_id'] <=> $b['user_id'];
        });

        return $scoredAttempts;
    }

    /**
     * Urutkan attempt berdasarkan nama siswa secara alfabetis.
     *
     * @param  array<int, array<string, mixed>>  $scoredAttempts
     * @return array<int, array<string, mixed>>
     */
    protected function sortAttemptsByName(array $scoredAttempts): array
    {
        usort($scoredAttempts, fn (array $a, array $b): int => mb_strtolower((string) $a['name']) <=> mb_strtolower((string) $b['name']));

        return $scoredAttempts;
    }

    /**
     * Susun ringkasan statistik tingkat ujian termasuk reliabilitas KR-20.
     *
     * @param  array<int, array<string, mixed>>  $scoredAttempts
     * @param  array<string, mixed>  $itemStats
     * @return array<string, mixed>
     */
    protected function buildSummary(
        array $scoredAttempts,
        array $itemStats,
        int $totalPeserta,
        int $totalSoal,
        int $groupSize,
        string $groupMethod
    ): array {
        $scoreTotals = array_column($scoredAttempts, 'score_total');
        $binaryTotals = collect(array_column($scoredAttempts, 'total_benar'));
        $kr20 = $this->calculateKr20($totalSoal, (float) $itemStats['sum_pq'], $binaryTotals);

        return [
            'total_peserta' => $totalPeserta,
            'total_soal' => $totalSoal,
            'group_size' => $groupSize,
            'group_method' => $groupMethod,
            'rata_rata_skor' => $totalPeserta > 0 ? round(array_sum($scoreTotals) / $totalPeserta, 2) : 0.0,
            'skor_tertinggi' => $totalPeserta > 0 ? round((float) max($scoreTotals), 2) : 0.0,
            'skor_terendah' => $totalPeserta > 0 ? round((float) min($scoreTotals), 2) : 0.0,
            'reliabilitas_kr20' => $kr20,
            'mudah_count' => $itemStats['mudah_count'],
            'sedang_count' => $itemStats['sedang_count'],
            'sukar_count' => $itemStats['sukar_count'],
            'layak_count' => $itemStats['layak_count'],
            'revisi_count' => $itemStats['revisi_count'],
            'jelek_count' => $itemStats['jelek_count'],
        ];
    }

    /**
     * Hitung matriks 0/1 awal untuk setiap attempt siswa.
     *
     * @param  array<int, ExamAttempt>  $rawAttempts
     * @param  Collection<int, Soal>  $soals
     * @param  array<int, array<int, ExamAnswer>>  $answersByAttempt
     * @param  array<int, float>  $poinMap
     * @return array<int, array<string, mixed>>
     */
    protected function buildScoredAttempts(
        array $rawAttempts,
        Collection $soals,
        array $answersByAttempt,
        array $poinMap
    ): array {
        $scoredAttempts = [];

        foreach ($rawAttempts as $attempt) {
            $attemptAnswers = $answersByAttempt[(int) $attempt->id] ?? [];
            $binaryMap = [];
            $scoreMap = [];
            $totalBenar = 0;

            foreach ($soals as $soal) {
                $answer = $attemptAnswers[(int) $soal->id] ?? null;
                $maxPoin = $poinMap[$soal->id] ?? (float) $soal->poin;
                $binary = $this->resolveBinaryValue($soal, $maxPoin, $answer);

                $binaryMap[$soal->id] = $binary;
                $scoreMap[$soal->id] = $answer ? (float) $answer->score_obtained : 0.0;
                $totalBenar += $binary;
            }

            $scoredAttempts[] = [
                'attempt_id' => $attempt->id,
                'user_id' => (int) $attempt->user_id,
                'name' => (string) ($attempt->user->name ?? '-'),
                'nomor_induk' => (string) ($attempt->user->nomor_induk ?? '-'),
                'kelas_nama' => (string) ($attempt->user->kelas->nama ?? '-'),
                'score_total' => (float) $attempt->score_total,
                'total_benar' => $totalBenar,
                'binaries' => $binaryMap,
                'scores' => $scoreMap,
                'answers' => $attemptAnswers,
            ];
        }

        return $scoredAttempts;
    }

    /**
     * Format baris siswa beserta label kelompok Atas, Tengah, atau Bawah.
     *
     * @param  array<int, array<string, mixed>>  $sortedRows
     * @param  array<int, int>  $topIds
     * @param  array<int, int>  $bottomIds
     * @return array<int, array<string, mixed>>
     */
    protected function formatStudentRows(array $sortedRows, array $topIds, array $bottomIds): array
    {
        $rows = [];
        foreach ($sortedRows as $row) {
            $uid = (int) $row['user_id'];
            $kelompok = 'Tengah';
            if (in_array($uid, $topIds, true)) {
                $kelompok = 'Atas';
            } elseif (in_array($uid, $bottomIds, true)) {
                $kelompok = 'Bawah';
            }

            $rows[] = [
                'attempt_id' => $row['attempt_id'],
                'user_id' => $uid,
                'name' => $row['name'],
                'nomor_induk' => $row['nomor_induk'],
                'kelas_nama' => $row['kelas_nama'],
                'kelompok' => $kelompok,
                'score_total' => round((float) $row['score_total'], 2),
                'total_benar' => $row['total_benar'],
                'binaries' => $row['binaries'],
                'scores' => $row['scores'],
            ];
        }

        return $rows;
    }

    /**
     * Hitung Tingkat Kesukaran (P), Daya Pembeda (D), Pengecoh, dan rangkuman kategori per soal.
     *
     * @param  Collection<int, Soal>  $soals
     * @param  array<int, array<string, mixed>>  $scoredAttempts
     * @param  array<int, array<string, mixed>>  $topRows
     * @param  array<int, array<string, mixed>>  $bottomRows
     * @param  array<int, float>  $poinMap
     * @return array{
     *   items: array<int, array<string, mixed>>,
     *   sum_pq: float,
     *   mudah_count: int,
     *   sedang_count: int,
     *   sukar_count: int,
     *   layak_count: int,
     *   revisi_count: int,
     *   jelek_count: int,
     * }
     */
    protected function computeItemsBreakdown(
        Collection $soals,
        array $scoredAttempts,
        array $topRows,
        array $bottomRows,
        array $poinMap,
        int $totalPeserta,
        int $groupSize
    ): array {
        $items = [];
        $sumPq = 0.0;
        $mudahCount = 0;
        $sedangCount = 0;
        $sukarCount = 0;
        $layakCount = 0;
        $revisiCount = 0;
        $jelekCount = 0;

        foreach ($soals as $idx => $soal) {
            $soalId = $soal->id;
            $jumlahBenar = 0;
            foreach ($scoredAttempts as $row) {
                $jumlahBenar += (int) ($row['binaries'][$soalId] ?? 0);
            }
            $jumlahSalah = max(0, $totalPeserta - $jumlahBenar);

            $p = $totalPeserta > 0 ? round($jumlahBenar / $totalPeserta, 3) : 0.0;
            $q = $totalPeserta > 0 ? round(1.0 - $p, 3) : 0.0;
            $sumPq += ($p * $q);

            $kesukaranKategori = $this->classifyDifficulty($p);
            if ($totalPeserta > 0) {
                match ($kesukaranKategori) {
                    'Mudah' => $mudahCount++,
                    'Sedang' => $sedangCount++,
                    'Sukar' => $sukarCount++,
                };
            }

            $topCorrect = 0;
            foreach ($topRows as $row) {
                $topCorrect += (int) ($row['binaries'][$soalId] ?? 0);
            }
            $bottomCorrect = 0;
            foreach ($bottomRows as $row) {
                $bottomCorrect += (int) ($row['binaries'][$soalId] ?? 0);
            }

            $pAtas = $groupSize > 0 ? round($topCorrect / $groupSize, 3) : 0.0;
            $pBawah = $groupSize > 0 ? round($bottomCorrect / $groupSize, 3) : 0.0;
            $dayaPembeda = $groupSize > 0 ? round($pAtas - $pBawah, 3) : 0.0;

            $dayaPembedaKategori = $this->classifyDiscrimination($dayaPembeda);
            $rekomendasi = $this->buildItemRecommendation($p, $dayaPembeda, $totalPeserta);

            if ($totalPeserta >= 2) {
                if ($dayaPembeda >= 0.40) {
                    $layakCount++;
                } elseif ($dayaPembeda >= 0.20) {
                    $revisiCount++;
                } else {
                    $jelekCount++;
                }
            }

            $distractors = $this->analyzeDistractors($soal, $scoredAttempts, $totalPeserta);

            $items[] = [
                'soal_id' => $soalId,
                'nomor' => $idx + 1,
                'tipe' => $soal->tipe,
                'tipe_label' => Soal::typeLabel($soal->tipe),
                'pertanyaan_ringkas' => $this->excerptQuestion((string) $soal->pertanyaan),
                'bobot' => $poinMap[$soalId] ?? (float) $soal->poin,
                'total_peserta' => $totalPeserta,
                'jumlah_benar' => $jumlahBenar,
                'jumlah_salah' => $jumlahSalah,
                'p' => $p,
                'kesukaran_kategori' => $totalPeserta > 0 ? $kesukaranKategori : '-',
                'p_atas' => $pAtas,
                'p_bawah' => $pBawah,
                'd' => $dayaPembeda,
                'daya_pembeda_kategori' => $totalPeserta >= 2 ? $dayaPembedaKategori : '-',
                'rekomendasi' => $rekomendasi,
                'distractors' => $distractors,
            ];
        }

        return [
            'items' => $items,
            'sum_pq' => $sumPq,
            'mudah_count' => $mudahCount,
            'sedang_count' => $sedangCount,
            'sukar_count' => $sukarCount,
            'layak_count' => $layakCount,
            'revisi_count' => $revisiCount,
            'jelek_count' => $jelekCount,
        ];
    }

    /**
     * Muat seluruh jawaban attempt yang dianalisis dan kelompokkan per [exam_attempt_id][soal_id].
     *
     * @param  array<int, int>  $attemptIds
     * @return array<int, array<int, ExamAnswer>>
     */
    protected function loadAnswersMap(array $attemptIds): array
    {
        if (empty($attemptIds)) {
            return [];
        }

        $answers = ExamAnswer::query()
            ->whereIn('exam_attempt_id', $attemptIds)
            ->get();

        $map = [];
        foreach ($answers as $ans) {
            /** @var ExamAnswer $ans */
            $map[(int) $ans->exam_attempt_id][(int) $ans->soal_id] = $ans;
        }

        return $map;
    }

    /**
     * Tentukan nilai biner 0 atau 1 per butir soal untuk satu siswa.
     */
    protected function resolveBinaryValue(Soal $soal, float $maxPoin, ?ExamAnswer $answer): int
    {
        if (! $answer) {
            return 0;
        }

        if ($soal->tipe === 'essay') {
            return ($maxPoin > 0 && (float) $answer->score_obtained >= $maxPoin) ? 1 : 0;
        }

        if ($answer->is_correct !== null) {
            return $answer->is_correct ? 1 : 0;
        }

        return ($maxPoin > 0 && (float) $answer->score_obtained >= $maxPoin) ? 1 : 0;
    }

    /**
     * Hitung ukuran kelompok Atas & Bawah untuk Daya Pembeda.
     *
     * @return array{0: int, 1: string}
     */
    protected function resolveGroupSizing(int $totalPeserta): array
    {
        if ($totalPeserta < 2) {
            return [0, 'Minimal 2 peserta'];
        }

        if ($totalPeserta < 20) {
            return [max(1, (int) floor($totalPeserta / 2)), '50% Atas / 50% Bawah'];
        }

        return [max(1, (int) round($totalPeserta * 0.27)), '27% Atas / 27% Bawah'];
    }

    protected function classifyDifficulty(float $p): string
    {
        if ($p < 0.30) {
            return 'Sukar';
        }

        if ($p <= 0.70) {
            return 'Sedang';
        }

        return 'Mudah';
    }

    protected function classifyDiscrimination(float $d): string
    {
        if ($d < 0.20) {
            return 'Jelek';
        }

        if ($d < 0.40) {
            return 'Cukup';
        }

        if ($d < 0.70) {
            return 'Baik';
        }

        return 'Sangat Baik';
    }

    protected function buildItemRecommendation(float $p, float $d, int $totalPeserta): string
    {
        if ($totalPeserta < 2) {
            return 'Butuh lebih banyak peserta untuk evaluasi daya pembeda.';
        }

        if ($d >= 0.40 && $p >= 0.30 && $p <= 0.70) {
            return 'Layak & Ideal (Simpan di Bank Soal)';
        }

        if ($d >= 0.40) {
            return $p > 0.70 ? 'Baik (Cenderung Mudah)' : 'Baik (Cenderung Sukar)';
        }

        if ($d >= 0.20) {
            return 'Cukup / Perlu Revisi Ringan';
        }

        if ($d < 0) {
            return 'Ditolak / Periksa Kunci (Daya Pembeda Negatif)';
        }

        return 'Revisi Total / Ganti Butir Soal';
    }

    /**
     * Hitung distribusi pemilih setiap opsi (analisis pengecoh) untuk PG, BS, & MCMA.
     *
     * @param  array<int, array<string, mixed>>  $scoredAttempts
     * @return array<int, array<string, mixed>>
     */
    protected function analyzeDistractors(Soal $soal, array $scoredAttempts, int $totalPeserta): array
    {
        if (! in_array($soal->tipe, ['pilihan_ganda', 'benar_salah', 'pilihan_ganda_kompleks'], true)) {
            return [];
        }

        $counts = [];
        foreach ($soal->opsis as $opsi) {
            $counts[$opsi->id] = 0;
        }

        foreach ($scoredAttempts as $row) {
            /** @var ExamAnswer|null $answer */
            $answer = $row['answers'][$soal->id] ?? null;
            if (! $answer) {
                continue;
            }

            $selectedIds = array_unique(array_map('intval', (array) ($answer->selected_opsi_ids ?? [])));
            foreach ($selectedIds as $opsiId) {
                if (array_key_exists($opsiId, $counts)) {
                    $counts[$opsiId]++;
                }
            }
        }

        $result = [];
        foreach ($soal->opsis as $opsi) {
            $count = $counts[$opsi->id] ?? 0;
            $pct = $totalPeserta > 0 ? round(($count / $totalPeserta) * 100, 1) : 0.0;

            $status = 'Pengecoh Pasif (0%)';
            if ($opsi->is_benar) {
                $status = 'Kunci Jawaban';
            } elseif ($count > 0) {
                $status = $pct >= 5.0 ? 'Pengecoh Efektif' : 'Kurang Dipilih (<5%)';
            }

            $result[] = [
                'opsi_id' => $opsi->id,
                'label' => $opsi->label,
                'teks' => $this->excerptQuestion((string) $opsi->teks, 90),
                'is_benar' => (bool) $opsi->is_benar,
                'count' => $count,
                'percentage' => $pct,
                'status' => $status,
            ];
        }

        return $result;
    }

    /**
     * Hitung reliabilitas tes KR-20 berdasarkan skor biner total peserta.
     *
     * @param  Collection<int, int>  $binaryTotals
     */
    protected function calculateKr20(int $k, float $sumPq, Collection $binaryTotals): ?float
    {
        $n = $binaryTotals->count();
        if ($k <= 1 || $n <= 1) {
            return null;
        }

        $mean = (float) $binaryTotals->average();
        $squaredDiffSum = $binaryTotals->sum(fn (int $x) => ($x - $mean) ** 2);
        $variance = $squaredDiffSum / $n;

        if ($variance <= 0.0) {
            return null;
        }

        $kr20 = ($k / ($k - 1)) * (1.0 - ($sumPq / $variance));

        return round($kr20, 3);
    }

    protected function excerptQuestion(string $html, int $limit = 110): string
    {
        $plain = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode($html, ENT_QUOTES, 'UTF-8'))) ?? '');
        if (mb_strlen($plain) <= $limit) {
            return $plain !== '' ? $plain : '-';
        }

        return mb_substr($plain, 0, $limit - 1).'…';
    }
}
