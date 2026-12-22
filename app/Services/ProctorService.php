<?php

namespace App\Services;

use App\Models\ExamActivityLog;
use App\Models\ExamAttempt;
use App\Models\Ujian;
use App\Models\UjianPengumuman;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ProctorService
{
    /**
     * Izinkan siswa yang terkunci atau terputus untuk melanjutkan ujian kembali.
     *
     * @return array{student_name: string, unlocked_times: int}
     */
    public function allowResume(ExamAttempt $attempt, string $actorLabel = 'Pengawas/Proktor'): array
    {
        $attempt->loadMissing(['user', 'ujian']);

        $elapsedSeconds = $attempt->started_at
            ? $attempt->started_at->diffInSeconds($attempt->finished_at ?? Carbon::now())
            : 0;

        $prevStatus = $attempt->status;

        $attempt->update([
            'status' => 'berlangsung',
            'started_at' => Carbon::now()->subSeconds($elapsedSeconds),
            'finished_at' => null,
            'device_id' => null,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'needs_grading' => false,
        ]);

        $attempt->user?->clearActiveSession();

        $unlockedCount = ExamActivityLog::where('exam_attempt_id', $attempt->id)
            ->where('event_type', 'proctor_unlocked')
            ->count() + 1;

        ExamActivityLog::create([
            'exam_attempt_id' => $attempt->id,
            'event_type' => 'proctor_unlocked',
            'description' => "{$actorLabel} mengizinkan siswa melanjutkan ujian kembali (Izin ke-{$unlockedCount}, status sebelumnya: {$prevStatus}).",
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'payload' => [
                'unlocked_by' => Auth::user()?->name,
                'unlocked_role' => Auth::user()?->role,
                'unlocked_at' => Carbon::now()->toIso8601String(),
                'unlocked_times' => $unlockedCount,
                'prev_status' => $prevStatus,
            ],
            'created_at' => Carbon::now(),
        ]);

        return [
            'student_name' => $attempt->user->name ?? 'Siswa',
            'unlocked_times' => $unlockedCount,
        ];
    }

    /**
     * Izinkan seluruh peserta berstatus dilanggar pada satu ujian untuk melanjutkan secara massal.
     */
    public function allowResumeAllViolated(Ujian $ujian, string $actorLabel = 'Pengawas/Proktor'): int
    {
        $violatedAttempts = ExamAttempt::with(['user', 'ujian'])
            ->where('ujian_id', $ujian->id)
            ->where('status', 'dilanggar')
            ->get();

        $count = 0;
        foreach ($violatedAttempts as $attempt) {
            $this->allowResume($attempt, $actorLabel);
            $count++;
        }

        return $count;
    }

    /**
     * Izinkan siswa yang sedang ujian pindah ke perangkat lain tanpa menghapus jawaban atau mereset timer.
     *
     * @return array{student_name: string}
     */
    public function allowDeviceSwitch(ExamAttempt $attempt, string $actorLabel = 'Pengawas/Proktor'): array
    {
        $attempt->loadMissing(['user', 'ujian']);

        $attempt->update([
            'device_id' => null,
        ]);

        $attempt->user?->clearActiveSession();

        ExamActivityLog::create([
            'exam_attempt_id' => $attempt->id,
            'event_type' => 'pindah_perangkat',
            'description' => "{$actorLabel} mengizinkan siswa pindah perangkat (sesi lama diputus, jawaban & sisa waktu tetap utuh).",
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'payload' => [
                'allowed_by' => Auth::user()?->name,
                'allowed_role' => Auth::user()?->role,
                'allowed_at' => Carbon::now()->toIso8601String(),
            ],
            'created_at' => Carbon::now(),
        ]);

        return [
            'student_name' => $attempt->user->name ?? 'Siswa',
        ];
    }

    /**
     * Izinkan seluruh peserta yang sedang berlangsung pada ujian/ruang tertentu untuk pindah perangkat sekaligus.
     *
     * @param  array<int, int>|null  $studentIds
     */
    public function allowDeviceSwitchAll(Ujian $ujian, string $actorLabel = 'Pengawas/Proktor', ?array $studentIds = null): int
    {
        $query = ExamAttempt::with(['user', 'ujian'])
            ->where('ujian_id', $ujian->id)
            ->where('status', 'berlangsung');

        if ($studentIds !== null) {
            $query->whereIn('user_id', $studentIds);
        }

        $attempts = $query->get();
        $count = 0;

        foreach ($attempts as $attempt) {
            $this->allowDeviceSwitch($attempt, $actorLabel);
            $count++;
        }

        return $count;
    }

    public function resetAttempt(ExamAttempt $attempt): string
    {
        $attempt->loadMissing('user');
        $studentName = $attempt->user->name ?? 'Siswa';
        $attempt->user?->clearActiveSession();
        $attempt->delete();

        return $studentName;
    }

    /**
     * Tambah ekstra waktu pengerjaan ujian (dalam menit) untuk satu peserta.
     *
     * @return array{student_name: string, added_minutes: int, total_extra_minutes: int}
     */
    public function addExtraTime(ExamAttempt $attempt, int $minutes, string $actorLabel = 'Pengawas/Proktor'): array
    {
        $minutes = max(1, min(1440, $minutes));
        $attempt->loadMissing(['user', 'ujian']);

        $newExtra = min(1440, max(0, (int) ($attempt->extra_minutes ?? 0)) + $minutes);
        $updates = [
            'extra_minutes' => $newExtra,
        ];

        if ($attempt->status === 'waktu_habis') {
            $updates['status'] = 'berlangsung';
            $updates['finished_at'] = null;
            $updates['device_id'] = null;
            $updates['needs_grading'] = false;
        }

        $attempt->update($updates);

        ExamActivityLog::create([
            'exam_attempt_id' => $attempt->id,
            'event_type' => 'extra_time_granted',
            'description' => "{$actorLabel} menambahkan waktu {$minutes} menit (total tambahan: {$newExtra} menit).",
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'payload' => [
                'granted_by' => Auth::user()?->name,
                'granted_role' => Auth::user()?->role,
                'added_minutes' => $minutes,
                'total_extra_minutes' => $newExtra,
            ],
            'created_at' => Carbon::now(),
        ]);

        return [
            'student_name' => $attempt->user->name ?? 'Siswa',
            'added_minutes' => $minutes,
            'total_extra_minutes' => $newExtra,
        ];
    }

    /**
     * Tambahkan waktu pengerjaan ujian secara massal untuk seluruh peserta aktif (berlangsung/dilanggar/waktu_habis).
     */
    public function addExtraTimeAll(Ujian $ujian, int $minutes, string $actorLabel = 'Pengawas/Proktor', ?int $kelasId = null): int
    {
        $minutes = max(1, min(1440, $minutes));

        $attempts = ExamAttempt::with(['user', 'ujian'])
            ->where('ujian_id', $ujian->id)
            ->whereIn('status', ['berlangsung', 'dilanggar', 'waktu_habis'])
            ->when($kelasId, function ($query) use ($kelasId): void {
                $query->whereHas('user', fn ($q) => $q->where('kelas_id', $kelasId));
            })
            ->get();

        foreach ($attempts as $attempt) {
            $this->addExtraTime($attempt, $minutes, $actorLabel);
        }

        return $attempts->count();
    }

    /**
     * Koreksi atau reset total tambahan waktu pengerjaan ujian (0 s.d. 1440 menit).
     *
     * @return array{student_name: string, total_extra_minutes: int}
     */
    public function setExtraTime(ExamAttempt $attempt, int $totalMinutes, string $actorLabel = 'Pengawas/Proktor'): array
    {
        $totalMinutes = max(0, min(1440, $totalMinutes));
        $attempt->loadMissing(['user', 'ujian']);

        $prevExtra = max(0, (int) ($attempt->extra_minutes ?? 0));
        $updates = ['extra_minutes' => $totalMinutes];

        if ($totalMinutes > $prevExtra && $attempt->status === 'waktu_habis') {
            $updates['status'] = 'berlangsung';
            $updates['finished_at'] = null;
            $updates['device_id'] = null;
            $updates['needs_grading'] = false;
        }

        $attempt->update($updates);

        ExamActivityLog::create([
            'exam_attempt_id' => $attempt->id,
            'event_type' => 'extra_time_updated',
            'description' => $totalMinutes === 0
                ? "{$actorLabel} mereset tambahan waktu ke 0 menit (sebelumnya {$prevExtra} menit)."
                : "{$actorLabel} mengoreksi tambahan waktu dari {$prevExtra} menjadi {$totalMinutes} menit.",
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'payload' => [
                'updated_by' => Auth::user()?->name,
                'updated_role' => Auth::user()?->role,
                'prev_extra_minutes' => $prevExtra,
                'total_extra_minutes' => $totalMinutes,
            ],
            'created_at' => Carbon::now(),
        ]);

        return [
            'student_name' => $attempt->user->name ?? 'Siswa',
            'total_extra_minutes' => $totalMinutes,
        ];
    }

    /**
     * Paksa selesai & nilai ujian peserta berdasarkan jawaban tersimpan.
     *
     * @return array{student_name: string, score_total: float}
     */
    public function forceFinish(ExamAttempt $attempt, ExamScoringService $scoringService, string $actorLabel = 'Pengawas/Proktor'): array
    {
        $attempt->loadMissing(['user', 'ujian']);
        $prevStatus = $attempt->status;

        $scoringService->gradeAttempt($attempt, 'selesai');

        ExamActivityLog::create([
            'exam_attempt_id' => $attempt->id,
            'event_type' => 'proctor_force_finished',
            'description' => "{$actorLabel} memaksa selesai ujian peserta (status sebelumnya: {$prevStatus}).",
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'payload' => [
                'forced_by' => Auth::user()?->name,
                'forced_role' => Auth::user()?->role,
                'prev_status' => $prevStatus,
            ],
            'created_at' => Carbon::now(),
        ]);

        return [
            'student_name' => $attempt->user->name ?? 'Siswa',
            'score_total' => (float) ($attempt->fresh()->score_total ?? 0),
        ];
    }

    /**
     * Paksa selesai & nilai seluruh peserta aktif (berlangsung/dilanggar/waktu_habis) pada ujian terkait.
     */
    public function forceFinishAll(Ujian $ujian, ExamScoringService $scoringService, string $actorLabel = 'Pengawas/Proktor', ?int $kelasId = null): int
    {
        $attempts = ExamAttempt::with(['user', 'ujian'])
            ->where('ujian_id', $ujian->id)
            ->whereIn('status', ['berlangsung', 'dilanggar', 'waktu_habis'])
            ->when($kelasId, function ($query) use ($kelasId): void {
                $query->whereHas('user', fn ($q) => $q->where('kelas_id', $kelasId));
            })
            ->get();

        foreach ($attempts as $attempt) {
            $this->forceFinish($attempt, $scoringService, $actorLabel);
        }

        return $attempts->count();
    }

    /**
     * Reset password akun siswa ke NISN/Nomor Induk atau default.
     *
     * @return array{student_name: string, new_password: string}
     */
    public function resetStudentPassword(User $student): array
    {
        abort_if($student->role !== 'siswa', 403, 'Hanya kata sandi akun siswa yang dapat direset dari ruang ujian.');

        $newPassword = $student->nomor_induk ?: 'password123';
        $student->update([
            'password' => Hash::make($newPassword),
        ]);
        $student->clearActiveSession();

        return [
            'student_name' => $student->name,
            'new_password' => $newPassword,
        ];
    }

    public function broadcastAnnouncement(Ujian $ujian, int $authorId, string $pesan, string $tipe = 'info'): void
    {
        UjianPengumuman::where('ujian_id', $ujian->id)->update(['is_active' => false]);
        ExamQuestionCache::forgetPengumuman($ujian->id);

        UjianPengumuman::create([
            'ujian_id' => $ujian->id,
            'guru_id' => $authorId,
            'pesan' => trim($pesan),
            'tipe' => $tipe,
            'is_active' => true,
        ]);
    }

    public function disableAnnouncement(Ujian $ujian, int $announcementId): void
    {
        UjianPengumuman::where('id', $announcementId)
            ->where('ujian_id', $ujian->id)
            ->update(['is_active' => false]);
        ExamQuestionCache::forgetPengumuman($ujian->id);
    }

    /**
     * Ambil daftar log aktivitas & pelanggaran untuk satu attempt siswa.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAttemptLogs(ExamAttempt $attempt): array
    {
        return ExamActivityLog::where('exam_attempt_id', $attempt->id)
            ->latest('id')
            ->get()
            ->toArray();
    }
}
