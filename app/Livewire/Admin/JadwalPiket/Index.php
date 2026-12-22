<?php

namespace App\Livewire\Admin\JadwalPiket;

use App\Models\JadwalPiket;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Index extends Component
{
    public int $selectedHari = 1;

    public string $search = '';

    /** @var array<int, int> */
    public array $selectedGuruIds = [];

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('jadwal_piket', 'read'), 403, 'Peran Anda tidak memiliki izin mengakses Jadwal Piket.');
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('jadwal_piket', 'read'), 403, 'Peran Anda tidak memiliki izin mengakses Jadwal Piket.');
        $this->loadHari($this->selectedHari);
    }

    public function selectHari(int $hari): void
    {
        if (! array_key_exists($hari, JadwalPiket::HARI_LABELS)) {
            return;
        }

        $this->selectedHari = $hari;
        $this->loadHari($hari);
    }

    public function loadHari(int $hari): void
    {
        $this->selectedGuruIds = JadwalPiket::where('hari', $hari)
            ->where('is_active', true)
            ->orderBy('urutan')
            ->pluck('guru_id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    public function toggleGuru(int $guruId): void
    {
        if (in_array($guruId, $this->selectedGuruIds, true)) {
            $this->selectedGuruIds = array_values(array_filter(
                $this->selectedGuruIds,
                fn (int $id): bool => $id !== $guruId
            ));
        } else {
            $this->selectedGuruIds[] = $guruId;
        }
    }

    public function save(): void
    {
        $validGuruIds = User::where('role', 'guru')
            ->where('is_active', true)
            ->whereIn('id', $this->selectedGuruIds)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        DB::transaction(function () use ($validGuruIds): void {
            JadwalPiket::where('hari', $this->selectedHari)->delete();

            foreach (array_values($validGuruIds) as $index => $guruId) {
                JadwalPiket::create([
                    'hari' => $this->selectedHari,
                    'guru_id' => $guruId,
                    'urutan' => $index + 1,
                    'is_active' => true,
                ]);
            }
        });

        $this->selectedGuruIds = array_values($validGuruIds);
        $hariLabel = JadwalPiket::HARI_LABELS[$this->selectedHari] ?? '';
        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Berhasil Disimpan',
            'message' => "Jadwal piket hari {$hariLabel} berhasil disimpan (".count($validGuruIds).' guru).',
        ]);
    }

    public function render(): View
    {
        $gurus = User::where('role', 'guru')
            ->where('is_active', true)
            ->when(trim($this->search) !== '', function ($query): void {
                $q = '%'.trim($this->search).'%';
                $query->where(function ($sub) use ($q): void {
                    $sub->where('name', 'like', $q)
                        ->orWhere('nomor_induk', 'like', $q)
                        ->orWhere('email', 'like', $q);
                });
            })
            ->orderBy('name')
            ->get(['id', 'name', 'nomor_induk', 'email']);

        $countsByHari = JadwalPiket::where('is_active', true)
            ->selectRaw('hari, COUNT(*) as total')
            ->groupBy('hari')
            ->pluck('total', 'hari')
            ->all();

        return view('livewire.admin.jadwal-piket.index', [
            'hariLabels' => JadwalPiket::HARI_LABELS,
            'selectedHariLabel' => JadwalPiket::HARI_LABELS[$this->selectedHari] ?? '',
            'gurus' => $gurus,
            'countsByHari' => $countsByHari,
        ])->with('title', 'Jadwal Piket - CBT Admin');
    }
}
