<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamAnswer extends Model
{
    use HasFactory;

    protected $table = 'exam_answers';

    protected $fillable = [
        'exam_attempt_id',
        'soal_id',
        'selected_opsi_ids',
        'jawaban_teks',
        'rendered_params',
        'expected_answer',
        'is_ragu',
        'is_correct',
        'score_obtained',
        'catatan_guru',
        'is_graded',
        'graded_at',
        'graded_by',
    ];

    protected function casts(): array
    {
        return [
            'selected_opsi_ids' => 'array',
            'rendered_params' => 'array',
            'is_ragu' => 'boolean',
            'is_correct' => 'boolean',
            'score_obtained' => 'float',
            'is_graded' => 'boolean',
            'graded_at' => 'datetime',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(Soal::class, 'soal_id');
    }

    public function gradedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }
}
