<?php

namespace App\Services;

use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Soal;
use Carbon\Carbon;

class ExamScoringService
{
    /**
     * Hitung nilai otomatis untuk semua butir soal objektif dalam satu attempt ujian.
     */
    public function gradeAttempt(ExamAttempt $attempt, ?string $finalStatus = 'selesai'): void
    {
        $attempt->load(['ujian.soals', 'answers.soal.opsis']);

        $totalAutoScore = 0.0;
        $hasEssay = false;

        // Buat mapping bobot poin per soal dari tabel pivot ujian_soal
        $poinMap = [];
        foreach ($attempt->ujian->soals as $soalUjian) {
            $poinMap[$soalUjian->id] = (float) ($soalUjian->pivot->poin_override ?? $soalUjian->poin);
        }

        foreach ($attempt->answers as $answer) {
            $soal = $answer->soal;
            $maxPoin = $poinMap[$soal->id] ?? (float) $soal->poin;

            switch ($soal->tipe) {
                case 'pilihan_ganda':
                case 'benar_salah':
                    $correctOpsi = $soal->opsis->firstWhere('is_benar', true);
                    $selectedIds = (array) ($answer->selected_opsi_ids ?? []);
                    $isCorrect = false;

                    if ($correctOpsi && count($selectedIds) === 1 && (int) $selectedIds[0] === $correctOpsi->id) {
                        $isCorrect = true;
                    }

                    $score = $isCorrect ? $maxPoin : 0.0;
                    $answer->update([
                        'is_correct' => $isCorrect,
                        'score_obtained' => $score,
                        'is_graded' => true,
                        'graded_at' => Carbon::now(),
                    ]);
                    $totalAutoScore += $score;
                    break;

                case 'pilihan_ganda_kompleks':
                    $correctOpsiIds = $soal->opsis->where('is_benar', true)->pluck('id')->sort()->values()->toArray();
                    $selectedIds = collect((array) ($answer->selected_opsi_ids ?? []))->map(fn ($id) => (int) $id)->sort()->values()->toArray();

                    $isCorrect = ($correctOpsiIds === $selectedIds);
                    $score = $isCorrect ? $maxPoin : 0.0;

                    $answer->update([
                        'is_correct' => $isCorrect,
                        'score_obtained' => $score,
                        'is_graded' => true,
                        'graded_at' => Carbon::now(),
                    ]);
                    $totalAutoScore += $score;
                    break;

                case 'isian_singkat':
                    $studentText = mb_strtolower(trim($answer->jawaban_teks ?? ''), 'UTF-8');
                    $isCorrect = false;

                    if ($soal->isDynamic()) {
                        $dynamicService = app(DynamicQuestionService::class);
                        $params = (array) ($answer->rendered_params ?? []);
                        $expected = trim((string) ($answer->expected_answer ?? ''));
                        if ($expected === '' && ! empty($soal->kunci_jawaban_singkat)) {
                            $expected = $dynamicService->renderText($soal->kunci_jawaban_singkat, $params);
                        }
                        $tolerance = (float) ($soal->param_config['tolerance'] ?? 0.01);
                        if ($expected !== '') {
                            $isCorrect = $dynamicService->isAnswerMatch($expected, (string) ($answer->jawaban_teks ?? ''), $tolerance);
                        }

                        $score = $isCorrect ? $maxPoin : 0.0;
                        $answer->update([
                            'is_correct' => $isCorrect,
                            'score_obtained' => $score,
                            'is_graded' => true,
                            'graded_at' => Carbon::now(),
                        ]);
                        $totalAutoScore += $score;
                        break;
                    }

                    // Jawaban benar dicocokkan dengan opsi atau kunci_jawaban_singkat (dukungan multibyte UTF-8 untuk Jerman, Prancis & Jawa)
                    $rawCorrect = $soal->opsis->pluck('teks')->toArray();
                    if (! empty($soal->kunci_jawaban_singkat)) {
                        $rawCorrect[] = $soal->kunci_jawaban_singkat;
                    }

                    $correctAnswers = [];
                    foreach ($rawCorrect as $rc) {
                        $parts = preg_split('/[,\|\/\n\r]+/', (string) $rc);
                        foreach ($parts as $p) {
                            $cleaned = mb_strtolower(trim($p), 'UTF-8');
                            if ($cleaned !== '') {
                                $correctAnswers[] = $cleaned;
                            }
                        }
                    }

                    if (! empty($studentText)) {
                        if (in_array($studentText, $correctAnswers)) {
                            $isCorrect = true;
                        } else {
                            // 1. Dukungan fleksibilitas ortografi Jerman: ß <=> ss
                            $studentNormDe = str_replace('ß', 'ss', $studentText);
                            foreach ($correctAnswers as $ca) {
                                if (str_replace('ß', 'ss', $ca) === $studentNormDe) {
                                    $isCorrect = true;
                                    break;
                                }
                            }

                            // 2. Dukungan ortografi & kana Jepang (Zenkaku/Hankaku & pembersihan tanda baca/spasi)
                            if (! $isCorrect) {
                                $studentNormJa = $this->normalizeJapaneseText($studentText);
                                foreach ($correctAnswers as $ca) {
                                    if ($this->normalizeJapaneseText($ca) === $studentNormJa) {
                                        $isCorrect = true;
                                        break;
                                    }
                                }
                            }
                        }
                    }

                    $score = $isCorrect ? $maxPoin : 0.0;

                    $answer->update([
                        'is_correct' => $isCorrect,
                        'score_obtained' => $score,
                        'is_graded' => true,
                        'graded_at' => Carbon::now(),
                    ]);
                    $totalAutoScore += $score;
                    break;

                case 'penjodohan':
                    $pairedOpsis = $soal->opsis->where('is_benar', true)->values();
                    $totalPairs = $pairedOpsis->count();
                    $submittedMap = json_decode((string) ($answer->jawaban_teks ?? ''), true);
                    $submittedMap = is_array($submittedMap) ? $submittedMap : [];

                    $correctPairs = 0;
                    foreach ($pairedOpsis as $pairOpsi) {
                        $selectedRightId = (int) ($submittedMap[(string) $pairOpsi->id] ?? 0);
                        if ($selectedRightId === (int) $pairOpsi->id) {
                            $correctPairs++;
                        }
                    }

                    $isCorrect = ($totalPairs > 0 && $correctPairs === $totalPairs);
                    $score = $isCorrect ? $maxPoin : 0.0;

                    $answer->update([
                        'is_correct' => $isCorrect,
                        'score_obtained' => $score,
                        'is_graded' => true,
                        'graded_at' => Carbon::now(),
                    ]);
                    $totalAutoScore += $score;
                    break;

                case 'matrik_benar_salah':
                    $isCorrect = $this->gradeMatrixTrueFalse($soal, $answer->jawaban_teks);
                    $score = $isCorrect ? $maxPoin : 0.0;

                    $answer->update([
                        'is_correct' => $isCorrect,
                        'score_obtained' => $score,
                        'is_graded' => true,
                        'graded_at' => Carbon::now(),
                    ]);
                    $totalAutoScore += $score;
                    break;

                case 'mengurutkan':
                    $correctOrder = $soal->opsis->sortBy('urutan')->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
                    $selectedOrder = array_values(array_map('intval', (array) ($answer->selected_opsi_ids ?? [])));
                    $isCorrect = $correctOrder !== [] && $correctOrder === $selectedOrder;
                    $score = $isCorrect ? $maxPoin : 0.0;

                    $answer->update([
                        'is_correct' => $isCorrect,
                        'score_obtained' => $score,
                        'is_graded' => true,
                        'graded_at' => Carbon::now(),
                    ]);
                    $totalAutoScore += $score;
                    break;

                case 'pg_kategori':
                case 'klasifikasi':
                    $isCorrect = $this->gradeMappedLabels($soal, $answer->jawaban_teks);
                    $score = $isCorrect ? $maxPoin : 0.0;

                    $answer->update([
                        'is_correct' => $isCorrect,
                        'score_obtained' => $score,
                        'is_graded' => true,
                        'graded_at' => Carbon::now(),
                    ]);
                    $totalAutoScore += $score;
                    break;

                case 'isian_angka':
                    $isCorrect = $this->gradeNumericTolerance($soal, $answer);
                    $score = $isCorrect ? $maxPoin : 0.0;

                    $answer->update([
                        'is_correct' => $isCorrect,
                        'score_obtained' => $score,
                        'is_graded' => true,
                        'graded_at' => Carbon::now(),
                    ]);
                    $totalAutoScore += $score;
                    break;

                case 'penjodohan_banyak':
                    $isCorrect = $this->gradeMultiMatching($soal, $answer->jawaban_teks);
                    $score = $isCorrect ? $maxPoin : 0.0;

                    $answer->update([
                        'is_correct' => $isCorrect,
                        'score_obtained' => $score,
                        'is_graded' => true,
                        'graded_at' => Carbon::now(),
                    ]);
                    $totalAutoScore += $score;
                    break;

                case 'essay':
                    $hasEssay = true;
                    // Essay memerlukan koreksi manual oleh guru
                    if (! $answer->is_graded) {
                        $answer->update([
                            'is_correct' => null,
                            'score_obtained' => 0.0,
                            'is_graded' => false,
                        ]);
                    }
                    break;
            }
        }

        $existingEssayScore = (float) $attempt->score_essay;
        $scoreTotal = $totalAutoScore + $existingEssayScore;

        $attempt->update([
            'status' => $finalStatus ?? 'selesai',
            'finished_at' => $attempt->finished_at ?? Carbon::now(),
            'score_auto' => $totalAutoScore,
            'score_total' => $scoreTotal,
            'needs_grading' => $hasEssay,
        ]);

        app(CharacterReportService::class)->generateForAttempt($attempt->fresh() ?? $attempt);
    }

