<?php

namespace App\Livewire\Admin\Mulok;

use App\Models\CbtSetting;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

class Index extends Component
{
    public array $modules = [];

    public string $search = '';

    public string $filterStatus = '';

    public function mount(): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('data_master', 'read'), 403, 'Peran Anda tidak memiliki izin mengakses Data Master.');
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->canModule('data_master', 'read'), 403, 'Peran Anda tidak memiliki izin mengakses Data Master.');
        $this->loadModules();
    }

    public function loadModules(): void
    {
        $definitions = MataPelajaran::mulokDefinitions();
        $this->modules = [];

        $mapelsByKode = MataPelajaran::withCount(['soals', 'gurus', 'ujians'])
            ->whereIn('kode', array_keys($definitions))
            ->get()
            ->keyBy('kode');

        foreach ($definitions as $code => $def) {
            $mapel = $mapelsByKode->get($code);
            $isEnabled = MataPelajaran::isModuleEnabled($code);

            $this->modules[$code] = [
                'kode' => $code,
                'nama' => $def['nama'],
                'alias' => $def['alias'],
                'flag' => $def['flag'],
                'key' => $def['key'],
                'deskripsi' => $def['deskripsi'],
                'is_active' => $isEnabled,
                'soals_count' => $mapel ? $mapel->soals_count : 0,
                'gurus_count' => $mapel ? $mapel->gurus_count : 0,
                'ujians_count' => $mapel ? $mapel->ujians_count : 0,
            ];
        }
    }

    public function toggleModule(string $code): void
    {
        $code = strtoupper($code);
        $defs = MataPelajaran::mulokDefinitions();

        if (! isset($defs[$code])) {
            return;
        }

        $def = $defs[$code];
        $currentStatus = MataPelajaran::isModuleEnabled($code);
        $newStatus = ! $currentStatus;

        // 1. Simpan ke CbtSetting
        CbtSetting::set($def['key'], $newStatus, 'mulok', 'boolean');

        // 2. Sinkronkan dengan tabel mata_pelajaran
        MataPelajaran::where('kode', $code)->update(['is_active' => $newStatus]);

        $this->loadModules();

        $actionText = $newStatus ? 'diaktifkan' : 'dinonaktifkan';
        $this->dispatch('swal:toast', [
            'type' => $newStatus ? 'success' : 'info',
            'title' => "Modul {$def['nama']} berhasil {$actionText}!",
        ]);
    }

    public function enableAll(): void
    {
        $defs = MataPelajaran::mulokDefinitions();
        foreach ($defs as $code => $def) {
            CbtSetting::set($def['key'], true, 'mulok', 'boolean');
            MataPelajaran::where('kode', $code)->update(['is_active' => true]);
        }

        $this->loadModules();

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Semua Modul Diaktifkan',
            'message' => 'Seluruh modul muatan lokal dan bahasa asing kini berstatus aktif.',
        ]);
    }

    public function disableAll(): void
    {
        $defs = MataPelajaran::mulokDefinitions();
        foreach ($defs as $code => $def) {
            CbtSetting::set($def['key'], false, 'mulok', 'boolean');
            MataPelajaran::where('kode', $code)->update(['is_active' => false]);
        }

        $this->loadModules();

        $this->dispatch('swal:alert', [
            'type' => 'info',
            'title' => 'Semua Modul Dinonaktifkan',
            'message' => 'Seluruh modul muatan lokal dan bahasa asing telah dinonaktifkan.',
        ]);
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'filterStatus']);
    }

    #[Layout('layouts.admin')]
    #[Title('Manajemen Modul Muatan Lokal & Bahasa - CBT Admin')]
    public function render()
    {
        $activeCount = count(array_filter($this->modules, fn ($m) => $m['is_active']));
        $inactiveCount = count($this->modules) - $activeCount;
        $totalQuestions = array_sum(array_column($this->modules, 'soals_count'));

        $search = mb_strtolower(trim($this->search));
        $filteredModules = array_filter($this->modules, function (array $m) use ($search): bool {
            if ($this->filterStatus === 'active' && ! $m['is_active']) {
                return false;
            }
            if ($this->filterStatus === 'inactive' && $m['is_active']) {
                return false;
            }
            if ($search !== '') {
                $haystack = mb_strtolower("{$m['kode']} {$m['nama']} {$m['alias']} {$m['deskripsi']}");

                return str_contains($haystack, $search);
            }

            return true;
        });

        return view('livewire.admin.mulok.index', [
            'activeCount' => $activeCount,
            'inactiveCount' => $inactiveCount,
            'totalQuestions' => $totalQuestions,
            'filteredModules' => $filteredModules,
        ]);
    }
}
