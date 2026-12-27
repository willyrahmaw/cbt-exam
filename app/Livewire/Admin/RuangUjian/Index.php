<?php

namespace App\Livewire\Admin\RuangUjian;

use App\Models\Kelas;
use App\Models\RuangUjian;
use App\Models\Ujian;
use App\Models\UjianRuang;
use App\Models\UjianRuangSiswa;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Ruang Ujian & Penugasan Pengawas - CBT Admin')]
class Index extends Component
{
    public string $activeTab = 'plotting'; // 'plotting' | 'master'

    public string $search = '';

    public string $filterJenis = '';

    public string $filterStatus = '';

    public string $searchPlotting = '';

    // Master Ruang form
    public bool $isRuangModalOpen = false;

    public ?int $editingRuangId = null;

    public string $kode = '';

    public string $nama = '';

    public string $jenis = 'lab';

    public int $kapasitas = 7;

    public string $lokasi = '';

    public bool $is_active = true;

    // Plotting Ujian -> Ruang -> Pengawas
    public ?int $selectedUjianId = null;

    public ?int $plotRuangId = null;

    public ?int $plotPengawasId = null;

    public string $plotSesi = 'Sesi 1';

    // Detail siswa dalam 1 UjianRuang
    public ?int $inspectUjianRuangId = null;

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('data_master', 'read'), 403, 'Peran Anda tidak memiliki izin mengakses Data Master.');
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('data_master', 'read'), 403, 'Peran Anda tidak memiliki izin mengakses Data Master.');
        abort_if(! Auth::check() || Auth::user()->role !== 'admin', 403);

        $this->selectedUjianId = Ujian::latest('id')->value('id');
        $this->plotRuangId = RuangUjian::where('is_active', true)->orderBy('kode')->value('id');
    }

    public function openCreateRuang(): void
    {
        $this->reset(['editingRuangId', 'kode', 'nama', 'lokasi']);
        $this->jenis = 'lab';
        $this->kapasitas = 7;
        $this->is_active = true;
        $this->resetErrorBag();
        $this->isRuangModalOpen = true;
    }

    public function editRuang(int $id): void
    {
        $ruang = RuangUjian::findOrFail($id);
        $this->editingRuangId = $ruang->id;
        $this->kode = $ruang->kode;
        $this->nama = $ruang->nama;
        $this->jenis = $ruang->jenis;
        $this->kapasitas = (int) $ruang->kapasitas;
        $this->lokasi = $ruang->lokasi ?? '';
        $this->is_active = (bool) $ruang->is_active;
        $this->resetErrorBag();
        $this->isRuangModalOpen = true;
    }

    public function saveRuang(): void
    {
        $this->validate([
            'kode' => ['required', 'string', 'max:30', 'unique:ruang_ujian,kode,'.$this->editingRuangId],
            'nama' => ['required', 'string', 'max:120'],
            'jenis' => ['required', 'in:lab,kelas'],
            'kapasitas' => ['required', 'integer', 'min:1', 'max:200'],
            'lokasi' => ['nullable', 'string', 'max:150'],
        ]);

        RuangUjian::updateOrCreate(
            ['id' => $this->editingRuangId],
            [
                'kode' => strtoupper(trim($this->kode)),
                'nama' => trim($this->nama),
                'jenis' => $this->jenis,
                'kapasitas' => $this->kapasitas,
                'lokasi' => trim($this->lokasi) !== '' ? trim($this->lokasi) : null,
                'is_active' => $this->is_active,
            ]
        );

        $this->isRuangModalOpen = false;
        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Ruang Disimpan',
            'message' => 'Data ruang ujian berhasil diperbarui.',
        ]);
    }

    public function deleteRuang(int $id): void
    {
        RuangUjian::whereKey($id)->delete();
        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Ruang Dihapus',
            'message' => 'Data ruang ujian berhasil dihapus.',
        ]);
    }

    public function generateDefaultLabs(): void
    {
        for ($i = 1; $i <= 7; $i++) {
            RuangUjian::firstOrCreate(
                ['kode' => 'LAB-0'.$i],
                [
                    'nama' => 'Lab Komputer '.$i,
                    'jenis' => 'lab',
                    'kapasitas' => 7,
                    'lokasi' => 'Gedung Lab Komputer',
                    'is_active' => true,
                ]
            );
        }

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => '7 Lab Dibuat',
            'message' => 'Master Lab Komputer 1 s.d. 7 (kapasitas 7 peserta) siap digunakan.',
        ]);
    }

    public function generateFromKelas(): void
    {
        $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get();
        foreach ($kelasList as $kelas) {
            $kode = 'R-'.strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $kelas->nama) ?: $kelas->id);
            RuangUjian::firstOrCreate(
                ['kode' => substr($kode, 0, 30)],
                [
                    'nama' => 'Ruang Kelas '.$kelas->nama,
                    'jenis' => 'kelas',
                    'kapasitas' => 36,
                    'lokasi' => 'Ruang Kelas',
                    'is_active' => true,
                ]
            );
        }

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Ruang Kelas Dibuat',
            'message' => 'Ruang ujian berbasis rombel kelas berhasil digenerate.',
        ]);
    }

    public function addPlotting(): void
    {
        if (! $this->selectedUjianId || ! $this->plotRuangId) {
            $this->dispatch('swal:alert', [
                'type' => 'error',
                'title' => 'Data Belum Lengkap',
                'message' => 'Pilih Ujian dan Ruang Ujian terlebih dahulu.',
            ]);

            return;
        }

        $sesi = trim($this->plotSesi) !== '' ? trim($this->plotSesi) : 'Sesi 1';
        $pengawasId = $this->plotPengawasId ? (int) $this->plotPengawasId : null;
        $existing = UjianRuang::where('ujian_id', $this->selectedUjianId)
            ->where('ruang_ujian_id', $this->plotRuangId)
            ->where('sesi', $sesi)
            ->first();

        if ($pengawasId) {
            $conflict = $this->findPengawasConflict($this->selectedUjianId, $sesi, $pengawasId, $existing?->id);
            if ($conflict) {
                $guruName = $conflict->pengawas?->name ?? 'Pengawas ini';
                $ruangName = $conflict->ruangUjian?->nama ?? $conflict->ruangUjian?->kode ?? 'ruang lain';
                $this->dispatch('swal:alert', [
                    'type' => 'error',
                    'title' => 'Bentrok Jadwal Pengawas',
                    'message' => "{$guruName} sudah bertugas di {$ruangName} pada {$sesi}. Satu pengawas hanya boleh mengawasi 1 ruang per sesi.",
                ]);

                return;
            }
        }

        UjianRuang::updateOrCreate(
            [
                'ujian_id' => $this->selectedUjianId,
                'ruang_ujian_id' => $this->plotRuangId,
                'sesi' => $sesi,
            ],
            [
                'pengawas_id' => $pengawasId,
            ]
        );

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Plotting Ditambahkan',
            'message' => 'Ruang & pengawas berhasil ditambahkan ke ujian.',
        ]);
    }

    public function updatePengawas(int $ujianRuangId, int|string|null $pengawasId): void
    {
        $ur = UjianRuang::findOrFail($ujianRuangId);
        $newPengawasId = $pengawasId ? (int) $pengawasId : null;

        if ($newPengawasId) {
            $conflict = $this->findPengawasConflict($ur->ujian_id, $ur->sesi, $newPengawasId, $ur->id);
            if ($conflict) {
                $guruName = $conflict->pengawas?->name ?? 'Pengawas ini';
                $ruangName = $conflict->ruangUjian?->nama ?? $conflict->ruangUjian?->kode ?? 'ruang lain';
                $this->dispatch('swal:alert', [
                    'type' => 'error',
                    'title' => 'Bentrok Jadwal Pengawas',
                    'message' => "{$guruName} sudah bertugas di {$ruangName} pada {$ur->sesi}. Satu pengawas hanya boleh mengawasi 1 ruang per sesi.",
                ]);

                return;
            }
        }

        $ur->update(['pengawas_id' => $newPengawasId]);

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Pengawas Diperbarui',
            'message' => 'Penugasan pengawas ruang berhasil diperbarui.',
        ]);
    }

    private function findPengawasConflict(int $ujianId, string $sesi, int $pengawasId, ?int $ignoreUjianRuangId = null): ?UjianRuang
    {
        return UjianRuang::with(['ruangUjian:id,kode,nama', 'pengawas:id,name'])
            ->where('ujian_id', $ujianId)
            ->whereRaw('LOWER(TRIM(sesi)) = ?', [mb_strtolower(trim($sesi))])
            ->where('pengawas_id', $pengawasId)
            ->when($ignoreUjianRuangId, fn ($q) => $q->whereKeyNot($ignoreUjianRuangId))
            ->first();
    }

    public function removePlotting(int $ujianRuangId): void
    {
        UjianRuang::whereKey($ujianRuangId)->delete();
        if ($this->inspectUjianRuangId === $ujianRuangId) {
            $this->inspectUjianRuangId = null;
        }
    }

    public function autoDistributeSiswa(): void
    {
        if (! $this->selectedUjianId) {
            return;
        }

        $ujian = Ujian::with('kelas')->findOrFail($this->selectedUjianId);
        $ruangs = UjianRuang::with('ruangUjian')
            ->withCount('siswaAllocations')
            ->where('ujian_id', $ujian->id)
            ->orderBy('sesi')
            ->orderBy('id')
            ->get();

        if ($ruangs->isEmpty()) {
            $this->dispatch('swal:alert', [
                'type' => 'warning',
                'title' => 'Belum Ada Ruang',
                'message' => 'Tambahkan minimal 1 ruang ujian ke ujian ini sebelum membagi siswa.',
            ]);

            return;
        }

        $kelasIds = $ujian->kelas->pluck('id')->all();
        $alreadyAssigned = UjianRuangSiswa::where('ujian_id', $ujian->id)->pluck('siswa_id')->all();

        $students = User::where('role', 'siswa')
            ->where('is_active', true)
            ->whereIn('kelas_id', $kelasIds)
            ->when($ujian->is_mapel_agama && ! empty($ujian->target_agama), fn ($q) => $q->where('agama', $ujian->target_agama))
            ->whereNotIn('id', $alreadyAssigned)
            ->orderBy('kelas_id')
            ->orderBy('nomor_peserta')
            ->orderBy('name')
            ->pluck('id')
            ->all();

        if ($students === []) {
            $this->dispatch('swal:alert', [
                'type' => 'info',
                'title' => 'Semua Sudah Terplot',
                'message' => 'Seluruh siswa sasaran ujian ini sudah masuk ke ruang ujian.',
            ]);

            return;
        }

        $assignedCount = 0;
        DB::transaction(function () use ($ruangs, $students, $ujian, &$assignedCount): void {
            $studentIdx = 0;
            $totalStudents = count($students);

            foreach ($ruangs as $ur) {
                $kapasitas = max(1, (int) ($ur->ruangUjian?->kapasitas ?? 36));
                $sisaSlot = max(0, $kapasitas - (int) $ur->siswa_allocations_count);

                while ($sisaSlot > 0 && $studentIdx < $totalStudents) {
                    UjianRuangSiswa::create([
                        'ujian_ruang_id' => $ur->id,
                        'ujian_id' => $ujian->id,
                        'siswa_id' => $students[$studentIdx],
                    ]);
                    $studentIdx++;
                    $sisaSlot--;
                    $assignedCount++;
                }
            }
        });

        $sisaBelum = count($students) - $assignedCount;
        $msg = "Berhasil menempatkan {$assignedCount} siswa ke ruang ujian sesuai kapasitas.";
        if ($sisaBelum > 0) {
            $msg .= " Masih ada {$sisaBelum} siswa belum tertampung — tambahkan ruang atau sesi baru.";
        }

        $this->dispatch('swal:alert', [
            'type' => $sisaBelum > 0 ? 'warning' : 'success',
            'title' => 'Distribusi Selesai',
            'message' => $msg,
        ]);
    }

    public function resetDistribusiUjian(): void
    {
        if (! $this->selectedUjianId) {
            return;
        }

        UjianRuangSiswa::where('ujian_id', $this->selectedUjianId)->delete();
        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Plotting Siswa Direset',
            'message' => 'Penempatan siswa pada ujian ini berhasil dikosongkan.',
        ]);
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'filterJenis', 'filterStatus', 'searchPlotting']);
    }

    public function render()
    {
        $search = trim($this->search);
        $ruangList = RuangUjian::query()
            ->when($this->filterJenis !== '' && in_array($this->filterJenis, ['lab', 'kelas'], true), fn ($q) => $q->where('jenis', $this->filterJenis))
            ->when($this->filterStatus === 'active', fn ($q) => $q->where('is_active', true))
            ->when($this->filterStatus === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('kode', 'like', "%{$search}%")
                        ->orWhere('nama', 'like', "%{$search}%")
                        ->orWhere('lokasi', 'like', "%{$search}%");
                });
            })
            ->orderBy('jenis')
            ->orderBy('kode')
            ->get();

        $allActiveRuangs = RuangUjian::where('is_active', true)->orderBy('jenis')->orderBy('kode')->get();
        $ruangTotalCount = RuangUjian::count();
        $ujians = Ujian::with(['mataPelajaran:id,nama', 'kelas:id,nama'])->latest('id')->get();
        $pengawasCandidates = User::whereIn('role', ['pengawas', 'guru'])
            ->where('is_active', true)
            ->orderByRaw("CASE role WHEN 'pengawas' THEN 1 ELSE 2 END")
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'nomor_induk']);

        $searchPlotting = trim($this->searchPlotting);
        $selectedUjian = $this->selectedUjianId ? $ujians->firstWhere('id', $this->selectedUjianId) : null;
        $plottings = $selectedUjian
            ? UjianRuang::with(['ruangUjian', 'pengawas:id,name,role,nomor_induk'])
                ->withCount('siswaAllocations')
                ->where('ujian_id', $selectedUjian->id)
                ->when($searchPlotting !== '', function ($q) use ($searchPlotting): void {
                    $q->where(function ($sub) use ($searchPlotting): void {
                        $sub->where('sesi', 'like', "%{$searchPlotting}%")
                            ->orWhereHas('ruangUjian', fn ($rq) => $rq->where('kode', 'like', "%{$searchPlotting}%")->orWhere('nama', 'like', "%{$searchPlotting}%"))
                            ->orWhereHas('pengawas', fn ($pq) => $pq->where('name', 'like', "%{$searchPlotting}%"));
                    });
                })
                ->orderBy('sesi')
                ->orderBy('id')
                ->get()
            : collect();

        $totalTargetSiswa = 0;
        $totalPlottedSiswa = 0;
        if ($selectedUjian) {
            $kelasIds = $selectedUjian->kelas->pluck('id')->all();
            $totalTargetSiswa = User::where('role', 'siswa')
                ->where('is_active', true)
                ->whereIn('kelas_id', $kelasIds)
                ->when($selectedUjian->is_mapel_agama && ! empty($selectedUjian->target_agama), fn ($q) => $q->where('agama', $selectedUjian->target_agama))
                ->count();
            $totalPlottedSiswa = UjianRuangSiswa::where('ujian_id', $selectedUjian->id)->count();
        }

        $duplicatePengawasKeys = $plottings
            ->filter(fn ($p) => ! empty($p->pengawas_id))
            ->groupBy(fn ($p) => mb_strtolower(trim((string) $p->sesi)).'|'.$p->pengawas_id)
            ->filter(fn ($group) => $group->count() > 1)
            ->keys()
            ->all();

        $inspectedRuang = $this->inspectUjianRuangId
            ? UjianRuang::with(['ruangUjian', 'siswas' => fn ($q) => $q->with('kelas:id,nama')->orderBy('name')])->find($this->inspectUjianRuangId)
            : null;

        return view('livewire.admin.ruang-ujian.index', compact(
            'ruangList',
            'allActiveRuangs',
            'ruangTotalCount',
            'ujians',
            'pengawasCandidates',
            'selectedUjian',
            'plottings',
            'duplicatePengawasKeys',
            'totalTargetSiswa',
            'totalPlottedSiswa',
            'inspectedRuang'
        ));
    }
}
