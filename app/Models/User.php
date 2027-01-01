<?php

namespace App\Models;

use App\Services\RolePermissionService;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const AGAMA_OPTIONS = [
        'Islam',
        'Kristen',
        'Katolik',
        'Hindu',
        'Buddha',
        'Konghucu',
    ];

    public const JENIS_KELAMIN_OPTIONS = [
        'L' => 'Laki-laki',
        'P' => 'Perempuan',
    ];

    protected $fillable = [
        'name',
        'email',
        'role',
        'nomor_induk',
        'nis',
        'nomor_peserta',
        'kelas_id',
        'agama',
        'jenis_kelamin',
        'telepon',
        'parent_access_code',
        'foto',
        'is_active',
        'can_access_all_mapel',
        'can_manage_central_exam',
        'is_bk',
        'is_sekretaris_akademik',
        'is_anggota_kesiswaan',
        'is_panitia_pemilos',
        'is_kepala_sekolah',
        'is_waka_akademik',
        'is_waka_kesiswaan',
        'is_waka_sarpras',
        'is_waka_humas',
        'active_session_id',
        'last_seen_at',
        'password',
        'printable_password',
    ];

    public static function normalizeAgama(?string $raw): ?string
    {
        $val = strtolower(trim((string) $raw));
        if ($val === '') {
            return null;
        }

        $clean = str_replace(['-', '_'], ' ', preg_replace('/\s+/', ' ', $val) ?? $val);

        return match ($clean) {
            'islam', 'muslim', 'pai' => 'Islam',
            'kristen', 'kristen protestan', 'protestan', 'pak' => 'Kristen',
            'katolik', 'katholik', 'kristen katolik' => 'Katolik',
            'hindu' => 'Hindu',
            'buddha', 'budha' => 'Buddha',
            'konghucu', 'khonghucu', 'kong hu cu' => 'Konghucu',
            default => null,
        };
    }

    public static function normalizeJenisKelamin(?string $raw): ?string
    {
        $val = strtolower(trim((string) $raw));
        if ($val === '') {
            return null;
        }

        $clean = str_replace(['-', '_', '.'], ' ', preg_replace('/\s+/', ' ', $val) ?? $val);
        $clean = trim($clean);

        return match ($clean) {
            'l', 'lk', 'laki', 'laki laki', 'pria', 'm', 'male' => 'L',
            'p', 'pr', 'perempuan', 'wanita', 'f', 'female' => 'P',
            default => null,
        };
    }

    public function matchesAgama(?string $targetAgama): bool
    {
        $target = trim((string) $targetAgama);
        if ($target === '') {
            return true;
        }

        $studentAgama = trim((string) ($this->agama ?? ''));
        if ($studentAgama === '') {
            return false;
        }

        return strcasecmp($studentAgama, $target) === 0;
    }

    protected $hidden = [
        'password',
        'printable_password',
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
            'last_seen_at' => 'datetime',
            'password' => 'hashed',
            'printable_password' => 'encrypted',
            'is_active' => 'boolean',
            'can_access_all_mapel' => 'boolean',
            'can_manage_central_exam' => 'boolean',
            'is_bk' => 'boolean',
            'is_sekretaris_akademik' => 'boolean',
            'is_anggota_kesiswaan' => 'boolean',
            'is_panitia_pemilos' => 'boolean',
            'is_kepala_sekolah' => 'boolean',
            'is_waka_akademik' => 'boolean',
            'is_waka_kesiswaan' => 'boolean',
            'is_waka_sarpras' => 'boolean',
            'is_waka_humas' => 'boolean',
        ];
    }

    public function getPrintablePassword(): string
    {
        try {
            $value = $this->printable_password;
            if (is_string($value) && $value !== '') {
                return $value;
            }
        } catch (\Throwable) {
            // Abaikan jika APP_KEY berubah sehingga nilai lama gagal didekripsi
        }

        return (string) ($this->nomor_induk ?: CbtSetting::get('default_password', 'password123'));
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isWakaAkademik(): bool
    {
        return $this->role === 'waka_akademik' || (bool) $this->is_waka_akademik;
    }

    public function isKepalaSekolah(): bool
    {
        return $this->role === 'kepala_sekolah' || (bool) $this->is_kepala_sekolah;
    }

    public function isWakaKesiswaan(): bool
    {
        return (bool) $this->is_waka_kesiswaan;
    }

    public function isPanitiaPemilos(): bool
    {
        return (bool) $this->is_panitia_pemilos;
    }

    public function canManagePemilos(): bool
    {
        return $this->isAdmin()
            || $this->isKesiswaan()
            || $this->isWakaKesiswaan()
            || $this->isPanitiaPemilos();
    }

    public function isWakaSarpras(): bool
    {
        return (bool) $this->is_waka_sarpras;
    }

    public function isWakaHumas(): bool
    {
        return (bool) $this->is_waka_humas;
    }

    /**
     * Daftar label jabatan struktural yang sedang diemban guru.
     *
     * @return array<int, string>
     */
    public function structuralDutyLabels(): array
    {
        $labels = [];
        if ($this->is_kepala_sekolah) {
            $labels[] = 'Kepala Sekolah';
        }
        if ($this->is_waka_akademik) {
            $labels[] = 'Waka Akademik';
        }
        if ($this->is_waka_kesiswaan) {
            $labels[] = 'Waka Kesiswaan';
        }
        if ($this->is_panitia_pemilos) {
            $labels[] = 'Panitia Pemilos';
        }

        return $labels;
    }

    public function isGuru(): bool
    {
        return $this->role === 'guru';
    }

    public function isSiswa(): bool
    {
        return $this->role === 'siswa';
    }

    public function isPengawas(): bool
    {
        return $this->role === 'pengawas';
    }

    public function canAccessAllMapel(): bool
    {
        return $this->isAdmin() || (bool) $this->can_access_all_mapel;
    }

    public function canManageCentralExam(): bool
    {
        return $this->isAdmin() || (bool) $this->can_access_all_mapel || (bool) $this->can_manage_central_exam;
    }

    public function isBk(): bool
    {
        return (bool) $this->is_bk;
    }

    public function isSekretarisAkademik(): bool
    {
        return (bool) $this->is_sekretaris_akademik;
    }

    public function isAnggotaKesiswaan(): bool
    {
        return (bool) $this->is_anggota_kesiswaan;
    }

    /**
     * Semua role efektif pengguna (mendukung guru multi-peran).
     *
     * @return array<int, string>
     */
    public function effectiveRoleKeys(): array
    {
        $keys = [];
        if ($this->role) {
            $keys[] = $this->role;
        }
        if ($this->role === 'guru' && $this->isWaliKelas()) {
            $keys[] = 'wali_kelas';
        }
        if ($this->isBk()) {
            $keys[] = 'bk';
        }
        if ($this->isAnggotaKesiswaan()) {
            $keys[] = 'kesiswaan';
        }
        if ($this->isSekretarisAkademik()) {
            $keys[] = 'sekretaris_akademik';
        }
        if ($this->is_kepala_sekolah) {
            $keys[] = 'kepala_sekolah';
        }
        if ($this->is_waka_akademik) {
            $keys[] = 'waka_akademik';
        }
        if ($this->is_waka_kesiswaan) {
            $keys[] = 'kesiswaan';
        }
        if ($this->role === 'guru' && $this->isPengawasRuang()) {
            $keys[] = 'pengawas';
        }

        return array_values(array_unique($keys));
    }

    /**
     * Cek hak akses CRUD dinamis berdasarkan matriks /admin/hak-akses.
     */
    public function canModule(string $moduleKey, string $action = 'read'): bool
    {
        return app(RolePermissionService::class)->can($this, $moduleKey, $action);
    }

    public function isKesiswaan(): bool
    {
        return $this->role === 'kesiswaan' || (bool) $this->is_waka_kesiswaan;
    }

    public function dashboardUrl(): string
    {
        return match ($this->role) {
            'admin' => route('admin.dashboard'),
            'guru' => route('guru.dashboard'),
            'pengawas' => route('pengawas.dashboard'),
            'wali_kelas' => route('wali-kelas.dashboard'),
            'waka_akademik' => route('waka.dashboard'),
            'kesiswaan' => route('kesiswaan.rekap-absen'),
            'kepala_sekolah' => route('portal.kepala-sekolah'),
            'pengawas_pembina' => route('portal.pengawas-pembina'),
            default => route('siswa.dashboard'),
        };
    }

    public function isScheduledPiketOn(int $isoDayOfWeek): bool
    {
        if ($this->isAdmin() || $this->isKesiswaan()) {
            return true;
        }

        if ($isoDayOfWeek < 1 || $isoDayOfWeek > 5) {
            return false;
        }

        return $this->jadwalPikets()
            ->where('hari', $isoDayOfWeek)
            ->where('is_active', true)
            ->exists();
    }

    public function jadwalPikets(): HasMany
    {
        return $this->hasMany(JadwalPiket::class, 'guru_id');
    }

    public function isAnyPiketOfficer(): bool
    {
        return $this->jadwalPikets()->where('is_active', true)->exists();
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
            'pengawas' => [
                'exams.monitor',
                'tokens.manage',
                'attempts.unlock',
                'student_password.reset',
                'announcements.broadcast',
                'documents.print',
                'cards.print',
            ],
            'wali_kelas' => [
                'homeroom.view',
                'reports.view',
                'cards.print',
            ],
            'waka_akademik' => [
                'waka.view',
                'ijazah.manage',
                'reports.view',
                'monitoring.view',
            ],
            'kepala_sekolah' => [
                'executive.view',
                'supervision.respond',
                'reports.view',
            ],
            'pengawas_pembina' => [
                'supervisor.view',
                'supervision.create',
                'reports.export',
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

    public function waliKelasOf(): HasMany
    {
        return $this->hasMany(Kelas::class, 'wali_kelas_id');
    }

    public function isWaliKelas(): bool
    {
        return $this->role === 'wali_kelas' || ($this->role === 'guru' && $this->waliKelasOf()->exists());
    }

    public function ujianRuangTugas(): HasMany
    {
        return $this->hasMany(UjianRuang::class, 'pengawas_id');
    }

    public function isPengawasRuang(): bool
    {
        return $this->role === 'pengawas' || ($this->role === 'guru' && $this->ujianRuangTugas()->exists());
    }

    public function hasActiveOtherSession(string $currentSessionId): bool
    {
        if (empty($this->active_session_id) || $this->active_session_id === $currentSessionId) {
            return false;
        }

        $lifetimeMinutes = max(1, (int) config('session.lifetime', 120));
        $cutoff = now()->subMinutes($lifetimeMinutes);

        if (config('session.driver') === 'database' && Schema::hasTable(config('session.table', 'sessions'))) {
            return DB::table(config('session.table', 'sessions'))
                ->where('id', $this->active_session_id)
                ->where('last_activity', '>=', $cutoff->timestamp)
                ->exists();
        }

        return $this->last_seen_at === null || $this->last_seen_at->gt($cutoff);
    }

    public function clearActiveSession(): void
    {
        $oldSessionId = $this->active_session_id;
        if (! empty($oldSessionId) && config('session.driver') === 'database' && Schema::hasTable(config('session.table', 'sessions'))) {
            DB::table(config('session.table', 'sessions'))
                ->where('id', $oldSessionId)
                ->delete();
        }

        $this->forceFill([
            'active_session_id' => null,
            'last_seen_at' => null,
        ])->saveQuietly();
    }
}
