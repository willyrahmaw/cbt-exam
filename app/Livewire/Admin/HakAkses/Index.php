<?php

namespace App\Livewire\Admin\HakAkses;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\RolePermissionService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Index extends Component
{
    public string $selectedRole = 'sekretaris_akademik';

    /**
     * @var array<string, array{create: bool, read: bool, update: bool, delete: bool}>
     */
    public array $permissions = [];

    public function mount(RolePermissionService $service): void
    {
        $this->loadRolePermissions($service);
    }

    public function updatedSelectedRole(RolePermissionService $service): void
    {
        $this->loadRolePermissions($service);
    }

    public function selectRole(string $roleKey, RolePermissionService $service): void
    {
        if (! array_key_exists($roleKey, RolePermissionService::ROLES)) {
            return;
        }
        $this->selectedRole = $roleKey;
        $this->loadRolePermissions($service);
    }

    public function grantAll(): void
    {
        foreach (array_keys(RolePermissionService::MODULES) as $moduleKey) {
            $this->permissions[$moduleKey] = [
                'create' => true,
                'read' => true,
                'update' => true,
                'delete' => true,
            ];
        }
    }

    public function grantReadOnly(): void
    {
        foreach (array_keys(RolePermissionService::MODULES) as $moduleKey) {
            $this->permissions[$moduleKey] = [
                'create' => false,
                'read' => true,
                'update' => false,
                'delete' => false,
            ];
        }
    }

    public function save(RolePermissionService $service): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->isAdmin(), 403);

        $service->saveRolePermissions($this->selectedRole, $this->permissions);
        $roleLabel = RolePermissionService::ROLES[$this->selectedRole] ?? $this->selectedRole;

        AuditLog::record(
            'permission.updated',
            "Memperbarui matriks hak akses CRUD untuk peran {$roleLabel}",
            'role_permission',
            null,
            ['role' => $this->selectedRole]
        );

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Hak Akses Tersimpan',
            'message' => "Checklist CRUD untuk peran {$roleLabel} berhasil diperbarui dan langsung berlaku.",
        ]);
    }

    public function resetDefault(RolePermissionService $service): void
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->isAdmin(), 403);

        $service->resetRoleToDefault($this->selectedRole);
        $this->loadRolePermissions($service);
        $roleLabel = RolePermissionService::ROLES[$this->selectedRole] ?? $this->selectedRole;

        AuditLog::record(
            'permission.reset',
            "Mereset hak akses CRUD peran {$roleLabel} ke pengaturan default",
            'role_permission',
            null,
            ['role' => $this->selectedRole]
        );

        $this->dispatch('swal:alert', [
            'type' => 'success',
            'title' => 'Direset ke Default',
            'message' => "Hak akses peran {$roleLabel} dikembalikan ke pengaturan awal.",
        ]);
    }

    private function loadRolePermissions(RolePermissionService $service): void
    {
        $matrix = $service->getMatrix();
        $this->permissions = $matrix[$this->selectedRole] ?? [];
    }

    public function render(): View
    {
        return view('livewire.admin.hak-akses.index', [
            'roles' => RolePermissionService::ROLES,
            'modules' => RolePermissionService::MODULES,
            'selectedRoleLabel' => RolePermissionService::ROLES[$this->selectedRole] ?? $this->selectedRole,
        ]);
    }
}