    /**
     * Normalisasi teks bahasa Jepang untuk penilaian otomatis yang fleksibel:
     * - Mengubah kana setengah-lebar (hankaku) ke penuh-lebar (zenkaku)
     * - Mengubah alfanumerik penuh-lebar ke setengah-lebar
     * - Menghilangkan tag HTML (seperti <ruby>/<rt>), spasi, dan titik akhir (。)
     */
    private function normalizeJapaneseText(string $text): string
    {
        $clean = strip_tags($text);

        if (function_exists('mb_convert_kana')) {
            $clean = mb_convert_kana($clean, 'KVas', 'UTF-8');
        }

        $clean = str_replace([' ', '　', '。'], '', $clean);

        return mb_strtolower($clean, 'UTF-8');
    }

    /**
     * Penilaian Matrik Benar / Salah (All-or-Nothing).
     */
    private function gradeMatrixTrueFalse(Soal $soal, ?string $jawabanTeks): bool
    {
        if ($soal->opsis->isEmpty()) {
            return false;
        }

        $submitted = json_decode((string) ($jawabanTeks ?? ''), true);
        if (! is_array($submitted)) {
            return false;
        }

        foreach ($soal->opsis as $op) {
            $key = (string) $op->id;
            if (! array_key_exists($key, $submitted)) {
                return false;
            }

            $parsed = $this->parseMatrixBool($submitted[$key]);
            if ($parsed === null || $parsed !== (bool) $op->is_benar) {
                return false;
            }
        }

        return true;
    }

