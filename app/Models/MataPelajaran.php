<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MataPelajaran extends Model
{
    use HasFactory;

    protected $table = 'mata_pelajaran';

    protected $fillable = [
        'kode',
        'nama',
        'deskripsi',
    ];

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
