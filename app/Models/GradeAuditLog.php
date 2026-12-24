<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradeAuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'gradebook_id',
        'gradebook_entry_id',
        'siswa_id',
        'user_id',
        'action',
        'field',
        'old_value',
        'new_value',
        'reason',
    ];

    public function gradebook(): BelongsTo
    {
        return $this->belongsTo(Gradebook::class);
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(GradebookEntry::class, 'gradebook_entry_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'siswa_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function fieldLabel(): string
    {
        return match ($this->field) {
            'sas_nontes_prkt' => 'SAS Non-Tes Praktik',
            'sas_nontes_rp' => 'SAS Non-Tes Remedial',
            'sas_tes_ttls' => 'SAS Tes Tulis',
            'sas_tes_rp' => 'SAS Tes Remedial',
            'nr_as' => 'NR AS',
            'na_sas' => 'NA SAS',
            'nilai_rapor' => 'Nilai Rapor',
            'sumatif_data' => 'Data Sumatif',
            default => $this->field ?: '-',
        };
    }

    public function actionLabel(): string
    {
        return match ($this->action) {
            'lock' => 'Kunci Nilai',
            'unlock' => 'Buka Kunci',
            'update' => 'Revisi Nilai',
            default => ucfirst((string) $this->action),
        };
    }
}
