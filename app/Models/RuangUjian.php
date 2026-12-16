<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RuangUjian extends Model
{
    use HasFactory;

    protected $table = 'ruang_ujian';

    protected $fillable = [
        'kode',
        'nama',
        'jenis',
        'kapasitas',
        'lokasi',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'kapasitas' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function ujianRuangs(): HasMany
    {
        return $this->hasMany(UjianRuang::class, 'ruang_ujian_id');
    }
}
