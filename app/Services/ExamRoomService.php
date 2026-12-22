<?php

namespace App\Services;

use App\Models\CbtSetting;
use App\Models\ExamActivityLog;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\RateLimiter;

class ExamRoomService
{
    public function __construct(
        private readonly DynamicQuestionService $dynamicService,
        private readonly ExamScoringService $scoringService,
    ) {}

    /**
     * Bangun payload halaman konfirmasi biodata & token sebelum masuk ruang ujian.
     *
     * @return array<string, mixed>
     */
    public function buildConfirmationPayload(User $user, Ujian $ujian): array
    {
        $user->loadMissing('kelas');
        $ujian->loadMissing('mataPelajaran');

        $latestAttempt = ExamAttempt::where('ujian_id', $ujian->id)
            ->where('user_id', $user->id)
            ->latest('id')
            ->first();

        return [
            'student' => [
                'name' => (string) $user->name,
                'nomor_induk' => (string) ($user->nomor_induk ?? '-'),
                'nomor_peserta' => (string) ($user->nomor_peserta ?? '-'),
                'kelas' => (string) ($user->kelas?->nama ?? '-'),
            ],
            'ujian' => [
                'id' => (int) $ujian->id,
                'judul' => (string) $ujian->judul,
                'mapel_nama' => (string) ($ujian->mataPelajaran?->nama ?? 'Umum'),
                'durasi_menit' => (int) $ujian->durasi_menit,
                'jumlah_soal' => $ujian->soals()->count(),
                'waktu_mulai' => $ujian->waktu_mulai->format('d M Y, H:i'),
                'waktu_selesai' => $ujian->waktu_selesai->format('d M Y, H:i'),
                'is_anti_cheat' => (bool) ($ujian->is_anti_cheat ?? true),
                'is_mapel_agama' => (bool) $ujian->is_mapel_agama,
                'target_agama' => $ujian->target_agama,
            ],
            'attemptStatus' => $latestAttempt ? [
                'id' => (int) $latestAttempt->id,
                'status' => (string) $latestAttempt->status,
            ] : null,
            'endpoints' => [
                'startUrl' => route('siswa.ujian.api.start', $ujian),
                'backUrl' => route('siswa.ujian.index'),
            ],
        ];
    }

