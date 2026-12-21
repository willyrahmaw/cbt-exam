<?php

namespace App\Livewire\Admin;

use App\Models\AbsensiPiketHarian;
use App\Models\CbtSetting;
use App\Models\ExamActivityLog;
use App\Models\ExamAttempt;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\User;
use App\Services\AcademicSummaryService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

class Dashboard extends Component
{
    #[Layout('layouts.admin')]
    #[Title('Dashboard Administrator - CBT System')]
    public function render(AcademicSummaryService $summaryService)
    {
        $schoolSettings = [
            'school_name' => CbtSetting::get('school_name', 'SMA / SMK CBT Unggulan'),
            'academic_year' => CbtSetting::get('academic_year', '2026/2027'),
            'semester' => CbtSetting::get('semester', 'Ganjil'),
            'timezone' => CbtSetting::get('timezone', 'Asia/Jakarta'),
            'enable_anti_cheat' => (bool) CbtSetting::get('enable_anti_cheat', true),
            'default_password' => CbtSetting::get('default_password', 'password123'),
        ];

        $timezoneLabels = [
            'Asia/Jakarta' => 'WIB (UTC+7)',
            'Asia/Makassar' => 'WITA (UTC+8)',
            'Asia/Jayapura' => 'WIT (UTC+9)',
        ];
        $currentZoneLabel = $timezoneLabels[$schoolSettings['timezone']] ?? 'WIB';
        $currentTime = now()->timezone($schoolSettings['timezone']);

        $userCounts = User::query()
            ->selectRaw("SUM(CASE WHEN role = 'siswa' THEN 1 ELSE 0 END) as total_siswa")
            ->selectRaw("SUM(CASE WHEN role = 'guru' THEN 1 ELSE 0 END) as total_guru")
            ->first();

        $ujianCounts = Ujian::query()
            ->selectRaw('COUNT(*) as total_ujian')
            ->selectRaw('SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as ujian_aktif')
            ->first();

        $attemptCounts = ExamAttempt::query()
            ->selectRaw("SUM(CASE WHEN status = 'berlangsung' THEN 1 ELSE 0 END) as peserta_berlangsung")
            ->selectRaw("SUM(CASE WHEN status IN ('selesai', 'waktu_habis') THEN 1 ELSE 0 END) as peserta_selesai")
            ->selectRaw("SUM(CASE WHEN status = 'dilanggar' THEN 1 ELSE 0 END) as peserta_dilanggar")
            ->selectRaw('SUM(CASE WHEN needs_grading = 1 THEN 1 ELSE 0 END) as menunggu_koreksi')
            ->first();

        $stats = [
            'total_siswa' => (int) ($userCounts->total_siswa ?? 0),
            'total_guru' => (int) ($userCounts->total_guru ?? 0),
            'total_kelas' => Kelas::count(),
            'total_mapel' => MataPelajaran::count(),
            'total_soal' => Soal::count(),
            'total_ujian' => (int) ($ujianCounts->total_ujian ?? 0),
        ];

        $examLiveStats = [
            'ujian_aktif' => (int) ($ujianCounts->ujian_aktif ?? 0),
            'peserta_berlangsung' => (int) ($attemptCounts->peserta_berlangsung ?? 0),
            'peserta_selesai' => (int) ($attemptCounts->peserta_selesai ?? 0),
            'peserta_dilanggar' => (int) ($attemptCounts->peserta_dilanggar ?? 0),
            'menunggu_koreksi' => (int) ($attemptCounts->menunggu_koreksi ?? 0),
        ];

        $recentExams = Ujian::with(['mataPelajaran', 'guru', 'kelas'])
            ->latest()
            ->take(5)
            ->get();

        $recentViolations = ExamActivityLog::with(['attempt.user', 'attempt.ujian'])
            ->whereIn('event_type', [
                'fullscreen_exit',
                'tab_hidden',
                'window_blur',
                'context_menu',
                'devtools_attempt',
                'copy_paste_blocked',
                'shortcut_blocked',
                'multiple_sessions_detected',
            ])
            ->latest('created_at')
            ->take(5)
            ->get();

        $analytics = $summaryService->getAdminWakaAnalytics();

        $allKelas = Kelas::orderBy('tingkat')->orderBy('nama')->get(['id', 'nama']);
        $piketDoneIds = AbsensiPiketHarian::whereDate('tanggal', now()->toDateString())
            ->pluck('kelas_id')
            ->all();
        $piketMissingClasses = $allKelas->whereNotIn('id', $piketDoneIds)->pluck('nama')->values()->all();
        $piketSummary = [
            'done' => count($piketDoneIds),
            'total' => $allKelas->count(),
            'missing' => $piketMissingClasses,
        ];

        return view('livewire.admin.dashboard', compact(
            'schoolSettings',
            'currentZoneLabel',
            'currentTime',
            'stats',
            'examLiveStats',
            'recentExams',
            'recentViolations',
            'analytics',
            'piketSummary'
        ));
    }
}
