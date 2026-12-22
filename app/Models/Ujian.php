<?php

namespace App\Models;

use App\Enums\KategoriEvaluasi;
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
        'parent_ujian_id',
        'is_remedial',
        'is_susulan',
        'judul',
        'kategori_evaluasi',
        'deskripsi',
        'token',
        'durasi_menit',
        'min_submit_minutes',
        'waktu_mulai',
        'waktu_selesai',
        'kkm',
        'acak_soal',
        'acak_opsi',
        'tampilkan_nilai',
        'nilai_dirilis_pada',
        'is_anti_cheat',
        'is_active',
        'is_mapel_agama',
        'target_agama',
    ];

    protected function casts(): array
    {
        return [
            'durasi_menit' => 'integer',
            'min_submit_minutes' => 'integer',
            'waktu_mulai' => 'datetime',
            'waktu_selesai' => 'datetime',
            'kkm' => 'float',
            'acak_soal' => 'boolean',
            'acak_opsi' => 'boolean',
            'tampilkan_nilai' => 'boolean',
            'nilai_dirilis_pada' => 'datetime',
            'is_anti_cheat' => 'boolean',
            'is_active' => 'boolean',
            'is_mapel_agama' => 'boolean',
            'is_remedial' => 'boolean',
            'is_susulan' => 'boolean',
        ];
    }

    /**
     * Cek apakah nilai kognitif ujian ini boleh ditampilkan kepada siswa.
     * Default mengikuti pengaturan per ujian (`tampilkan_nilai`), namun dapat
     * disembunyikan secara global oleh Admin melalui `show_score_after_exam`.
     */
    public function isScoreVisibleToStudent(?bool $globalAllowed = null): bool
    {
        $allowed = $globalAllowed ?? (bool) CbtSetting::get('show_score_after_exam', true);
        if (! $allowed || ! $this->tampilkan_nilai) {
            return false;
        }

        if ($this->nilai_dirilis_pada !== null && now()->lt($this->nilai_dirilis_pada)) {
            return false;
        }

        return true;
    }

    /**
     * Cek apakah nilai ujian masih menunggu jadwal rilis otomatis.
     */
    public function isWaitingScheduledRelease(?bool $globalAllowed = null): bool
    {
        $allowed = $globalAllowed ?? (bool) CbtSetting::get('show_score_after_exam', true);

        return $allowed
            && (bool) $this->tampilkan_nilai
            && $this->nilai_dirilis_pada !== null
            && now()->lt($this->nilai_dirilis_pada);
    }

    public function scopeVisibleForStudent(Builder $query, User $student): Builder
    {
        $studentAgama = User::normalizeAgama($student->agama) ?? trim((string) ($student->agama ?? ''));

        $query->where(function (Builder $q) use ($studentAgama): void {
            $q->where('is_mapel_agama', false)
                ->orWhereNull('target_agama')
                ->orWhere('target_agama', '');

            if ($studentAgama !== '') {
                $q->orWhere('target_agama', $studentAgama);
            }
        });

        return $query->where(function (Builder $rq) use ($student): void {
            $rq->where(function (Builder $reg): void {
                $reg->where('is_remedial', false)
                    ->where('is_susulan', false);
            })->orWhereHas('targetSiswa', fn (Builder $sq) => $sq->where('users.id', $student->id));
        });
    }

    protected static function booted(): void
    {
        static::saved(fn (self $ujian) => ExamQuestionCache::forgetUjian($ujian->id));
        static::deleted(fn (self $ujian) => ExamQuestionCache::forgetUjian($ujian->id));
    }

    public function isCentralCategory(): bool
    {
        return KategoriEvaluasi::isCentralValue($this->kategori_evaluasi);
    }

    /**
     * Scope ujian yang dapat diakses hasil/nilainya oleh guru (milik sendiri atau ujian terpusat sesuai SK guru_mapel).
     */
    public function scopeAccessibleForGuru(Builder $query, User $guru): Builder
    {
        if ($guru->isAdmin() || $guru->canAccessAllMapel()) {
            return $query;
        }

        $assignments = GuruMapel::where('guru_id', $guru->id)->get(['mata_pelajaran_id', 'kelas_id']);

        return $query->where(function (Builder $q) use ($guru, $assignments): void {
            $q->where('guru_id', $guru->id);

            if ($assignments->isNotEmpty()) {
                $q->orWhere(function (Builder $central) use ($assignments): void {
                    $central->whereIn('kategori_evaluasi', KategoriEvaluasi::centralValues())
                        ->where(function (Builder $mapelMatch) use ($assignments): void {
                            foreach ($assignments->groupBy('mata_pelajaran_id') as $mapelId => $rows) {
                                $kelasIds = $rows->pluck('kelas_id')->filter()->values()->all();
                                $hasWildcardKelas = $rows->contains(fn ($r) => $r->kelas_id === null);

                                $mapelMatch->orWhere(function (Builder $sub) use ($mapelId, $kelasIds, $hasWildcardKelas): void {
                                    $sub->where('mata_pelajaran_id', $mapelId);
                                    if (! $hasWildcardKelas && ! empty($kelasIds)) {
                                        $sub->whereHas('kelas', fn (Builder $kq) => $kq->whereIn('kelas.id', $kelasIds));
                                    }
                                });
                            }
                        });
                });
            }
        });
    }

    /**
     * Daftar ID kelas yang boleh dilihat/ditarik nilainya oleh guru pada ujian ini.
     * Mengembalikan null jika akses penuh (Admin, Koordinator Semua Mapel, atau pembuat ujian sendiri).
     *
     * @return array<int, int>|null
     */
    public function assignedKelasIdsForGuru(User $guru): ?array
    {
        if ($guru->isAdmin() || $guru->canAccessAllMapel() || $this->guru_id === $guru->id) {
            return null;
        }

        $rows = GuruMapel::where('guru_id', $guru->id)
            ->where('mata_pelajaran_id', $this->mata_pelajaran_id)
            ->get(['kelas_id']);

        if ($rows->isEmpty()) {
            return [];
        }

        if ($rows->contains(fn ($r) => $r->kelas_id === null)) {
            return null;
        }

        return $rows->pluck('kelas_id')->filter()->map(fn ($id) => (int) $id)->unique()->values()->all();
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

    public function parentUjian(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_ujian_id');
    }

    public function remedialUjians(): HasMany
    {
        return $this->hasMany(self::class, 'parent_ujian_id')->where('is_remedial', true);
    }

    public function susulanUjians(): HasMany
    {
        return $this->hasMany(self::class, 'parent_ujian_id')->where('is_susulan', true);
    }

    public function targetSiswa(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'ujian_siswa', 'ujian_id', 'user_id')
            ->withTimestamps();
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