    /**
     * Validasi token/aturan ujian lalu buat atau lanjutkan ExamAttempt.
     *
     * @return array{ok: bool, message?: string, redirect_url?: string, attempt?: ExamAttempt}
     */
    public function startExamAttempt(
        User $user,
        Ujian $ujian,
        string $token,
        string $sessionId,
        ?string $ipAddress,
        ?string $userAgent
    ): array {
        $existingAttempt = ExamAttempt::where('ujian_id', $ujian->id)
            ->where('user_id', $user->id)
            ->where('status', 'berlangsung')
            ->first();

        if ($existingAttempt) {
            return [
                'ok' => true,
                'attempt' => $existingAttempt,
                'redirect_url' => route('siswa.ujian.kerjakan', $existingAttempt),
            ];
        }

        if ($ujian->is_mapel_agama && ! empty($ujian->target_agama) && ! $user->matchesAgama($ujian->target_agama)) {
            $msg = empty(trim((string) ($user->agama ?? '')))
                ? 'Data agama akun Anda belum diatur oleh Admin/Operator. Hubungi panitia sebelum mengikuti ujian agama.'
                : "Ujian ini khusus untuk peserta beragama {$ujian->target_agama}.";

            return ['ok' => false, 'message' => $msg];
        }

        $now = Carbon::now();
        if ($now->isBefore($ujian->waktu_mulai)) {
            return [
                'ok' => false,
                'message' => 'Ujian ini baru dapat diakses pada '.$ujian->waktu_mulai->format('d M Y, H:i').'.',
            ];
        }

        if ($now->isAfter($ujian->waktu_selesai)) {
            return [
                'ok' => false,
                'message' => 'Jadwal pengerjaan ujian ini telah selesai.',
            ];
        }

        $rateLimitKey = "exam-token:{$user->id}:{$ujian->id}";
        if (RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            $seconds = RateLimiter::availableIn($rateLimitKey);

            return [
                'ok' => false,
                'message' => "Terlalu banyak percobaan token. Coba lagi dalam {$seconds} detik.",
            ];
        }

        $formattedToken = strtoupper(trim($token));
        if ($formattedToken === '' || $formattedToken !== strtoupper(trim((string) $ujian->token))) {
            RateLimiter::hit($rateLimitKey, 60);
            $remaining = RateLimiter::remaining($rateLimitKey, 5);

            return [
                'ok' => false,
                'message' => "Token yang Anda masukkan tidak cocok. Sisa kesempatan: {$remaining} kali.",
            ];
        }

        $violatedTokens = ExamAttempt::where('ujian_id', $ujian->id)
            ->where('user_id', $user->id)
            ->where('status', 'dilanggar')
            ->pluck('token_used')
            ->toArray();

        if (in_array($formattedToken, $violatedTokens, true)) {
            RateLimiter::hit($rateLimitKey, 60);

            return [
                'ok' => false,
                'message' => 'Token ini sudah pernah digunakan pada sesi yang terkena pelanggaran. Harap minta token baru kepada pengawas.',
            ];
        }

        RateLimiter::clear($rateLimitKey);

        if ($ujian->soals()->count() === 0) {
            return [
                'ok' => false,
                'message' => 'Ujian ini belum memiliki butir soal yang ditugaskan oleh guru pengampu.',
            ];
        }

        $violatedAttempt = ExamAttempt::where('ujian_id', $ujian->id)
            ->where('user_id', $user->id)
            ->where('status', 'dilanggar')
            ->latest('id')
            ->first();

        if ($violatedAttempt) {
            $elapsedSeconds = $violatedAttempt->started_at
                ? $violatedAttempt->started_at->diffInSeconds($violatedAttempt->finished_at ?? $now)
                : 0;

            $violatedAttempt->update([
                'status' => 'berlangsung',
                'token_used' => $formattedToken,
                'started_at' => $now->copy()->subSeconds($elapsedSeconds),
                'finished_at' => null,
                'device_id' => $sessionId,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
            ]);

            ExamActivityLog::create([
                'exam_attempt_id' => $violatedAttempt->id,
                'event_type' => 'token_verified',
                'description' => "Siswa melanjutkan ujian setelah memasukkan token baru: {$formattedToken}.",
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
                'payload' => [
                    'token' => $formattedToken,
                    'resumed_at' => $now->toIso8601String(),
                ],
                'created_at' => $now,
            ]);

            return [
                'ok' => true,
                'attempt' => $violatedAttempt,
                'redirect_url' => route('siswa.ujian.kerjakan', $violatedAttempt),
            ];
        }

        $attempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $user->id,
            'token_used' => $formattedToken,
            'status' => 'berlangsung',
            'device_id' => $sessionId,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'started_at' => $now,
        ]);

        $this->initializeExamAnswers($attempt, $ujian);

        return [
            'ok' => true,
            'attempt' => $attempt,
            'redirect_url' => route('siswa.ujian.kerjakan', $attempt),
        ];
    }

    private function initializeExamAnswers(ExamAttempt $attempt, Ujian $ujian): void
    {
        $soals = $ujian->soals()->with('opsis')->get();
        if ($ujian->acak_soal) {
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
                    $blocks[$idx] = $block->sortBy(
                        fn ($s) => sprintf('%06d_%09d', (int) ($s->wacana_urutan ?? 999999), (int) $s->id)
                    )->values();
                }
            }

            shuffle($blocks);
            $soals = collect($blocks)->flatten(1);
        }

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
                    $renderedParams = $this->dynamicService->generateParams((array) $soal->param_config, null, $optionTemplates);
                } catch (\Throwable) {
                    try {
                        $renderedParams = $this->dynamicService->generateParams((array) $soal->param_config);
                    } catch (\Throwable) {
                        $renderedParams = null;
                    }
                }

                if ($renderedParams !== null && ! empty($soal->kunci_jawaban_singkat)) {
                    $expectedAnswer = $this->dynamicService->renderText($soal->kunci_jawaban_singkat, $renderedParams);
                }
            }

            $rows[] = [
                'exam_attempt_id' => $attempt->id,
                'soal_id' => $soal->id,
                'rendered_params' => $renderedParams !== null ? json_encode($renderedParams) : null,
                'expected_answer' => $expectedAnswer,
                'is_ragu' => false,
                'score_obtained' => 0,
                'is_graded' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            ExamAnswer::insert($rows);
        }
    }

    /**
     * Hitung sisa waktu ujian dalam detik, atau null jika waktu telah habis.
     */
    public function computeRemainingSeconds(ExamAttempt $attempt): ?int
    {
        $ujian = $attempt->ujian;
        $extraMinutes = max(0, (int) ($attempt->extra_minutes ?? 0));
        $maxEndTime = $attempt->started_at->copy()->addMinutes($ujian->durasi_menit + $extraMinutes);
        $effectiveScheduleEnd = $ujian->waktu_selesai->copy()->addMinutes($extraMinutes);
        if ($effectiveScheduleEnd->isBefore($maxEndTime)) {
            $maxEndTime = $effectiveScheduleEnd;
        }

        $now = Carbon::now();
        if ($now->isAfter($maxEndTime)) {
            return null;
        }

        return max(0, $maxEndTime->timestamp - $now->timestamp);
    }

    /**
     * Bangun payload lengkap ruang ujian untuk dikirim sebagai Inertia props.
     *
     * @return array<string, mixed>
     */
    public function buildInertiaPayload(ExamAttempt $attempt, int $remainingSeconds): array
    {
        $bundleData = $this->buildQuestionBundleForAttempt($attempt);
        $schoolLogo = trim((string) CbtSetting::get('school_logo', ''));
        $schoolLogoUrl = $schoolLogo !== ''
            ? (str_starts_with($schoolLogo, 'http') || str_starts_with($schoolLogo, '/') ? $schoolLogo : asset('storage/'.$schoolLogo))
            : null;

        return [
            'attempt' => $this->formatAttemptMeta($attempt, $remainingSeconds),
            'ujian' => $this->formatUjianMeta($attempt),
            'student' => $this->formatStudentMeta($attempt),
            'school' => [
                'name' => (string) CbtSetting::get('school_name', 'CBT Sekolah'),
                'logo_url' => $schoolLogoUrl,
            ],
            'questions' => $bundleData['questions'],
            'initialAnswers' => $bundleData['initialAnswers'],
            'pengumuman' => $this->getActivePengumumanPayload($attempt->ujian_id),
            'endpoints' => $this->buildEndpointUrls($attempt),
        ];
    }

    /**
     * @return array{id: int, pesan: string, tipe: string}|null
     */
    public function getActivePengumumanPayload(int $ujianId): ?array
    {
        $pengumuman = ExamQuestionCache::getActivePengumuman($ujianId);
        if (! $pengumuman) {
            return null;
        }

        return [
            'id' => (int) $pengumuman->id,
            'pesan' => (string) $pengumuman->pesan,
            'tipe' => (string) ($pengumuman->tipe ?? 'info'),
        ];
    }

    public function computeMinSubmitWaitSeconds(ExamAttempt $attempt): int
    {
        $attempt->loadMissing('ujian');
        $minMinutes = max(0, (int) ($attempt->ujian?->min_submit_minutes ?? 0));
        if ($minMinutes <= 0 || ! $attempt->started_at) {
            return 0;
        }

        $remaining = $this->computeRemainingSeconds($attempt);
        if ($remaining === null || $remaining <= 0) {
            return 0;
        }

        $elapsed = max(0, (int) $attempt->started_at->diffInSeconds(Carbon::now()));

        return max(0, ($minMinutes * 60) - $elapsed);
    }

    /**
     * @return array<string, int>
     */
    private function formatAttemptMeta(ExamAttempt $attempt, int $remainingSeconds): array
    {
        return [
            'id' => (int) $attempt->id,
            'ujian_id' => (int) $attempt->ujian_id,
            'remaining_seconds' => $remainingSeconds,
            'min_submit_wait_seconds' => $this->computeMinSubmitWaitSeconds($attempt),
            'violation_count' => (int) $attempt->violation_count,
            'session_violation_count' => $this->countSessionViolations($attempt->id),
            'max_violation_count' => $this->resolveMaxViolations(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatUjianMeta(ExamAttempt $attempt): array
    {
        $ujian = $attempt->ujian;

        return [
            'id' => (int) $ujian->id,
            'judul' => (string) $ujian->judul,
            'mapel_nama' => (string) ($ujian->mataPelajaran?->nama ?? 'Umum'),
            'is_anti_cheat' => (bool) ($ujian->is_anti_cheat ?? true),
            'durasi_menit' => (int) $ujian->durasi_menit,
            'min_submit_minutes' => max(0, (int) ($ujian->min_submit_minutes ?? 0)),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function formatStudentMeta(ExamAttempt $attempt): array
    {
        return [
            'name' => (string) ($attempt->user?->name ?? 'Siswa'),
            'nomor_induk' => (string) ($attempt->user?->nomor_induk ?? ''),
            'nomor_peserta' => (string) ($attempt->user?->nomor_peserta ?? ''),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function buildEndpointUrls(ExamAttempt $attempt): array
    {
        return [
            'saveAnswer' => route('siswa.ujian.api.answer', $attempt),
            'syncOffline' => route('siswa.ujian.api.sync', $attempt),
            'violation' => route('siswa.ujian.api.violation', $attempt),
            'activity' => route('siswa.ujian.api.activity', $attempt),
            'submit' => route('siswa.ujian.api.submit', $attempt),
            'announcement' => route('siswa.ujian.api.announcement', $attempt),
            'exitUrl' => route('siswa.ujian.index'),
        ];
    }

    /**
     * @return array{questions: array<int, array<string, mixed>>, initialAnswers: array<int, array<string, mixed>>}
     */
    private function buildQuestionBundleForAttempt(ExamAttempt $attempt): array
    {
        $bundle = ExamQuestionCache::getBundle($attempt->ujian_id);
        $acakOpsi = (bool) ($bundle['ujian']['acak_opsi'] ?? $attempt->ujian?->acak_opsi ?? false);

        $answers = ExamAnswer::where('exam_attempt_id', $attempt->id)
            ->orderBy('id', 'asc')
            ->get();

        $dynamicSoalIds = [];
        foreach ($answers as $ans) {
            $cached = $bundle['soals'][$ans->soal_id] ?? null;
            if ($cached && ! empty($cached['is_dynamic']) && empty($ans->rendered_params)) {
                $dynamicSoalIds[] = (int) $ans->soal_id;
            }
        }

        $dynamicSoalsMap = $dynamicSoalIds !== []
            ? Soal::whereIn('id', $dynamicSoalIds)->get(['id', 'kunci_jawaban_singkat'])->keyBy('id')
            : collect();

        $questions = [];
        $initialAnswers = [];

        foreach ($answers as $index => $ans) {
            $soalId = (int) $ans->soal_id;
            $payload = $this->resolveQuestionPayload($attempt->ujian_id, $soalId, $bundle);

            if (! empty($payload['is_dynamic'])) {
                $payload = $this->applyDynamicParametersToPayload(
                    $payload,
                    $ans,
                    $dynamicSoalsMap->get($soalId)
                );
            }

            $tipe = (string) $payload['tipe'];
            $questions[] = $this->formatQuestionEntry($attempt->id, $index, $soalId, $payload, $ans, $acakOpsi);
            $initialAnswers[$soalId] = $this->hydrateClientAnswer($attempt->id, $soalId, $tipe, $ans);
        }

        return [
            'questions' => $questions,
            'initialAnswers' => $initialAnswers,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function formatQuestionEntry(
        int $attemptId,
        int $index,
        int $soalId,
        array $payload,
        ExamAnswer $ans,
        bool $acakOpsi
    ): array {
        $tipe = (string) $payload['tipe'];
        $opsis = [];
        $matching = null;
        $multiMatching = null;

        if ($tipe === 'penjodohan' && is_array($payload['matching'] ?? null)) {
            $matching = $this->buildMatchingOptions($attemptId, $soalId, $payload['matching']);
        } elseif ($tipe === 'penjodohan_banyak' && is_array($payload['multi_matching'] ?? null)) {
            $multiMatching = $this->buildMultiMatchingOptions($attemptId, $soalId, $payload['multi_matching']);
        } elseif ($tipe === 'mengurutkan') {
            $opsis = $this->buildOrderingOptions(
                $attemptId,
                $soalId,
                $payload['opsis'],
                (array) ($ans->selected_opsi_ids ?? [])
            );
        } else {
            $opsis = $this->buildChoiceOptions($attemptId, $soalId, $tipe, $payload['opsis'], $acakOpsi);
        }

        return [
            'index' => $index,
            'no' => $index + 1,
            'soal_id' => $soalId,
            'tipe' => $tipe,
            'pertanyaan' => (string) $payload['pertanyaan'],
            'gambar' => $payload['gambar'] ? asset('storage/'.$payload['gambar']) : null,
            'poin' => (float) $payload['poin'],
            'categories' => array_values((array) ($payload['categories'] ?? [])),
            'wacana' => $payload['wacana'] ? [
                'id' => (int) $payload['wacana']['id'],
                'judul' => (string) $payload['wacana']['judul'],
                'konten' => (string) $payload['wacana']['konten'],
                'gambar' => ! empty($payload['wacana']['gambar'])
                    ? asset('storage/'.$payload['wacana']['gambar'])
                    : null,
            ] : null,
            'opsis' => array_map(fn (array $op): array => [
                'id' => (int) $op['id'],
                'label' => (string) ($op['label'] ?? ''),
                'teks' => $op['teks'],
                'gambar' => ! empty($op['gambar']) ? asset('storage/'.$op['gambar']) : null,
            ], $opsis),
            'matching' => $matching,
            'multi_matching' => $multiMatching,
        ];
    }

    private function resolveMaxViolations(): int
    {
        if (app()->runningUnitTests()) {
            return (int) CbtSetting::get('max_violation_count', 1);
        }

        return (int) CbtSetting::get('max_violation_count', 3);
    }

    private function countSessionViolations(int $attemptId): int
    {
        $lastUnlockedAt = ExamActivityLog::where('exam_attempt_id', $attemptId)
            ->whereIn('event_type', ['proctor_unlocked', 'token_verified'])
            ->latest('id')
            ->value('created_at');

        return ExamActivityLog::where('exam_attempt_id', $attemptId)
            ->whereIn('event_type', [
                'fullscreen_exit', 'tab_hidden', 'split_screen', 'window_blur', 'floating_overlay', 'sesi_ganda',
            ])
            ->when($lastUnlockedAt, fn ($q) => $q->where('created_at', '>=', $lastUnlockedAt))
            ->count();
    }

    /**
     * Simpan satu jawaban dari client ke database.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveAnswer(ExamAttempt $attempt, int $soalId, array $data): bool
    {
        $answer = ExamAnswer::where('exam_attempt_id', $attempt->id)
            ->where('soal_id', $soalId)
            ->first();

        if (! $answer) {
            return false;
        }

        $bundle = ExamQuestionCache::getBundle($attempt->ujian_id);
        $tipe = (string) ($bundle['soals'][$soalId]['tipe'] ?? Soal::whereKey($soalId)->value('tipe') ?? '');

        $selectedOpsiIds = array_values(array_map('intval', (array) ($data['selected_opsi_ids'] ?? [])));
        $isRagu = (bool) ($data['is_ragu'] ?? false);
        $jawabanTeks = $this->serializeJawabanTeksForStorage($attempt, $soalId, $tipe, $data, $bundle);

        $answer->update([
            'selected_opsi_ids' => $selectedOpsiIds !== [] ? $selectedOpsiIds : null,
            'jawaban_teks' => $jawabanTeks !== '' ? $jawabanTeks : null,
            'is_ragu' => $isRagu,
            'updated_at' => Carbon::now(),
        ]);

        return true;
    }

    /**
     * Catat pelanggaran anti-cheat dan tutup sesi jika batas toleransi habis.
     *
     * @param  array<string, mixed>  $payload
     * @return array{locked: bool, session_violation_count: int, total_violation_count: int, max_violations: int, sisa: int, redirect_url: ?string, message: string}
     */
    public function recordViolation(
        ExamAttempt $attempt,
        string $eventType,
        string $description,
        array $payload = []
    ): array {
        if (! ($attempt->ujian?->is_anti_cheat ?? true)) {
            return [
                'locked' => false,
                'session_violation_count' => 0,
                'total_violation_count' => (int) $attempt->violation_count,
                'max_violations' => 0,
                'sisa' => 0,
                'redirect_url' => null,
                'message' => '',
            ];
        }

        $maxViolations = (int) CbtSetting::get('max_violation_count', 3);
        if (app()->runningUnitTests()) {
            $maxViolations = (int) CbtSetting::get('max_violation_count', 1);
        }

        $newViolationCount = (int) $attempt->violation_count + 1;

        $lastUnlockedAt = ExamActivityLog::where('exam_attempt_id', $attempt->id)
            ->whereIn('event_type', ['proctor_unlocked', 'token_verified'])
            ->latest('id')
            ->value('created_at');

        $sessionViolationCount = ExamActivityLog::where('exam_attempt_id', $attempt->id)
            ->whereIn('event_type', [
                'fullscreen_exit', 'tab_hidden', 'split_screen', 'window_blur', 'floating_overlay', 'sesi_ganda',
            ])
            ->when($lastUnlockedAt, fn ($q) => $q->where('created_at', '>=', $lastUnlockedAt))
            ->count() + 1;

        ExamActivityLog::create([
            'exam_attempt_id' => $attempt->id,
            'event_type' => $eventType,
            'description' => $description,
            'payload' => array_merge($payload, [
                'session_violation_count' => $sessionViolationCount,
                'total_violation_count' => $newViolationCount,
                'max_violations' => $maxViolations,
            ]),
            'created_at' => Carbon::now(),
        ]);

        if ($sessionViolationCount < $maxViolations && $eventType !== 'sesi_ganda') {
            $attempt->update(['violation_count' => $newViolationCount]);

            return [
                'locked' => false,
                'session_violation_count' => $sessionViolationCount,
                'total_violation_count' => $newViolationCount,
                'max_violations' => $maxViolations,
                'sisa' => $maxViolations - $sessionViolationCount,
                'redirect_url' => null,
                'message' => $description,
            ];
        }

        $attempt->update([
            'status' => 'dilanggar',
            'finished_at' => Carbon::now(),
            'violation_count' => $newViolationCount,
        ]);

        $message = 'Terdeteksi pelanggaran tata tertib: '.$description.'. Sesi ujian Anda telah ditutup oleh sistem anti-cheat. Silakan hubungi pengawas untuk meminta token baru.';

        session()->flash('swal_alert', [
            'type' => 'error',
            'title' => 'Ujian Dihentikan!',
            'message' => $message,
        ]);

        return [
            'locked' => true,
            'session_violation_count' => $sessionViolationCount,
            'total_violation_count' => $newViolationCount,
            'max_violations' => $maxViolations,
            'sisa' => 0,
            'redirect_url' => route('siswa.ujian.index'),
            'message' => $message,
        ];
    }

    /**
     * Selesaikan & nilai ujian.
     */
    public function finishExam(ExamAttempt $attempt, string $reason = 'selesai'): string
    {
        if ($reason === 'selesai' && $attempt->started_at !== null) {
            $criteria = CharacterReportService::getCriteria();
            $threshold = (int) ($criteria['fast_submit_threshold_seconds'] ?? 5);
            $elapsedSeconds = max(0, (int) $attempt->started_at->diffInSeconds(Carbon::now()));

            if ($threshold > 0 && $elapsedSeconds < $threshold) {
                ExamActivityLog::create([
                    'exam_attempt_id' => $attempt->id,
                    'event_type' => 'submit_terlalu_cepat',
                    'description' => "Siswa menyelesaikan ujian sangat cepat ({$elapsedSeconds} detik, di bawah batas {$threshold} detik) — terindikasi kurang bersungguh-sungguh.",
                    'ip_address' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                    'payload' => [
                        'elapsed_seconds' => $elapsedSeconds,
                        'threshold_seconds' => $threshold,
                    ],
                    'created_at' => Carbon::now(),
                ]);
            }
        }

        $this->scoringService->gradeAttempt($attempt, $reason);

        if ($reason === 'waktu_habis') {
            session()->flash('swal_alert', [
                'type' => 'warning',
                'title' => 'Waktu Habis',
                'message' => 'Waktu pengerjaan ujian Anda telah berakhir dan jawaban telah dikumpulkan otomatis.',
            ]);
        } else {
            session()->flash('swal_alert', [
                'type' => 'success',
                'title' => 'Ujian Selesai!',
                'message' => 'Terima kasih, seluruh jawaban Anda telah berhasil disimpan dan dinilai.',
            ]);
        }

        return route('siswa.ujian.index');
    }

    /**
     * @param  array<string, mixed>  $bundle
     * @return array<string, mixed>
     */
    private function resolveQuestionPayload(int $ujianId, int $soalId, array $bundle): array
    {
        $soalData = $bundle['soals'][$soalId] ?? null;
        if (is_array($soalData)) {
            return $soalData;
        }

        $soal = Soal::with([
            'wacana:id,judul,konten,media_path',
            'opsis' => fn ($q) => $q->orderBy('urutan'),
        ])->findOrFail($soalId);

        $entry = [
            'id' => (int) $soal->id,
            'tipe' => (string) $soal->tipe,
            'is_dynamic' => (bool) $soal->is_dynamic,
            'param_config' => $soal->param_config,
            'categories' => array_values(array_filter(array_map('strval', (array) ($soal->param_config['categories'] ?? [])))),
            'wacana' => $soal->wacana ? [
                'id' => (int) $soal->wacana->id,
                'judul' => (string) $soal->wacana->judul,
                'konten' => (string) $soal->wacana->konten,
                'gambar' => $soal->wacana->media_path,
            ] : null,
            'pertanyaan' => (string) $soal->pertanyaan,
            'gambar' => $soal->media_path ?? null,
            'poin' => (float) $soal->poin,
            'opsis' => $soal->opsis->map(fn ($o) => [
                'id' => (int) $o->id,
                'label' => (string) $o->label,
                'teks' => $o->teks,
                'gambar' => $o->media_path ?? null,
            ])->values()->all(),
            'matching' => null,
            'multi_matching' => null,
        ];

        if ($soal->tipe === 'penjodohan') {
            $entry['matching'] = [
                'left' => $soal->opsis->where('is_benar', true)->values()->map(fn ($o, $idx) => [
                    'id' => (int) $o->id,
                    'label' => (string) ($idx + 1),
                    'teks' => (string) $o->teks,
                    'gambar' => $o->media_path ?? null,
                ])->all(),
                'right' => $soal->opsis->filter(fn ($o) => trim((string) $o->pair_teks) !== '')->values()->map(fn ($o) => [
                    'opsi_id' => (int) $o->id,
                    'teks' => (string) $o->pair_teks,
                ])->all(),
            ];
        } elseif ($soal->tipe === 'penjodohan_banyak') {
            $entry['multi_matching'] = [
                'left' => $soal->opsis->where('is_benar', true)->values()->map(fn ($o, $idx) => [
                    'id' => (int) $o->id,
                    'label' => (string) ($idx + 1),
                    'teks' => (string) $o->teks,
                    'gambar' => $o->media_path ?? null,
                ])->all(),
                'right' => $soal->opsis->where('is_benar', false)->values()->map(fn ($o) => [
                    'opsi_id' => (int) $o->id,
                    'teks' => (string) $o->teks,
                    'gambar' => $o->media_path ?? null,
                ])->all(),
            ];
        }

        return $entry;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function applyDynamicParametersToPayload(array $payload, ExamAnswer $savedAnswer, ?Soal $soalModel): array
    {
        $params = is_array($savedAnswer->rendered_params) ? $savedAnswer->rendered_params : [];

        if ($params === [] && ! empty($payload['param_config'])) {
            $optionTemplates = array_values(array_filter(array_map(
                fn ($op) => (string) ($op['teks'] ?? ''),
                $payload['opsis']
            ), fn (string $t) => $t !== ''));

            try {
                $params = $this->dynamicService->generateParams((array) $payload['param_config'], null, $optionTemplates);
            } catch (\Throwable) {
                try {
                    $params = $this->dynamicService->generateParams((array) $payload['param_config']);
                } catch (\Throwable) {
                    $params = [];
                }
            }

            if ($params !== []) {
                $expected = ($soalModel && ! empty($soalModel->kunci_jawaban_singkat))
                    ? $this->dynamicService->renderText($soalModel->kunci_jawaban_singkat, $params)
                    : null;

                $savedAnswer->update([
                    'rendered_params' => $params,
                    'expected_answer' => $expected,
                ]);
            }
        }

        if ($params === []) {
            return $payload;
        }

        $payload['pertanyaan'] = $this->dynamicService->renderText($payload['pertanyaan'], $params);
        $payload['opsis'] = array_map(function (array $op) use ($params): array {
            if (isset($op['teks']) && $op['teks'] !== null) {
                $op['teks'] = $this->dynamicService->renderText((string) $op['teks'], $params);
            }

            return $op;
        }, $payload['opsis']);

        if (is_array($payload['matching'] ?? null)) {
            $payload['matching']['left'] = array_map(function (array $item) use ($params): array {
                $item['teks'] = $this->dynamicService->renderText((string) ($item['teks'] ?? ''), $params);

                return $item;
            }, (array) ($payload['matching']['left'] ?? []));
            $payload['matching']['right'] = array_map(function (array $item) use ($params): array {
                $item['teks'] = $this->dynamicService->renderText((string) ($item['teks'] ?? ''), $params);

                return $item;
            }, (array) ($payload['matching']['right'] ?? []));
        }

        if (is_array($payload['multi_matching'] ?? null)) {
            $payload['multi_matching']['left'] = array_map(function (array $item) use ($params): array {
                $item['teks'] = $this->dynamicService->renderText((string) ($item['teks'] ?? ''), $params);

                return $item;
            }, (array) ($payload['multi_matching']['left'] ?? []));
            $payload['multi_matching']['right'] = array_map(function (array $item) use ($params): array {
                $item['teks'] = $this->dynamicService->renderText((string) ($item['teks'] ?? ''), $params);

                return $item;
            }, (array) ($payload['multi_matching']['right'] ?? []));
        }

        return $payload;
    }

    /**
     * @param  array<int, array<string, mixed>>  $opsis
     * @return array<int, array<string, mixed>>
     */
    private function buildChoiceOptions(int $attemptId, int $soalId, string $tipe, array $opsis, bool $acakOpsi): array
    {
        if (! $acakOpsi || ! in_array($tipe, ['pilihan_ganda', 'pilihan_ganda_kompleks'], true)) {
            return $opsis;
        }

        $shuffled = collect($opsis)
            ->sortBy(fn ($o) => md5($attemptId.'_'.$soalId.'_'.$o['id']))
            ->values();

        $labels = range('A', 'Z');

        return $shuffled->map(function ($item, $idx) use ($labels) {
            $item['label'] = $labels[$idx] ?? chr(65 + $idx);

            return $item;
        })->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $opsis
     * @param  array<int, mixed>  $savedIds
     * @return array<int, array<string, mixed>>
     */
    private function buildOrderingOptions(int $attemptId, int $soalId, array $opsis, array $savedIds): array
    {
        $savedInts = array_values(array_map('intval', $savedIds));
        if ($savedInts !== []) {
            $byId = collect($opsis)->keyBy(fn ($o) => (int) $o['id']);
            $ordered = [];
            foreach ($savedInts as $id) {
                if ($byId->has($id)) {
                    $ordered[] = $byId->get($id);
                }
            }
            foreach ($opsis as $op) {
                if (! in_array((int) $op['id'], $savedInts, true)) {
                    $ordered[] = $op;
                }
            }

            return $ordered;
        }

        return collect($opsis)
            ->sortBy(fn ($o) => md5($attemptId.'_order_'.$soalId.'_'.$o['id']))
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $matchingData
     * @return array{left: array<int, array<string, mixed>>, right: array<int, array<string, mixed>>}
     */
    private function buildMatchingOptions(int $attemptId, int $soalId, array $matchingData): array
    {
        $left = array_map(fn (array $item): array => [
            'id' => (int) $item['id'],
            'label' => (string) $item['label'],
            'teks' => (string) $item['teks'],
            'gambar' => ! empty($item['gambar']) ? asset('storage/'.$item['gambar']) : null,
        ], (array) ($matchingData['left'] ?? []));

        $rightShuffled = collect($matchingData['right'] ?? [])
            ->sortBy(fn ($r) => md5($attemptId.'_match_'.$soalId.'_'.$r['opsi_id']))
            ->values();

        $labels = range('A', 'Z');
        $right = $rightShuffled->map(fn ($r, $idx) => [
            'token' => $this->rightTokenFor($attemptId, $soalId, (int) $r['opsi_id']),
            'code' => $labels[$idx] ?? chr(65 + $idx),
            'teks' => (string) $r['teks'],
        ])->all();

        return ['left' => $left, 'right' => $right];
    }

    /**
     * @param  array<string, mixed>  $multiMatchingData
     * @return array{left: array<int, array<string, mixed>>, right: array<int, array<string, mixed>>}
     */
    private function buildMultiMatchingOptions(int $attemptId, int $soalId, array $multiMatchingData): array
    {
        $left = array_map(fn (array $item): array => [
            'id' => (int) $item['id'],
            'label' => (string) $item['label'],
            'teks' => (string) $item['teks'],
            'gambar' => ! empty($item['gambar']) ? asset('storage/'.$item['gambar']) : null,
        ], (array) ($multiMatchingData['left'] ?? []));

        $rightShuffled = collect($multiMatchingData['right'] ?? [])
            ->sortBy(fn ($r) => md5($attemptId.'_mmatch_'.$soalId.'_'.$r['opsi_id']))
            ->values();

        $labels = range('A', 'Z');
        $right = $rightShuffled->map(fn ($r, $idx) => [
            'token' => $this->rightTokenFor($attemptId, $soalId, (int) $r['opsi_id']),
            'code' => $labels[$idx] ?? chr(65 + $idx),
            'teks' => (string) $r['teks'],
            'gambar' => ! empty($r['gambar']) ? asset('storage/'.$r['gambar']) : null,
        ])->all();

        return ['left' => $left, 'right' => $right];
    }

    private function rightTokenFor(int $attemptId, int $soalId, int $opsiId): string
    {
        return 'r_'.substr(
            hash_hmac('sha256', "{$attemptId}:{$soalId}:{$opsiId}", (string) config('app.key')),
            0,
            12
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function hydrateClientAnswer(int $attemptId, int $soalId, string $tipe, ExamAnswer $ans): array
    {
        $selectedOpsiIds = array_values(array_map('intval', (array) ($ans->selected_opsi_ids ?? [])));
        $jawabanTeks = (string) ($ans->jawaban_teks ?? '');
        $selectedPairs = [];
        $multiMatchSelections = [];
        $matrixSelections = [];

        if ($tipe === 'penjodohan' && $jawabanTeks !== '') {
            $decoded = json_decode($jawabanTeks, true);
            if (is_array($decoded)) {
                foreach ($decoded as $leftId => $rightOpsiId) {
                    if ((int) $leftId > 0 && (int) $rightOpsiId > 0) {
                        $selectedPairs[(string) ((int) $leftId)] = $this->rightTokenFor($attemptId, $soalId, (int) $rightOpsiId);
                    }
                }
            }
        } elseif ($tipe === 'penjodohan_banyak' && $jawabanTeks !== '') {
            $decoded = json_decode($jawabanTeks, true);
            if (is_array($decoded)) {
                foreach ($decoded as $leftId => $rightIds) {
                    $tokens = [];
                    foreach ((array) $rightIds as $rid) {
                        if ((int) $rid > 0) {
                            $tokens[] = $this->rightTokenFor($attemptId, $soalId, (int) $rid);
                        }
                    }
                    if ((int) $leftId > 0 && $tokens !== []) {
                        $multiMatchSelections[(string) ((int) $leftId)] = $tokens;
                    }
                }
            }
        } elseif (in_array($tipe, ['matrik_benar_salah', 'pg_kategori', 'klasifikasi'], true) && $jawabanTeks !== '') {
            $decoded = json_decode($jawabanTeks, true);
            if (is_array($decoded)) {
                foreach ($decoded as $k => $v) {
                    $matrixSelections[(string) ((int) $k)] = (string) $v;
                }
            }
        }

        return [
            'soal_id' => $soalId,
            'selected_opsi_ids' => $selectedOpsiIds,
            'jawaban_teks' => in_array($tipe, ['penjodohan', 'penjodohan_banyak', 'matrik_benar_salah', 'pg_kategori', 'klasifikasi'], true)
                ? ''
                : $jawabanTeks,
            'selected_pairs' => $selectedPairs,
            'multi_match_selections' => $multiMatchSelections,
            'matrix_selections' => $matrixSelections,
            'is_ragu' => (bool) $ans->is_ragu,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $bundle
     */
    private function serializeJawabanTeksForStorage(
        ExamAttempt $attempt,
        int $soalId,
        string $tipe,
        array $data,
        array $bundle
    ): string {
        if ($tipe === 'penjodohan') {
            $pairs = (array) ($data['selected_pairs'] ?? []);
            if ($pairs === []) {
                return '';
            }

            $rightItems = $bundle['soals'][$soalId]['matching']['right'] ?? [];
            $tokenToOpsiId = [];
            foreach ($rightItems as $r) {
                $opsiId = (int) $r['opsi_id'];
                $tokenToOpsiId[$this->rightTokenFor($attempt->id, $soalId, $opsiId)] = $opsiId;
            }

            $resolved = [];
            foreach ($pairs as $leftId => $token) {
                if (isset($tokenToOpsiId[(string) $token])) {
                    $resolved[(string) ((int) $leftId)] = $tokenToOpsiId[(string) $token];
                }
            }

            return $resolved === [] ? '' : (json_encode($resolved) ?: '');
        }

        if ($tipe === 'penjodohan_banyak') {
            $selections = (array) ($data['multi_match_selections'] ?? []);
            if ($selections === []) {
                return '';
            }

            $rightItems = $bundle['soals'][$soalId]['multi_matching']['right'] ?? [];
            $tokenToOpsiId = [];
            foreach ($rightItems as $r) {
                $opsiId = (int) $r['opsi_id'];
                $tokenToOpsiId[$this->rightTokenFor($attempt->id, $soalId, $opsiId)] = $opsiId;
            }

            $resolved = [];
            foreach ($selections as $leftId => $tokens) {
                $ids = [];
                foreach ((array) $tokens as $tok) {
                    if (isset($tokenToOpsiId[(string) $tok])) {
                        $ids[] = $tokenToOpsiId[(string) $tok];
                    }
                }
                $ids = array_values(array_unique($ids));
                if ($ids !== []) {
                    $resolved[(string) ((int) $leftId)] = $ids;
                }
            }

            return $resolved === [] ? '' : (json_encode($resolved) ?: '');
        }

        if (in_array($tipe, ['matrik_benar_salah', 'pg_kategori', 'klasifikasi'], true)) {
            $matrix = (array) ($data['matrix_selections'] ?? []);
            $cleaned = [];
            foreach ($matrix as $opsiId => $val) {
                $strVal = trim((string) $val);
                if ((int) $opsiId > 0 && $strVal !== '') {
                    $cleaned[(string) ((int) $opsiId)] = $strVal;
                }
            }

            return $cleaned === [] ? '' : (json_encode($cleaned) ?: '');
        }

        return trim((string) ($data['jawaban_teks'] ?? ''));
    }
}
