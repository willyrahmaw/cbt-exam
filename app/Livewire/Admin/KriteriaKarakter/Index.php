<?php

namespace App\Livewire\Admin\KriteriaKarakter;

use App\Models\AuditLog;
use App\Models\ExamCharacterReport;
use App\Models\User;
use App\Services\CharacterReportService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Index extends Component
{
    public int $penalty_tab_hidden = 15;

    public int $penalty_double_session = 30;

    public int $penalty_shortcut_audit = 5;

    public int $penalty_discipline = 15;

    public int $penalty_status_dilanggar = 15;

    public int $penalty_unanswered_factor = 40;

    public int $penalty_timeout_incomplete = 10;

    public int $fast_submit_threshold_seconds = 5;

    public int $penalty_fast_submit = 25;

    public int $threshold_sangat_baik = 90;

    public int $threshold_baik = 75;

    public int $threshold_cukup = 60;

    public string $template_clean = '';

    public string $template_violation = '';

    public string $template_completion = '';

    public string $template_fast_submit = '';

    public string $template_shortcut_audit = '';

    public string $template_closing = '';

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->isAdmin(), 403, 'Hanya Admin yang dapat mengatur kriteria rapor karakter.');

        $this->loadFromCriteria(CharacterReportService::getCriteria());
        $this->loadFromTemplates(CharacterReportService::getTemplates());
    }

    public function save(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->isAdmin(), 403);

        $this->validate([
            'penalty_tab_hidden' => ['required', 'integer', 'min:0', 'max:100'],
            'penalty_double_session' => ['required', 'integer', 'min:0', 'max:100'],
            'penalty_shortcut_audit' => ['required', 'integer', 'min:0', 'max:100'],
            'penalty_discipline' => ['required', 'integer', 'min:0', 'max:100'],
            'penalty_status_dilanggar' => ['required', 'integer', 'min:0', 'max:100'],
            'penalty_unanswered_factor' => ['required', 'integer', 'min:0', 'max:100'],
            'penalty_timeout_incomplete' => ['required', 'integer', 'min:0', 'max:100'],
            'fast_submit_threshold_seconds' => ['required', 'integer', 'min:0', 'max:3600'],
            'penalty_fast_submit' => ['required', 'integer', 'min:0', 'max:100'],
            'threshold_sangat_baik' => ['required', 'integer', 'min:1', 'max:100'],
            'threshold_baik' => ['required', 'integer', 'min:1', 'max:99', 'lt:threshold_sangat_baik'],
            'threshold_cukup' => ['required', 'integer', 'min:0', 'max:98', 'lt:threshold_baik'],
            'template_clean' => ['nullable', 'string', 'max:400'],
            'template_violation' => ['nullable', 'string', 'max:400'],
            'template_completion' => ['nullable', 'string', 'max:300'],
            'template_fast_submit' => ['nullable', 'string', 'max:400'],
            'template_shortcut_audit' => ['nullable', 'string', 'max:400'],
            'template_closing' => ['nullable', 'string', 'max:300'],
        ], [
            'threshold_baik.lt' => 'Batas nilai Baik harus lebih kecil dari Sangat Baik.',
            'threshold_cukup.lt' => 'Batas nilai Cukup harus lebih kecil dari Baik.',
        ]);

        $payload = $this->currentPayload();
        $templatePayload = $this->currentTemplates();
        CharacterReportService::saveCriteria($payload);
        CharacterReportService::saveTemplates($templatePayload);

        AuditLog::record(
            'karakter.criteria_updated',
            'Memperbarui kriteria & ambang predikat Rapor Karakter',
            'cbt_settings',
            null,
            $payload
        );

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Tersimpan',
            'message' => 'Kriteria Rapor Karakter berhasil diperbarui.',
        ]);
    }

    public function resetDefaults(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->isAdmin(), 403);

        $this->loadFromCriteria(CharacterReportService::DEFAULTS);
        $this->loadFromTemplates(CharacterReportService::TEMPLATE_DEFAULTS);
        CharacterReportService::saveCriteria(CharacterReportService::DEFAULTS);
        CharacterReportService::saveTemplates(CharacterReportService::TEMPLATE_DEFAULTS);

        AuditLog::record(
            'karakter.criteria_reset',
            'Mengembalikan kriteria Rapor Karakter ke nilai default',
            'cbt_settings',
            null
        );

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Direset ke Default',
            'message' => 'Kriteria Rapor Karakter dikembalikan ke pengaturan awal.',
        ]);
    }

    public function recalculateAll(CharacterReportService $service): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->isAdmin(), 403);

        $this->save();

        $count = 0;
        ExamCharacterReport::with('attempt')
            ->chunkById(100, function ($reports) use ($service, &$count): void {
                foreach ($reports as $report) {
                    if ($report->attempt) {
                        $service->generateForAttempt($report->attempt);
                        $count++;
                    }
                }
            });

        AuditLog::record(
            'karakter.recalculated',
            "Menghitung ulang {$count} data Rapor Karakter dengan kriteria terbaru",
            'exam_character_reports',
            null,
            ['count' => $count]
        );

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Hitung Ulang Selesai',
            'message' => "{$count} rapor karakter berhasil diperbarui mengikuti kriteria terbaru.",
        ]);
    }

    public function render(): View
    {
        return view('livewire.admin.kriteria-karakter.index', [
            'totalReports' => ExamCharacterReport::count(),
        ])->with('title', 'Kriteria Rapor Karakter - CBT Admin');
    }

    /**
     * @param  array<string, int>  $criteria
     */
    private function loadFromCriteria(array $criteria): void
    {
        foreach (CharacterReportService::DEFAULTS as $key => $default) {
            $this->{$key} = (int) ($criteria[$key] ?? $default);
        }
    }

    /**
     * @param  array<string, string>  $templates
     */
    private function loadFromTemplates(array $templates): void
    {
        foreach (CharacterReportService::TEMPLATE_DEFAULTS as $key => $default) {
            $this->{$key} = (string) ($templates[$key] ?? $default);
        }
    }

    /**
     * @return array<string, string>
     */
    private function currentTemplates(): array
    {
        return [
            'template_clean' => $this->template_clean,
            'template_violation' => $this->template_violation,
            'template_completion' => $this->template_completion,
            'template_fast_submit' => $this->template_fast_submit,
            'template_shortcut_audit' => $this->template_shortcut_audit,
            'template_closing' => $this->template_closing,
        ];
    }

    /**
     * @return array<string, int>
     */
    private function currentPayload(): array
    {
        return [
            'penalty_tab_hidden' => $this->penalty_tab_hidden,
            'penalty_double_session' => $this->penalty_double_session,
            'penalty_shortcut_audit' => $this->penalty_shortcut_audit,
            'penalty_discipline' => $this->penalty_discipline,
            'penalty_status_dilanggar' => $this->penalty_status_dilanggar,
            'penalty_unanswered_factor' => $this->penalty_unanswered_factor,
            'penalty_timeout_incomplete' => $this->penalty_timeout_incomplete,
            'fast_submit_threshold_seconds' => $this->fast_submit_threshold_seconds,
            'penalty_fast_submit' => $this->penalty_fast_submit,
            'threshold_sangat_baik' => $this->threshold_sangat_baik,
            'threshold_baik' => $this->threshold_baik,
            'threshold_cukup' => $this->threshold_cukup,
        ];
    }
}
