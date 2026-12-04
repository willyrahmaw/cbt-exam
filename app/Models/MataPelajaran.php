<?php

namespace App\Models;

use App\Support\AdaptiveCache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MataPelajaran extends Model
{
    use HasFactory;

    public const ACTIVE_MAP_CACHE_KEY = 'mata_pelajaran.active_map';

    protected $table = 'mata_pelajaran';

    protected $fillable = [
        'kode',
        'nama',
        'deskripsi',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => static::flushActiveMapCache());
        static::deleted(fn () => static::flushActiveMapCache());
    }

    public static function flushActiveMapCache(): void
    {
        AdaptiveCache::forget(self::ACTIVE_MAP_CACHE_KEY);
    }

    /**
     * Daftar kode muatan lokal & bahasa asing elektif
     */
    public static function mulokDefinitions(): array
    {
        return [
            'JAW' => [
                'nama' => 'Basa & Sastra Jawa',
                'alias' => 'Aksara Jawa Hanacaraka',
                'flag' => 'ꦗ',
                'key' => 'mulok_jawa_enabled',
                'deskripsi' => 'Muatan lokal bahasa daerah, aksara Jawa Hanacaraka, dan sastra Jawa.',
            ],
            'ARB' => [
                'nama' => 'Bahasa Arab & PAI',
                'alias' => 'Aksara & Harakat Arab',
                'flag' => '🕌',
                'key' => 'mulok_arab_enabled',
                'deskripsi' => 'Muatan bahasa Arab, tajwid, harakat, dan pendidikan agama Islam.',
            ],
            'FRA' => [
                'nama' => 'Bahasa & Sastra Prancis',
                'alias' => 'Français Débutant',
                'flag' => '🇫🇷',
                'key' => 'mulok_prancis_enabled',
                'deskripsi' => 'Bahasa asing pilihan Prancis, aksen ortografi, dan kebudayaan Francophonie.',
            ],
            'DEU' => [
                'nama' => 'Bahasa & Sastra Jerman',
                'alias' => 'Deutsch A1/A2',
                'flag' => '🇩🇪',
                'key' => 'mulok_jerman_enabled',
                'deskripsi' => 'Bahasa asing pilihan Jerman, Umlaut, Eszett (ß), dan tata bahasa Jerman.',
            ],
            'JPN' => [
                'nama' => 'Bahasa & Sastra Jepang',
                'alias' => 'Nihongo N5/N4',
                'flag' => '🇯🇵',
                'key' => 'mulok_jepang_enabled',
                'deskripsi' => 'Bahasa asing pilihan Jepang, Hiragana, Katakana, Kanji, dan Furigana.',
            ],
        ];
    }

    /**
     * Cek apakah mata pelajaran merupakan bagian dari modul muatan lokal / bahasa asing
     */
    public function getIsMulokAttribute(): bool
    {
        return array_key_exists(strtoupper($this->kode), static::mulokDefinitions());
    }

    /**
     * Cek apakah modul bahasa/mulok aktif secara global
     */
    public static function isModuleEnabled(string $code): bool
    {
        $defs = static::mulokDefinitions();
        $code = strtoupper($code);
        if (! isset($defs[$code])) {
            return true; // Mapel wajib umum selalu aktif
        }

        // Cek setting sistem CBT terlebih dahulu
        $settingKey = $defs[$code]['key'];
        $settingVal = CbtSetting::get($settingKey, null);
        if ($settingVal !== null) {
            return (bool) $settingVal;
        }

        // Fallback cek status is_active pada tabel mata_pelajaran (adaptive cache sesuai .env CACHE_STORE)
        $ttlMinutes = max(5, (int) config('cbt.cache_ttl_minutes', 720));
        $activeMap = AdaptiveCache::remember(self::ACTIVE_MAP_CACHE_KEY, now()->addMinutes($ttlMinutes), function () {
            return static::query()->pluck('is_active', 'kode')->all();
        });

        return array_key_exists($code, $activeMap) ? (bool) $activeMap[$code] : true;
    }

    public function guruMapels(): HasMany
    {
        return $this->hasMany(GuruMapel::class, 'mata_pelajaran_id');
    }

    public function gurus(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'guru_mapel', 'mata_pelajaran_id', 'guru_id')
            ->withPivot('kelas_id')
            ->withTimestamps();
    }

    public function kategoriSoals(): HasMany
    {
        return $this->hasMany(KategoriSoal::class, 'mata_pelajaran_id');
    }

    public function soals(): HasMany
    {
        return $this->hasMany(Soal::class, 'mata_pelajaran_id');
    }

    public function ujians(): HasMany
    {
        return $this->hasMany(Ujian::class, 'mata_pelajaran_id');
    }
}
