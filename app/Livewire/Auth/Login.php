<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

class Login extends Component
{
    public string $login = '';

    public string $password = '';

    public bool $remember = false;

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

        // Tentukan apakah input berupa email atau nomor induk
        $isEmail = filter_var($this->login, FILTER_VALIDATE_EMAIL);
        $user = $isEmail
            ? User::where('email', $this->login)->first()
            : User::where('nomor_induk', $this->login)->first();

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

        $credentials = [
            'email' => $user->email,
            'password' => $this->password,
        ];

        if (! Auth::attempt($credentials, $this->remember)) {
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
        session()->regenerate();

        // Redirect sesuai role
        return match ($user->role) {
            'admin' => redirect()->intended(route('admin.dashboard')),
            'guru' => redirect()->intended(route('guru.dashboard')),
            default => redirect()->intended(route('siswa.dashboard')),
        };
    }

    #[Layout('layouts.guest')]
    #[Title('Masuk - CBT System')]
    public function render()
    {
        return view('livewire.auth.login');
    }
}
