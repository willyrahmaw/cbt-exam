<?php

namespace App\Livewire\Auth;

use App\Models\CbtSetting;
use App\Models\User;
use App\Services\LoginPageSettingsService;
use Illuminate\Auth\SessionGuard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

class Login extends Component
{
    use WithPagination;

    public string $login = '';

    public string $password = '';

    public bool $remember = false;

    // Filter & Search Pengguna untuk Demo Login Cepat
    public string $userSearch = '';

    public string $userRoleFilter = 'all';

    public int $perPage = 10;

    public bool $prefilledFromQr = false;

    public function mount(): void
    {
        $qrPayload = request()->query('qr');
        if (! is_string($qrPayload) || $qrPayload === '') {
            return;
        }

        try {
            $decoded = json_decode(Crypt::decryptString($qrPayload), true);
            if (is_array($decoded) && isset($decoded['u'], $decoded['p'])) {
                $this->login = (string) $decoded['u'];
                $this->password = (string) $decoded['p'];
                $this->prefilledFromQr = true;
            }
        } catch (\Throwable) {
            // Abaikan token QR yang tidak valid atau rusak
        }
    }

    protected function rules(): array
    {
        return [
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ];
    }

    protected function messages(): array
    {
        return [
            'login.required' => 'Email atau Nomor Induk wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ];
    }

    public function updatedUserSearch(): void
    {
        $this->resetPage('usersPage');
    }

    public function updatedUserRoleFilter(): void
    {
        $this->resetPage('usersPage');
    }

    public function updatedPerPage(): void
    {
        $this->resetPage('usersPage');
    }

    public function resetUserFilters(): void
    {
        $this->userSearch = '';
        $this->userRoleFilter = 'all';
        $this->resetPage('usersPage');
    }

    /**
     * Isi kredensial ke input form utama tanpa login langsung.
     */
    public function fillCredentials(string $login, string $password = 'password'): void
    {
        $this->login = $login;
        $this->password = $password;
        $this->resetErrorBag();
        $this->dispatch('scroll-to-top');
    }

    /**
     * Login instan sekali klik untuk pengguna yang dipilih.
     */
    public function quickLogin(int $userId): mixed
    {
        abort_unless((bool) config('cbt.demo_mode', false) && ! app()->isProduction(), 403, 'Fitur login cepat hanya tersedia pada mode demo lokal.');

        $user = User::find($userId);

        if (! $user) {
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Gagal Masuk',
                'message' => 'Pengguna tidak ditemukan dalam sistem.',
            ]);

            return null;
        }

        if (! $user->is_active) {
            $this->dispatch('swal:alert', [
                'type' => 'warning',
                'title' => 'Akun Dinonaktifkan',
                'message' => 'Akun ini sedang dinonaktifkan. Silakan hubungi administrator.',
            ]);

            return null;
        }

        if ($this->rejectIfStudentAlreadyLoggedIn($user)) {
            return null;
        }

        $this->login = $user->email ?? $user->nomor_induk ?? $user->nomor_peserta ?? '';
        $this->password = 'password';

        $this->switchAuthenticatedUser($user);

