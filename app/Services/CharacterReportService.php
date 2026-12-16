<?php

namespace App\Services;

use App\Models\ExamActivityLog;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamCharacterReport;

class CharacterReportService
{
    public function generateForAttempt(ExamAttempt $attempt): ExamCharacterReport
    {
        $logs = ExamActivityLog::where('exam_attempt_id', $attempt->id)->get(['event_type']);

        $tabViolations = $logs->whereIn('event_type', ['tab_hidden', 'window_blur'])->count();
        $doubleSession = $logs->where('event_type', 'sesi_ganda')->count();
        $disciplineViolations = $logs->whereIn('event_type', [
            'fullscreen_exit',
            'split_screen',
            'floating_overlay',
        ])->count();

        $totalQuestions = ExamAnswer::where('exam_attempt_id', $attempt->id)->count();
        $answeredQuestions = ExamAnswer::where('exam_attempt_id', $attempt->id)
            ->where(function ($q) {
                $q->whereNotNull('selected_opsi_ids')
                    ->orWhere(function ($sq) {
                        $sq->whereNotNull('jawaban_teks')->where('jawaban_teks', '!=', '');
                    });
            })
            ->count();

        $answeredRatio = $totalQuestions > 0 ? ($answeredQuestions / $totalQuestions) : 1.0;

        $kejujuran = max(0, min(100, 100 - ($tabViolations * 15) - ($doubleSession * 30)));
        $kedisiplinan = max(
            0,
            min(100, 100 - ($disciplineViolations * 15) - ($attempt->status === 'dilanggar' ? 15 : 0))
        );
        $tanggungJawab = max(
            0,
            min(
                100,
                (int) round(100 - ((1.0 - $answeredRatio) * 40) - ($attempt->status === 'waktu_habis' && $answeredRatio < 1.0 ? 10 : 0))
            )
        );
        $integritas = max(0, min(100, (int) round(($kejujuran + $kedisiplinan + $tanggungJawab) / 3)));

        $predikat = match (true) {
            $integritas >= 90 => 'Sangat Baik',
            $integritas >= 75 => 'Baik',
            $integritas >= 60 => 'Cukup',
            default => 'Perlu Pembinaan',
        };

        $deskripsi = $this->buildDescription(
            (int) $attempt->violation_count,
            $tabViolations,
            $disciplineViolations,
            $doubleSession,
            $answeredQuestions,
            $totalQuestions,
            $predikat
        );

        return ExamCharacterReport::updateOrCreate(
            ['exam_attempt_id' => $attempt->id],
            [
                'user_id' => $attempt->user_id,
                'ujian_id' => $attempt->ujian_id,
                'kejujuran' => $kejujuran,
                'kedisiplinan' => $kedisiplinan,
                'tanggung_jawab' => $tanggungJawab,
                'integritas' => $integritas,
                'predikat' => $predikat,
                'catatan_deskripsi' => $deskripsi,
            ]
        );
    }

    private function buildDescription(
        int $totalViolations,
        int $tabViolations,
        int $disciplineViolations,
        int $doubleSession,
        int $answered,
        int $total,
        string $predikat
    ): string {
        $parts = [];

        if ($totalViolations === 0) {
            $parts[] = 'Menyelesaikan ujian dengan jujur dan disiplin tanpa catatan pelanggaran.';
        } else {
            $details = [];
            if ($tabViolations > 0) {
                $details[] = "{$tabViolations}x berpindah tab/jendela";
            }
            if ($disciplineViolations > 0) {
                $details[] = "{$disciplineViolations}x keluar layar penuh";
            }
            if ($doubleSession > 0) {
                $details[] = "{$doubleSession}x sesi ganda";
            }
            $detailStr = $details !== [] ? ' ('.implode(', ', $details).')' : '';
            $parts[] = "Tercatat {$totalViolations} pelanggaran tata tertib ujian{$detailStr}.";
        }

        if ($total > 0) {
            $parts[] = "Menyelesaikan {$answered} dari {$total} butir soal.";
        }

        $parts[] = "Predikat karakter: {$predikat}.";

        return implode(' ', $parts);
    }
}
