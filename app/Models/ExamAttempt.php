<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ExamAttempt extends Model
{
    use HasFactory;

    protected $table = 'exam_attempts';

    protected $fillable = [
        'ujian_id',
        'user_id',
        'token_used',
        'status',
        'ip_address',
        'user_agent',
        'device_id',
        'started_at',
        'finished_at',
        'score_auto',
        'score_essay',
        'score_total',
        'needs_grading',
        'violation_count',
        'extra_minutes',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'score_auto' => 'float',
            'score_essay' => 'float',
            'score_total' => 'float',
            'needs_grading' => 'boolean',
            'violation_count' => 'integer',
            'extra_minutes' => 'integer',
        ];
    }

    public function isBerlangsung(): bool
    {
        return $this->status === 'berlangsung';
    }

    public function isSelesai(): bool
    {
        return $this->status === 'selesai';
    }

    public function isDilanggar(): bool
    {
        return $this->status === 'dilanggar';
    }

    public function isWaktuHabis(): bool
    {
        return $this->status === 'waktu_habis';
    }

    public function ujian(): BelongsTo
    {
        return $this->belongsTo(Ujian::class, 'ujian_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ExamAnswer::class, 'exam_attempt_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ExamActivityLog::class, 'exam_attempt_id')->orderBy('created_at', 'desc');
    }

    public function characterReport(): HasOne
    {
        return $this->hasOne(ExamCharacterReport::class, 'exam_attempt_id');
    }
}