        return $this->redirectForRole($user);
    }

    private function rejectIfStudentAlreadyLoggedIn(User $user): bool
    {
        if (! (bool) CbtSetting::get('enable_device_binding', true)) {
            return false;
        }

        if ($user->role === 'siswa' && $user->hasActiveOtherSession(session()->getId())) {
            $msg = 'Akun siswa ini masih aktif login di perangkat atau browser lain. Silakan logout terlebih dahulu sebelum login kembali.';
            $this->dispatch('swal:alert', [
                'type' => 'warning',
                'title' => 'Akun Sedang Aktif di Perangkat Lain',
                'message' => $msg,
            ]);
            $this->addError('login', $msg);

            return true;
        }

        return false;
    }

    private function recordStudentActiveSession(User $user): void
    {
        if ($user->role === 'siswa') {
            $user->forceFill([
                'active_session_id' => session()->getId(),
                'last_seen_at' => now(),
            ])->saveQuietly();
        }
    }

    private function switchAuthenticatedUser(User $user): void
    {
        /** @var SessionGuard $guard */
        $guard = Auth::guard('web');
        if ($guard->check()) {
            $guard->logout();
        }

        if (! $this->remember && $guard instanceof SessionGuard) {
            $recallerName = $guard->getRecallerName();
            if (request()->hasCookie($recallerName)) {
                Cookie::queue(Cookie::forget($recallerName));
            }
        }

        session()->forget(['url.intended', 'parent_portal_student_id']);
        $guard->login($user, $this->remember);
        session()->regenerate(true);
        $this->recordStudentActiveSession($user);
    }

    private function redirectForRole(User $user): mixed
    {
        session()->forget('url.intended');

        return redirect()->to($user->dashboardUrl());
    }

    public function authenticate()
    {
        $this->validate();

        $throttleKey = Str::transliterate(Str::lower($this->login).'|'.request()->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Terlalu Banyak Percobaan',
                'message' => "Terlalu banyak percobaan masuk gagal. Silakan coba lagi dalam {$seconds} detik.",
            ]);

            $this->addError('login', "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik.");

            return;
        }

        // Tentukan apakah input berupa email, nomor induk, atau nomor peserta
        $isEmail = filter_var($this->login, FILTER_VALIDATE_EMAIL);
        $user = $isEmail
            ? User::where('email', $this->login)->first()
            : User::where('nomor_induk', $this->login)
                ->orWhere('nomor_peserta', $this->login)
                ->first();

        // Cegah User Enumeration: samakan pesan kesalahan apakah user ditemukan atau password salah
        $invalidMsg = 'Email/Nomor Induk atau kata sandi tidak sesuai.';

        if (! $user) {
            RateLimiter::hit($throttleKey, 60);

            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Gagal Masuk',
                'message' => $invalidMsg,
            ]);

            $this->addError('login', $invalidMsg);
            $this->addError('password', $invalidMsg);

            return;
        }

        if (! $user->is_active) {
            $this->dispatch('swal:alert', [
                'type' => 'warning',
                'title' => 'Akun Dinonaktifkan',
                'message' => 'Akun Anda saat ini sedang dinonaktifkan. Silakan hubungi administrator.',
            ]);

            $this->addError('login', 'Akun Anda saat ini dinonaktifkan.');

            return;
        }

        if ($this->rejectIfStudentAlreadyLoggedIn($user)) {
            return;
        }

        $passwordMatches = Hash::check($this->password, (string) $user->password);

        // Hanya izinkan inisialisasi password awal bila hash password siswa memang masih kosong.
        // Password yang sudah tersimpan / diganti siswa tidak pernah ditimpa diam-diam.
        if (! $passwordMatches && $user->role === 'siswa' && empty($user->password)) {
            $defaultPassword = (string) CbtSetting::get('default_password', 'password123');
            if (
                (! empty($user->nomor_induk) && $this->password === $user->nomor_induk) ||
                $this->password === 'password' ||
                $this->password === $defaultPassword
            ) {
                $user->password = Hash::make($this->password);
                $user->save();
                $passwordMatches = true;
            }
        }

        if (! $passwordMatches) {
            RateLimiter::hit($throttleKey, 60);

            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Gagal Masuk',
                'message' => $invalidMsg,
            ]);

            $this->addError('login', $invalidMsg);
            $this->addError('password', $invalidMsg);

            return;
        }

        RateLimiter::clear($throttleKey);
        $this->switchAuthenticatedUser($user);
        session(['is_using_default_password' => $this->isDefaultPassword($user, $this->password)]);

        // Redirect sesuai role
        return $this->redirectForRole($user);
    }

    private function isDefaultPassword(User $user, string $plainPassword): bool
    {
        $configuredDefault = (string) CbtSetting::get('default_password', 'password123');
        $candidates = array_filter([
            'password',
            'password123',
            $configuredDefault,
            (string) ($user->nomor_induk ?? ''),
        ], fn (string $v): bool => $v !== '');

        return in_array($plainPassword, array_unique($candidates), true);
    }

    #[Layout('layouts.guest')]
    #[Title('Masuk - CBT System')]
    public function render()
    {
        $usersQuery = User::with(['kelas', 'mataPelajarans'])
            ->where('is_active', true);

        if ($this->userRoleFilter !== 'all') {
            $usersQuery->where('role', $this->userRoleFilter);
        }

        $searchTerm = trim($this->userSearch);
        if ($searchTerm !== '') {
            $term = '%'.$searchTerm.'%';
            $usersQuery->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('nomor_induk', 'like', $term)
                    ->orWhere('nomor_peserta', 'like', $term)
                    ->orWhereHas('kelas', function ($kq) use ($term) {
                        $kq->where('nama', 'like', $term);
                    });
            });
        }

        $users = $usersQuery
            ->orderByRaw("CASE role WHEN 'admin' THEN 1 WHEN 'waka_akademik' THEN 2 WHEN 'kesiswaan' THEN 3 WHEN 'kepala_sekolah' THEN 4 WHEN 'pengawas_pembina' THEN 5 WHEN 'wali_kelas' THEN 6 WHEN 'guru' THEN 7 WHEN 'pengawas' THEN 8 ELSE 9 END")
            ->orderBy('id', 'asc')
            ->paginate($this->perPage, ['*'], 'usersPage');

        $roleCounts = [
            'all' => User::where('is_active', true)->count(),
            'admin' => User::where('is_active', true)->where('role', 'admin')->count(),
            'waka_akademik' => User::where('is_active', true)->where('role', 'waka_akademik')->count(),
            'kesiswaan' => User::where('is_active', true)->where('role', 'kesiswaan')->count(),
            'kepala_sekolah' => User::where('is_active', true)->where('role', 'kepala_sekolah')->count(),
            'pengawas_pembina' => User::where('is_active', true)->where('role', 'pengawas_pembina')->count(),
            'wali_kelas' => User::where('is_active', true)->where('role', 'wali_kelas')->count(),
            'guru' => User::where('is_active', true)->where('role', 'guru')->count(),
            'pengawas' => User::where('is_active', true)->where('role', 'pengawas')->count(),
            'siswa' => User::where('is_active', true)->where('role', 'siswa')->count(),
        ];

        $featuredAdmin = User::where('role', 'admin')->where('is_active', true)->first();
        $featuredWaka = User::where('role', 'waka_akademik')->where('is_active', true)->first();
        $featuredKs = User::where('role', 'kepala_sekolah')->where('is_active', true)->first();
        $featuredPembina = User::where('role', 'pengawas_pembina')->where('is_active', true)->first();
        $featuredWaliKelas = User::where('role', 'wali_kelas')->where('is_active', true)->first();
        $featuredGuru = User::where('role', 'guru')->where('is_active', true)->with('mataPelajarans')->first();
        $featuredSekretaris = User::where('is_sekretaris_akademik', true)->where('is_active', true)->first();
        $featuredPengawas = User::where('role', 'pengawas')->where('is_active', true)->first();
        $featuredSiswa = User::where('role', 'siswa')->where('is_active', true)->with('kelas')->first();

        $loginUi = app(LoginPageSettingsService::class)->getSettings();
        $quickLoginAllowed = (bool) config('cbt.demo_mode', false) && ! app()->isProduction();
        $loginUi['show_demo_accounts'] = ! empty($loginUi['show_demo_accounts']) && $quickLoginAllowed;

        return view('livewire.auth.login', [
            'users' => $users,
            'roleCounts' => $roleCounts,
            'featuredAdmin' => $featuredAdmin,
            'featuredWaka' => $featuredWaka,
            'featuredKs' => $featuredKs,
            'featuredPembina' => $featuredPembina,
            'featuredWaliKelas' => $featuredWaliKelas,
            'featuredGuru' => $featuredGuru,
            'featuredSekretaris' => $featuredSekretaris,
            'featuredPengawas' => $featuredPengawas,
            'featuredSiswa' => $featuredSiswa,
            'loginUi' => $loginUi,
        ]);
    }
}
