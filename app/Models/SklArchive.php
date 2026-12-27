<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property array<int, array{nama: string, nilai: float|null}>|null $subjects_snapshot
 * @property Carbon|null $printed_at
 */
class SklArchive extends Model
{
    use HasFactory;

    protected $fillable = [
        'siswa_id',
        'kelas_id',
        'tahun_pelajaran',
        'nomor_surat',
        'is_auto_number',
        'tempat_surat',
        'tanggal_lulus',
        'rata_rata',
        'subjects_snapshot',
        'dicetak_oleh',
        'printed_at',
    ];

    protected function casts(): array
    {
        return [
            'is_auto_number' => 'boolean',
            'rata_rata' => 'float',
            'subjects_snapshot' => 'array',
            'printed_at' => 'datetime',
        ];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'siswa_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function pencetak(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicetak_oleh');
    }
}
