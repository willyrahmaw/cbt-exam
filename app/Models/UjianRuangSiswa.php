<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UjianRuangSiswa extends Model
{
    use HasFactory;

    protected $table = 'ujian_ruang_siswa';

    protected $fillable = [
        'ujian_ruang_id',
        'ujian_id',
        'siswa_id',
    ];

    public function ujianRuang(): BelongsTo
    {
        return $this->belongsTo(UjianRuang::class, 'ujian_ruang_id');
    }

    public function ujian(): BelongsTo
    {
        return $this->belongsTo(Ujian::class, 'ujian_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'siswa_id');
    }
}
