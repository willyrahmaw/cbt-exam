<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KolaborasiOrtu extends Model
{
    protected $table = 'kolaborasi_ortu';

    public const BENTUK_OPTIONS = [
        'wa' => 'WhatsApp (WA)',
        'telepon' => 'Telepon',
        'tatap_muka' => 'Tatap Muka',
    ];

    protected $fillable = [
        'siswa_id',
        'kelas_id',
        'catatan_poin_id',
        'pencatat_id',
        'tanggal',
        'bentuk_komunikasi',
        'poin_diskusi',
        'kesepakatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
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

    public function catatanPoin(): BelongsTo
    {
        return $this->belongsTo(CatatanPoinSiswa::class, 'catatan_poin_id');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pencatat_id');
    }
}
