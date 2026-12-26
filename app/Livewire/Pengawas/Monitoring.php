<?php

namespace App\Livewire\Pengawas;

use App\Models\ExamAttempt;
use App\Models\Ujian;
use App\Models\UjianPengumuman;
use App\Models\UjianRuang;
use App\Models\UjianRuangSiswa;
use App\Models\User;
use App\Services\ExamScoringService;
use App\Services\ExamTokenService;
use App\Services\ProctorService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.pengawas')]
class Monitoring extends Component
{
    use WithPagination;

    public Ujian $ujian;

    public string $search = '';

    public ?int $filterKelasId = null;

    public ?int $ruangId = null;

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

    /** @var array<int, array<string, mixed>> */
    public array $activeLogs = [];

    // Modal Broadcast Pengumuman
    public bool $isBroadcastModalOpen = false;

    public string $broadcastPesan = '';

    public string $broadcastTipe = 'info';

    public function mount(Ujian $ujian): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('monitoring_ujian', 'read'), 403, 'Peran Anda tidak memiliki izin melihat Monitoring Ujian.');
        $this->ujian = $ujian;
        $requestedRuang = request()->integer('ruang_id') ?: null;
        $this->ruangId = $requestedRuang;
        $this->ensureAuthorizedProctor();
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
        $this->ensureAuthorizedProctor();
        $this->broadcastPesan = '';
        $this->broadcastTipe = 'info';
        $this->isBroadcastModalOpen = true;
    }

    public function closeBroadcastModal(): void
    {
        $this->isBroadcastModalOpen = false;
        $this->broadcastPesan = '';
    }

    public function sendBroadcast(ProctorService $proctor): void
    {
        $this->ensureAuthorizedProctor();

        $this->validate([
            'broadcastPesan' => 'required|string|min:3|max:500',
            'broadcastTipe' => 'required|in:info,warning,danger',
        ], [
            'broadcastPesan.required' => 'Pesan pengumuman wajib diisi.',
            'broadcastPesan.min' => 'Pesan pengumuman minimal 3 karakter.',
        ]);

        $proctor->broadcastAnnouncement($this->ujian, (int) Auth::id(), $this->broadcastPesan, $this->broadcastTipe);
        $this->isBroadcastModalOpen = false;
        $this->broadcastPesan = '';

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Pengumuman Terkirim!',
            'message' => 'Pemberitahuan berhasil disiarkan ke layar peserta ujian.',
        ]);
    }

    public function disableAnnouncement(int $id, ProctorService $proctor): void
    {
        $this->ensureAuthorizedProctor();
        $proctor->disableAnnouncement($this->ujian, $id);

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Pengumuman Dinonaktifkan',
            'message' => 'Pengumuman telah ditarik dari layar peserta.',
        ]);
    }

    public function resetPasswordSiswa(int $userId, ProctorService $proctor): void
    {
        $this->ensureAuthorizedProctor();
        $student = User::where('id', $userId)->where('role', 'siswa')->firstOrFail();
        $result = $proctor->resetStudentPassword($student);

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Password Berhasil Direset',
            'message' => "Password untuk {$result['student_name']} telah direset menjadi: '{$result['new_password']}'.",
        ]);
    }

    public function regenerateToken(ExamTokenService $tokenService): void
    {
        $this->ensureAuthorizedProctor();
        $this->ensureCanUpdateMonitoring();

        $newToken = $tokenService->regenerateForUjian($this->ujian);
        $this->ujian->refresh();

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Token Diperbarui',
            'message' => "Token baru '{$newToken}' berhasil dibuat untuk ruang ujian.",
        ]);
    }

    public function openLogs(int $attemptId, ProctorService $proctor): void
    {
        $this->ensureAuthorizedProctor();
        $attempt = ExamAttempt::with('user')
            ->where('ujian_id', $this->ujian->id)
            ->findOrFail($attemptId);

        $this->selectedAttempt = $attempt;
        $this->activeLogs = $proctor->getAttemptLogs($attempt);
        $this->isLogModalOpen = true;
    }

    public function closeLogModal(): void
    {
        $this->isLogModalOpen = false;
        $this->selectedAttempt = null;
        $this->activeLogs = [];
    }

    public function allowDeviceSwitch(int $attemptId, ProctorService $proctor): void
    {
        $this->ensureAuthorizedProctor();
        $this->ensureCanUpdateMonitoring();
        $attempt = ExamAttempt::where('ujian_id', $this->ujian->id)->findOrFail($attemptId);
        $result = $proctor->allowDeviceSwitch($attempt, 'Pengawas Ruang');

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Pindah Device Diizinkan',
            'message' => "Sesi lama {$result['student_name']} telah diputus. Siswa dapat login dari perangkat baru tanpa kehilangan jawaban atau sisa waktu.",
        ]);
    }

    public function allowDeviceSwitchAll(ProctorService $proctor): void
    {
        $this->ensureAuthorizedProctor();
        $this->ensureCanUpdateMonitoring();

        $studentIds = null;
        if ($this->ruangId) {
            $studentIds = UjianRuangSiswa::where('ujian_ruang_id', $this->ruangId)
                ->pluck('siswa_id')
                ->all();
        }

        $count = $proctor->allowDeviceSwitchAll($this->ujian, 'Pengawas Ruang', $studentIds);

        $this->dispatch('swal:alert', [
            'type' => $count > 0 ? 'success' : 'info',
            'title' => $count > 0 ? 'Pindah Device 1 Ruang Berhasil' : 'Tidak Ada Peserta Aktif',
            'message' => $count > 0
                ? "Sesi lama {$count} siswa aktif telah diputus. Seluruh jawaban & sisa waktu tetap utuh."
                : 'Tidak ada siswa berstatus berlangsung di ruang ini.',
        ]);
    }

    public function allowResume(int $attemptId, ProctorService $proctor): void
    {
        $this->ensureAuthorizedProctor();
        $this->ensureCanUpdateMonitoring();
        $attempt = ExamAttempt::where('ujian_id', $this->ujian->id)->findOrFail($attemptId);
        $result = $proctor->allowResume($attempt, 'Pengawas Ruang');

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Siswa Diizinkan Lanjut',
            'message' => "Siswa {$result['student_name']} berhasil diizinkan melanjutkan ujian (Izin ke-{$result['unlocked_times']}).",
        ]);
    }

    public function resetAttempt(int $attemptId, ProctorService $proctor): void
    {
        $this->ensureAuthorizedProctor();
        $this->ensureCanUpdateMonitoring();
        $attempt = ExamAttempt::where('ujian_id', $this->ujian->id)->findOrFail($attemptId);
        $studentName = $proctor->resetAttempt($attempt);

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Ujian Siswa Direset',
            'message' => "Data pengerjaan {$studentName} telah direset agar dapat memulai ujian kembali dari awal dengan waktu utuh.",
        ]);
    }

    public function addExtraTime(int $attemptId, int $minutes, ProctorService $proctor): void
    {
        $this->ensureAuthorizedProctor();
        $this->ensureCanUpdateMonitoring();
        $attempt = ExamAttempt::where('ujian_id', $this->ujian->id)->findOrFail($attemptId);
        $result = $proctor->addExtraTime($attempt, $minutes, 'Pengawas Ruang');

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Tambahan Waktu Diberikan',
            'message' => "Berhasil menambah {$result['added_minutes']} menit untuk {$result['student_name']} (Total tambahan: {$result['total_extra_minutes']} menit).",
        ]);
    }

    public function setExtraTime(int $attemptId, int $totalMinutes, ProctorService $proctor): void
    {
        $this->ensureAuthorizedProctor();
        $this->ensureCanUpdateMonitoring();
        $attempt = ExamAttempt::where('ujian_id', $this->ujian->id)->findOrFail($attemptId);
        $result = $proctor->setExtraTime($attempt, $totalMinutes, 'Pengawas Ruang');

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => $result['total_extra_minutes'] === 0 ? 'Tambahan Waktu Direset' : 'Tambahan Waktu Dikoreksi',
            'message' => "Tambahan waktu {$result['student_name']} kini {$result['total_extra_minutes']} menit.",
        ]);
    }

    public function addExtraTimeAll(int $minutes, ProctorService $proctor): void
    {
        $this->ensureAuthorizedProctor();
        $this->ensureCanUpdateMonitoring();

        $kelasId = $this->filterKelasId ? (int) $this->filterKelasId : null;
        $count = $proctor->addExtraTimeAll($this->ujian, $minutes, 'Pengawas Ruang', $kelasId);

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
        $this->ensureAuthorizedProctor();
        $this->ensureCanUpdateMonitoring();
        $attempt = ExamAttempt::where('ujian_id', $this->ujian->id)->findOrFail($attemptId);
        $result = $proctor->forceFinish($attempt, $scoring, 'Pengawas Ruang');

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Ujian Dipaksa Selesai',
            'message' => "Ujian {$result['student_name']} telah diselesaikan & dinilai (Skor: {$result['score_total']}).",
        ]);
    }

    public function forceFinishAll(ProctorService $proctor, ExamScoringService $scoring): void
    {
        $this->ensureAuthorizedProctor();
        $this->ensureCanUpdateMonitoring();

        $kelasId = $this->filterKelasId ? (int) $this->filterKelasId : null;
        $count = $proctor->forceFinishAll($this->ujian, $scoring, 'Pengawas Ruang', $kelasId);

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

    public function allowResumeAllViolated(ProctorService $proctor): void
    {
        $this->ensureAuthorizedProctor();
        $this->ensureCanUpdateMonitoring();
        $count = $proctor->allowResumeAllViolated($this->ujian, 'Pengawas Ruang');

        if ($count === 0) {
            $this->dispatch('swal:alert', [
                'type' => 'info',
                'title' => 'Tidak Ada Siswa Terkunci',
                'message' => 'Saat ini tidak ada siswa yang berstatus terkena pelanggaran.',
            ]);

            return;
        }

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Izin Massal Berhasil!',
            'message' => "Sebanyak {$count} siswa terkunci telah diizinkan melanjutkan ujian kembali.",
        ]);
    }

    protected function ensureCanUpdateMonitoring(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('monitoring_ujian', 'update'), 403, 'Peran Anda hanya memiliki izin lihat (read-only) pada Monitoring Ujian.');
    }

    protected function ensureAuthorizedProctor(): void
    {
        $user = Auth::user();
        abort_if(! $user || ! in_array($user->role, ['pengawas', 'guru', 'admin'], true), 403);

        if ($user->role === 'guru') {
            $hasAssignment = UjianRuang::where('ujian_id', $this->ujian->id)
                ->where('pengawas_id', $user->id)
                ->exists();
            abort_unless($hasAssignment, 403, 'Anda tidak ditugaskan sebagai pengawas ruang pada ujian ini.');
        }
    }

    public function render()
    {
        $this->ensureAuthorizedProctor();
        $this->ujian->loadMissing(['mataPelajaran', 'kelas', 'guru:id,name']);
        $kelasList = $this->ujian->kelas;
        $user = Auth::user();
        $assignedRuangs = UjianRuang::with('ruangUjian:id,kode,nama,jenis')
            ->where('ujian_id', $this->ujian->id)
            ->when($user->role !== 'admin', fn ($q) => $q->where('pengawas_id', $user->id))
            ->orderBy('sesi')
            ->orderBy('id')
            ->get();

        $activeRuang = $this->ruangId
            ? ($assignedRuangs->firstWhere('id', $this->ruangId) ?: $assignedRuangs->first())
            : $assignedRuangs->first();

        $baseQuery = $this->buildStudentsBaseQuery($kelasList->pluck('id')->toArray(), $activeRuang);
        $totalSoal = $this->ujian->soals()->count();
        $monitoringData = $this->buildMonitoringStatsAndQuery($baseQuery, $totalSoal);

        $students = $monitoringData['studentsQuery']
            ->with(['kelas', 'attempts' => function ($q): void {
                $q->where('ujian_id', $this->ujian->id)
                    ->withCount(['answers as answered_count' => function ($ans): void {
                        $ans->where(function ($sub): void {
                            $sub->whereNotNull('selected_opsi_ids')
                                ->orWhere(function ($txt): void {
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

        return view('livewire.pengawas.monitoring', [
            'students' => $students,
            'stats' => $monitoringData['stats'],
            'totalSoal' => $totalSoal,
            'kelasList' => $kelasList,
            'announcements' => UjianPengumuman::where('ujian_id', $this->ujian->id)->latest()->get(),
            'assignedRuangs' => $assignedRuangs,
            'activeRuang' => $activeRuang,
            'title' => 'Pengawasan Ujian: '.$this->ujian->judul.' - CBT Pengawas',
        ]);
    }

    /**
     * @param  array<int, int>  $targetKelasIds
     * @return Builder<User>
     */
    private function buildStudentsBaseQuery(array $targetKelasIds, ?UjianRuang $activeRuang): Builder
    {
        return User::query()
            ->where('role', 'siswa')
            ->where('is_active', true)
            ->whereIn('kelas_id', $targetKelasIds)
            ->when($activeRuang !== null, fn ($q) => $q->whereIn('id', UjianRuangSiswa::where('ujian_ruang_id', $activeRuang->id)->select('siswa_id')))
            ->when($this->ujian->is_mapel_agama && ! empty($this->ujian->target_agama), fn ($q) => $q->where('agama', $this->ujian->target_agama))
            ->when((bool) $this->filterKelasId, fn ($q) => $q->where('kelas_id', $this->filterKelasId))
            ->when($this->search !== '', function ($q): void {
                $q->where(function ($sub): void {
                    $sub->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('nomor_induk', 'like', '%'.$this->search.'%')
                        ->orWhere('nomor_peserta', 'like', '%'.$this->search.'%');
                });
            });
    }

    /**
     * @param  Builder<User>  $baseQuery
     * @return array{stats: array<string, int>, studentsQuery: Builder<User>}
     */
    private function buildMonitoringStatsAndQuery(Builder $baseQuery, int $totalSoal = 0): array
    {
        $totalStudents = (clone $baseQuery)->count();
        $latestAttempts = ExamAttempt::query()
            ->select('user_id', 'status')
            ->where('ujian_id', $this->ujian->id)
            ->whereIn('user_id', (clone $baseQuery)->select('users.id'))
            ->orderByDesc('id')
            ->get()
            ->unique('user_id');

        $fastSubmitUserIds = ExamAttempt::query()
            ->where('ujian_id', $this->ujian->id)
            ->whereHas('activityLogs', fn ($lq) => $lq->where('event_type', 'submit_terlalu_cepat'))
            ->whereIn('user_id', (clone $baseQuery)->select('users.id'))
            ->pluck('user_id')
            ->unique()
            ->all();

        $studentsQuery = clone $baseQuery;
        if ($this->filterStatus === 'submit_cepat') {
            $studentsQuery->whereIn('id', $fastSubmitUserIds ?: [0]);
        } elseif ($this->filterStatus === 'belum_mulai') {
            $attemptedIds = $latestAttempts->pluck('user_id')->all();
            if (! empty($attemptedIds)) {
                $studentsQuery->whereNotIn('id', $attemptedIds);
            }
        } elseif ($this->filterStatus === 'berlangsung') {
            $studentsQuery->whereIn('id', $latestAttempts->where('status', 'berlangsung')->pluck('user_id')->all() ?: [0]);
        } elseif ($this->filterStatus === 'dilanggar') {
            $studentsQuery->whereIn('id', $latestAttempts->where('status', 'dilanggar')->pluck('user_id')->all() ?: [0]);
        } elseif ($this->filterStatus === 'selesai') {
            $studentsQuery->whereIn('id', $latestAttempts->whereIn('status', ['selesai', 'waktu_habis'])->pluck('user_id')->all() ?: [0]);
        }

        if ($this->filterProgress !== '') {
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

        return [
            'stats' => [
                'total' => $totalStudents,
                'belum_mulai' => max(0, $totalStudents - $latestAttempts->count()),
                'berlangsung' => $latestAttempts->where('status', 'berlangsung')->count(),
                'selesai' => $latestAttempts->whereIn('status', ['selesai', 'waktu_habis'])->count(),
                'dilanggar' => $latestAttempts->where('status', 'dilanggar')->count(),
                'submit_cepat' => count($fastSubmitUserIds),
            ],
            'studentsQuery' => $studentsQuery,
        ];
    }
}
