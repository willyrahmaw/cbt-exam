<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IjazahEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'siswa_id',
        'kelas_id',
        'mata_pelajaran_id',
        'tahun_pelajaran',
        'nr_sem_1',
        'nr_sem_2',
        'nr_sem_3',
        'nr_sem_4',
        'nr_sem_5',
        'nr_sem_6',
        'nr_rata',
        'ut_score',
        'ut_source',
        'up_score',
        'has_praktik',
        'as_score',
        'nilai_ijazah',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'nr_sem_1' => 'float',
            'nr_sem_2' => 'float',
            'nr_sem_3' => 'float',
            'nr_sem_4' => 'float',
            'nr_sem_5' => 'float',
            'nr_sem_6' => 'float',
            'nr_rata' => 'float',
            'ut_score' => 'float',
            'up_score' => 'float',
            'has_praktik' => 'boolean',
            'as_score' => 'float',
            'nilai_ijazah' => 'float',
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

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
