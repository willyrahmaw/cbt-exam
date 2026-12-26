<?php

namespace App\Livewire\Guru\Ujian;

use App\Models\ExamActivityLog;
use App\Models\ExamAttempt;
use App\Models\Ujian;
use App\Models\UjianPengumuman;
use App\Models\User;
use App\Services\ExamQuestionCache;
use App\Services\ExamScoringService;
use App\Services\ExamTokenService;
use App\Services\ProctorService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.guru')]
#[Title('Monitoring Pelaksanaan Ujian - CBT Guru')]
class Monitoring extends Component
{
    use AuthorizesRequests, WithPagination;

    public Ujian $ujian;

    public string $search = '';

    public ?int $filterKelasId = null;

    public string $filterStatus = '';

    public string $filterProgress = ''; // '', 'belum_jawab', 'kurang_50', 'siap_submit'

    public int $perPage = 15;

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, [10, 15, 25, 50, 100], true)) {
            $this->perPage = 15;
        }
        $this->resetPage();
    }

    // Modal Log Aktivitas
    public bool $isLogModalOpen = false;

    public ?ExamAttempt $selectedAttempt = null;

    public array $activeLogs = [];

    // Modal Broadcast Pengumuman ke Layar Siswa
    public bool $isBroadcastModalOpen = false;

    public string $broadcastPesan = '';

    public string $broadcastTipe = 'info';

    public function mount(Ujian $ujian): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('monitoring_ujian', 'read'), 403, 'Peran Anda tidak memiliki izin melihat Monitoring Ujian.');
        $this->authorize('manage', $ujian);
        $this->ujian = $ujian;
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterKelasId(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    public function updatingFilterProgress(): void
    {
        $this->resetPage();
    }

    public function openBroadcastModal(): void
    {
        $this->broadcastPesan = '';
        $this->broadcastTipe = 'info';
        $this->isBroadcastModalOpen = true;
    }

    public function closeBroadcastModal(): void
    {
        $this->isBroadcastModalOpen = false;
        $this->broadcastPesan = '';
    }

    public function sendBroadcast(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('monitoring_ujian', 'update'), 403, 'Peran Anda tidak memiliki izin mengirim pengumuman ujian.');
        $this->authorize('manage', $this->ujian);

        $this->validate([
            'broadcastPesan' => 'required|string|min:3|max:500',
            'broadcastTipe' => 'required|in:info,warning,danger',
        ], [
            'broadcastPesan.required' => 'Pesan pengumuman wajib diisi.',
            'broadcastPesan.min' => 'Pesan pengumuman minimal 3 karakter.',
        ]);

        // Nonaktifkan pengumuman aktif sebelumnya
        UjianPengumuman::where('ujian_id', $this->ujian->id)->update(['is_active' => false]);
        ExamQuestionCache::forgetPengumuman($this->ujian->id);

        // Buat pengumuman baru
        UjianPengumuman::create([
            'ujian_id' => $this->ujian->id,
            'guru_id' => Auth::id(),
            'pesan' => trim($this->broadcastPesan),
            'tipe' => $this->broadcastTipe,
            'is_active' => true,
        ]);

        $this->isBroadcastModalOpen = false;
        $this->broadcastPesan = '';

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Pengumuman Terkirim!',
            'message' => 'Pemberitahuan berhasil disiarkan ke seluruh layar siswa yang sedang mengerjakan ujian.',
        ]);
    }

    public function disableAnnouncement(int $id): void
    {
        $this->authorize('manage', $this->ujian);

        UjianPengumuman::where('id', $id)
            ->where('ujian_id', $this->ujian->id)
            ->update(['is_active' => false]);
        ExamQuestionCache::forgetPengumuman($this->ujian->id);

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Pengumuman Dinonaktifkan',
            'message' => 'Pengumuman telah ditarik dari layar siswa.',
        ]);
    }

    public function resetPasswordSiswa(int $userId): void
    {
        $student = User::where('id', $userId)->where('role', 'siswa')->firstOrFail();
        $newPassword = $student->nomor_induk ?: 'password123';

        $student->update([
            'password' => Hash::make($newPassword),
        ]);

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Password Berhasil Direset',
            'message' => "Password untuk {$student->name} telah direset menjadi: '{$newPassword}'. Berikan kredensial ini kepada siswa untuk login kembali.",
        ]);
    }

    public function regenerateToken(ExamTokenService $tokenService): void
    {
        $this->ensureCanUpdateMonitoring();
        $this->authorize('manage', $this->ujian);

        $newToken = $tokenService->regenerateForUjian($this->ujian);
        $this->ujian->refresh();

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Token Diperbarui',
            'message' => "Token baru '{$newToken}' berhasil dibuat. Siswa yang melanggar dapat mengakses ujian kembali menggunakan token ini.",
        ]);
    }

    public function openLogs(int $attemptId): void
    {
        $attempt = ExamAttempt::with('user')->findOrFail($attemptId);
        $this->authorize('manage', $attempt->ujian);

        $this->selectedAttempt = $attempt;
        $this->activeLogs = ExamActivityLog::where('exam_attempt_id', $attemptId)
            ->latest('id')
            ->get()
            ->toArray();

        $this->isLogModalOpen = true;
    }

    public function closeLogModal(): void
    {
        $this->isLogModalOpen = false;
        $this->selectedAttempt = null;
        $this->activeLogs = [];
    }

    public function allowResume(int $attemptId, ProctorService $proctor): void
    {
        $this->ensureCanUpdateMonitoring();
        $attempt = ExamAttempt::with(['user', 'ujian'])->findOrFail($attemptId);
        $this->authorize('manage', $attempt->ujian);

        $result = $proctor->allowResume($attempt, 'Guru Pengampu');

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Siswa Diizinkan Lanjut',
            'message' => "Siswa {$result['student_name']} berhasil diizinkan melanjutkan ujian dengan sisa waktu berjalan (Izin ke-{$result['unlocked_times']}).",
        ]);
    }

    public function resetAttempt(int $attemptId, ProctorService $proctor): void
    {
        $this->ensureCanUpdateMonitoring();
        $attempt = ExamAttempt::with(['user', 'ujian'])->findOrFail($attemptId);
        $this->authorize('manage', $attempt->ujian);

        $studentName = $proctor->resetAttempt($attempt);

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Ujian Siswa Direset',
            'message' => "Seluruh data pengerjaan {$studentName} telah direset. Siswa kini dapat memulai ujian kembali dari awal dengan waktu utuh.",
        ]);
    }

    public function addExtraTime(int $attemptId, int $minutes, ProctorService $proctor): void
    {
        $attempt = ExamAttempt::with(['user', 'ujian'])->findOrFail($attemptId);
        $this->authorize('manage', $attempt->ujian);

        $result = $proctor->addExtraTime($attempt, $minutes, 'Guru Pengampu');

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Tambahan Waktu Diberikan',
            'message' => "Berhasil menambah {$result['added_minutes']} menit untuk {$result['student_name']} (Total tambahan: {$result['total_extra_minutes']} menit).",
        ]);
    }

    public function setExtraTime(int $attemptId, int $totalMinutes, ProctorService $proctor): void
    {
        $attempt = ExamAttempt::with(['user', 'ujian'])->findOrFail($attemptId);
        $this->authorize('manage', $attempt->ujian);

        $result = $proctor->setExtraTime($attempt, $totalMinutes, 'Guru Pengampu');

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => $result['total_extra_minutes'] === 0 ? 'Tambahan Waktu Direset' : 'Tambahan Waktu Dikoreksi',
            'message' => "Tambahan waktu {$result['student_name']} kini {$result['total_extra_minutes']} menit.",
        ]);
    }

    public function addExtraTimeAll(int $minutes, ProctorService $proctor): void
    {
        $this->authorize('manage', $this->ujian);

        $kelasId = $this->filterKelasId ? (int) $this->filterKelasId : null;
        $count = $proctor->addExtraTimeAll($this->ujian, $minutes, 'Guru Pengampu', $kelasId);

        if ($count === 0) {
            $this->dispatch('swal:alert', [
                'type' => 'info',
                'title' => 'Tidak Ada Peserta Aktif',
                'message' => 'Tidak ada peserta yang sedang mengerjakan, terkunci, atau baru habis waktu.',
            ]);

            return;
        }

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Tambahan Waktu Massal Berhasil',
            'message' => "Berhasil menambah {$minutes} menit untuk {$count} peserta ujian.",
        ]);
    }

    public function forceFinish(int $attemptId, ProctorService $proctor, ExamScoringService $scoring): void
    {
        $this->ensureCanUpdateMonitoring();
        $attempt = ExamAttempt::with(['user', 'ujian'])->findOrFail($attemptId);
        $this->authorize('manage', $attempt->ujian);

        $result = $proctor->forceFinish($attempt, $scoring, 'Guru Pengampu');

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Ujian Dipaksa Selesai',
            'message' => "Ujian {$result['student_name']} telah diselesaikan & dinilai (Skor: {$result['score_total']}).",
        ]);
    }

    public function forceFinishAll(ProctorService $proctor, ExamScoringService $scoring): void
    {
        $this->ensureCanUpdateMonitoring();
        $this->authorize('manage', $this->ujian);

        $kelasId = $this->filterKelasId ? (int) $this->filterKelasId : null;
        $count = $proctor->forceFinishAll($this->ujian, $scoring, 'Guru Pengampu', $kelasId);

        if ($count === 0) {
            $this->dispatch('swal:alert', [
                'type' => 'info',
                'title' => 'Tidak Ada Peserta Aktif',
                'message' => 'Tidak ada peserta yang sedang mengerjakan, terkunci, atau habis waktu untuk diselesaikan.',
            ]);

            return;
        }

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Semua Ujian Dipaksa Selesai',
            'message' => "Berhasil menyelesaikan & menilai paksa {$count} peserta ujian.",
        ]);
    }

    public function allowDeviceSwitch(int $attemptId, ProctorService $proctor): void
    {
        $this->ensureCanUpdateMonitoring();
        $attempt = ExamAttempt::with(['user', 'ujian'])->findOrFail($attemptId);
        $this->authorize('manage', $attempt->ujian);

        $result = $proctor->allowDeviceSwitch($attempt, 'Guru Pengampu');

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Pindah Device Diizinkan',
            'message' => "Sesi lama {$result['student_name']} telah diputus. Siswa dapat login dari perangkat baru tanpa kehilangan jawaban atau sisa waktu.",
        ]);
    }

    public function allowDeviceSwitchAll(ProctorService $proctor): void
    {
        $this->ensureCanUpdateMonitoring();
        $this->authorize('manage', $this->ujian);

        $studentIds = null;
        if ($this->filterKelasId) {
            $studentIds = User::where('role', 'siswa')
                ->where('kelas_id', (int) $this->filterKelasId)
                ->pluck('id')
                ->all();
        }

        $count = $proctor->allowDeviceSwitchAll($this->ujian, 'Guru Pengampu', $studentIds);

        $this->dispatch('swal:alert', [
            'type' => $count > 0 ? 'success' : 'info',
            'title' => $count > 0 ? 'Pindah Device Massal Berhasil' : 'Tidak Ada Peserta Aktif',
            'message' => $count > 0
                ? "Sesi lama {$count} siswa aktif telah diputus. Seluruh jawaban & sisa waktu tetap utuh."
                : 'Tidak ada siswa berstatus berlangsung untuk dipindahkan.',
        ]);
    }

    public function allowResumeAllViolated(): void
    {
        $this->ensureCanUpdateMonitoring();
        $this->authorize('manage', $this->ujian);

        $violatedAttempts = ExamAttempt::with('user')
            ->where('ujian_id', $this->ujian->id)
            ->where('status', 'dilanggar')
            ->get();

        if ($violatedAttempts->isEmpty()) {
            $this->dispatch('swal:alert', [
                'type' => 'info',
                'title' => 'Tidak Ada Siswa Terkunci',
                'message' => 'Saat ini tidak ada siswa yang berstatus terkena pelanggaran.',
            ]);

            return;
        }

        $count = 0;
        $totalDurationSeconds = $this->ujian->durasi_menit * 60;

        foreach ($violatedAttempts as $attempt) {
            $elapsedSeconds = $attempt->started_at
                ? $attempt->started_at->diffInSeconds($attempt->finished_at ?? Carbon::now())
                : 0;

            if ($elapsedSeconds >= ($totalDurationSeconds - 300)) {
                $elapsedSeconds = max(0, $totalDurationSeconds - 600);
            }

            $attempt->update([
                'status' => 'berlangsung',
                'started_at' => Carbon::now()->subSeconds($elapsedSeconds),
                'finished_at' => null,
                'device_id' => null,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            $unlockedCount = ExamActivityLog::where('exam_attempt_id', $attempt->id)
                ->where('event_type', 'proctor_unlocked')
                ->count() + 1;

            ExamActivityLog::create([
                'exam_attempt_id' => $attempt->id,
                'event_type' => 'proctor_unlocked',
                'description' => "Pengawas/guru mengizinkan siswa melanjutkan ujian kembali secara massal (Izin ke-{$unlockedCount}).",
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'payload' => [
                    'unlocked_by' => Auth::user()?->name,
                    'unlocked_at' => Carbon::now()->toIso8601String(),
                    'bulk' => true,
                ],
                'created_at' => Carbon::now(),
            ]);

            $count++;
        }

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Izin Massal Berhasil!',
            'message' => "Sebanyak {$count} siswa yang terkunci telah berhasil diizinkan melanjutkan ujian kembali dengan token yang sama.",
        ]);
    }

    private function ensureCanUpdateMonitoring(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('monitoring_ujian', 'update'), 403, 'Peran Anda hanya memiliki izin lihat (read-only) pada Monitoring Ujian.');
    }

    public function render()
    {
        $this->authorize('manage', $this->ujian);

        $this->ujian->loadMissing(['mataPelajaran', 'kelas']);
        $kelasList = $this->ujian->kelas;

        // Ambil semua siswa terdaftar dari kelas target
        $targetKelasIds = $kelasList->pluck('id')->toArray();

        $baseQuery = User::query()
            ->where('role', 'siswa')
            ->where('is_active', true)
            ->whereIn('kelas_id', $targetKelasIds);

        if ($this->ujian->is_mapel_agama && ! empty($this->ujian->target_agama)) {
            $baseQuery->where('agama', $this->ujian->target_agama);
        }

        if ($this->filterKelasId) {
            $baseQuery->where('kelas_id', $this->filterKelasId);
        }

        if ($this->search) {
            $baseQuery->where(function ($q) {
                $q->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('nomor_induk', 'like', '%'.$this->search.'%')
                    ->orWhere('nomor_peserta', 'like', '%'.$this->search.'%');
            });
        }

        // Ambil status attempt terbaru tiap peserta secara ringan (tanpa hydrate ratusan model User)
        $totalStudents = (clone $baseQuery)->count();
        $latestAttempts = ExamAttempt::query()
            ->select('id', 'user_id', 'status')
            ->where('ujian_id', $this->ujian->id)
            ->whereIn('user_id', (clone $baseQuery)->select('users.id'))
            ->orderBy('id', 'desc')
            ->get()
            ->unique('user_id');

        $fastSubmitUserIds = ExamAttempt::query()
            ->where('ujian_id', $this->ujian->id)
            ->whereHas('activityLogs', fn ($lq) => $lq->where('event_type', 'submit_terlalu_cepat'))
            ->whereIn('user_id', (clone $baseQuery)->select('users.id'))
            ->pluck('user_id')
            ->unique()
            ->all();

        // Hitung statistik peserta
        $stats = [
            'total' => $totalStudents,
            'belum_mulai' => max(0, $totalStudents - $latestAttempts->count()),
            'berlangsung' => $latestAttempts->where('status', 'berlangsung')->count(),
            'selesai' => $latestAttempts->whereIn('status', ['selesai', 'waktu_habis'])->count(),
            'dilanggar' => $latestAttempts->where('status', 'dilanggar')->count(),
            'submit_cepat' => count($fastSubmitUserIds),
        ];

        // Terapkan filter status di level SQL sebelum pagination
        $studentsQuery = clone $baseQuery;

        if ($this->filterStatus === 'submit_cepat') {
            $studentsQuery->whereIn('id', $fastSubmitUserIds ?: [0]);
        } elseif ($this->filterStatus === 'belum_mulai') {
            $attemptedUserIds = $latestAttempts->pluck('user_id')->all();
            if (! empty($attemptedUserIds)) {
                $studentsQuery->whereNotIn('id', $attemptedUserIds);
            }
        } elseif ($this->filterStatus === 'berlangsung') {
            $matchingIds = $latestAttempts->where('status', 'berlangsung')->pluck('user_id')->all();
            $studentsQuery->whereIn('id', $matchingIds ?: [0]);
        } elseif ($this->filterStatus === 'dilanggar') {
            $matchingIds = $latestAttempts->where('status', 'dilanggar')->pluck('user_id')->all();
            $studentsQuery->whereIn('id', $matchingIds ?: [0]);
        } elseif ($this->filterStatus === 'selesai') {
            $matchingIds = $latestAttempts->whereIn('status', ['selesai', 'waktu_habis'])->pluck('user_id')->all();
            $studentsQuery->whereIn('id', $matchingIds ?: [0]);
        }

        $totalSoal = $this->ujian->soals()->count();

        $this->applyProgressFilter($studentsQuery, $totalSoal);

        $students = $studentsQuery
            ->with(['kelas', 'attempts' => function ($q) {
                $q->where('ujian_id', $this->ujian->id)
                    ->withCount(['answers as answered_count' => function ($ans) {
                        $ans->where(function ($sub) {
                            $sub->whereNotNull('selected_opsi_ids')
                                ->orWhere(function ($txt) {
                                    $txt->whereNotNull('jawaban_teks')
                                        ->where('jawaban_teks', '!=', '');
                                });
                        });
                    }])
                    ->latest('id');
            }])
            ->orderBy('kelas_id')
            ->orderBy('name')
            ->paginate($this->perPage);

        $announcements = UjianPengumuman::where('ujian_id', $this->ujian->id)->latest()->get();

        return view('livewire.guru.ujian.monitoring', [
            'students' => $students,
            'stats' => $stats,
            'totalSoal' => $totalSoal,
            'kelasList' => $kelasList,
            'announcements' => $announcements,
            'title' => 'Monitoring Ujian: '.$this->ujian->judul.' - CBT Guru',
        ]);
    }

    private function applyProgressFilter(Builder $studentsQuery, int $totalSoal): void
    {
        if ($this->filterProgress === '') {
            return;
        }

        $answeredSub = ExamAttempt::query()
            ->select('exam_attempts.user_id')
            ->where('exam_attempts.ujian_id', $this->ujian->id)
            ->leftJoin('exam_answers', function ($join): void {
                $join->on('exam_answers.exam_attempt_id', '=', 'exam_attempts.id')
                    ->where(function ($sub): void {
                        $sub->whereNotNull('exam_answers.selected_opsi_ids')
                            ->orWhere(function ($txt): void {
                                $txt->whereNotNull('exam_answers.jawaban_teks')
                                    ->where('exam_answers.jawaban_teks', '!=', '');
                            });
                    });
            })
            ->groupBy('exam_attempts.user_id');

        if ($this->filterProgress === 'belum_jawab') {
            $ids = $answeredSub->havingRaw('COUNT(exam_answers.id) = 0')->pluck('user_id')->all();
            $studentsQuery->whereIn('id', $ids ?: [0]);
        } elseif ($this->filterProgress === 'kurang_50' && $totalSoal > 0) {
            $half = (int) floor($totalSoal / 2);
            $ids = $answeredSub
                ->havingRaw('COUNT(exam_answers.id) > 0 AND COUNT(exam_answers.id) <= ?', [$half])
                ->pluck('user_id')
                ->all();
            $studentsQuery->whereIn('id', $ids ?: [0]);
        } elseif ($this->filterProgress === 'siap_submit' && $totalSoal > 0) {
            $ids = $answeredSub
                ->where('exam_attempts.status', 'berlangsung')
                ->havingRaw('COUNT(exam_answers.id) >= ?', [$totalSoal])
                ->pluck('user_id')
                ->all();
            $studentsQuery->whereIn('id', $ids ?: [0]);
        }
    }
}
