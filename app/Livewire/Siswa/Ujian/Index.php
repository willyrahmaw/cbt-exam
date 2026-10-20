<?php

namespace App\Livewire\Siswa\Ujian;

use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Ujian;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

class Index extends Component
{
    #[Url]
    public string $activeTab = 'tersedia'; // 'tersedia', 'mendatang', 'riwayat'

    public function mount(): void
    {
        if (request()->has('tab') && in_array(request()->query('tab'), ['tersedia', 'mendatang', 'riwayat'])) {
            $this->activeTab = request()->query('tab');
        }
    }

    public function startExam(int $ujianId, string $token): void
    {
        $user = Auth::user();
        $rateLimitKey = 'token-input:'.$user->id;

        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Terlalu Banyak Percobaan',
                'message' => "Anda telah salah memasukkan token berkali-kali. Harap tunggu {$seconds} detik lagi.",
            ]);

            return;
        }

        $ujian = Ujian::whereHas('kelas', fn ($q) => $q->where('kelas.id', $user->kelas_id))
            ->where('is_active', true)
            ->findOrFail($ujianId);

        $now = Carbon::now();
        if ($now->isBefore($ujian->waktu_mulai)) {
            $this->dispatch('swal:alert', [
                'type' => 'warning',
                'title' => 'Ujian Belum Dimulai',
                'message' => 'Ujian ini baru dapat diakses pada '.$ujian->waktu_mulai->format('d M Y, H:i').'.',
            ]);

            return;
        }

        if ($now->isAfter($ujian->waktu_selesai)) {
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Waktu Ujian Berakhir',
                'message' => 'Jadwal pengerjaan ujian ini telah selesai.',
            ]);

            return;
        }

        $formattedToken = strtoupper(trim($token));

        // Validasi kecocokan token aktif
        if ($formattedToken !== strtoupper(trim($ujian->token))) {
            RateLimiter::hit($rateLimitKey, 60);
            $remaining = RateLimiter::remaining($rateLimitKey, 5);

            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Token Salah',
                'message' => "Token yang Anda masukkan tidak cocok. Sisa kesempatan: {$remaining} kali.",
            ]);

            return;
        }

        // Aturan Anti-Cheat: Jika attempt sebelumnya berstatus 'dilanggar', tolak jika token sama persis
        $violatedTokens = ExamAttempt::where('ujian_id', $ujianId)
            ->where('user_id', $user->id)
            ->where('status', 'dilanggar')
            ->pluck('token_used')
            ->toArray();

        if (in_array($formattedToken, $violatedTokens)) {
            RateLimiter::hit($rateLimitKey, 60);

            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Token Telah Digunakan',
                'message' => 'Token ini sudah pernah Anda gunakan pada sesi yang terkena pelanggaran. Harap minta token baru kepada pengawas/guru pengampu.',
            ]);

            return;
        }

        // Reset rate limiter jika berhasil
        RateLimiter::clear($rateLimitKey);

        // Validasi ketersediaan butir soal
        if ($ujian->soals()->count() === 0) {
            $this->dispatch('swal:alert', [
                'type' => 'warning',
                'title' => 'Soal Belum Tersedia',
                'message' => 'Ujian ini belum memiliki butir soal yang ditugaskan oleh guru pengampu.',
            ]);

            return;
        }

        // Periksa apakah sudah ada attempt yang sedang berlangsung
        $existingAttempt = ExamAttempt::where('ujian_id', $ujianId)
            ->where('user_id', $user->id)
            ->where('status', 'berlangsung')
            ->first();

        if ($existingAttempt) {
            $this->redirect(route('siswa.ujian.kerjakan', $existingAttempt));

            return;
        }

        // Inisialisasi attempt baru
        $attempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $user->id,
            'token_used' => $formattedToken,
            'status' => 'berlangsung',
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'started_at' => Carbon::now(),
        ]);

        // Siapkan record jawaban untuk semua soal pada ujian ini
        $soals = $ujian->soals;
        if ($ujian->acak_soal) {
            $soals = $soals->shuffle();
        }

        foreach ($soals as $soal) {
            ExamAnswer::create([
                'exam_attempt_id' => $attempt->id,
                'soal_id' => $soal->id,
                'is_ragu' => false,
            ]);
        }

        $this->redirect(route('siswa.ujian.kerjakan', $attempt));
    }

    #[Layout('layouts.siswa')]
    #[Title('Ujian Tersedia - CBT Siswa')]
    public function render()
    {
        $user = Auth::user();
        $now = Carbon::now();

        // Ambil semua ujian yang ditugaskan ke kelas siswa ini
        $allUjians = Ujian::with(['mataPelajaran', 'guru'])
            ->whereHas('kelas', fn ($q) => $q->where('kelas.id', $user->kelas_id))
            ->where('is_active', true)
            ->orderBy('waktu_mulai', 'asc')
            ->get();

        // Ambil riwayat attempts siswa
        $studentAttempts = ExamAttempt::where('user_id', $user->id)
            ->latest('id')
            ->get()
            ->groupBy('ujian_id');

        // Pisahkan ujian berdasarkan status pengerjaan dan jadwal
        $tersedia = [];
        $mendatang = [];
        $riwayat = [];

        foreach ($allUjians as $ujian) {
            $latestAttempt = $studentAttempts->get($ujian->id)?->first();

            if ($latestAttempt && in_array($latestAttempt->status, ['selesai', 'waktu_habis'])) {
                $riwayat[] = ['ujian' => $ujian, 'attempt' => $latestAttempt];
            } elseif ($now->isAfter($ujian->waktu_selesai)) {
                $riwayat[] = ['ujian' => $ujian, 'attempt' => $latestAttempt];
            } elseif ($now->isBefore($ujian->waktu_mulai)) {
                $mendatang[] = ['ujian' => $ujian, 'attempt' => $latestAttempt];
            } else {
                // Aktif saat ini: waktu_mulai <= now <= waktu_selesai
                $tersedia[] = ['ujian' => $ujian, 'attempt' => $latestAttempt];
            }
        }

        return view('livewire.siswa.ujian.index', compact('tersedia', 'mendatang', 'riwayat'));
    }
}
