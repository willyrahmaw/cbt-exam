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
        'penalty_shortcut_audit' => 5,
        'penalty_discipline' => 15,
        'penalty_status_dilanggar' => 15,
        'penalty_unanswered_factor' => 40,
        'penalty_timeout_incomplete' => 10,
        'fast_submit_threshold_seconds' => 5,
        'penalty_fast_submit' => 25,
        'threshold_sangat_baik' => 90,
        'threshold_baik' => 75,
        'threshold_cukup' => 60,
    ];

    public const TEMPLATE_DEFAULTS = [
        'template_clean' => 'Menyelesaikan ujian dengan jujur dan disiplin tanpa catatan pelanggaran.',
        'template_violation' => 'Tercatat {total_pelanggaran} pelanggaran tata tertib ujian{rincian}.',
        'template_completion' => 'Menyelesaikan {terjawab} dari {total_soal} butir soal.',
        'template_fast_submit' => 'Menyelesaikan ujian sangat cepat ({durasi_detik} detik), terindikasi kurang bersungguh-sungguh.',
        'template_shortcut_audit' => 'Tercatat aktivitas pintasan: {rincian_pintasan}.',
        'template_closing' => 'Predikat karakter: {predikat}.',
    ];

    /**
     * @return array<string, int>
     */
    public static function getCriteria(): array
    {
        $criteria = [];
        foreach (self::DEFAULTS as $key => $default) {
            $max = $key === 'fast_submit_threshold_seconds' ? 3600 : 100;
            $criteria[$key] = max(0, min($max, (int) CbtSetting::get("karakter_{$key}", $default)));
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
            $max = $key === 'fast_submit_threshold_seconds' ? 3600 : 100;
            $value = max(0, min($max, (int) ($criteria[$key] ?? $default)));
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
        $contextMenuCount = $logs->where('event_type', 'context_menu')->count();
        $copyPasteCount = $logs->whereIn('event_type', ['copy', 'cut', 'paste'])->count();
        $devToolsCount = $logs->whereIn('event_type', ['dev_tools', 'print_screen', 'view_source', 'print_attempt', 'save_attempt'])->count();
        $shortcutAuditCount = $contextMenuCount + $copyPasteCount + $devToolsCount;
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
            min(
                100,
                100
                - ($tabViolations * $criteria['penalty_tab_hidden'])
                - ($doubleSession * $criteria['penalty_double_session'])
                - ($shortcutAuditCount * $criteria['penalty_shortcut_audit'])
            )
        );
        $kedisiplinan = max(
            0,
            min(100, 100 - ($disciplineViolations * $criteria['penalty_discipline']) - ($attempt->status === 'dilanggar' ? $criteria['penalty_status_dilanggar'] : 0))
        );
        $fastThreshold = (int) ($criteria['fast_submit_threshold_seconds'] ?? 5);
        $elapsedSeconds = ($attempt->started_at && $attempt->finished_at)
            ? max(0, (int) $attempt->started_at->diffInSeconds($attempt->finished_at))
            : null;
        $hasFastSubmitLog = $logs->where('event_type', 'submit_terlalu_cepat')->isNotEmpty();
        $isFastSubmit = $attempt->status === 'selesai'
            && $fastThreshold > 0
            && (($elapsedSeconds !== null && $elapsedSeconds < $fastThreshold) || $hasFastSubmitLog);

        $tanggungJawab = max(
            0,
            min(
                100,
                (int) round(
                    100
                    - ((1.0 - $answeredRatio) * $criteria['penalty_unanswered_factor'])
                    - ($attempt->status === 'waktu_habis' && $answeredRatio < 1.0 ? $criteria['penalty_timeout_incomplete'] : 0)
                    - ($isFastSubmit ? $criteria['penalty_fast_submit'] : 0)
                )
            )
        );
        $integritas = max(0, min(100, (int) round(($kejujuran + $kedisiplinan + $tanggungJawab) / 3)));

        $predikat = match (true) {
            $integritas >= $criteria['threshold_sangat_baik'] => 'Sangat Baik',
            $integritas >= $criteria['threshold_baik'] => 'Baik',
            $integritas >= $criteria['threshold_cukup'] => 'Cukup',
            default => 'Perlu Pembinaan',
        };

        $shortcutDetails = [];
        if ($contextMenuCount > 0) {
            $shortcutDetails[] = "{$contextMenuCount}x klik kanan";
        }
        if ($copyPasteCount > 0) {
            $shortcutDetails[] = "{$copyPasteCount}x copy/cut/paste";
        }
        if ($devToolsCount > 0) {
            $shortcutDetails[] = "{$devToolsCount}x pintasan terlarang";
        }

        $deskripsi = $this->buildDescription(
            (int) $attempt->violation_count,
            $tabViolations,
            $disciplineViolations,
            $doubleSession,
            $answeredQuestions,
            $totalQuestions,
            $predikat,
            $isFastSubmit,
            $elapsedSeconds,
            implode(', ', $shortcutDetails)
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
        string $predikat,
        bool $isFastSubmit = false,
        ?int $elapsedSeconds = null,
        string $shortcutDetailStr = ''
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
            '{durasi_detik}' => (string) ($elapsedSeconds ?? 0),
            '{rincian_pintasan}' => $shortcutDetailStr,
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

        $fastSubmitTpl = trim($templates['template_fast_submit']);
        if ($isFastSubmit && $fastSubmitTpl !== '') {
            $parts[] = strtr($fastSubmitTpl, $replacements);
        }

        $shortcutTpl = trim($templates['template_shortcut_audit']);
        if ($shortcutDetailStr !== '' && $shortcutTpl !== '') {
            $parts[] = strtr($shortcutTpl, $replacements);
        }

        $closingTpl = trim($templates['template_closing']);
        if ($closingTpl !== '') {
            $parts[] = strtr($closingTpl, $replacements);
        }

        return implode(' ', $parts);
    }
}
