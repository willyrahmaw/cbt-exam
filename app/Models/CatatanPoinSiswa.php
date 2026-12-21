<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatatanPoinSiswa extends Model
{
    protected $table = 'catatan_poin_siswa';

    public const STATUS_OPTIONS = [
        'aktif' => 'Aktif',
        'diproses_bk' => 'Diproses BK',
        'selesai' => 'Selesai',
    ];

    protected $fillable = [
        'siswa_id',
        'kelas_id',
        'master_poin_id',
        'pencatat_id',
        'catatan_bk_id',
        'jenis',
        'judul',
        'poin',
        'tanggal',
        'keterangan',
        'status',
        'tampil_di_ortu',
    ];

    protected function casts(): array
    {
        return [
            'poin' => 'integer',
            'tanggal' => 'date',
            'tampil_di_ortu' => 'boolean',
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

    public function masterPoin(): BelongsTo
    {
        return $this->belongsTo(MasterPoinSiswa::class, 'master_poin_id');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pencatat_id');
    }

    public function catatanBk(): BelongsTo
    {
        return $this->belongsTo(CatatanBk::class, 'catatan_bk_id');
    }

    /**
     * Ambil ambang batas peringatan SP yang dikonfigurasi Admin.
     *
     * @return array{sp1: int, sp2: int, sp3: int}
     */
    public static function thresholds(): array
    {
        return [
            'sp1' => max(1, (int) CbtSetting::get('poin_threshold_sp1', 25)),
            'sp2' => max(2, (int) CbtSetting::get('poin_threshold_sp2', 50)),
            'sp3' => max(3, (int) CbtSetting::get('poin_threshold_sp3', 75)),
        ];
    }

    /**
     * Tentukan level peringatan berdasarkan total poin pelanggaran siswa.
     *
     * @param  array{sp1: int, sp2: int, sp3: int}|null  $thresholds
     * @return array{level: string, label: string, color: string}
     */
    public static function resolveWarningLevel(int $totalPelanggaran, ?array $thresholds = null): array
    {
        $t = $thresholds ?? static::thresholds();

        if ($totalPelanggaran >= $t['sp3']) {
            return ['level' => 'SP 3', 'label' => 'SP 3 / Panggilan Orang Tua', 'color' => 'rose'];
        }

        if ($totalPelanggaran >= $t['sp2']) {
            return ['level' => 'SP 2', 'label' => 'SP 2 / Pembinaan Orang Tua', 'color' => 'orange'];
        }

        if ($totalPelanggaran >= $t['sp1']) {
            return ['level' => 'SP 1', 'label' => 'Perhatian / SP 1', 'color' => 'amber'];
        }

        return ['level' => 'aman', 'label' => 'Aman', 'color' => 'emerald'];
    }
}
