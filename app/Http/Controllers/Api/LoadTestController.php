<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Ujian;
use App\Models\User;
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
        $ujian = Ujian::with('soals.opsis')->findOrFail($validated['ujian_id']);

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

        // Siapkan record jawaban untuk semua butir soal jika belum ada
        $existingAnswerIds = ExamAnswer::where('exam_attempt_id', $attempt->id)->pluck('soal_id')->toArray();
        $newAnswers = [];
        $now = Carbon::now();

        foreach ($ujian->soals as $soal) {
            if (! in_array($soal->id, $existingAnswerIds)) {
                $newAnswers[] = [
                    'exam_attempt_id' => $attempt->id,
                    'soal_id' => $soal->id,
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

        // Format butir soal yang aman (tanpa kunci jawaban)
        $soals = $ujian->soals->map(fn ($s) => [
            'id' => $s->id,
            'tipe' => $s->tipe,
            'pertanyaan' => $s->pertanyaan,
            'poin' => $s->pivot->poin_override ?? $s->poin,
            'opsis' => $s->opsis->map(fn ($o) => [
                'id' => $o->id,
                'label' => $o->label,
                'teks' => $o->teks,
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
            'attempt_id' => 'required|exists:exam_attempts,id',
            'soal_id' => 'required|exists:soal,id',
            'selected_opsi_ids' => 'nullable|array',
            'jawaban_teks' => 'nullable|string',
            'is_ragu' => 'nullable|boolean',
        ]);

        $attempt = ExamAttempt::find($validated['attempt_id']);
        if (! $attempt || $attempt->status !== 'berlangsung') {
            return response()->json([
                'status' => 'error',
                'message' => 'Attempt ujian sudah tidak aktif.',
            ], 403);
        }

        $answer = ExamAnswer::where('exam_attempt_id', $validated['attempt_id'])
            ->where('soal_id', $validated['soal_id'])
            ->first();

        if (! $answer) {
            $answer = ExamAnswer::create([
                'exam_attempt_id' => $validated['attempt_id'],
                'soal_id' => $validated['soal_id'],
            ]);
        }

        $answer->update([
            'selected_opsi_ids' => $validated['selected_opsi_ids'] ?? null,
            'jawaban_teks' => $validated['jawaban_teks'] ?? null,
            'is_ragu' => $validated['is_ragu'] ?? false,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Jawaban berhasil disimpan (autosave).',
            'saved_at' => Carbon::now()->toIso8601String(),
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
