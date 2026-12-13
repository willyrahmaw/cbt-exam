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
        'wacana_id',
        'wacana_urutan',
        'tipe',
        'is_mapel_agama',
        'agama',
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
            'wacana_urutan' => 'integer',
            'is_mapel_agama' => 'boolean',
            'is_dynamic' => 'boolean',
            'param_config' => 'array',
            'poin' => 'float',
        ];
    }

    /**
     * Daftar seluruh tipe butir soal yang didukung sistem beserta label Indonesia.
     *
     * @return array<string, string>
     */
    public static function typeLabels(): array
    {
        return [
            'pilihan_ganda' => 'Pilihan Ganda',
            'pilihan_ganda_kompleks' => 'Kotak Centang (MCMA)',
            'benar_salah' => 'Benar / Salah',
            'matrik_benar_salah' => 'Matrik Benar / Salah',
            'isian_singkat' => 'Isian Singkat',
            'isian_angka' => 'Isian Angka Toleransi',
            'penjodohan' => 'Menjodohkan',
            'penjodohan_banyak' => 'Menjodohkan Banyak Pasangan',
            'mengurutkan' => 'Mengurutkan',
            'pg_kategori' => 'Pilihan Ganda Kategori',
            'klasifikasi' => 'Tarik & Letakkan Klasifikasi',
            'essay' => 'Paragraf / Essay',
        ];
    }

    public static function typeLabel(string $tipe): string
    {
        return self::typeLabels()[$tipe] ?? strtoupper(str_replace('_', ' ', $tipe));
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

    public function isMatrikBenarSalah(): bool
    {
        return $this->tipe === 'matrik_benar_salah';
    }

    public function isMengurutkan(): bool
    {
        return $this->tipe === 'mengurutkan';
    }

    public function isPgKategori(): bool
    {
        return $this->tipe === 'pg_kategori';
    }

    public function isIsianAngka(): bool
    {
        return $this->tipe === 'isian_angka';
    }

    public function isPenjodohanBanyak(): bool
    {
        return $this->tipe === 'penjodohan_banyak';
    }

    public function isKlasifikasi(): bool
    {
        return $this->tipe === 'klasifikasi';
    }

    public function isDynamic(): bool
    {
        return (bool) $this->is_dynamic;
    }

    public function wacana(): BelongsTo
    {
        return $this->belongsTo(Wacana::class, 'wacana_id');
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
