<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $tanggal
 */
class CatatanBk extends Model
{
    use HasFactory;

    public const JENIS_LAYANAN_OPTIONS = [
        'individu' => 'Konseling Individu',
        'kelompok' => 'Konseling Kelompok',
        'klasikal' => 'Bimbingan Klasikal',
        'konsultasi_ortu' => 'Konsultasi Orang Tua',
        'home_visit' => 'Kunjungan Rumah (Home Visit)',
    ];

    public const KATEGORI_OPTIONS = [
        'pribadi' => 'Pribadi',
        'sosial' => 'Sosial',
        'belajar' => 'Belajar',
        'karir' => 'Karir',
        'kedisiplinan' => 'Kedisiplinan',
    ];

    public const STATUS_OPTIONS = [
        'proses' => 'Dalam Proses',
        'pantau' => 'Perlu Dipantau',
        'selesai' => 'Selesai',
    ];

    protected $table = 'catatan_bk';

    protected $fillable = [
        'guru_bk_id',
        'siswa_id',
        'kelas_id',
        'tanggal',
        'jenis_layanan',
        'kategori',
        'permasalahan',
        'tindak_lanjut',
        'status',
        'tampil_di_kesiswaan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'tampil_di_kesiswaan' => 'boolean',
        ];
    }

    public function guruBk(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guru_bk_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'siswa_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function surats(): HasMany
    {
        return $this->hasMany(SuratBk::class, 'catatan_bk_id')->latest('id');
    }
}
