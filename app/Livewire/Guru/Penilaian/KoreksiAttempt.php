<?php

namespace App\Livewire\Guru\Penilaian;

use App\Models\ExamAttempt;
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
        $this->authorize('manage', $attempt->ujian);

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
        $this->authorize('manage', $this->attempt->ujian);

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

        DB::transaction(function () {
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

            $this->attempt->update([
                'score_essay' => $totalEssay,
                'score_total' => $scoreTotal,
                'needs_grading' => false,
            ]);
        });

        $this->attempt->refresh();

        session()->flash('swal_alert', [
            'type' => 'success',
            'title' => 'Nilai Berhasil Disimpan',
            'message' => 'Koreksi essay berhasil disimpan. Status ujian telah diperbarui menjadi Selesai Dinilai.',
        ]);

        $this->redirect(route('guru.penilaian.koreksi-list'), navigate: true);
    }

    public function render()
    {
        $essayAnswers = $this->attempt->answers->filter(fn ($ans) => $ans->soal && $ans->soal->tipe === 'essay');
        $activityLogs = $this->attempt->activityLogs;

        return view('livewire.guru.penilaian.koreksi-attempt', compact('essayAnswers', 'activityLogs'));
    }
}
