<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Kotak suara rahasia (LUBERJURDIL) — sengaja tanpa relasi user_id.
 *
 * @property Carbon|null $voted_at
 */
class PemilosVote extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'pemilos_votes';

    protected $fillable = [
        'event_id',
        'kandidat_id',
        'voted_at',
    ];

    protected function casts(): array
    {
        return [
            'voted_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(PemilosEvent::class, 'event_id');
    }

    public function kandidat(): BelongsTo
    {
        return $this->belongsTo(PemilosKandidat::class, 'kandidat_id');
    }
}
