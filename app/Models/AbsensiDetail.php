<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AbsensiDetail extends Model
{
    use HasFactory;

    public const STATUS_LABELS = [
        'H' => 'Hadir',
        'S' => 'Sakit',
        'I' => 'Izin',
        'A' => 'Alpa',
    ];

    protected $table = 'absensi_detail';

    protected $fillable = [
        'absensi_sesi_id',
        'siswa_id',
        'status',
        'keterangan',
    ];

    public function sesi(): BelongsTo
    {
        return $this->belongsTo(AbsensiSesi::class, 'absensi_sesi_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'siswa_id');
    }
}
