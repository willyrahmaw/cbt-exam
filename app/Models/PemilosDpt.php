<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property Carbon|null $voted_at
 * @property Carbon|null $token_used_at
 */
class PemilosDpt extends Model
{
    use HasFactory;

    protected $table = 'pemilos_dpt';

    protected $fillable = [
        'event_id',
        'user_id',
        'token',
        'is_eligible',
        'is_voted',
        'voted_at',
        'token_used_at',
    ];

    protected function casts(): array
    {
        return [
            'is_eligible' => 'boolean',
            'is_voted' => 'boolean',
            'voted_at' => 'datetime',
            'token_used_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(PemilosEvent::class, 'event_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Menghasilkan token acak 6 karakter huruf besar/angka yang mudah dibaca (tanpa 0/O/1/I).
     */
    public static function generateReadableToken(int $length = 6): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $max = strlen($alphabet) - 1;
        $token = '';

        for ($i = 0; $i < $length; $i++) {
            $token .= $alphabet[random_int(0, $max)];
        }

        return Str::upper($token);
    }
}
