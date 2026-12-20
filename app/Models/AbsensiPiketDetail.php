<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AbsensiPiketDetail extends Model
{
    use HasFactory;

    public const STATUS_OPTIONS = [
        'H' => 'Hadir',
        'S' => 'Sakit',
        'I' => 'Izin',
        'A' => 'Alpa',
    ];

    public const PRINT_SYMBOLS = [
        'H' => '.',
        'S' => 'S',
        'I' => 'I',
        'A' => 'A',
    ];

    protected $table = 'absensi_piket_detail';

    protected $fillable = [
        'absensi_piket_harian_id',
        'siswa_id',
        'status',
        'keterangan',
    ];

    public static function printSymbol(?string $status): string
    {
        return self::PRINT_SYMBOLS[strtoupper((string) $status)] ?? '';
    }

    public function header(): BelongsTo
    {
        return $this->belongsTo(AbsensiPiketHarian::class, 'absensi_piket_harian_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'siswa_id');
    }
}
