<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\User;
use App\Services\ExamQuestionCache;
use App\Services\ExamScoringService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class LoadTestController extends Controller
{
    /**
     * Endpoint autentikasi cepat untuk k6 (tanpa overhead form HTML).
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ]);

        $isEmail = filter_var($validated['login'], FILTER_VALIDATE_EMAIL);
        $user = $isEmail
            ? User::where('email', $validated['login'])->first()
            : User::where('nomor_induk', $validated['login'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kredensial tidak valid.',
            ], 401);
        }

        if (! $user->is_active) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akun tidak aktif.',
            ], 403);
        }

        // Ambil daftar ujian aktif yang tersedia untuk kelas siswa ini
        $availableExams = Ujian::whereHas('kelas', fn ($q) => $q->where('kelas.id', $user->kelas_id))
            ->where('is_active', true)
            ->select('id', 'judul', 'token', 'durasi_menit', 'waktu_mulai', 'waktu_selesai')
            ->get();

        return response()->json([
            'status' => 'success',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'kelas_id' => $user->kelas_id,
            ],
            'available_exams' => $availableExams,
        ]);
    }

    /**
     * Endpoint pendaftaran / mulai attempt ujian.
     */
    public function startExam(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'ujian_id' => 'required|exists:ujian,id',
            'token' => 'required|string',
        ]);

        $user = User::findOrFail($validated['user_id']);
        $ujian = Ujian::findOrFail($validated['ujian_id']);

        if (strtoupper(trim($validated['token'])) !== strtoupper(trim($ujian->token))) {
            return response()->json([
                'status' => 'error',
                'message' => 'Token ujian tidak valid.',
            ], 422);
        }

        // Cari atau buat attempt
        $attempt = ExamAttempt::firstOrCreate(
            [
                'ujian_id' => $ujian->id,
                'user_id' => $user->id,
            ],
            [
                'status' => 'berlangsung',
                'token_used' => strtoupper(trim($validated['token'])),
                'started_at' => Carbon::now(),
            ]
        );

        // Jika attempt sudah ada tetapi sudah selesai, kembalikan info
        if ($attempt->status === 'selesai') {
            return response()->json([
                'status' => 'completed',
                'message' => 'Ujian ini telah selesai dikerjakan.',
                'attempt' => $attempt,
            ]);
        }

        // Ambil paket soal ter-cache (sharing 1 bundle Redis untuk ribuan peserta)
        $bundle = ExamQuestionCache::getBundle($ujian->id);
        $cachedSoals = $bundle['soals'] ?? [];

        // Siapkan record jawaban untuk semua butir soal jika belum ada
        $existingAnswerIds = ExamAnswer::where('exam_attempt_id', $attempt->id)->pluck('soal_id')->all();
        $newAnswers = [];
        $now = Carbon::now();

        foreach ($cachedSoals as $soalId => $soalData) {
            if (! in_array($soalId, $existingAnswerIds, true)) {
                $newAnswers[] = [
                    'exam_attempt_id' => $attempt->id,
                    'soal_id' => $soalId,
                    'selected_opsi_ids' => null,
                    'jawaban_teks' => null,
                    'is_ragu' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if (! empty($newAnswers)) {
            ExamAnswer::insert($newAnswers);
        }

        $soals = collect($cachedSoals)->values()->map(fn ($s) => [
            'id' => $s['id'],
            'tipe' => $s['tipe'],
            'pertanyaan' => $s['pertanyaan'],
            'poin' => $s['poin'],
            'opsis' => collect($s['opsis'])->map(fn ($o) => [
                'id' => $o['id'],
                'label' => $o['label'],
                'teks' => $o['teks'],
            ]),
        ]);

        return response()->json([
            'status' => 'success',
            'attempt_id' => $attempt->id,
            'durasi_menit' => $ujian->durasi_menit,
            'started_at' => $attempt->started_at,
            'total_soal' => $soals->count(),
            'soals' => $soals,
        ]);
    }

    /**
     * Endpoint autosave jawaban berkala dari k6 VU.
     */
    public function saveAnswer(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'attempt_id' => 'required|integer|min:1',
            'soal_id' => 'required|integer|min:1',
            'selected_opsi_ids' => 'nullable|array',
            'jawaban_teks' => 'nullable|string',
            'is_ragu' => 'nullable|boolean',
        ]);

        // Cek cepat status attempt via scalar query tanpa hydrate model penuh
        $status = ExamAttempt::where('id', $validated['attempt_id'])->value('status');
        if ($status === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Attempt ujian tidak ditemukan.',
            ], 422);
        }
        if ($status !== 'berlangsung') {
            return response()->json([
                'status' => 'error',
                'message' => 'Attempt ujian sudah tidak aktif.',
            ], 403);
        }

        $normalizedIds = isset($validated['selected_opsi_ids'])
            ? array_values(array_map('intval', $validated['selected_opsi_ids']))
            : null;
        $now = Carbon::now();

        $affected = ExamAnswer::where('exam_attempt_id', $validated['attempt_id'])
            ->where('soal_id', $validated['soal_id'])
            ->update([
                'selected_opsi_ids' => ! empty($normalizedIds) ? json_encode($normalizedIds) : null,
                'jawaban_teks' => $validated['jawaban_teks'] ?? null,
                'is_ragu' => $validated['is_ragu'] ?? false,
                'updated_at' => $now,
            ]);

        if ($affected === 0) {
            if (! Soal::whereKey($validated['soal_id'])->exists()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Butir soal tidak ditemukan.',
                ], 422);
            }

            ExamAnswer::create([
                'exam_attempt_id' => $validated['attempt_id'],
                'soal_id' => $validated['soal_id'],
                'selected_opsi_ids' => $normalizedIds,
                'jawaban_teks' => $validated['jawaban_teks'] ?? null,
                'is_ragu' => $validated['is_ragu'] ?? false,
            ]);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Jawaban berhasil disimpan (autosave).',
            'saved_at' => $now->toIso8601String(),
        ]);
    }

    /**
     * Endpoint submit / finalisasi pengerjaan ujian.
     */
    public function finishExam(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'attempt_id' => 'required|exists:exam_attempts,id',
        ]);

        $attempt = ExamAttempt::findOrFail($validated['attempt_id']);

        if ($attempt->status === 'selesai') {
            return response()->json([
                'status' => 'success',
                'message' => 'Ujian sebelumnya sudah diselesaikan.',
                'score_total' => $attempt->score_total,
            ]);
        }

        $scoringService = new ExamScoringService;
        $scoringService->gradeAttempt($attempt, 'selesai');

        $attempt->refresh();

        return response()->json([
            'status' => 'success',
            'message' => 'Ujian berhasil diselesaikan dan dinilai.',
            'score_auto' => $attempt->score_auto,
            'score_total' => $attempt->score_total,
            'needs_grading' => $attempt->needs_grading,
            'finished_at' => $attempt->finished_at,
        ]);
    }
}
