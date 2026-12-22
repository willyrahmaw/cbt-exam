<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\CbtSetting;
use App\Models\ExamActivityLog;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Ujian;
use App\Services\ExamRoomService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ExamRoomController extends Controller
{
    public function __construct(
        private readonly ExamRoomService $examRoomService,
    ) {}

    public function confirm(Request $request, Ujian $ujian): Response|RedirectResponse
    {
        $user = $request->user();
        $isAllowed = Ujian::whereKey($ujian->id)
            ->where('is_active', true)
            ->whereHas('kelas', fn ($q) => $q->where('kelas.id', $user->kelas_id))
            ->visibleForStudent($user)
            ->exists();

        if (! $isAllowed) {
            abort(403, 'Anda tidak terdaftar pada ujian ini.');
        }

        Inertia::setRootView('inertia');

        return Inertia::render(
            'Siswa/Ujian/Konfirmasi',
            $this->examRoomService->buildConfirmationPayload($user, $ujian)
        );
    }

    public function start(Request $request, Ujian $ujian): JsonResponse
    {
        $user = $request->user();
        $isAllowed = Ujian::whereKey($ujian->id)
            ->where('is_active', true)
            ->whereHas('kelas', fn ($q) => $q->where('kelas.id', $user->kelas_id))
            ->visibleForStudent($user)
            ->exists();

        if (! $isAllowed) {
            abort(403, 'Anda tidak terdaftar pada ujian ini.');
        }

        $validated = $request->validate([
            'token' => ['nullable', 'string', 'max:20'],
        ]);

        $result = $this->examRoomService->startExamAttempt(
            $user,
            $ujian,
            (string) ($validated['token'] ?? ''),
            $request->session()->getId(),
            $request->ip(),
            $request->userAgent()
        );

        if (! $result['ok']) {
            return response()->json([
                'ok' => false,
                'message' => $result['message'] ?? 'Gagal memulai ujian.',
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'redirect_url' => $result['redirect_url'],
        ]);
    }

    public function show(Request $request, ExamAttempt $attempt): Response|RedirectResponse
    {
        if ($attempt->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke sesi ujian ini.');
        }

        if ($attempt->status !== 'berlangsung') {
            $msg = $attempt->status === 'dilanggar'
                ? 'Sesi ujian ini telah ditutup karena pelanggaran anti-cheat. Silakan minta token baru kepada pengawas ujian.'
                : "Sesi ujian ini telah berstatus {$attempt->status}.";

            session()->flash('swal_alert', [
                'type' => $attempt->status === 'dilanggar' ? 'error' : 'info',
                'title' => $attempt->status === 'dilanggar' ? 'Sesi Telah Ditutup' : 'Sesi Tidak Aktif',
                'message' => $msg,
            ]);

            return redirect()->route('siswa.ujian.index');
        }

        $attempt->loadMissing(['ujian.mataPelajaran', 'user']);

        // Anti-Cheat: Deteksi sesi ganda jika proteksi anti-cheat & binding 1 perangkat aktif
        $sessionId = $request->session()->getId();
        $isAntiCheat = (bool) ($attempt->ujian?->is_anti_cheat ?? true);
        $isDeviceBinding = (bool) CbtSetting::get('enable_device_binding', true);
        if ($isAntiCheat && $isDeviceBinding) {
            if (! $attempt->device_id) {
                $attempt->update(['device_id' => $sessionId]);
            } elseif ($attempt->device_id !== $sessionId) {
                $result = $this->examRoomService->recordViolation(
                    $attempt,
                    'sesi_ganda',
                    'Terdeteksi pembukaan sesi ujian dari perangkat atau tab browser lain.'
                );

                if ($result['locked']) {
                    return redirect()->route('siswa.ujian.index');
                }
            }
        }

        $remainingSeconds = $this->examRoomService->computeRemainingSeconds($attempt);
        if ($remainingSeconds === null) {
            $redirectUrl = $this->examRoomService->finishExam($attempt, 'waktu_habis');

            return redirect()->to($redirectUrl);
        }

        Inertia::setRootView('inertia');

        return Inertia::render(
            'Siswa/Ujian/Kerjakan',
            $this->examRoomService->buildInertiaPayload($attempt, $remainingSeconds)
        );
    }

    public function saveAnswer(Request $request, ExamAttempt $attempt): JsonResponse
    {
        if ($guard = $this->guardActiveAttempt($request, $attempt)) {
            return $guard;
        }

        $validated = $request->validate([
            'soal_id' => ['required', 'integer'],
            'selected_opsi_ids' => ['nullable', 'array'],
            'selected_opsi_ids.*' => ['integer'],
            'jawaban_teks' => ['nullable', 'string', 'max:65535'],
            'selected_pairs' => ['nullable', 'array'],
            'multi_match_selections' => ['nullable', 'array'],
            'matrix_selections' => ['nullable', 'array'],
            'is_ragu' => ['nullable', 'boolean'],
        ]);

        $saved = $this->examRoomService->saveAnswer(
            $attempt,
            (int) $validated['soal_id'],
            $validated
        );

        return response()->json([
            'saved' => $saved,
            'remaining_seconds' => $this->examRoomService->computeRemainingSeconds($attempt) ?? 0,
        ]);
    }

    public function syncOffline(Request $request, ExamAttempt $attempt): JsonResponse
    {
        if ($guard = $this->guardActiveAttempt($request, $attempt)) {
            return $guard;
        }

        $validated = $request->validate([
            'answers' => ['required', 'array', 'max:200'],
            'answers.*.soal_id' => ['required', 'integer'],
            'answers.*.selected_opsi_ids' => ['nullable', 'array'],
            'answers.*.selected_opsi_ids.*' => ['integer'],
            'answers.*.jawaban_teks' => ['nullable', 'string', 'max:65535'],
            'answers.*.selected_pairs' => ['nullable', 'array'],
            'answers.*.multi_match_selections' => ['nullable', 'array'],
            'answers.*.matrix_selections' => ['nullable', 'array'],
            'answers.*.is_ragu' => ['nullable', 'boolean'],
        ]);

        $syncedCount = 0;
        foreach ($validated['answers'] as $item) {
            if ($this->examRoomService->saveAnswer($attempt, (int) $item['soal_id'], $item)) {
                $syncedCount++;
            }
        }

        return response()->json([
            'synced' => $syncedCount,
            'remaining_seconds' => $this->examRoomService->computeRemainingSeconds($attempt) ?? 0,
        ]);
    }

    public function recordViolation(Request $request, ExamAttempt $attempt): JsonResponse
    {
        if ($attempt->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke sesi ujian ini.');
        }

        $attempt->loadMissing('ujian');

        if ($attempt->status !== 'berlangsung') {
            return response()->json([
                'locked' => true,
                'redirect_url' => route('siswa.ujian.index'),
                'message' => "Sesi ujian telah berstatus {$attempt->status}.",
            ], 409);
        }

        $validated = $request->validate([
            'event_type' => ['required', 'string', 'max:64'],
            'description' => ['required', 'string', 'max:500'],
            'payload' => ['nullable', 'array'],
        ]);

        $result = $this->examRoomService->recordViolation(
            $attempt,
            $validated['event_type'],
            $validated['description'],
            $validated['payload'] ?? []
        );

        return response()->json($result);
    }

    public function logActivity(Request $request, ExamAttempt $attempt): JsonResponse
    {
        if ($attempt->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke sesi ujian ini.');
        }

        $validated = $request->validate([
            'event_type' => ['required', 'string', 'max:64'],
            'description' => ['required', 'string', 'max:500'],
            'payload' => ['nullable', 'array'],
        ]);

        $silentAuditTypes = [
            'context_menu',
            'copy',
            'cut',
            'paste',
            'dev_tools',
            'print_screen',
            'view_source',
            'print_attempt',
            'save_attempt',
        ];

        $attempt->loadMissing('ujian');
        $isAntiCheat = (bool) ($attempt->ujian?->is_anti_cheat ?? true);
        if (! $isAntiCheat && ! in_array($validated['event_type'], $silentAuditTypes, true)) {
            return response()->json(['logged' => false]);
        }

        ExamActivityLog::create([
            'exam_attempt_id' => $attempt->id,
            'event_type' => $validated['event_type'],
            'description' => $validated['description'],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'payload' => $validated['payload'] ?? [],
            'created_at' => Carbon::now(),
        ]);

        return response()->json(['logged' => true]);
    }

    public function announcement(Request $request, ExamAttempt $attempt): JsonResponse
    {
        if ($attempt->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke sesi ujian ini.');
        }

        return response()->json([
            'pengumuman' => $this->examRoomService->getActivePengumumanPayload($attempt->ujian_id),
        ]);
    }

    public function submit(Request $request, ExamAttempt $attempt): JsonResponse
    {
        if ($attempt->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke sesi ujian ini.');
        }

        if ($attempt->status !== 'berlangsung') {
            return response()->json([
                'redirect_url' => route('siswa.ujian.index'),
            ]);
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'in:selesai,waktu_habis'],
            'pending_answers' => ['nullable', 'array', 'max:200'],
            'pending_answers.*.soal_id' => ['required_with:pending_answers', 'integer'],
            'pending_answers.*.selected_opsi_ids' => ['nullable', 'array'],
            'pending_answers.*.jawaban_teks' => ['nullable', 'string', 'max:65535'],
            'pending_answers.*.selected_pairs' => ['nullable', 'array'],
            'pending_answers.*.multi_match_selections' => ['nullable', 'array'],
            'pending_answers.*.matrix_selections' => ['nullable', 'array'],
            'pending_answers.*.is_ragu' => ['nullable', 'boolean'],
        ]);

        $reason = (string) ($validated['reason'] ?? 'selesai');
        if ($reason !== 'waktu_habis') {
            $waitSeconds = $this->examRoomService->computeMinSubmitWaitSeconds($attempt);
            if ($waitSeconds > 0) {
                $minMinutes = (int) ($attempt->ujian?->min_submit_minutes ?? 0);

                return response()->json([
                    'message' => "Tombol selesai baru dapat digunakan setelah mengerjakan minimal {$minMinutes} menit.",
                ], 422);
            }
        }

        foreach ((array) ($validated['pending_answers'] ?? []) as $item) {
            $this->examRoomService->saveAnswer($attempt, (int) $item['soal_id'], $item);
        }

        if ($reason !== 'waktu_habis') {
            $unansweredCount = ExamAnswer::where('exam_attempt_id', $attempt->id)
                ->whereNull('selected_opsi_ids')
                ->where(function ($q): void {
                    $q->whereNull('jawaban_teks')->orWhere('jawaban_teks', '');
                })
                ->count();

            if ($unansweredCount > 0) {
                return response()->json([
                    'message' => "Masih ada {$unansweredCount} soal yang belum dijawab. Lengkapi seluruh soal sebelum mengumpulkan.",
                ], 422);
            }

            $raguCount = ExamAnswer::where('exam_attempt_id', $attempt->id)
                ->where('is_ragu', true)
                ->count();

            if ($raguCount > 0) {
                return response()->json([
                    'message' => "Masih ada {$raguCount} soal bertanda Ragu-ragu. Pastikan semua jawaban sudah yakin sebelum mengumpulkan.",
                ], 422);
            }
        }

        $redirectUrl = $this->examRoomService->finishExam($attempt, $reason);

        return response()->json([
            'redirect_url' => $redirectUrl,
        ]);
    }

    private function guardActiveAttempt(Request $request, ExamAttempt $attempt): ?JsonResponse
    {
        if ($attempt->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke sesi ujian ini.');
        }

        $attempt->loadMissing('ujian');

        if ($attempt->status !== 'berlangsung') {
            return response()->json([
                'locked' => true,
                'redirect_url' => route('siswa.ujian.index'),
                'message' => "Sesi ujian telah berstatus {$attempt->status}.",
            ], 409);
        }

        if ($this->examRoomService->computeRemainingSeconds($attempt) === null) {
            $redirectUrl = $this->examRoomService->finishExam($attempt, 'waktu_habis');

            return response()->json([
                'locked' => true,
                'redirect_url' => $redirectUrl,
                'message' => 'Waktu pengerjaan ujian telah habis.',
            ], 409);
        }

        return null;
    }
}
