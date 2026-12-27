<?php

namespace App\Livewire\Guru\Piket;

use App\Models\AbsensiPiketDetail;
use App\Models\AbsensiPiketHarian;
use App\Models\AuditLog;
use App\Models\JadwalPiket;
use App\Models\Kelas;
use App\Models\User;
use App\Services\IndonesianHolidayService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Component;

class AbsenHarian extends Component
{
    public string $tanggal = '';

    public string $searchKelas = '';

    public string $searchSiswa = '';

    public ?int $selectedKelasId = null;

    public string $catatan = '';

    /** @var array<int, string> */
    public array $statuses = [];

    /** @var array<int, string> */
    public array $keterangans = [];

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless(
            $user && ($user->isAdmin() || $user->isKesiswaan() || $user->isAnyPiketOfficer()) && $user->canModule('absen_piket', 'read'),
            403,
            'Anda tidak memiliki akses ke halaman Absen Piket.'
        );

        $this->tanggal = now()->toDateString();
    }

    public function updatedTanggal(): void
    {
        if ($this->selectedKelasId !== null) {
            $this->openKelas($this->selectedKelasId);
        }
    }

    public function openKelas(int $kelasId): void
    {
        $this->selectedKelasId = $kelasId;
        $this->statuses = [];
        $this->keterangans = [];
        $this->catatan = '';

        $students = User::where('role', 'siswa')
            ->where('kelas_id', $kelasId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id']);

        $existing = AbsensiPiketHarian::with('details')
            ->where('kelas_id', $kelasId)
            ->whereDate('tanggal', $this->tanggal)
            ->first();

        $detailMap = $existing ? $existing->details->keyBy('siswa_id') : collect();
        $this->catatan = (string) ($existing?->catatan ?? '');

        foreach ($students as $student) {
            /** @var AbsensiPiketDetail|null $detail */
            $detail = $detailMap->get($student->id);
            $this->statuses[$student->id] = $detail ? $detail->status : 'H';
            $this->keterangans[$student->id] = (string) ($detail?->keterangan ?? '');
        }
    }

    public function backToBoard(): void
    {
        $this->selectedKelasId = null;
        $this->statuses = [];
        $this->keterangans = [];
        $this->catatan = '';
    }

    public function markAllHadir(): void
    {
        foreach (array_keys($this->statuses) as $siswaId) {
            $this->statuses[$siswaId] = 'H';
            $this->keterangans[$siswaId] = '';
        }
    }

    public function save(bool $nextClass = false): void
    {
        if ($this->selectedKelasId === null) {
            return;
        }

        /** @var User|null $user */
        $user = Auth::user();
        $kelas = Kelas::findOrFail($this->selectedKelasId);
        $petugasId = (int) Auth::id();

        $previousHeader = AbsensiPiketHarian::where('kelas_id', $kelas->id)
            ->whereDate('tanggal', $this->tanggal)
            ->first();
        $previousPetugasId = $previousHeader?->petugas_id;

        $requiredAction = $previousHeader ? 'update' : 'create';
        $canWritePiket = $user && (
            $user->isAdmin()
            || $user->canModule('absen_piket', $requiredAction)
            || ($user->isAnyPiketOfficer() && $user->canModule('absen_piket', 'read'))
        );
        abort_unless($canWritePiket, 403, 'Peran Anda tidak memiliki izin menyimpan Absen Piket.');

        DB::transaction(function () use ($kelas, $petugasId, $previousHeader): void {
            $header = $previousHeader;
            if ($header !== null) {
                $header->update([
                    'petugas_id' => $petugasId,
                    'catatan' => trim($this->catatan) !== '' ? trim($this->catatan) : null,
                ]);
            } else {
                $header = AbsensiPiketHarian::create([
                    'kelas_id' => $kelas->id,
                    'tanggal' => $this->tanggal,
                    'petugas_id' => $petugasId,
                    'catatan' => trim($this->catatan) !== '' ? trim($this->catatan) : null,
                ]);
            }

            foreach ($this->statuses as $siswaId => $status) {
                $cleanStatus = in_array($status, ['H', 'S', 'I', 'A'], true) ? $status : 'H';
                $ket = trim((string) ($this->keterangans[$siswaId] ?? ''));

                AbsensiPiketDetail::updateOrCreate(
                    [
                        'absensi_piket_harian_id' => $header->id,
                        'siswa_id' => (int) $siswaId,
                    ],
                    [
                        'status' => $cleanStatus,
                        'keterangan' => $ket !== '' ? $ket : null,
                    ]
                );
            }
        });

        if ($previousPetugasId !== null && (int) $previousPetugasId !== $petugasId) {
            $previousPetugasName = User::whereKey((int) $previousPetugasId)->value('name') ?? 'petugas lain';
            AuditLog::record(
                'piket.override',
                "Mengoreksi absen piket kelas {$kelas->nama} tanggal {$this->tanggal} (petugas sebelumnya: {$previousPetugasName})",
                'absensi_piket_harian',
                $previousHeader?->id
            );
        }

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Absen Tersimpan',
            'message' => "Absensi harian kelas {$kelas->nama} tanggal {$this->tanggal} berhasil disimpan.",
        ]);

        if ($nextClass) {
            $allKelasIds = Kelas::orderBy('tingkat')->orderBy('nama')->pluck('id')->all();
            $doneIds = AbsensiPiketHarian::whereDate('tanggal', $this->tanggal)->pluck('kelas_id')->all();
            $nextId = collect($allKelasIds)->first(fn ($id) => ! in_array($id, $doneIds, true));

            if ($nextId !== null) {
                $this->openKelas((int) $nextId);

                return;
            }
        }

        $this->backToBoard();
    }

    public function render(IndonesianHolidayService $holidayService): View
    {
        $date = Carbon::parse($this->tanggal);
        $dayOfWeek = $date->dayOfWeekIso; // 1=Mon .. 7=Sun
        $isWeekend = $dayOfWeek >= 6;
        $holidayName = $holidayService->getHolidayName($date);

        $piketToday = ($dayOfWeek >= 1 && $dayOfWeek <= 5)
            ? JadwalPiket::with('guru:id,name')
                ->where('hari', $dayOfWeek)
                ->where('is_active', true)
                ->orderBy('urutan')
                ->get()
            : collect();

        $searchKelas = trim($this->searchKelas);
        $kelasList = Kelas::query()
            ->when($searchKelas !== '', fn ($q) => $q->where('nama', 'like', "%{$searchKelas}%"))
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get(['id', 'nama', 'tingkat']);
        $savedToday = AbsensiPiketHarian::with(['petugas:id,name', 'details:id,absensi_piket_harian_id,status'])
            ->whereDate('tanggal', $this->tanggal)
            ->get()
            ->keyBy('kelas_id');

        $studentCounts = User::where('role', 'siswa')
            ->where('is_active', true)
            ->selectRaw('kelas_id, COUNT(*) as total')
            ->groupBy('kelas_id')
            ->pluck('total', 'kelas_id')
            ->all();

        $totalClasses = Kelas::count();
        $selectedKelas = $this->selectedKelasId ? Kelas::find($this->selectedKelasId, ['id', 'nama', 'tingkat']) : null;
        $searchSiswa = trim($this->searchSiswa);
        $students = $selectedKelas
            ? User::where('role', 'siswa')
                ->where('kelas_id', $selectedKelas->id)
                ->where('is_active', true)
                ->when($searchSiswa !== '', function ($q) use ($searchSiswa): void {
                    $q->where(function ($sub) use ($searchSiswa): void {
                        $sub->where('name', 'like', "%{$searchSiswa}%")
                            ->orWhere('nomor_induk', 'like', "%{$searchSiswa}%");
                    });
                })
                ->orderBy('name')
                ->get(['id', 'name', 'nomor_induk', 'jenis_kelamin'])
            : collect();

        $isAdminRoute = request()->routeIs('admin.*');
        $layout = $isAdminRoute ? 'layouts.admin' : 'layouts.guru';
        $pageTitle = $isAdminRoute ? 'Papan Piket Harian - CBT Admin' : 'Absen Piket Harian - CBT Guru';

        /** @var mixed $view */
        $view = view('livewire.guru.piket.absen-harian', [
            'kelasList' => $kelasList,
            'savedToday' => $savedToday,
            'studentCounts' => $studentCounts,
            'piketToday' => $piketToday,
            'isWeekend' => $isWeekend,
            'holidayName' => $holidayName,
            'selectedKelas' => $selectedKelas,
            'students' => $students,
            'statusOptions' => AbsensiPiketDetail::STATUS_OPTIONS,
            'doneCount' => $savedToday->count(),
            'totalClasses' => $totalClasses,
            'dateLabel' => $date->translatedFormat('l, d F Y'),
        ]);

        return $view->layout($layout, [
            'title' => $pageTitle,
        ]);
    }
}
