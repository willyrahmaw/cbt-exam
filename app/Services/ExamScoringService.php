<?php

namespace App\Services;

use App\Models\ExamAttempt;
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

                    $score = $totalPairs > 0
                        ? round($maxPoin * ($correctPairs / $totalPairs), 2)
                        : 0.0;
                    $isCorrect = ($totalPairs > 0 && $correctPairs === $totalPairs);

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
}
