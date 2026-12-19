<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class HariLibur extends Model
{
    use HasFactory;

    public const CACHE_KEY = 'cbt.hari_libur_map';

    public const TIPE_LABELS = [
        'nasional' => 'Libur Nasional',
        'cuti_bersama' => 'Cuti Bersama',
        'libur_sekolah' => 'Libur Sekolah / Semester',
    ];

    protected $table = 'hari_libur';

    protected $fillable = [
        'tanggal',
        'nama',
        'tipe',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }
}
