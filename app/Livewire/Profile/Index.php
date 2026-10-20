<?php

namespace App\Livewire\Profile;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

class Index extends Component
{
    public string $name = '';

    public string $email = '';

    public ?string $nomor_induk = '';

    public ?string $telepon = '';

    public string $role = '';

    public ?string $kelas_nama = null;

    // Form Password Baru
    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $user = Auth::user();
        $this->name = $user->name ?? '';
        $this->email = $user->email ?? '';
        $this->nomor_induk = $user->nomor_induk ?? '';
        $this->telepon = $user->telepon ?? '';
        $this->role = $user->role ?? '';

        if ($user->role === 'siswa' && $user->kelas) {
            $this->kelas_nama = $user->kelas->nama;
        }
    }

    public function updateProfile(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'telepon' => ['nullable', 'string', 'max:30'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Alamat email sudah digunakan oleh pengguna lain.',
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'telepon' => $validated['telepon'],
        ]);

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Profil Diperbarui',
            'message' => 'Data profil Anda berhasil disimpan.',
        ]);
    }

    public function updatePassword(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $this->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini yang Anda masukkan salah.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $user->update([
            'password' => Hash::make($this->password),
        ]);

        $this->reset(['current_password', 'password', 'password_confirmation']);

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Kata Sandi Diperbarui',
            'message' => 'Kata sandi akun Anda berhasil diganti.',
        ]);
    }

    public function render()
    {
        $layout = match ($this->role) {
            'admin' => 'layouts.admin',
            'guru' => 'layouts.guru',
            default => 'layouts.siswa',
        };

        /** @var mixed $view */
        $view = view('livewire.profile.index');

        return $view->layout($layout, ['title' => 'Pengaturan Profil Akun']);
    }
}
