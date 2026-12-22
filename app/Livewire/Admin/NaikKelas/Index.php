<?php

namespace App\Livewire\Admin\NaikKelas;

use App\Models\Kelas;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    // Filter Kelas Asal & Tujuan
    public ?int $kelasAsalId = null;

    public ?int $kelasTujuanId = null;

    // Aksi: 'naik_kelas' (ke kelas lain) atau 'lulus' (luluskan tingkat akhir)
    public string $aksi = 'naik_kelas';

    // Status akun jika lulus: 'nonaktif' (is_active = false) atau 'tetap_aktif'
    public string $statusKelulusan = 'tetap_aktif';

    // Siswa terpilih untuk diproses (array ID siswa)
    public array $selectedSiswaIds = [];

    // Search filter di daftar siswa kelas asal
    public string $search = '';

    // Jumlah baris per halaman pagination
    public int $perPage = 15;

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('naik_kelas', 'read'), 403, 'Peran Anda tidak memiliki izin mengakses Kenaikan Kelas.');
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('naik_kelas', 'read'), 403, 'Peran Anda tidak memiliki izin mengakses Kenaikan Kelas.');
        abort_if(! Auth::check() || Auth::user()->role !== 'admin', 403);

        // Pilih kelas asal pertama secara default jika ada
        $firstKelas = Kelas::orderBy('tingkat')->orderBy('nama')->first();
        if ($firstKelas) {
            $this->kelasAsalId = $firstKelas->id;
            $this->loadSiswaKelasAsal();
        }
    }

    public function updatedKelasAsalId(): void
    {
        $this->kelasTujuanId = null;
        $this->resetPage();
        $this->loadSiswaKelasAsal();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function updatedAksi(): void
    {
        if ($this->aksi === 'lulus') {
            $this->kelasTujuanId = null;
        }
    }

    public function loadSiswaKelasAsal(): void
    {
        if (! $this->kelasAsalId) {
            $this->selectedSiswaIds = [];

            return;
        }

        // Default: semua siswa di kelas asal otomatis tercentang untuk naik kelas/lulus
        $this->selectedSiswaIds = User::where('role', 'siswa')
            ->where('kelas_id', $this->kelasAsalId)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->toArray();
    }

    public function toggleSelectAll(): void
    {
        $currentSiswaIds = $this->getSiswaKelasAsalQuery()->pluck('id')->map(fn ($id) => (int) $id)->toArray();

        if (count($this->selectedSiswaIds) === count($currentSiswaIds)) {
            $this->selectedSiswaIds = [];
        } else {
            $this->selectedSiswaIds = $currentSiswaIds;
        }
    }

    public function toggleSiswa(int $id): void
    {
        if (in_array($id, $this->selectedSiswaIds)) {
            $this->selectedSiswaIds = array_values(array_filter($this->selectedSiswaIds, fn ($val) => $val !== $id));
        } else {
            $this->selectedSiswaIds[] = $id;
        }
    }

    protected function getSiswaKelasAsalQuery()
    {
        return User::where('role', 'siswa')
            ->where('kelas_id', $this->kelasAsalId)
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('nomor_induk', 'like', '%'.$this->search.'%')
                        ->orWhere('nomor_peserta', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%');
                });
            })
            ->orderBy('name');
    }

    public function prosesKenaikan(): void
    {
        abort_if(! Auth::check() || Auth::user()->role !== 'admin', 403);

        if (! $this->kelasAsalId) {
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Kelas Asal Kosong',
                'message' => 'Pilih kelas asal terlebih dahulu.',
            ]);

            return;
        }

        if (empty($this->selectedSiswaIds)) {
            $this->dispatch('swal:alert', [
                'type' => 'warning',
                'title' => 'Tidak Ada Siswa Terpilih',
                'message' => 'Centang minimal satu siswa yang akan diproses.',
            ]);

            return;
        }

        if ($this->aksi === 'naik_kelas') {
            if (! $this->kelasTujuanId) {
                $this->dispatch('swal:alert', [
                    'type' => 'error',
                    'title' => 'Kelas Tujuan Belum Dipilih',
                    'message' => 'Pilih kelas tujuan kenaikan kelas.',
                ]);

                return;
            }

            if ($this->kelasAsalId === $this->kelasTujuanId) {
                $this->dispatch('swal:alert', [
                    'type' => 'error',
                    'title' => 'Kelas Sama',
                    'message' => 'Kelas tujuan tidak boleh sama dengan kelas asal.',
                ]);

                return;
            }

            $asalCheck = Kelas::find($this->kelasAsalId);
            $tujuanCheck = Kelas::find($this->kelasTujuanId);
            if ($asalCheck && $tujuanCheck && ! $this->isValidTargetGrade($asalCheck, $tujuanCheck)) {
                $this->dispatch('swal:alert', [
                    'type' => 'error',
                    'title' => 'Tingkat Kelas Tidak Valid',
                    'message' => "Siswa dari tingkat {$asalCheck->tingkat} tidak dapat dipindahkan ke tingkat {$tujuanCheck->tingkat}. Pilih kelas pada tingkat yang lebih tinggi.",
                ]);

                return;
            }
        }

        $totalDiproses = count($this->selectedSiswaIds);
        $kelasAsal = Kelas::findOrFail($this->kelasAsalId);

        DB::transaction(function () {
            if ($this->aksi === 'naik_kelas') {
                $kelasTujuan = Kelas::findOrFail($this->kelasTujuanId);

                // Update kelas_id siswa terpilih tanpa mengubah akun atau riwayat ujian mereka
                User::whereIn('id', $this->selectedSiswaIds)->update([
                    'kelas_id' => $kelasTujuan->id,
                ]);
            } else {
                // Aksi kelulusan (tingkat akhir): lepas kelas_id dan set status kelulusan
                $isActive = $this->statusKelulusan === 'tetap_aktif';
                User::whereIn('id', $this->selectedSiswaIds)->update([
                    'kelas_id' => null,
                    'is_active' => $isActive,
                ]);
            }
        });

        // Hitung siswa yang tinggal kelas (yang tidak dicentang di kelas asal)
        $sisaSiswaCount = User::where('role', 'siswa')
            ->where('kelas_id', $this->kelasAsalId)
            ->count();

        if ($this->aksi === 'naik_kelas') {
            $kelasTujuan = Kelas::find($this->kelasTujuanId);
            $msg = "Berhasil menaikkan {$totalDiproses} siswa dari kelas '{$kelasAsal->nama}' ke '{$kelasTujuan->nama}'.";
            if ($sisaSiswaCount > 0) {
                $msg .= " Sebanyak {$sisaSiswaCount} siswa tetap tinggal di kelas asal.";
            }
        } else {
            $msg = "Berhasil meluluskan {$totalDiproses} siswa dari kelas '{$kelasAsal->nama}'. Akun siswa tetap tersimpan aman.";
        }

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Proses Selesai',
            'message' => $msg,
        ]);

        // Muat ulang data siswa di kelas asal
        $this->resetPage();
        $this->loadSiswaKelasAsal();
    }

    #[Layout('layouts.admin')]
    #[Title('Modul Kenaikan Kelas & Tahun Ajaran Baru - CBT Admin')]
    public function render()
    {
        $kelasList = Kelas::withCount('siswas')->orderBy('tingkat')->orderBy('nama')->get();

        $siswaList = $this->kelasAsalId
            ? $this->getSiswaKelasAsalQuery()->paginate($this->perPage)
            : new LengthAwarePaginator([], 0, $this->perPage);

        $kelasAsal = $this->kelasAsalId ? $kelasList->firstWhere('id', $this->kelasAsalId) : null;
        $kelasTujuan = $this->kelasTujuanId ? $kelasList->firstWhere('id', $this->kelasTujuanId) : null;
        $kelasTujuanList = $kelasAsal
            ? $kelasList->filter(fn (Kelas $k) => $k->id !== $kelasAsal->id && $this->isValidTargetGrade($kelasAsal, $k))->values()
            : $kelasList;
        $totalSiswaKelasAsal = $kelasAsal ? (int) $kelasAsal->siswas_count : 0;

        return view('livewire.admin.naik-kelas.index', compact(
            'kelasList',
            'kelasTujuanList',
            'siswaList',
            'totalSiswaKelasAsal',
            'kelasAsal',
            'kelasTujuan'
        ));
    }

    private function isValidTargetGrade(Kelas $asal, Kelas $tujuan): bool
    {
        $asalLevel = $this->normalizeTingkat($asal->tingkat);
        $tujuanLevel = $this->normalizeTingkat($tujuan->tingkat);

        if ($asalLevel !== null && $tujuanLevel !== null) {
            return $tujuanLevel > $asalLevel;
        }

        return strtolower(trim((string) $asal->tingkat)) !== strtolower(trim((string) $tujuan->tingkat));
    }

    private function normalizeTingkat(string|int|null $tingkat): ?int
    {
        $raw = strtoupper(trim((string) $tingkat));
        if ($raw === '') {
            return null;
        }

        $romanMap = [
            'I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4, 'V' => 5, 'VI' => 6,
            'VII' => 7, 'VIII' => 8, 'IX' => 9, 'X' => 10, 'XI' => 11, 'XII' => 12,
        ];

        if (isset($romanMap[$raw])) {
            return $romanMap[$raw];
        }

        return is_numeric($raw) ? (int) $raw : null;
    }
}
