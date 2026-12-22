<?php

namespace App\Livewire\Guru\Penilaian;

use App\Models\AuditLog;
use App\Models\ExamAttempt;
use App\Models\GuruMapel;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guru')]
#[Title('Koreksi Lembar Jawaban Siswa - CBT Guru')]
class KoreksiAttempt extends Component
{
    use AuthorizesRequests;

    public ExamAttempt $attempt;

    public array $scores = []; // [answer_id => float]

    public array $notes = [];  // [answer_id => string]

    public array $maxPoints = []; // [answer_id => float]

    public function mount(ExamAttempt $attempt): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('koreksi_nilai', 'read'), 403, 'Peran Anda tidak memiliki izin melihat Koreksi Essay.');
        $attempt->loadMissing(['user', 'ujian']);
        abort_unless($this->canGradeAttempt($user, $attempt), 403, 'Anda tidak memiliki akses untuk mengoreksi lembar jawaban ini.');

        $attempt->load([
            'user.kelas',
            'ujian.mataPelajaran',
            'ujian.soals',
            'activityLogs',
            'answers.soal.opsis',
        ]);

        $this->attempt = $attempt;

        // Siapkan mapping bobot poin maksimal per soal dari pivot ujian_soal
        $soalPoinMap = [];
        foreach ($attempt->ujian->soals as $s) {
            $soalPoinMap[$s->id] = (float) ($s->pivot->poin_override ?? $s->poin);
        }

        // Muat jawaban essay
        foreach ($attempt->answers as $answer) {
            if ($answer->soal && $answer->soal->tipe === 'essay') {
                $maxP = $soalPoinMap[$answer->soal->id] ?? (float) $answer->soal->poin;
                $this->maxPoints[$answer->id] = $maxP;
                $this->scores[$answer->id] = $answer->is_graded ? (float) $answer->score_obtained : 0.0;
                $this->notes[$answer->id] = $answer->catatan_guru ?? '';
            }
        }
    }

    public function saveGrades(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('koreksi_nilai', 'update'), 403, 'Peran Anda tidak memiliki izin menyimpan nilai koreksi.');
        $this->attempt->loadMissing(['user', 'ujian']);
        abort_unless($this->canGradeAttempt($user, $this->attempt), 403, 'Anda tidak memiliki akses untuk menyimpan nilai koreksi ini.');

        // Validasi setiap skor essay
        $rules = [];
        $messages = [];

        foreach ($this->maxPoints as $answerId => $maxP) {
            $rules["scores.{$answerId}"] = ['required', 'numeric', 'min:0', "max:{$maxP}"];
            $messages["scores.{$answerId}.max"] = "Nilai maksimal untuk butir ini adalah {$maxP} poin.";
            $messages["scores.{$answerId}.min"] = 'Nilai tidak boleh kurang dari 0.';
            $messages["scores.{$answerId}.numeric"] = 'Nilai harus berupa angka valid.';
        }

        $this->validate($rules, $messages);

        $oldEssay = (float) $this->attempt->score_essay;
        $oldTotal = (float) $this->attempt->score_total;
        $newEssay = 0.0;
        $newTotal = 0.0;

        DB::transaction(function () use (&$newEssay, &$newTotal): void {
            $totalEssay = 0.0;
            $allGraded = true;

            foreach ($this->attempt->answers as $answer) {
                if ($answer->soal && $answer->soal->tipe === 'essay') {
                    $score = (float) ($this->scores[$answer->id] ?? 0.0);
                    $note = trim($this->notes[$answer->id] ?? '') !== '' ? trim($this->notes[$answer->id]) : null;

                    $answer->update([
                        'score_obtained' => $score,
                        'catatan_guru' => $note,
                        'is_graded' => true,
                        'graded_at' => Carbon::now(),
                        'graded_by' => Auth::id(),
                    ]);

                    $totalEssay += $score;
                }
            }

            // Hitung nilai akhir total
            $scoreAuto = (float) $this->attempt->score_auto;
            $scoreTotal = $scoreAuto + $totalEssay;

            $newEssay = $totalEssay;
            $newTotal = $scoreTotal;

            $this->attempt->update([
                'score_essay' => $totalEssay,
                'score_total' => $scoreTotal,
                'needs_grading' => false,
            ]);
        });

        AuditLog::record(
            'nilai.koreksi_updated',
            "Menyimpan koreksi essay {$this->attempt->user?->name} ({$this->attempt->ujian?->judul}): Essay {$oldEssay} → {$newEssay}, Total {$oldTotal} → {$newTotal}",
            'exam_attempts',
            $this->attempt->id,
            [
                'old_essay' => $oldEssay,
                'new_essay' => $newEssay,
                'old_total' => $oldTotal,
                'new_total' => $newTotal,
            ]
        );

        $this->attempt->refresh();

        session()->flash('swal_alert', [
            'type' => 'success',
            'title' => 'Nilai Berhasil Disimpan',
            'message' => 'Koreksi essay berhasil disimpan. Status ujian telah diperbarui menjadi Selesai Dinilai.',
        ]);

        $this->redirect(route('guru.penilaian.koreksi-list'), navigate: true);
    }

    private function canGradeAttempt(User $user, ExamAttempt $attempt): bool
    {
        if ($user->isAdmin() || $user->canAccessAllMapel() || (int) $attempt->ujian?->guru_id === (int) $user->id) {
            return true;
        }

        if (! $attempt->ujian) {
            return false;
        }

        return GuruMapel::query()
            ->where('guru_id', $user->id)
            ->where('mata_pelajaran_id', $attempt->ujian->mata_pelajaran_id)
            ->where(function ($q) use ($attempt): void {
                $q->whereNull('kelas_id');
                if ($attempt->user?->kelas_id) {
                    $q->orWhere('kelas_id', $attempt->user->kelas_id);
                }
            })
            ->exists();
    }

    public function render()
    {
        $essayAnswers = $this->attempt->answers->filter(fn ($ans) => $ans->soal && $ans->soal->tipe === 'essay');
        $activityLogs = $this->attempt->activityLogs;

        return view('livewire.guru.penilaian.koreksi-attempt', compact('essayAnswers', 'activityLogs'));
    }
}
