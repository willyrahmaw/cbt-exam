<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $waktu_mulai
 * @property Carbon|null $waktu_selesai
 */
class PemilosEvent extends Model
{
    use HasFactory;

    public const STATUS_OPTIONS = [
        'draft' => 'Draft',
        'aktif' => 'Aktif (Dibuka)',
        'selesai' => 'Selesai (Ditutup)',
    ];

    public const TARGET_OPTIONS = [
        'siswa' => 'Siswa Saja',
        'semua' => 'Siswa + Guru & Staf',
    ];

    public const LOGIN_MODE_OPTIONS = [
        'token' => 'NIS + Token Unik (Bilik Suara)',
        'sso' => 'Akun CBT / SSO (Online)',
        'both' => 'Keduanya (Token & Akun CBT)',
    ];

    protected $table = 'pemilos_events';

    protected $fillable = [
        'judul',
        'tahun_pelajaran',
        'deskripsi',
        'waktu_mulai',
        'waktu_selesai',
        'status',
        'target_pemilih',
        'login_mode',
        'tampilkan_hasil_live',
        'allow_abstain',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'waktu_mulai' => 'datetime',
            'waktu_selesai' => 'datetime',
            'tampilkan_hasil_live' => 'boolean',
            'allow_abstain' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function kandidats(): HasMany
    {
        return $this->hasMany(PemilosKandidat::class, 'event_id')->orderBy('no_urut');
    }

    public function dpts(): HasMany
    {
        return $this->hasMany(PemilosDpt::class, 'event_id');
    }

    public function voters(): HasMany
    {
        return $this->hasMany(PemilosVoter::class, 'event_id');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(PemilosVote::class, 'event_id');
    }

    public function allowsTokenLogin(): bool
    {
        return in_array($this->login_mode, ['token', 'both'], true);
    }

    public function allowsSsoLogin(): bool
    {
        return in_array($this->login_mode, ['sso', 'both'], true);
    }

    public function isWithinSchedule(): bool
    {
        $now = now();
        if ($this->waktu_mulai && $now->lt($this->waktu_mulai)) {
            return false;
        }
        if ($this->waktu_selesai && $now->gt($this->waktu_selesai)) {
            return false;
        }

        return true;
    }

    public function isOpenForVoting(): bool
    {
        return $this->status === 'aktif' && $this->isWithinSchedule();
    }
}
