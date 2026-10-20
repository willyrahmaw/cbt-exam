<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SoalOpsi extends Model
{
    use HasFactory;

    protected $table = 'soal_opsi';

    protected $fillable = [
        'soal_id',
        'label',
        'teks',
        'media_path',
        'is_benar',
        'urutan',
    ];

    protected function casts(): array
    {
        return [
            'is_benar' => 'boolean',
            'urutan' => 'integer',
        ];
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(Soal::class, 'soal_id');
    }
}
