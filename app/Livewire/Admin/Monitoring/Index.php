<?php

namespace App\Livewire\Admin\Monitoring;

use App\Models\AuditLog;
use App\Models\ExamActivityLog;
use App\Models\ExamAttempt;
use App\Models\MataPelajaran;
use App\Models\Ujian;
use App\Models\User;
use App\Services\ExamScoringService;
use App\Services\ProctorService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $filterMapelId = null;

    public ?int $filterGuruId = null;

    public string $filterStatus = ''; // 'berlangsung', 'akan_datang', 'selesai', ''

    public string $filterProgress = ''; // '', 'belum_jawab', 'kurang_50', 'siap_submit'

    // Modal Detail Peserta Ujian
    public bool $isModalOpen = false;

    public ?int $selectedUjianId = null;

    public function mount(): void
    {
        abort_if(! Auth::check() || Auth::user()->role !== 'admin', 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingFilterMapelId(): void
    {
        $this->resetPage();
    }

    public function updatingFilterGuruId(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    public function updatingFilterProgress(): void
    {
        $this->resetPage('pesertaPage');
    }

    public function viewPeserta(int $ujianId): void
    {
        $this->selectedUjianId = $ujianId;
        $this->resetPage('pesertaPage');
        $this->isModalOpen = true;
    }

    public function closeModal(): void
    {
        $this->isModalOpen = false;
        $this->selectedUjianId = null;
    }

    public function allowResume(int $attemptId, ProctorService $proctor): void
    {
        $attempt = ExamAttempt::with(['user', 'ujian'])->findOrFail($attemptId);
        $result = $proctor->allowResume($attempt, 'Administrator');

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Siswa Diizinkan Lanjut',
            'message' => "Siswa {$result['student_name']} berhasil diizinkan kembali oleh Admin dengan sisa waktu berjalan (Izin ke-{$result['unlocked_times']}).",
        ]);
    }

    public function resetAttempt(int $attemptId, ProctorService $proctor): void
    {
        $attempt = ExamAttempt::with(['user', 'ujian'])->findOrFail($attemptId);
        $ujianLabel = $attempt->ujian?->judul ?? "Ujian #{$attempt->ujian_id}";
        $studentName = $proctor->resetAttempt($attempt);

        AuditLog::record(
            'exam.reset_attempt',
            "Mereset hasil pengerjaan {$ujianLabel} milik siswa {$studentName}",
            'exam_attempt',
            $attemptId
        );

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Ujian Siswa Direset',
            'message' => "Seluruh data pengerjaan {$studentName} telah direset oleh Admin. Siswa kini dapat memulai ujian kembali dari awal dengan waktu utuh.",
        ]);
    }

    public function addExtraTime(int $attemptId, int $minutes, ProctorService $proctor): void
    {
        $attempt = ExamAttempt::with(['user', 'ujian'])->findOrFail($attemptId);
        $result = $proctor->addExtraTime($attempt, $minutes, 'Administrator');

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Tambahan Waktu Diberikan',
            'message' => "Berhasil menambah {$result['added_minutes']} menit untuk {$result['student_name']} (Total tambahan: {$result['total_extra_minutes']} menit).",
        ]);
    }

    public function setExtraTime(int $attemptId, int $totalMinutes, ProctorService $proctor): void
    {
        $attempt = ExamAttempt::with('user')->findOrFail($attemptId);
        $result = $proctor->setExtraTime($attempt, $totalMinutes, 'Administrator');

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => $result['total_extra_minutes'] === 0 ? 'Tambahan Waktu Direset' : 'Tambahan Waktu Dikoreksi',
            'message' => "Tambahan waktu {$result['student_name']} kini {$result['total_extra_minutes']} menit.",
        ]);
    }

    public function addExtraTimeAll(int $minutes, ProctorService $proctor): void
    {
        if (! $this->selectedUjianId) {
            return;
        }

        $ujian = Ujian::findOrFail($this->selectedUjianId);
        $count = $proctor->addExtraTimeAll($ujian, $minutes, 'Administrator');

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
        $attempt = ExamAttempt::with(['user', 'ujian'])->findOrFail($attemptId);
        $result = $proctor->forceFinish($attempt, $scoring, 'Administrator');

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Ujian Dipaksa Selesai',
            'message' => "Ujian {$result['student_name']} telah diselesaikan & dinilai oleh Admin (Skor: {$result['score_total']}).",
        ]);
    }

    public function forceFinishAll(ProctorService $proctor, ExamScoringService $scoring): void
    {
        if (! $this->selectedUjianId) {
            return;
        }

        $ujian = Ujian::findOrFail($this->selectedUjianId);
        $count = $proctor->forceFinishAll($ujian, $scoring, 'Administrator');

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
        $attempt = ExamAttempt::with(['user', 'ujian'])->findOrFail($attemptId);
        $result = $proctor->allowDeviceSwitch($attempt, 'Administrator');

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Pindah Device Diizinkan',
            'message' => "Sesi lama {$result['student_name']} telah diputus. Siswa dapat login dari perangkat baru tanpa kehilangan jawaban atau sisa waktu.",
        ]);
    }

    public function allowDeviceSwitchAll(ProctorService $proctor): void
    {
        if (! $this->selectedUjianId) {
            return;
        }

        $ujian = Ujian::findOrFail($this->selectedUjianId);
        $count = $proctor->allowDeviceSwitchAll($ujian, 'Administrator');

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
        if (! $this->selectedUjianId) {
            return;
        }

        $ujian = Ujian::findOrFail($this->selectedUjianId);
        $violatedAttempts = ExamAttempt::with('user')
            ->where('ujian_id', $ujian->id)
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
        $totalDurationSeconds = $ujian->durasi_menit * 60;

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
                'description' => "Administrator/Proktor mengizinkan siswa melanjutkan ujian kembali secara massal (Izin ke-{$unlockedCount}).",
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
            'message' => "Sebanyak {$count} siswa yang terkunci telah berhasil diizinkan melanjutkan ujian kembali oleh Admin.",
        ]);
    }

    #[Layout('layouts.admin')]
    #[Title('Monitoring Ujian Global - CBT Admin')]
    public function render()
    {
        $now = Carbon::now();

        // Query Ujian (ringan dengan agregat count di SQL + pagination)
        $ujianQuery = Ujian::with(['guru:id,name', 'mataPelajaran:id,nama'])
            ->withCount([
                'attempts as active_attempts_count' => fn ($q) => $q->where('status', 'berlangsung'),
                'attempts as violated_attempts_count' => fn ($q) => $q->where('status', 'dilanggar'),
                'attempts as done_attempts_count' => fn ($q) => $q->whereIn('status', ['selesai', 'waktu_habis']),
            ])
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('judul', 'like', '%'.$this->search.'%')
                        ->orWhereHas('guru', fn ($g) => $g->where('name', 'like', '%'.$this->search.'%'));
                });
            })
            ->when($this->filterMapelId, fn ($q) => $q->where('mata_pelajaran_id', $this->filterMapelId))
            ->when($this->filterGuruId, fn ($q) => $q->where('guru_id', $this->filterGuruId))
            ->when($this->filterStatus === 'berlangsung', fn ($q) => $q->where('waktu_mulai', '<=', $now)->where('waktu_selesai', '>=', $now))
            ->when($this->filterStatus === 'akan_datang', fn ($q) => $q->where('waktu_mulai', '>', $now))
            ->when($this->filterStatus === 'selesai', fn ($q) => $q->where('waktu_selesai', '<', $now))
            ->orderBy('waktu_mulai', 'desc');

        $ujians = $ujianQuery->paginate(15);

        // Kartu Statistik Global (1 aggregate query untuk exam_attempts)
        $attemptCounts = ExamAttempt::query()
            ->selectRaw("SUM(CASE WHEN status = 'berlangsung' THEN 1 ELSE 0 END) as peserta_aktif")
            ->selectRaw("SUM(CASE WHEN status IN ('selesai', 'waktu_habis') THEN 1 ELSE 0 END) as total_selesai")
            ->selectRaw("SUM(CASE WHEN status = 'dilanggar' THEN 1 ELSE 0 END) as total_pelanggaran")
            ->first();

        $stats = [
            'ujian_berlangsung' => Ujian::where('waktu_mulai', '<=', $now)->where('waktu_selesai', '>=', $now)->where('is_active', true)->count(),
            'peserta_aktif' => (int) ($attemptCounts->peserta_aktif ?? 0),
            'total_selesai' => (int) ($attemptCounts->total_selesai ?? 0),
            'total_pelanggaran' => (int) ($attemptCounts->total_pelanggaran ?? 0),
        ];

        // Data untuk dropdown filter
        $mapels = MataPelajaran::orderBy('nama')->get(['id', 'nama']);
        $gurus = User::where('role', 'guru')->orderBy('name')->get(['id', 'name']);

        // Detail Ujian jika modal dibuka (dengan pagination modal terpisah)
        $selectedUjian = null;
        $selectedAttempts = collect();
        $violatedInSelected = 0;
        $selectedTotalSoal = 0;
        if ($this->selectedUjianId) {
            $selectedUjian = Ujian::with(['mataPelajaran:id,nama', 'guru:id,name'])->find($this->selectedUjianId);
            $selectedTotalSoal = $selectedUjian ? $selectedUjian->soals()->count() : 0;
            $violatedInSelected = ExamAttempt::where('ujian_id', $this->selectedUjianId)
                ->where('status', 'dilanggar')
                ->count();
            $selectedAttemptsQuery = ExamAttempt::with('user:id,name,nomor_induk')
                ->withCount([
                    'activityLogs',
                    'answers as answered_count' => function ($ans): void {
                        $ans->where(function ($sub): void {
                            $sub->whereNotNull('selected_opsi_ids')
                                ->orWhere(function ($txt): void {
                                    $txt->whereNotNull('jawaban_teks')
                                        ->where('jawaban_teks', '!=', '');
                                });
                        });
                    },
                ])
                ->where('ujian_id', $this->selectedUjianId);

            if ($this->filterProgress === 'belum_jawab') {
                $selectedAttemptsQuery->having('answered_count', '=', 0);
            } elseif ($this->filterProgress === 'kurang_50' && $selectedTotalSoal > 0) {
                $half = (int) floor($selectedTotalSoal / 2);
                $selectedAttemptsQuery->having('answered_count', '>', 0)
                    ->having('answered_count', '<=', $half);
            } elseif ($this->filterProgress === 'siap_submit' && $selectedTotalSoal > 0) {
                $selectedAttemptsQuery->where('status', 'berlangsung')
                    ->having('answered_count', '>=', $selectedTotalSoal);
            }

            $selectedAttempts = $selectedAttemptsQuery
                ->latest('updated_at')
                ->paginate(20, ['*'], 'pesertaPage');
        }

        return view('livewire.admin.monitoring.index', compact(
            'ujians',
            'stats',
            'mapels',
            'gurus',
            'selectedUjian',
            'selectedAttempts',
            'violatedInSelected',
            'selectedTotalSoal'
        ));
    }
}
