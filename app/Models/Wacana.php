<?php

namespace App\Models;

use App\Services\ExamQuestionCache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wacana extends Model
{
    use HasFactory;

    protected $table = 'wacana';

    protected $fillable = [
        'guru_id',
        'mata_pelajaran_id',
        'kategori_soal_id',
        'judul',
        'konten',
        'media_path',
    ];

    protected static function booted(): void
    {
        static::saved(fn (self $wacana) => ExamQuestionCache::forgetForWacana((int) $wacana->id));
        static::deleted(fn (self $wacana) => ExamQuestionCache::forgetForWacana((int) $wacana->id));
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guru_id');
    }

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id');
    }

    public function kategoriSoal(): BelongsTo
    {
        return $this->belongsTo(KategoriSoal::class, 'kategori_soal_id');
    }

    public function soals(): HasMany
    {
        return $this->hasMany(Soal::class, 'wacana_id')->orderBy('wacana_urutan')->orderBy('id');
    }
}
