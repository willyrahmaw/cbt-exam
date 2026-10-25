<?php

namespace App\Livewire\Admin;

use App\Models\CbtSetting;
use App\Models\ExamActivityLog;
use App\Models\ExamAttempt;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

class Dashboard extends Component
{
    #[Layout('layouts.admin')]
    #[Title('Dashboard Administrator - CBT System')]
    public function render()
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

        $stats = [
            'total_siswa' => User::where('role', 'siswa')->count(),
            'total_guru' => User::where('role', 'guru')->count(),
            'total_kelas' => Kelas::count(),
            'total_mapel' => MataPelajaran::count(),
            'total_soal' => Soal::count(),
            'total_ujian' => Ujian::count(),
        ];

        $examLiveStats = [
            'ujian_aktif' => Ujian::where('is_active', true)->count(),
            'peserta_berlangsung' => ExamAttempt::where('status', 'berlangsung')->count(),
            'peserta_selesai' => ExamAttempt::whereIn('status', ['selesai', 'waktu_habis'])->count(),
            'peserta_dilanggar' => ExamAttempt::where('status', 'dilanggar')->count(),
            'menunggu_koreksi' => ExamAttempt::where('needs_grading', true)->count(),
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

        return view('livewire.admin.dashboard', compact(
            'schoolSettings',
            'currentZoneLabel',
            'currentTime',
            'stats',
            'examLiveStats',
            'recentExams',
            'recentViolations'
        ));
    }
}
