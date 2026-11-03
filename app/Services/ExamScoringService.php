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
                    // Jawaban benar dicocokkan dengan opsi atau kunci_jawaban_singkat (dukungan multibyte UTF-8 untuk Prancis & Jawa)
                    $correctAnswers = $soal->opsis->pluck('teks')->map(fn ($t) => mb_strtolower(trim($t), 'UTF-8'))->toArray();
                    if (! empty($soal->kunci_jawaban_singkat)) {
                        $correctAnswers[] = mb_strtolower(trim($soal->kunci_jawaban_singkat), 'UTF-8');
                    }
                    $studentText = mb_strtolower(trim($answer->jawaban_teks ?? ''), 'UTF-8');

                    $isCorrect = ! empty($studentText) && in_array($studentText, $correctAnswers);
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
    }
}
