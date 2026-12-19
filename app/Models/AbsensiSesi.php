<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AbsensiSesi extends Model
{
    use HasFactory;

    protected $table = 'absensi_sesi';

    protected $fillable = [
        'guru_id',
        'kelas_id',
        'mata_pelajaran_id',
        'tanggal',
        'jam_ke',
        'pertemuan_ke',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'pertemuan_ke' => 'integer',
        ];
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guru_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(AbsensiDetail::class, 'absensi_sesi_id');
    }

    public function agendas(): HasMany
    {
        return $this->hasMany(AgendaHarian::class, 'absensi_sesi_id');
    }
}
