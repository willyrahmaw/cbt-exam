<?php

namespace App\Livewire\Siswa\Ujian;

use App\Models\ExamActivityLog;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Ujian;
use App\Models\User;
use App\Services\DynamicQuestionService;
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

    public string $search = '';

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
            ->visibleForStudent($user)
            ->findOrFail($ujianId);

        if ($ujian->is_mapel_agama && ! empty($ujian->target_agama) && ! $user->matchesAgama($ujian->target_agama)) {
            $msg = empty(trim((string) ($user->agama ?? '')))
                ? 'Data agama akun Anda belum diatur oleh Admin/Operator. Hubungi panitia sebelum mengikuti ujian agama.'
                : "Ujian ini khusus untuk peserta beragama {$ujian->target_agama}.";

            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Tidak Memenuhi Kriteria Agama',
                'message' => $msg,
            ]);

            return;
        }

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

        // Cek apakah ada attempt sebelumnya yang berstatus 'dilanggar' untuk dilanjutkan (bukan mulai dari awal)
        $violatedAttempt = ExamAttempt::where('ujian_id', $ujianId)
            ->where('user_id', $user->id)
            ->where('status', 'dilanggar')
            ->latest('id')
            ->first();

        if ($violatedAttempt) {
            // Hitung durasi waktu yang sudah dipakai sebelum terkunci
            $elapsedSeconds = $violatedAttempt->started_at
                ? $violatedAttempt->started_at->diffInSeconds($violatedAttempt->finished_at ?? Carbon::now())
                : 0;

            // Lanjutkan attempt yang sudah ada: perbarui status, token, dan sesuaikan waktu mulai
            $violatedAttempt->update([
                'status' => 'berlangsung',
                'token_used' => $formattedToken,
                'started_at' => Carbon::now()->subSeconds($elapsedSeconds),
                'finished_at' => null,
                'device_id' => session()->getId(),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            ExamActivityLog::create([
                'exam_attempt_id' => $violatedAttempt->id,
                'event_type' => 'token_verified',
                'description' => "Siswa melanjutkan ujian setelah memasukkan token baru: {$formattedToken}.",
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'payload' => [
                    'token' => $formattedToken,
                    'resumed_at' => Carbon::now()->toIso8601String(),
                ],
                'created_at' => Carbon::now(),
            ]);

            $this->redirect(route('siswa.ujian.kerjakan', $violatedAttempt));

            return;
        }

        // Inisialisasi attempt baru (hanya jika siswa memang baru pertama kali mulai)
        $attempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $user->id,
            'token_used' => $formattedToken,
            'status' => 'berlangsung',
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'started_at' => Carbon::now(),
        ]);

        $this->initializeExamAnswers($attempt, $ujian);

        $this->redirect(route('siswa.ujian.kerjakan', $attempt));
    }

    private function initializeExamAnswers(ExamAttempt $attempt, Ujian $ujian): void
    {
        $soals = $ujian->soals()->with('opsis')->get();
        if ($ujian->acak_soal) {
            // Kelompokkan soal yang berbagi Wacana Terpadu agar tetap berurutan dalam satu blok saat ujian diacak
            $blocks = [];
            $wacanaBlockIndex = [];

            foreach ($soals as $soal) {
                if ($soal->wacana_id) {
                    $wKey = 'w_'.$soal->wacana_id;
                    if (! isset($wacanaBlockIndex[$wKey])) {
                        $wacanaBlockIndex[$wKey] = count($blocks);
                        $blocks[] = collect();
                    }
                    $blocks[$wacanaBlockIndex[$wKey]]->push($soal);
                } else {
                    $blocks[] = collect([$soal]);
                }
            }

            foreach ($blocks as $idx => $block) {
                if ($block->count() > 1) {
                    $blocks[$idx] = $block->sortBy(fn ($s) => sprintf('%06d_%09d', (int) ($s->wacana_urutan ?? 999999), (int) $s->id))->values();
                }
            }

            shuffle($blocks);
            $soals = collect($blocks)->flatten(1);
        }

        $dynamicService = app(DynamicQuestionService::class);
        $now = Carbon::now();
        $rows = [];

        foreach ($soals as $soal) {
            $renderedParams = null;
            $expectedAnswer = null;

            if ($soal->isDynamic() && ! empty($soal->param_config)) {
                $optionTemplates = in_array($soal->tipe, ['pilihan_ganda', 'pilihan_ganda_kompleks', 'benar_salah'], true)
                    ? $soal->opsis->pluck('teks')->filter()->values()->all()
                    : [];

                try {
                    $renderedParams = $dynamicService->generateParams((array) $soal->param_config, null, $optionTemplates);
                } catch (\Throwable) {
                    try {
                        $renderedParams = $dynamicService->generateParams((array) $soal->param_config);
                    } catch (\Throwable) {
                        $renderedParams = null;
                    }
                }

                if ($renderedParams !== null && ! empty($soal->kunci_jawaban_singkat)) {
                    $expectedAnswer = $dynamicService->renderText($soal->kunci_jawaban_singkat, $renderedParams);
                }
            }

            $rows[] = [
                'exam_attempt_id' => $attempt->id,
                'soal_id' => $soal->id,
                'rendered_params' => $renderedParams !== null ? json_encode($renderedParams) : null,
                'expected_answer' => $expectedAnswer,
                'is_ragu' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            ExamAnswer::insert($rows);
        }
    }

    #[Layout('layouts.siswa')]
    #[Title('Ujian Tersedia - CBT Siswa')]
    public function render()
    {
        /** @var User $user */
        $user = Auth::user();
        $user->loadMissing('kelas');
        $now = Carbon::now();

        $search = trim($this->search);
        // Ambil semua ujian yang ditugaskan ke kelas siswa ini & sesuai agama siswa
        $allUjians = Ujian::with(['mataPelajaran', 'guru'])
            ->withCount('soals')
            ->whereHas('kelas', fn ($q) => $q->where('kelas.id', $user->kelas_id))
            ->where('is_active', true)
            ->visibleForStudent($user)
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('judul', 'like', "%{$search}%")
                        ->orWhereHas('mataPelajaran', fn ($mq) => $mq->where('nama', 'like', "%{$search}%"))
                        ->orWhereHas('guru', fn ($gq) => $gq->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('waktu_mulai', 'asc')
            ->get();

        $missingAgamaForExam = empty(trim((string) ($user->agama ?? '')))
            && $user->kelas_id
            && Ujian::whereHas('kelas', fn ($q) => $q->where('kelas.id', $user->kelas_id))
                ->where('is_active', true)
                ->where('is_mapel_agama', true)
                ->whereNotNull('target_agama')
                ->exists();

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

        return view('livewire.siswa.ujian.index', compact('tersedia', 'mendatang', 'riwayat', 'missingAgamaForExam'));
    }
}
