<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MasterPoinSiswa extends Model
{
    protected $table = 'master_poin_siswa';

    public const JENIS_OPTIONS = [
        'pelanggaran' => 'Pelanggaran',
        'reward' => 'Reward / Prestasi',
    ];

    public const KATEGORI_OPTIONS = [
        'Kedisiplinan' => 'Kedisiplinan',
        'Kerapian' => 'Kerapian',
        'Sikap & Etika' => 'Sikap & Etika',
        'Akademik' => 'Akademik',
        'Prestasi' => 'Prestasi',
        'Sosial & Kepedulian' => 'Sosial & Kepedulian',
    ];

    protected $fillable = [
        'kode',
        'jenis',
        'kategori',
        'nama',
        'poin',
        'keterangan',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'poin' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function catatans(): HasMany
    {
        return $this->hasMany(CatatanPoinSiswa::class, 'master_poin_id');
    }
}
