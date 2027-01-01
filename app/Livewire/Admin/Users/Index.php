<?php

namespace App\Livewire\Admin\Users;

use App\Imports\UsersImport;
use App\Models\AuditLog;
use App\Models\CbtSetting;
use App\Models\Kelas;
use App\Models\User;
use App\Services\ImageOptimizerService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class Index extends Component
{
    use WithFileUploads, WithPagination;

    // Filter & Search
    public string $search = '';

    public string $filterRole = '';

    public ?int $filterKelasId = null;

    public string $filterAgama = '';

    public string $filterDuty = '';

    public int $perPage = 10;

    public string $sortField = 'name';

    public string $sortDirection = 'asc';

    public function sortBy(string $field): void
    {
        $allowed = ['name', 'nis', 'nomor_induk', 'is_active'];
        if (! in_array($field, $allowed, true)) {
            return;
        }

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, [10, 15, 25, 50, 100], true)) {
            $this->perPage = 10;
        }
        $this->resetPage();
    }

    public function updatingFilterDuty(): void
    {
        $this->resetPage();
    }

    // Modal Form State
    public bool $isModalOpen = false;

    public ?int $userId = null;

    public string $name = '';

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('data_master', 'read'), 403, 'Peran Anda tidak memiliki izin mengakses Data Master.');
    }

    public string $email = '';

    public string $role = 'siswa';

    public string $nomor_induk = '';

    public string $nis = '';

    public string $nomor_peserta = '';

    public ?int $kelas_id = null;

    public string $agama = '';

    public string $jenis_kelamin = '';

    public string $telepon = '';

    public string $password = '';

    public bool $is_active = true;

    public bool $can_access_all_mapel = false;

    public bool $can_manage_central_exam = false;

    public bool $is_bk = false;

    public bool $is_sekretaris_akademik = false;

    public bool $is_anggota_kesiswaan = false;

    public bool $is_kepala_sekolah = false;

    public bool $is_waka_akademik = false;

    public bool $is_waka_kesiswaan = false;

    public bool $is_panitia_pemilos = false;

    /** @var TemporaryUploadedFile|null */
    public $foto = null;

    public ?string $current_foto = null;

    // Modal Import State
    public bool $isImportModalOpen = false;

    /** @var TemporaryUploadedFile|null */
    public $importFile = null;

    public array $importErrors = [];

    public int $importedCount = 0;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$this->userId],
            'role' => ['required', 'in:admin,guru,pengawas,wali_kelas,waka_akademik,kesiswaan,kepala_sekolah,pengawas_pembina,siswa'],
            'nomor_induk' => ['nullable', 'string', 'max:50', 'unique:users,nomor_induk,'.$this->userId],
            'nis' => ['nullable', 'string', 'max:50', 'unique:users,nis,'.$this->userId],
            'nomor_peserta' => ['nullable', 'string', 'max:50', 'unique:users,nomor_peserta,'.$this->userId],
            'kelas_id' => ['nullable', 'exists:kelas,id'],
            'agama' => ['nullable', 'in:'.implode(',', User::AGAMA_OPTIONS)],
            'jenis_kelamin' => ['nullable', 'in:L,P'],
            'telepon' => ['nullable', 'string', 'max:25'],
            'password' => [$this->userId ? 'nullable' : 'required', 'string', 'min:6'],
            'is_active' => ['boolean'],
            'can_access_all_mapel' => ['boolean'],
            'can_manage_central_exam' => ['boolean'],
            'is_bk' => ['boolean'],
            'is_sekretaris_akademik' => ['boolean'],
            'is_anggota_kesiswaan' => ['boolean'],
            'is_kepala_sekolah' => ['boolean'],
            'is_waka_akademik' => ['boolean'],
            'is_waka_kesiswaan' => ['boolean'],
            'is_panitia_pemilos' => ['boolean'],
        ];
    }

    protected function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'role.required' => 'Role pengguna wajib dipilih.',
            'nomor_induk.unique' => 'Nomor Induk sudah terdaftar.',
            'nomor_peserta.unique' => 'Nomor Peserta sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi untuk pengguna baru.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ];
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingFilterRole()
    {
        $this->resetPage();
    }

    public function updatingFilterKelasId()
    {
        $this->resetPage();
    }

    public function updatingFilterAgama()
    {
        $this->resetPage();
    }

    public function openCreateModal()
    {
        $this->reset(['userId', 'name', 'email', 'role', 'nomor_induk', 'nis', 'nomor_peserta', 'kelas_id', 'agama', 'jenis_kelamin', 'telepon', 'password', 'is_active', 'can_access_all_mapel', 'can_manage_central_exam', 'is_bk', 'is_sekretaris_akademik', 'is_anggota_kesiswaan', 'is_kepala_sekolah', 'is_waka_akademik', 'is_waka_kesiswaan', 'is_panitia_pemilos', 'foto', 'current_foto']);
        $this->role = 'siswa';
        $this->is_active = true;
        $this->resetErrorBag();
        $this->isModalOpen = true;
    }

    public function edit(int $id)
    {
        $user = User::findOrFail($id);
        $this->userId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->role = $user->role;
        $this->nomor_induk = $user->nomor_induk ?? '';
        $this->nis = $user->nis ?? '';
        $this->nomor_peserta = $user->nomor_peserta ?? '';
        $this->kelas_id = $user->kelas_id;
        $this->agama = $user->agama ?? '';
        $this->jenis_kelamin = $user->jenis_kelamin ?? '';
        $this->telepon = $user->telepon ?? '';
        $this->password = '';
        $this->is_active = (bool) $user->is_active;
        $this->can_access_all_mapel = (bool) ($user->can_access_all_mapel ?? false);
        $this->can_manage_central_exam = (bool) ($user->can_manage_central_exam ?? false);
        $this->is_bk = (bool) ($user->is_bk ?? false);
        $this->is_sekretaris_akademik = (bool) ($user->is_sekretaris_akademik ?? false);
        $this->is_anggota_kesiswaan = (bool) ($user->is_anggota_kesiswaan ?? false);
        $this->is_kepala_sekolah = (bool) ($user->is_kepala_sekolah ?? false);
        $this->is_waka_akademik = (bool) ($user->is_waka_akademik ?? false);
        $this->is_waka_kesiswaan = (bool) ($user->is_waka_kesiswaan ?? false);
        $this->is_panitia_pemilos = (bool) ($user->is_panitia_pemilos ?? false);
        $this->current_foto = $user->foto ?? null;
        $this->foto = null;
        $this->resetErrorBag();
        $this->isModalOpen = true;
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->reset(['userId', 'name', 'email', 'role', 'nomor_induk', 'nis', 'nomor_peserta', 'kelas_id', 'agama', 'jenis_kelamin', 'telepon', 'password', 'is_active', 'can_access_all_mapel', 'can_manage_central_exam', 'is_bk', 'is_sekretaris_akademik', 'is_anggota_kesiswaan', 'is_kepala_sekolah', 'is_waka_akademik', 'is_waka_kesiswaan', 'is_panitia_pemilos', 'foto', 'current_foto']);
        $this->resetErrorBag();
    }

    public function deleteFoto(): void
    {
        if ($this->userId) {
            $user = User::find($this->userId);
            if ($user && $user->foto && Storage::disk('public')->exists($user->foto)) {
                Storage::disk('public')->delete($user->foto);
            }
            if ($user) {
                $user->update(['foto' => null]);
            }
        }
        $this->current_foto = null;
        $this->foto = null;
    }

    public function save()
    {
        $this->validate();

        if ($this->foto) {
            $this->validate([
                'foto' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            ], [
                'foto.image' => 'Berkas harus berupa gambar.',
                'foto.mimes' => 'Format foto harus berupa JPG, JPEG, PNG, atau WebP.',
                'foto.max' => 'Ukuran berkas foto maksimal 2 MB.',
            ]);
        }

        $data = [
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'nomor_induk' => $this->nomor_induk ?: null,
            'nis' => $this->role === 'siswa' ? ($this->nis ?: null) : null,
            'nomor_peserta' => $this->nomor_peserta ?: null,
            'kelas_id' => $this->role === 'siswa' ? ($this->kelas_id ?: null) : null,
            'agama' => $this->role === 'siswa' ? ($this->agama ?: null) : null,
            'jenis_kelamin' => $this->jenis_kelamin ?: null,
            'telepon' => $this->telepon ?: null,
            'is_active' => $this->is_active,
            'can_access_all_mapel' => $this->role === 'guru' && $this->can_access_all_mapel,
            'can_manage_central_exam' => $this->role === 'guru' && ($this->can_manage_central_exam || $this->can_access_all_mapel),
            'is_bk' => $this->role === 'guru' && $this->is_bk,
            'is_sekretaris_akademik' => $this->role === 'guru' && $this->is_sekretaris_akademik,
            'is_anggota_kesiswaan' => $this->role === 'guru' && $this->is_anggota_kesiswaan,
            'is_kepala_sekolah' => $this->role === 'guru' && $this->is_kepala_sekolah,
            'is_waka_akademik' => $this->role === 'guru' && $this->is_waka_akademik,
            'is_waka_kesiswaan' => $this->role === 'guru' && $this->is_waka_kesiswaan,
            'is_panitia_pemilos' => in_array($this->role, ['guru', 'siswa'], true) && $this->is_panitia_pemilos,
        ];

        if (! empty($this->password)) {
            $data['password'] = Hash::make($this->password);
            $data['printable_password'] = $this->role === 'siswa' ? $this->password : null;
        }

        if ($this->foto) {
            $existingUser = $this->userId ? User::find($this->userId) : null;
            if ($existingUser && $existingUser->foto && Storage::disk('public')->exists($existingUser->foto)) {
                Storage::disk('public')->delete($existingUser->foto);
            }
            $optimizer = app(ImageOptimizerService::class);
            $data['foto'] = $optimizer->convertToWebp($this->foto, 'photos', 600, 85, 'public');
        }

        User::updateOrCreate(['id' => $this->userId], $data);

        $action = $this->userId ? 'diperbarui' : 'ditambahkan';
        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Berhasil!',
            'message' => "Pengguna {$this->name} berhasil {$action}.",
        ]);

        $this->closeModal();
    }

    public function toggleActive(int $id)
    {
        $user = User::findOrFail($id);

        if ($user->id === Auth::id()) {
            $this->dispatch('swal:alert', [
                'type' => 'warning',
                'title' => 'Tindakan Ditolak',
                'message' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
            ]);

            return;
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        $statusText = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        $this->dispatch('swal:alert', [
            'type' => 'info',
            'title' => 'Status Berubah',
            'message' => "Akun {$user->name} berhasil {$statusText}.",
        ]);
    }

    public function delete(int $id)
    {
        $user = User::findOrFail($id);

        if ($user->id === Auth::id()) {
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Gagal Hapus',
                'message' => 'Anda tidak dapat menghapus akun Anda sendiri saat sedang masuk.',
            ]);

            return;
        }

        $nama = $user->name;
        if ($user->foto && Storage::disk('public')->exists($user->foto)) {
            Storage::disk('public')->delete($user->foto);
        }
        $user->delete();

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Pengguna Dihapus',
            'message' => "Pengguna {$nama} berhasil dihapus dari sistem.",
        ]);
    }

    public function resetLoginSession(int $id): void
    {
        $user = User::findOrFail($id);
        $user->clearActiveSession();

        AuditLog::record(
            'user.reset_session',
            "Mereset kunci sesi login pengguna {$user->name} ({$user->role})",
            'user',
            $user->id
        );

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Sesi Login Direset',
            'message' => "Kunci sesi login {$user->name} berhasil dilepas. Siswa kini dapat login kembali.",
        ]);
    }

    public function resetPassword(int $id): void
    {
        $user = User::findOrFail($id);
        $defaultPassword = ($user->role === 'siswa' && ! empty($user->nomor_induk))
            ? $user->nomor_induk
            : CbtSetting::get('default_password', 'password123');

        $user->password = Hash::make($defaultPassword);
        $user->printable_password = $user->role === 'siswa' ? $defaultPassword : null;
        $user->save();

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Password Berhasil Direset!',
            'message' => "Password untuk {$user->name} berhasil direset ke: {$defaultPassword}",
        ]);
    }

    public function openImportModal()
    {
        $this->reset(['importFile', 'importErrors', 'importedCount']);
        $this->isImportModalOpen = true;
    }

    public function closeImportModal()
    {
        $this->isImportModalOpen = false;
        $this->reset(['importFile', 'importErrors', 'importedCount']);
    }

    public function processImport()
    {
        $this->validate([
            'importFile' => ['required', 'file', 'mimes:xlsx,csv,xls', 'max:5120'],
        ], [
            'importFile.required' => 'Pilih berkas Excel/CSV terlebih dahulu.',
            'importFile.mimes' => 'Format berkas harus .xlsx, .xls, atau .csv.',
            'importFile.max' => 'Ukuran berkas maksimal 5MB.',
        ]);

        $importer = new UsersImport;
        Excel::import($importer, $this->importFile->getRealPath());

        $this->importedCount = $importer->importedCount;
        $this->importErrors = $importer->errors;

        if ($this->importedCount > 0 && empty($this->importErrors)) {
            $this->dispatch('swal:alert', [
                'type' => 'success',
                'title' => 'Import Selesai',
                'message' => "Berhasil mengimpor {$this->importedCount} data pengguna.",
            ]);
            $this->closeImportModal();
        } elseif ($this->importedCount > 0 && ! empty($this->importErrors)) {
            $this->dispatch('swal:alert', [
                'type' => 'warning',
                'title' => 'Import Sebagian Berhasil',
                'message' => "{$this->importedCount} data berhasil diimpor. Terdapat ".count($this->importErrors).' baris yang gagal.',
            ]);
        }
    }

    #[Layout('layouts.admin')]
    #[Title('Manajemen Pengguna - CBT Admin')]
    public function render()
    {
        $users = User::with('kelas')
            ->when($this->filterRole, fn ($q) => $q->where('role', $this->filterRole))
            ->when($this->filterKelasId, fn ($q) => $q->where('kelas_id', $this->filterKelasId))
            ->when($this->filterAgama, fn ($q) => $q->where('agama', $this->filterAgama))
            ->when($this->filterDuty !== '', function ($q): void {
                $allowedDutyCols = [
                    'is_kepala_sekolah',
                    'is_waka_akademik',
                    'is_waka_kesiswaan',
                    'is_panitia_pemilos',
                    'is_bk',
                    'is_sekretaris_akademik',
                    'is_anggota_kesiswaan',
                    'can_access_all_mapel',
                    'can_manage_central_exam',
                ];
                if (in_array($this->filterDuty, $allowedDutyCols, true)) {
                    $q->where($this->filterDuty, true);
                }
            })
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%')
                        ->orWhere('nomor_induk', 'like', '%'.$this->search.'%')
                        ->orWhere('nis', 'like', '%'.$this->search.'%')
                        ->orWhere('nomor_peserta', 'like', '%'.$this->search.'%');
                });
            })
            ->orderBy(
                in_array($this->sortField, ['name', 'nis', 'nomor_induk', 'is_active'], true) ? $this->sortField : 'name',
                $this->sortDirection === 'desc' ? 'desc' : 'asc'
            )
            ->orderBy('id', 'asc')
            ->paginate($this->perPage);

        $kelasList = Kelas::orderBy('nama')->get();
        $defaultPassword = CbtSetting::get('default_password', 'password123');

        return view('livewire.admin.users.index', compact('users', 'kelasList', 'defaultPassword'));
    }
}
