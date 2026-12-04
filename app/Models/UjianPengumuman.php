<?php

namespace App\Models;

use App\Services\ExamQuestionCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UjianPengumuman extends Model
{
    protected $table = 'ujian_pengumuman';

    protected $fillable = [
        'ujian_id',
        'guru_id',
        'pesan',
        'tipe',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn (self $p) => ExamQuestionCache::forgetPengumuman((int) $p->ujian_id));
        static::deleted(fn (self $p) => ExamQuestionCache::forgetPengumuman((int) $p->ujian_id));
    }

    public function ujian(): BelongsTo
    {
        return $this->belongsTo(Ujian::class, 'ujian_id');
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guru_id');
    }
}
