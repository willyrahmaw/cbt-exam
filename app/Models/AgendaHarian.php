<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgendaHarian extends Model
{
    use HasFactory;

    protected $table = 'agenda_harian';

    protected $fillable = [
        'guru_id',
        'kelas_id',
        'mata_pelajaran_id',
        'absensi_sesi_id',
        'agenda',
        'tanggal',
        'jam_ke_waktu',
        'materi_dan_kegiatan_mengajar',
        'kegiatan_belajar',
        'alat_dan_sumber_belajar',
        'evaluasi',
        'ket',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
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

    public function absensiSesi(): BelongsTo
    {
        return $this->belongsTo(AbsensiSesi::class, 'absensi_sesi_id');
    }
}
