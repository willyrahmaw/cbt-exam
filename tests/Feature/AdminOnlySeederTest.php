<?php

namespace Tests\Feature;

use App\Models\CbtSetting;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\User;
use Database\Seeders\AdminOnlySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOnlySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_only_seeder_seeds_only_admin_and_default_settings(): void
    {
        $this->seed(AdminOnlySeeder::class);
        $this->seed(AdminOnlySeeder::class); // Idempoten saat dijalankan ulang

        $this->assertSame(1, User::count());
        $this->assertSame(0, Kelas::count());
        $this->assertSame(0, MataPelajaran::count());
        $this->assertSame(0, Soal::count());
        $this->assertSame(0, Ujian::count());

        $admin = User::where('email', 'admin@cbt.com')->firstOrFail();
        $this->assertSame('admin', $admin->role);
        $this->assertTrue((bool) $admin->is_active);
        $this->assertSame('Asia/Jakarta', CbtSetting::get('timezone'));

        // Pastikan pengaturan sekolah yang sudah diubah admin tidak tertimpa saat seeder dijalankan ulang
        CbtSetting::set('school_name', 'SMA Negeri Nusantara', 'school', 'string');
        $this->seed(AdminOnlySeeder::class);
        $this->assertSame('SMA Negeri Nusantara', CbtSetting::get('school_name'));

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk();
    }
}
