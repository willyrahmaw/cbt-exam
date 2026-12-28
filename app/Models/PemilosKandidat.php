<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PemilosKandidat extends Model
{
    use HasFactory;

    protected $table = 'pemilos_kandidat';

    protected $fillable = [
        'event_id',
        'no_urut',
        'nama_ketua',
        'kelas_ketua',
        'nama_wakil',
        'kelas_wakil',
        'foto_path',
        'tagline',
        'visi',
        'misi',
    ];

    protected function casts(): array
    {
        return [
            'no_urut' => 'integer',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(PemilosEvent::class, 'event_id');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(PemilosVote::class, 'kandidat_id');
    }

    public function displayName(): string
    {
        if (! empty($this->nama_wakil)) {
            return "{$this->nama_ketua} & {$this->nama_wakil}";
        }

        return $this->nama_ketua;
    }
}
