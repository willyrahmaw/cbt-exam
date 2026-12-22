<?php

namespace Database\Seeders;

use App\Services\RolePermissionService;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(RolePermissionService $service): void
    {
        $service->seedDefaults();

        $totalModules = count(RolePermissionService::MODULES);
        $totalRoles = count(RolePermissionService::ROLES);

        $this->command?->info("Matriks Hak Akses (CRUD) selesai di-seed: {$totalRoles} role × {$totalModules} modul.");
    }
}
