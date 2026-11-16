<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'role',
        'nomor_induk',
        'nomor_peserta',
        'kelas_id',
        'telepon',
        'foto',
        'is_active',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $attributes = [
        'role' => 'siswa',
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isGuru(): bool
    {
        return $this->role === 'guru';
    }

    public function isSiswa(): bool
    {
        return $this->role === 'siswa';
    }

    /**
     * Memeriksa apakah user memiliki salah satu dari role yang diberikan.
     */
    public function hasRole(string|array $roles): bool
    {
        $roles = is_array($roles) ? $roles : explode(',', $roles);
        $roles = array_map('trim', $roles);

        return in_array($this->role, $roles, true);
    }

    /**
     * Daftar hak akses/permissions granular berdasarkan role pengguna.
     */
    public function getPermissions(): array
    {
        return match ($this->role) {
            'admin' => [
                'users.manage',
                'classes.manage',
                'subjects.manage',
                'teachers.assign',
                'settings.manage',
                'monitoring.view',
                'reports.view',
                'cards.print',
                'password.reset',
                'documents.print',
            ],
            'guru' => [
                'questions.manage',
                'exams.manage',
                'exams.monitor',
                'essays.grade',
                'reports.view',
                'cards.print',
                'student_password.reset',
                'documents.print',
                'announcements.broadcast',
            ],
            'siswa' => [
                'exams.take',
                'results.view',
                'rules.view',
            ],
            default => [],
        };
    }

    /**
     * Memeriksa apakah user memiliki salah satu hak akses/permission yang diberikan.
     */
    public function hasPermission(string|array $permissions): bool
    {
        $userPerms = $this->getPermissions();
        $permissions = is_array($permissions) ? $permissions : explode(',', $permissions);

        foreach ($permissions as $perm) {
            if (in_array(trim($perm), $userPerms, true)) {
                return true;
            }
        }

        return false;
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function guruMapels(): HasMany
    {
        return $this->hasMany(GuruMapel::class, 'guru_id');
    }

    public function mataPelajarans(): BelongsToMany
    {
        return $this->belongsToMany(MataPelajaran::class, 'guru_mapel', 'guru_id', 'mata_pelajaran_id')
            ->withPivot('kelas_id')
            ->withTimestamps();
    }

    public function kategoriSoals(): HasMany
    {
        return $this->hasMany(KategoriSoal::class, 'guru_id');
    }

    public function soals(): HasMany
    {
        return $this->hasMany(Soal::class, 'guru_id');
    }

    public function ujians(): HasMany
    {
        return $this->hasMany(Ujian::class, 'guru_id');
    }

    public function examAttempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class, 'user_id');
    }

    public function attempts(): HasMany
    {
        return $this->examAttempts();
    }
}
