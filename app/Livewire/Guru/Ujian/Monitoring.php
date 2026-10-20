<?php

namespace App\Livewire\Guru\Ujian;

use App\Models\ExamActivityLog;
use App\Models\ExamAttempt;
use App\Models\Ujian;
use App\Models\UjianPengumuman;
use App\Models\User;
use App\Services\ExamTokenService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guru')]
class Monitoring extends Component
{
    use AuthorizesRequests;

    public Ujian $ujian;

    public string $search = '';

    public ?int $filterKelasId = null;

    public string $filterStatus = '';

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
        $this->authorize('manage', $ujian);
        $this->ujian = $ujian;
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

    public function resetAttempt(int $attemptId): void
    {
        $attempt = ExamAttempt::findOrFail($attemptId);
        $this->authorize('manage', $attempt->ujian);

        // Hapus attempt sehingga siswa dapat memulai ulang
        $attempt->delete();

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Attempt Direset',
            'message' => 'Data pengerjaan siswa telah direset. Siswa kini dapat memulai ujian kembali.',
        ]);
    }

    public function render()
    {
        $this->authorize('manage', $this->ujian);

        // Ambil semua siswa terdaftar dari kelas target
        $targetKelasIds = $this->ujian->kelas()->pluck('kelas.id')->toArray();

        $studentsQuery = User::query()
            ->where('role', 'siswa')
            ->where('is_active', true)
            ->whereIn('kelas_id', $targetKelasIds)
            ->with(['kelas', 'attempts' => function ($q) {
                $q->where('ujian_id', $this->ujian->id)->latest('id');
            }]);

        if ($this->filterKelasId) {
            $studentsQuery->where('kelas_id', $this->filterKelasId);
        }

        if ($this->search) {
            $studentsQuery->where(function ($q) {
                $q->where('name', 'like', '%'.$this->search.'%')
                    ->orWhere('nomor_induk', 'like', '%'.$this->search.'%');
            });
        }

        $allTargetStudents = (clone $studentsQuery)->get();

        // Hitung statistik peserta
        $stats = [
            'total' => $allTargetStudents->count(),
            'belum_mulai' => 0,
            'berlangsung' => 0,
            'selesai' => 0,
            'dilanggar' => 0,
        ];

        foreach ($allTargetStudents as $student) {
            $latestAttempt = $student->attempts->first();
            if (! $latestAttempt) {
                $stats['belum_mulai']++;
            } elseif ($latestAttempt->status === 'berlangsung') {
                $stats['berlangsung']++;
            } elseif ($latestAttempt->status === 'dilanggar') {
                $stats['dilanggar']++;
            } else {
                $stats['selesai']++;
            }
        }

        // Terapkan filter status pada collection siswa
        $students = $allTargetStudents->filter(function ($student) {
            if (! $this->filterStatus) {
                return true;
            }

            $latestAttempt = $student->attempts->first();

            if ($this->filterStatus === 'belum_mulai') {
                return $latestAttempt === null;
            }

            if ($this->filterStatus === 'berlangsung') {
                return $latestAttempt && $latestAttempt->status === 'berlangsung';
            }

            if ($this->filterStatus === 'dilanggar') {
                return $latestAttempt && $latestAttempt->status === 'dilanggar';
            }

            if ($this->filterStatus === 'selesai') {
                return $latestAttempt && in_array($latestAttempt->status, ['selesai', 'waktu_habis']);
            }

            return true;
        });

        $kelasList = $this->ujian->kelas()->get();
        $announcements = UjianPengumuman::where('ujian_id', $this->ujian->id)->latest()->get();

        return view('livewire.guru.ujian.monitoring', [
            'students' => $students,
            'stats' => $stats,
            'kelasList' => $kelasList,
            'announcements' => $announcements,
            'title' => 'Monitoring Ujian: '.$this->ujian->judul.' - CBT Guru',
        ]);
    }
}
