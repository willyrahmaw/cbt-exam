<?php

namespace App\Models;

use App\Services\ExamQuestionCache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Soal extends Model
{
    use HasFactory;

    protected $table = 'soal';

    protected $fillable = [
        'guru_id',
        'mata_pelajaran_id',
        'kategori_soal_id',
        'tipe',
        'is_dynamic',
        'param_config',
        'pertanyaan',
        'poin',
        'kunci_jawaban_singkat',
        'media_path',
        'pembahasan',
    ];

    protected function casts(): array
    {
        return [
            'is_dynamic' => 'boolean',
            'param_config' => 'array',
            'poin' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn (self $soal) => ExamQuestionCache::forgetForSoal($soal->id));
        static::deleted(fn (self $soal) => ExamQuestionCache::forgetForSoal($soal->id));
    }

    public function isPilihanGanda(): bool
    {
        return $this->tipe === 'pilihan_ganda';
    }

    public function isPilihanGandaKompleks(): bool
    {
        return $this->tipe === 'pilihan_ganda_kompleks';
    }

    public function isBenarSalah(): bool
    {
        return $this->tipe === 'benar_salah';
    }

    public function isIsianSingkat(): bool
    {
        return $this->tipe === 'isian_singkat';
    }

    public function isEssay(): bool
    {
        return $this->tipe === 'essay';
    }

    public function isPenjodohan(): bool
    {
        return $this->tipe === 'penjodohan';
    }

    public function isDynamic(): bool
    {
        return (bool) $this->is_dynamic;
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

    public function opsis(): HasMany
    {
        return $this->hasMany(SoalOpsi::class, 'soal_id')->orderBy('urutan');
    }

    public function opsi(): HasMany
    {
        return $this->opsis();
    }

    public function ujians(): BelongsToMany
    {
        return $this->belongsToMany(Ujian::class, 'ujian_soal', 'soal_id', 'ujian_id')
            ->withPivot('urutan', 'poin_override')
            ->withTimestamps();
    }

    public function examAnswers(): HasMany
    {
        return $this->hasMany(ExamAnswer::class, 'soal_id');
    }
}
