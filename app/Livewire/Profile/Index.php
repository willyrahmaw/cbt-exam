<?php

namespace App\Livewire\Profile;

use App\Models\CbtSetting;
use App\Models\User;
use App\Services\ImageOptimizerService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class Index extends Component
{
    use WithFileUploads;

    public string $name = '';

    public string $email = '';

    public ?string $nomor_induk = '';

    public ?string $nis = '';

    public ?string $telepon = '';

    public string $role = '';

    public ?string $kelas_nama = null;

    /** @var TemporaryUploadedFile|null */
    public $foto = null;

    public ?string $current_foto = null;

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
        $this->nis = $user->nis ?? '';
        $this->telepon = $user->telepon ?? '';
        $this->role = $user->role ?? '';
        $this->current_foto = $user->foto ?? null;

        if ($user->role === 'siswa' && $user->kelas) {
            $this->kelas_nama = $user->kelas->nama;
        }
    }

    public function updatedFoto(): void
    {
        $this->validate([
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'foto.image' => 'Berkas harus berupa gambar.',
            'foto.mimes' => 'Format foto harus berupa JPG, JPEG, PNG, atau WebP.',
            'foto.max' => 'Ukuran berkas foto maksimal 2 MB.',
        ]);
    }

    public function deleteFoto(): void
    {
        /** @var User $user */
        $user = Auth::user();
        if ($user->foto && Storage::disk('public')->exists($user->foto)) {
            Storage::disk('public')->delete($user->foto);
        }
        $user->update(['foto' => null]);
        $this->current_foto = null;
        $this->foto = null;

        $this->dispatch('swal:toast', [
            'type' => 'success',
            'title' => 'Foto profil berhasil dihapus.',
        ]);
    }

    public function updateProfile(): void
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'telepon' => ['nullable', 'string', 'max:30'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Alamat email sudah digunakan oleh pengguna lain.',
            'foto.image' => 'Berkas harus berupa gambar.',
            'foto.mimes' => 'Format foto harus berupa JPG, JPEG, PNG, atau WebP.',
            'foto.max' => 'Ukuran berkas foto maksimal 2 MB.',
        ]);

        $updateData = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'telepon' => $validated['telepon'],
        ];

        if ($this->foto) {
            if ($user->foto && Storage::disk('public')->exists($user->foto)) {
                Storage::disk('public')->delete($user->foto);
            }
            $optimizer = app(ImageOptimizerService::class);
            $savedPath = $optimizer->convertToWebp($this->foto, 'photos', 600, 85, 'public');
            $updateData['foto'] = $savedPath;
            $this->current_foto = $savedPath;
            $this->foto = null;
        }

        $user->update($updateData);

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Profil Diperbarui',
            'message' => 'Data profil dan foto Anda berhasil disimpan.',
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
            'printable_password' => null,
        ]);

        $configuredDefault = (string) CbtSetting::get('default_password', 'password123');
        $stillDefault = in_array($this->password, array_filter(['password', 'password123', $configuredDefault, (string) ($user->nomor_induk ?? '')]), true);
        session(['is_using_default_password' => $stillDefault]);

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
            'pengawas' => 'layouts.pengawas',
            default => 'layouts.siswa',
        };

        /** @var mixed $view */
        $view = view('livewire.profile.index');

        return $view->layout($layout, ['title' => 'Pengaturan Profil Akun']);
    }
}
