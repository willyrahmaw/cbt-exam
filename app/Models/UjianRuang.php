<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UjianRuang extends Model
{
    use HasFactory;

    protected $table = 'ujian_ruang';

    protected $fillable = [
        'ujian_id',
        'ruang_ujian_id',
        'pengawas_id',
        'sesi',
    ];

    public function ujian(): BelongsTo
    {
        return $this->belongsTo(Ujian::class, 'ujian_id');
    }

    public function ruangUjian(): BelongsTo
    {
        return $this->belongsTo(RuangUjian::class, 'ruang_ujian_id');
    }

    public function pengawas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengawas_id');
    }

    public function siswaAllocations(): HasMany
    {
        return $this->hasMany(UjianRuangSiswa::class, 'ujian_ruang_id');
    }

    public function siswas(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'ujian_ruang_siswa', 'ujian_ruang_id', 'siswa_id')
            ->withTimestamps();
    }
}
