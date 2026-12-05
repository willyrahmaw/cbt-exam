<?php

namespace App\Models;

use App\Services\ExamQuestionCache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SoalOpsi extends Model
{
    use HasFactory;

    protected $table = 'soal_opsi';

    protected $fillable = [
        'soal_id',
        'label',
        'teks',
        'pair_teks',
        'media_path',
        'is_benar',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'is_benar' => 'boolean',
            'urutan' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn (self $opsi) => ExamQuestionCache::forgetForSoal((int) $opsi->soal_id));
        static::deleted(fn (self $opsi) => ExamQuestionCache::forgetForSoal((int) $opsi->soal_id));
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(Soal::class, 'soal_id');
    }
}
