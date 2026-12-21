<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $tanggal_surat
 */
class SuratBk extends Model
{
    use HasFactory;

    public const JENIS_OPTIONS = [
        'panggilan_ortu' => 'Surat Panggilan Orang Tua / Wali',
        'home_visit' => 'Surat Kunjungan Rumah (Home Visit)',
        'peringatan' => 'Surat Pemberitahuan / Peringatan (SP)',
        'pernyataan' => 'Surat Pernyataan Komitmen Siswa',
    ];

    public const SP_OPTIONS = [
        'SP 1' => 'Surat Peringatan 1 (SP 1)',
        'SP 2' => 'Surat Peringatan 2 (SP 2)',
        'SP 3' => 'Surat Peringatan 3 (SP 3)',
    ];

    protected $table = 'surat_bk';

    protected $fillable = [
        'catatan_bk_id',
        'siswa_id',
        'guru_bk_id',
        'jenis_surat',
        'nomor_surat',
        'tempat_surat',
        'tanggal_surat',
        'level_sp',
        'hari_tanggal_temu',
        'waktu_temu',
        'tempat_temu',
        'menghadap',
        'isi_alasan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_surat' => 'date',
        ];
    }

    public function catatanBk(): BelongsTo
    {
        return $this->belongsTo(CatatanBk::class, 'catatan_bk_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'siswa_id');
    }

    public function guruBk(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guru_bk_id');
    }
}