    private function parseMatrixBool(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value)) {
            return $value === 1 ? true : ($value === 0 ? false : null);
        }

        $norm = strtolower(trim((string) $value));

        return match ($norm) {
            'benar', 'true', '1', 'b' => true,
            'salah', 'false', '0', 's' => false,
            default => null,
        };
    }

    /**
     * Penilaian Pilihan Ganda Kategori & Tarik-Letakkan Klasifikasi (All-or-Nothing).
     */
    private function gradeMappedLabels(Soal $soal, ?string $jawabanTeks): bool
    {
        if ($soal->opsis->isEmpty()) {
            return false;
        }

        $submitted = json_decode((string) ($jawabanTeks ?? ''), true);
        if (! is_array($submitted)) {
            return false;
        }

        foreach ($soal->opsis as $op) {
            $expected = mb_strtolower(trim((string) $op->pair_teks), 'UTF-8');
            if ($expected === '') {
                return false;
            }

            $chosen = mb_strtolower(trim((string) ($submitted[(string) $op->id] ?? '')), 'UTF-8');
            if ($chosen !== $expected) {
                return false;
            }
        }

        return true;
    }

    /**
     * Penilaian Isian Angka dengan Toleransi ± (mendukung titik, koma desimal, dan soal dinamis).
     */
    private function gradeNumericTolerance(Soal $soal, ExamAnswer $answer): bool
    {
        $rawExpected = (string) ($soal->kunci_jawaban_singkat ?? '');
        if ($soal->isDynamic()) {
            $expectedFromAnswer = trim((string) ($answer->expected_answer ?? ''));
            if ($expectedFromAnswer !== '') {
                $rawExpected = $expectedFromAnswer;
            } elseif ($rawExpected !== '') {
                $rawExpected = app(DynamicQuestionService::class)->renderText(
                    $rawExpected,
                    (array) ($answer->rendered_params ?? [])
                );
            }
        }

        $expectedNum = $this->parseLocaleNumber($rawExpected);
        $studentNum = $this->parseLocaleNumber((string) ($answer->jawaban_teks ?? ''));

        if ($expectedNum === null || $studentNum === null) {
            return false;
        }

        $tolerance = max(0.0, (float) str_replace(',', '.', (string) ($soal->param_config['tolerance'] ?? 0.01)));

        return abs($studentNum - $expectedNum) <= ($tolerance + 1e-9);
    }

    private function parseLocaleNumber(string $raw): ?float
    {
        $normalized = str_replace([',', ' '], ['.', ''], trim($raw));
        if ($normalized === '' || ! preg_match('/^[+-]?(?:\d+\.?\d*|\.\d+)$/', $normalized)) {
            return null;
        }

        return (float) $normalized;
    }

    /**
     * Penilaian Menjodohkan Banyak Pasangan (All-or-Nothing pada seluruh premis kiri).
     */
    private function gradeMultiMatching(Soal $soal, ?string $jawabanTeks): bool
    {
        $leftOpsis = $soal->opsis->where('is_benar', true)->values();
        $rightOpsis = $soal->opsis->where('is_benar', false)->values();
        if ($leftOpsis->isEmpty() || $rightOpsis->isEmpty()) {
            return false;
        }

        $submitted = json_decode((string) ($jawabanTeks ?? ''), true);
        if (! is_array($submitted)) {
            return false;
        }

        $rightByLabel = [];
        $validRightIds = [];
        foreach ($rightOpsis as $rightOp) {
            $rightByLabel[strtoupper(trim((string) $rightOp->label))] = (int) $rightOp->id;
            $validRightIds[(int) $rightOp->id] = true;
        }

        foreach ($leftOpsis as $leftOp) {
            $expectedLabels = json_decode((string) $leftOp->pair_teks, true);
            if (! is_array($expectedLabels) || $expectedLabels === []) {
                return false;
            }

            $expectedIds = [];
            foreach ($expectedLabels as $lbl) {
                $normLabel = strtoupper(trim((string) $lbl));
                if (isset($rightByLabel[$normLabel])) {
                    $expectedIds[] = $rightByLabel[$normLabel];
                }
            }
            $expectedIds = array_values(array_unique($expectedIds));
            sort($expectedIds);

            if ($expectedIds === []) {
                return false;
            }

            $gotIds = array_values(array_unique(array_filter(
                array_map('intval', (array) ($submitted[(string) $leftOp->id] ?? [])),
                fn (int $id) => isset($validRightIds[$id])
            )));
            sort($gotIds);

            if ($expectedIds !== $gotIds) {
                return false;
            }
        }

        return true;
    }
}
