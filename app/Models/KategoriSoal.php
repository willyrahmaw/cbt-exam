<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriSoal extends Model
{
    use HasFactory;

    protected $table = 'kategori_soal';

    protected $fillable = [
        'mata_pelajaran_id',
        'guru_id',
        'nama',
        'deskripsi',
    ];

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id');
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guru_id');
    }

    public function soals(): HasMany
    {
        return $this->hasMany(Soal::class, 'kategori_soal_id');
    }
}
