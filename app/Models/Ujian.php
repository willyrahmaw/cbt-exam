<?php

namespace App\Models;

use App\Services\ExamQuestionCache;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ujian extends Model
{
    use HasFactory;

    protected $table = 'ujian';

    protected $fillable = [
        'guru_id',
        'mata_pelajaran_id',
        'judul',
        'deskripsi',
        'token',
        'durasi_menit',
        'waktu_mulai',
        'waktu_selesai',
        'kkm',
        'acak_soal',
        'acak_opsi',
        'tampilkan_nilai',
        'is_anti_cheat',
        'is_active',
        'is_mapel_agama',
        'target_agama',
    ];

    protected function casts(): array
    {
        return [
            'durasi_menit' => 'integer',
            'waktu_mulai' => 'datetime',
            'waktu_selesai' => 'datetime',
            'kkm' => 'float',
            'acak_soal' => 'boolean',
            'acak_opsi' => 'boolean',
            'tampilkan_nilai' => 'boolean',
            'is_anti_cheat' => 'boolean',
            'is_active' => 'boolean',
            'is_mapel_agama' => 'boolean',
        ];
    }

    public function scopeVisibleForStudent(Builder $query, User $student): Builder
    {
        $studentAgama = User::normalizeAgama($student->agama) ?? trim((string) ($student->agama ?? ''));

        return $query->where(function (Builder $q) use ($studentAgama): void {
            $q->where('is_mapel_agama', false)
                ->orWhereNull('target_agama')
                ->orWhere('target_agama', '');

            if ($studentAgama !== '') {
                $q->orWhere('target_agama', $studentAgama);
            }
        });
    }

    protected static function booted(): void
    {
        static::saved(fn (self $ujian) => ExamQuestionCache::forgetUjian($ujian->id));
        static::deleted(fn (self $ujian) => ExamQuestionCache::forgetUjian($ujian->id));
    }

    public function isBerjalan(): bool
    {
        $now = Carbon::now();

        return $this->is_active && $now->between($this->waktu_mulai, $this->waktu_selesai);
    }

    public function isSelesai(): bool
    {
        return Carbon::now()->isAfter($this->waktu_selesai);
    }

    public function totalPoin(): float
    {
        return (float) $this->soals->sum(function ($soal) {
            return $soal->pivot->poin_override ?? $soal->poin;
        });
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guru_id');
    }

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id');
    }

    public function kelas(): BelongsToMany
    {
        return $this->belongsToMany(Kelas::class, 'ujian_kelas', 'ujian_id', 'kelas_id')
            ->withTimestamps();
    }

    public function soals(): BelongsToMany
    {
        return $this->belongsToMany(Soal::class, 'ujian_soal', 'ujian_id', 'soal_id')
            ->withPivot('urutan', 'poin_override')
            ->withTimestamps()
            ->orderBy('ujian_soal.urutan');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class, 'ujian_id');
    }

    public function pengumumans(): HasMany
    {
        return $this->hasMany(UjianPengumuman::class, 'ujian_id');
    }

    public function ruangs(): HasMany
    {
        return $this->hasMany(UjianRuang::class, 'ujian_id');
    }
}
