<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamCharacterReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'exam_attempt_id',
        'user_id',
        'ujian_id',
        'kejujuran',
        'kedisiplinan',
        'tanggung_jawab',
        'integritas',
        'predikat',
        'catatan_deskripsi',
        'catatan_manual',
    ];

    protected function casts(): array
    {
        return [
            'kejujuran' => 'integer',
            'kedisiplinan' => 'integer',
            'tanggung_jawab' => 'integer',
            'integritas' => 'integer',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function ujian(): BelongsTo
    {
        return $this->belongsTo(Ujian::class, 'ujian_id');
    }
}
