<?php

namespace App\Livewire\Admin\TahunPelajaran;

use App\Models\AuditLog;
use App\Models\TahunPelajaran;
use App\Models\User;
use App\Services\IjazahService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Index extends Component
{
    public string $search = '';

    public string $filterSemester = '';

    public string $filterStatus = '';

    public bool $isModalOpen = false;

    public ?int $editingId = null;

    public string $nama = '';

    public string $semester = 'Ganjil';

    public string $tanggal_mulai = '';

    public string $tanggal_selesai = '';

    public string $ijazah_nr_mode = '1-6';

    public bool $is_active = false;

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->isAdmin(), 403, 'Hanya Admin yang dapat mengelola Tahun Pelajaran.');
    }

    public function openCreate(): void
    {
        $this->reset(['editingId', 'tanggal_mulai', 'tanggal_selesai', 'is_active']);
        $this->nama = now()->year.'/'.(now()->year + 1);
        $this->semester = 'Ganjil';
        $this->ijazah_nr_mode = IjazahService::MODE_1_TO_6;
        $this->resetErrorBag();
        $this->isModalOpen = true;
    }

    public function openEdit(int $id): void
    {
        $tp = TahunPelajaran::findOrFail($id);
        $this->editingId = $tp->id;
        $this->nama = $tp->nama;
        $this->semester = $tp->semester;
        $this->tanggal_mulai = $tp->tanggal_mulai ? Carbon::parse($tp->tanggal_mulai)->toDateString() : '';
        $this->tanggal_selesai = $tp->tanggal_selesai ? Carbon::parse($tp->tanggal_selesai)->toDateString() : '';
        $this->ijazah_nr_mode = app(IjazahService::class)->getNrMode($tp->nama);
        $this->is_active = (bool) $tp->is_active;
        $this->resetErrorBag();
        $this->isModalOpen = true;
    }

    public function closeModal(): void
    {
        $this->isModalOpen = false;
        $this->resetErrorBag();
    }

    public function save(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->isAdmin(), 403);

        $this->nama = trim($this->nama);

        $this->validate([
            'nama' => [
                'required',
                'string',
                'max:30',
                'regex:/^\d{4}\/\d{4}$/',
                Rule::unique('tahun_pelajarans', 'nama')
                    ->where(fn ($q) => $q->where('semester', $this->semester))
                    ->ignore($this->editingId),
            ],
            'semester' => ['required', 'in:Ganjil,Genap'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'ijazah_nr_mode' => ['required', 'in:1-6,1-5'],
            'is_active' => ['boolean'],
        ], [
            'nama.regex' => 'Format Tahun Pelajaran harus YYYY/YYYY, contoh: 2026/2027.',
            'nama.unique' => 'Kombinasi Tahun Pelajaran dan Semester tersebut sudah ada.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);

        $payload = [
            'nama' => $this->nama,
            'semester' => $this->semester,
            'tanggal_mulai' => $this->tanggal_mulai !== '' ? $this->tanggal_mulai : null,
            'tanggal_selesai' => $this->tanggal_selesai !== '' ? $this->tanggal_selesai : null,
        ];

        if ($this->editingId) {
            $tp = TahunPelajaran::findOrFail($this->editingId);
            $tp->update($payload);
            if ($this->is_active) {
                $tp->activate();
            } else {
                $tp->deactivate();
            }
            $msg = "Tahun Pelajaran {$tp->nama} ({$tp->semester}) berhasil diperbarui.";
        } else {
            $tp = TahunPelajaran::create($payload + ['is_active' => false]);
            if ($this->is_active) {
                $tp->activate();
            }
            $msg = "Tahun Pelajaran {$tp->nama} ({$tp->semester}) berhasil ditambahkan.";
        }

        $ijazahService = app(IjazahService::class);
        $previousMode = $ijazahService->getNrMode($tp->nama);
        $newMode = $ijazahService->setNrMode($tp->nama, $this->ijazah_nr_mode);
        $recalcCount = $previousMode !== $newMode
            ? $ijazahService->recalculateByYearAndMode($tp->nama, $newMode, (int) $user->id)
            : 0;
        if ($recalcCount > 0) {
            $msg .= " Dasar NR Nilai Ijazah diubah ke {$ijazahService->nrModeLabel($newMode)} ({$recalcCount} data dihitung ulang).";
        }

        AuditLog::record(
            'tahun_pelajaran.saved',
            ($this->editingId ? 'Memperbarui' : 'Menambahkan')." Tahun Pelajaran {$tp->nama} ({$tp->semester}) [NR {$ijazahService->nrModeLabel($newMode)}]".($tp->is_active ? ' [AKTIF]' : ' [NONAKTIF]'),
            'tahun_pelajarans',
            $tp->id
        );

        $this->closeModal();
        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Tersimpan',
            'message' => $msg,
        ]);
    }

    public function activate(int $id): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->isAdmin(), 403);

        $tp = TahunPelajaran::findOrFail($id);
        $tp->activate();

        AuditLog::record(
            'tahun_pelajaran.activated',
            "Mengaktifkan Tahun Pelajaran {$tp->nama} ({$tp->semester})",
            'tahun_pelajarans',
            $tp->id
        );

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'TP Diaktifkan',
            'message' => "Tahun Pelajaran {$tp->nama} ({$tp->semester}) sekarang aktif dan otomatis disinkronkan ke seluruh portal.",
        ]);
    }

    public function deactivate(int $id): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->isAdmin(), 403);

        $tp = TahunPelajaran::findOrFail($id);
        $tp->deactivate();

        AuditLog::record(
            'tahun_pelajaran.deactivated',
            "Menonaktifkan Tahun Pelajaran {$tp->nama} ({$tp->semester})",
            'tahun_pelajarans',
            $tp->id
        );

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'TP Dinonaktifkan',
            'message' => "Tahun Pelajaran {$tp->nama} ({$tp->semester}) telah dinonaktifkan.",
        ]);
    }

    public function delete(int $id): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->isAdmin(), 403);

        $tp = TahunPelajaran::findOrFail($id);
        if ($tp->is_active) {
            $this->dispatch('swal:alert', [
                'type' => 'warning',
                'title' => 'Tidak Bisa Dihapus',
                'message' => 'Nonaktifkan Tahun Pelajaran ini terlebih dahulu sebelum menghapus.',
            ]);

            return;
        }

        $label = "{$tp->nama} ({$tp->semester})";
        $tp->delete();

        AuditLog::record(
            'tahun_pelajaran.deleted',
            "Menghapus Tahun Pelajaran {$label}",
            'tahun_pelajarans',
            $id
        );

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Terhapus',
            'message' => "Tahun Pelajaran {$label} berhasil dihapus.",
        ]);
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'filterSemester', 'filterStatus']);
    }

    public function render(): View
    {
        $query = TahunPelajaran::query()->orderByDesc('nama')->orderBy('semester');

        $search = trim($this->search);
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('semester', 'like', "%{$search}%");
            });
        }

        if ($this->filterSemester !== '' && in_array($this->filterSemester, ['Ganjil', 'Genap'], true)) {
            $query->where('semester', $this->filterSemester);
        }

        if ($this->filterStatus === 'active') {
            $query->where('is_active', true);
        } elseif ($this->filterStatus === 'inactive') {
            $query->where('is_active', false);
        }

        $ijazahService = app(IjazahService::class);
        $items = $query->get();
        $nrModes = [];
        foreach ($items as $item) {
            $nrModes[$item->id] = $ijazahService->getNrMode($item->nama);
        }
        $activeTp = TahunPelajaran::active();

        return view('livewire.admin.tahun-pelajaran.index', [
            'items' => $items,
            'nrModes' => $nrModes,
            'activeTp' => $activeTp,
            'activeNrModeLabel' => $activeTp ? $ijazahService->nrModeLabel($ijazahService->getNrMode($activeTp->nama)) : null,
        ])->with('title', 'Tahun Pelajaran (TP) - CBT Admin');
    }
}
