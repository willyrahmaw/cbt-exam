<?php

namespace App\Livewire\Guru\Presensi;

use App\Models\AbsensiSesi;
use App\Models\AgendaHarian as AgendaHarianModel;
use App\Models\CbtSetting;
use App\Models\GuruMapel;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use App\Services\IndonesianHolidayService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.guru')]
#[Title('Agenda Guru & Pelaksanaan Harian - CBT Guru')]
class AgendaHarian extends Component
{
    public string $search = '';

    public string $filterBulan = '';

    public ?int $filterKelasId = null;

    public ?int $filterMapelId = null;

    public bool $isModalOpen = false;

    public ?int $editingId = null;

    public string $agenda = '';

    public string $tanggal = '';

    public ?int $kelas_id = null;

    public ?int $mata_pelajaran_id = null;

    public string $jam_ke_waktu = '';

    public string $materi_dan_kegiatan_mengajar = '';

    public string $kegiatan_belajar = '';

    public string $alat_dan_sumber_belajar = '';

    public string $evaluasi = '';

    public string $ket = '';

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('agenda_harian', 'read'), 403, 'Peran Anda tidak memiliki izin melihat Agenda Harian.');

        $this->filterBulan = now()->format('Y-m');
        $this->agenda = '';
        $this->tanggal = now()->format('Y-m-d');

        $firstAssignment = GuruMapel::where('guru_id', Auth::id())->first();
        if ($firstAssignment) {
            $this->kelas_id = (int) $firstAssignment->kelas_id;
            $this->mata_pelajaran_id = (int) $firstAssignment->mata_pelajaran_id;
        }
    }

    public function openCreateModal(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->agenda = '';
        $this->tanggal = now()->format('Y-m-d');
        $this->jam_ke_waktu = '';
        $this->materi_dan_kegiatan_mengajar = '';
        $this->kegiatan_belajar = '';
        $this->alat_dan_sumber_belajar = '';
        $this->evaluasi = '';
        $this->ket = '';

        $firstAssignment = GuruMapel::where('guru_id', Auth::id())->first();
        $this->kelas_id = $this->filterKelasId ?: ($firstAssignment ? (int) $firstAssignment->kelas_id : null);
        $this->mata_pelajaran_id = $this->filterMapelId ?: ($firstAssignment ? (int) $firstAssignment->mata_pelajaran_id : null);

        $this->isModalOpen = true;
    }

    public function openEditModal(int $id): void
    {
        $this->resetValidation();
        $agenda = AgendaHarianModel::where('guru_id', Auth::id())->findOrFail($id);

        $this->editingId = $agenda->id;
        $this->agenda = (string) ($agenda->agenda ?? '');
        $this->tanggal = Carbon::parse($agenda->tanggal)->format('Y-m-d');
        $this->kelas_id = (int) $agenda->kelas_id;
        $this->mata_pelajaran_id = (int) $agenda->mata_pelajaran_id;
        $this->jam_ke_waktu = (string) ($agenda->jam_ke_waktu ?? '');
        $this->materi_dan_kegiatan_mengajar = (string) $agenda->materi_dan_kegiatan_mengajar;
        $this->kegiatan_belajar = (string) ($agenda->kegiatan_belajar ?? '');
        $this->alat_dan_sumber_belajar = (string) ($agenda->alat_dan_sumber_belajar ?? '');
        $this->evaluasi = (string) ($agenda->evaluasi ?? '');
        $this->ket = (string) ($agenda->ket ?? '');

        $this->isModalOpen = true;
    }

    public function closeModal(): void
    {
        $this->isModalOpen = false;
        $this->resetValidation();
    }

    public function save(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        $requiredAction = $this->editingId ? 'update' : 'create';
        abort_unless($user && $user->canModule('agenda_harian', $requiredAction), 403, 'Peran Anda tidak memiliki izin menyimpan Agenda Harian.');
        $this->validate([
            'agenda' => ['nullable', 'string'],
            'tanggal' => ['required', 'date'],
            'kelas_id' => ['required', 'exists:kelas,id'],
            'mata_pelajaran_id' => ['required', 'exists:mata_pelajaran,id'],
            'jam_ke_waktu' => ['nullable', 'string', 'max:60'],
            'materi_dan_kegiatan_mengajar' => ['required', 'string', 'min:3'],
            'kegiatan_belajar' => ['nullable', 'string'],
            'alat_dan_sumber_belajar' => ['nullable', 'string'],
            'evaluasi' => ['nullable', 'string'],
            'ket' => ['nullable', 'string'],
        ], [
            'tanggal.required' => 'Hari / Tanggal wajib diisi.',
            'kelas_id.required' => 'Kelas wajib dipilih.',
            'mata_pelajaran_id.required' => 'Mata pelajaran wajib dipilih.',
            'materi_dan_kegiatan_mengajar.required' => 'Materi pelajaran & kegiatan mengajar wajib diisi.',
        ]);

        $guruId = (int) Auth::id();
        $matchingSesiId = AbsensiSesi::where('guru_id', $guruId)
            ->where('kelas_id', $this->kelas_id)
            ->where('mata_pelajaran_id', $this->mata_pelajaran_id)
            ->whereDate('tanggal', $this->tanggal)
            ->value('id');

        $payload = [
            'guru_id' => $guruId,
            'kelas_id' => $this->kelas_id,
            'mata_pelajaran_id' => $this->mata_pelajaran_id,
            'absensi_sesi_id' => $matchingSesiId,
            'agenda' => trim($this->agenda) ?: null,
            'tanggal' => $this->tanggal,
            'jam_ke_waktu' => trim($this->jam_ke_waktu) ?: null,
            'materi_dan_kegiatan_mengajar' => trim($this->materi_dan_kegiatan_mengajar),
            'kegiatan_belajar' => trim($this->kegiatan_belajar) ?: null,
            'alat_dan_sumber_belajar' => trim($this->alat_dan_sumber_belajar) ?: null,
            'evaluasi' => trim($this->evaluasi) ?: null,
            'ket' => trim($this->ket) ?: null,
        ];

        if ($this->editingId) {
            AgendaHarianModel::where('guru_id', $guruId)->findOrFail($this->editingId)->update($payload);
        } else {
            AgendaHarianModel::create($payload);
        }

        $this->isModalOpen = false;

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Agenda Tersimpan!',
            'message' => 'Lembar agenda harian berhasil disimpan.',
        ]);
    }

    public function delete(int $id): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('agenda_harian', 'delete'), 403, 'Peran Anda tidak memiliki izin menghapus Agenda Harian.');
        AgendaHarianModel::where('guru_id', Auth::id())->findOrFail($id)->delete();

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Agenda Dihapus',
            'message' => 'Baris agenda harian telah dihapus.',
        ]);
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'filterKelasId', 'filterMapelId']);
    }

    public function render()
    {
        /** @var User $user */
        $user = Auth::user();
        $isAllAccess = $user->isAdmin() || $user->canAccessAllMapel();

        $assignedPairs = GuruMapel::where('guru_id', $user->id)->get(['kelas_id', 'mata_pelajaran_id']);
        $kelasIds = $assignedPairs->pluck('kelas_id')->unique()->values()->all();
        $mapelIds = $assignedPairs->pluck('mata_pelajaran_id')->unique()->values()->all();

        $kelasList = $isAllAccess
            ? Kelas::orderBy('tingkat')->orderBy('nama')->get()
            : Kelas::whereIn('id', $kelasIds)->orderBy('tingkat')->orderBy('nama')->get();

        $mapelList = $isAllAccess
            ? MataPelajaran::where('is_active', true)->orderBy('nama')->get()
            : MataPelajaran::where('is_active', true)->whereIn('id', $mapelIds)->orderBy('nama')->get();

        $bulanDate = Carbon::createFromFormat('Y-m', $this->filterBulan ?: now()->format('Y-m'))->startOfMonth();

        $search = trim($this->search);
        $agendas = AgendaHarianModel::with(['kelas', 'mataPelajaran', 'absensiSesi.details'])
            ->where('guru_id', $user->id)
            ->whereBetween('tanggal', [$bulanDate->copy()->startOfMonth()->toDateString(), $bulanDate->copy()->endOfMonth()->toDateString()])
            ->when($this->filterKelasId, fn ($q) => $q->where('kelas_id', $this->filterKelasId))
            ->when($this->filterMapelId, fn ($q) => $q->where('mata_pelajaran_id', $this->filterMapelId))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('agenda', 'like', "%{$search}%")
                        ->orWhere('materi_dan_kegiatan_mengajar', 'like', "%{$search}%")
                        ->orWhere('kegiatan_belajar', 'like', "%{$search}%")
                        ->orWhere('evaluasi', 'like', "%{$search}%")
                        ->orWhere('ket', 'like', "%{$search}%");
                });
            })
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $selectedMapel = $this->filterMapelId ? $mapelList->firstWhere('id', $this->filterMapelId) : null;
        $selectedHoliday = $this->tanggal ? app(IndonesianHolidayService::class)->getHolidayName($this->tanggal) : null;

        $schoolMeta = [
            'name' => (string) CbtSetting::get('school_name', 'SMA Negeri 1 CBT Unggulan'),
            'address' => (string) CbtSetting::get('school_address', ''),
            'academic_year' => (string) CbtSetting::get('academic_year', '2026/2027'),
            'semester' => (string) CbtSetting::get('semester', 'Ganjil'),
            'headmaster_name' => (string) CbtSetting::get('headmaster_name', ''),
            'headmaster_nip' => (string) CbtSetting::get('headmaster_nip', ''),
        ];

        return view('livewire.guru.presensi.agenda-harian', compact(
            'kelasList',
            'mapelList',
            'agendas',
            'bulanDate',
            'selectedMapel',
            'selectedHoliday',
            'schoolMeta'
        ));
    }
}
