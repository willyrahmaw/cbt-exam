<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Gradebook extends Model
{
    use HasFactory;

    protected $fillable = [
        'guru_id',
        'mata_pelajaran_id',
        'kelas_id',
        'semester',
        'tahun_pelajaran',
        'kktp',
        'target_agama',
        'kepala_sekolah',
        'nama_guru',
        'tempat_tanggal',
        'sumatif_ujian_map',
    ];

    protected function casts(): array
    {
        return [
            'sumatif_ujian_map' => 'array',
        ];
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guru_id');
    }

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(GradebookEntry::class, 'gradebook_id');
    }
}
