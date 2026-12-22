<?php

namespace App\Services;

use App\Models\CbtSetting;
use App\Models\ExamActivityLog;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\ExamCharacterReport;

class CharacterReportService
{
    /**
     * Nilai default kriteria rapor karakter (skala awal 100).
     *
     * @var array<string, int>
     */
    public const DEFAULTS = [
        'penalty_tab_hidden' => 15,
        'penalty_double_session' => 30,
        'penalty_discipline' => 15,
        'penalty_status_dilanggar' => 15,
        'penalty_unanswered_factor' => 40,
        'penalty_timeout_incomplete' => 10,
        'threshold_sangat_baik' => 90,
        'threshold_baik' => 75,
        'threshold_cukup' => 60,
    ];

    public const TEMPLATE_DEFAULTS = [
        'template_clean' => 'Menyelesaikan ujian dengan jujur dan disiplin tanpa catatan pelanggaran.',
        'template_violation' => 'Tercatat {total_pelanggaran} pelanggaran tata tertib ujian{rincian}.',
        'template_completion' => 'Menyelesaikan {terjawab} dari {total_soal} butir soal.',
        'template_closing' => 'Predikat karakter: {predikat}.',
    ];

    /**
     * @return array<string, int>
     */
    public static function getCriteria(): array
    {
        $criteria = [];
        foreach (self::DEFAULTS as $key => $default) {
            $criteria[$key] = max(0, min(100, (int) CbtSetting::get("karakter_{$key}", $default)));
        }

        return $criteria;
    }

    /**
     * @return array<string, string>
     */
    public static function getTemplates(): array
    {
        $templates = [];
        foreach (self::TEMPLATE_DEFAULTS as $key => $default) {
            $templates[$key] = (string) CbtSetting::get("karakter_{$key}", $default);
        }

        return $templates;
    }

    /**
     * @param  array<string, int>  $criteria
     */
    public static function saveCriteria(array $criteria): void
    {
        foreach (self::DEFAULTS as $key => $default) {
            $value = max(0, min(100, (int) ($criteria[$key] ?? $default)));
            CbtSetting::set("karakter_{$key}", (string) $value);
        }
    }

    /**
     * @param  array<string, string>  $templates
     */
    public static function saveTemplates(array $templates): void
    {
        foreach (self::TEMPLATE_DEFAULTS as $key => $default) {
            CbtSetting::set("karakter_{$key}", trim((string) ($templates[$key] ?? $default)));
        }
    }

    public function generateForAttempt(ExamAttempt $attempt): ExamCharacterReport
    {
        $criteria = self::getCriteria();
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

        $kejujuran = max(
            0,
            min(100, 100 - ($tabViolations * $criteria['penalty_tab_hidden']) - ($doubleSession * $criteria['penalty_double_session']))
        );
        $kedisiplinan = max(
            0,
            min(100, 100 - ($disciplineViolations * $criteria['penalty_discipline']) - ($attempt->status === 'dilanggar' ? $criteria['penalty_status_dilanggar'] : 0))
        );
        $tanggungJawab = max(
            0,
            min(
                100,
                (int) round(100 - ((1.0 - $answeredRatio) * $criteria['penalty_unanswered_factor']) - ($attempt->status === 'waktu_habis' && $answeredRatio < 1.0 ? $criteria['penalty_timeout_incomplete'] : 0))
            )
        );
        $integritas = max(0, min(100, (int) round(($kejujuran + $kedisiplinan + $tanggungJawab) / 3)));

        $predikat = match (true) {
            $integritas >= $criteria['threshold_sangat_baik'] => 'Sangat Baik',
            $integritas >= $criteria['threshold_baik'] => 'Baik',
            $integritas >= $criteria['threshold_cukup'] => 'Cukup',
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
        $templates = self::getTemplates();
        $parts = [];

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

        $replacements = [
            '{total_pelanggaran}' => (string) $totalViolations,
            '{rincian}' => $detailStr,
            '{terjawab}' => (string) $answered,
            '{total_soal}' => (string) $total,
            '{predikat}' => $predikat,
        ];

        $openingTpl = $totalViolations === 0
            ? trim($templates['template_clean'])
            : trim($templates['template_violation']);

        if ($openingTpl !== '') {
            $parts[] = strtr($openingTpl, $replacements);
        }

        $completionTpl = trim($templates['template_completion']);
        if ($total > 0 && $completionTpl !== '') {
            $parts[] = strtr($completionTpl, $replacements);
        }

        $closingTpl = trim($templates['template_closing']);
        if ($closingTpl !== '') {
            $parts[] = strtr($closingTpl, $replacements);
        }

        return implode(' ', $parts);
    }
}
