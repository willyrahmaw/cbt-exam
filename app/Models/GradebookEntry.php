<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradebookEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'gradebook_id',
        'siswa_id',
        'sumatif_data',
        'sas_nontes_prkt',
        'sas_nontes_rp',
        'sas_tes_ttls',
        'sas_tes_rp',
        'sas_tes_source',
        'nr_as',
        'na_sas',
        'nilai_rapor',
    ];

    protected function casts(): array
    {
        return [
            'sumatif_data' => 'array',
            'sas_nontes_prkt' => 'float',
            'sas_nontes_rp' => 'float',
            'sas_tes_ttls' => 'float',
            'sas_tes_rp' => 'float',
            'nr_as' => 'float',
            'na_sas' => 'float',
            'nilai_rapor' => 'integer',
        ];
    }

    public function gradebook(): BelongsTo
    {
        return $this->belongsTo(Gradebook::class, 'gradebook_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'siswa_id');
    }
}
