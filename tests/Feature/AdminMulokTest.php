<?php

namespace Tests\Feature;

use App\Livewire\Admin\Mulok\Index as MulokIndex;
use App\Livewire\Admin\Settings\Index as SettingsIndex;
use App\Models\CbtSetting;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminMulokTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed basic subjects
        MataPelajaran::create(['kode' => 'MTK', 'nama' => 'Matematika', 'is_active' => true]);
        MataPelajaran::create(['kode' => 'JAW', 'nama' => 'Basa & Sastra Jawa', 'is_active' => true]);
        MataPelajaran::create(['kode' => 'ARB', 'nama' => 'Bahasa Arab & PAI', 'is_active' => true]);
        MataPelajaran::create(['kode' => 'FRA', 'nama' => 'Bahasa & Sastra Prancis', 'is_active' => true]);
        MataPelajaran::create(['kode' => 'DEU', 'nama' => 'Bahasa & Sastra Jerman', 'is_active' => true]);
        MataPelajaran::create(['kode' => 'JPN', 'nama' => 'Bahasa & Sastra Jepang', 'is_active' => true]);
    }

    public function test_admin_can_access_muatan_lokal_page(): void
    {
        $admin = User::create([
            'name' => 'Admin Utama',
            'email' => 'admin@cbt.com',
            'role' => 'admin',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.mulok'));
        $response->assertStatus(200);
        $response->assertSeeText('Modul Muatan Lokal & Bahasa Asing');
        $response->assertSeeText('Basa & Sastra Jawa');
        $response->assertSeeText('Bahasa & Sastra Prancis');
        $response->assertSeeText('Bahasa & Sastra Jerman');
        $response->assertSeeText('Bahasa & Sastra Jepang');
        $response->assertSeeText('Bahasa Arab & PAI');
    }

    public function test_non_admin_cannot_access_muatan_lokal_page(): void
    {
        $guru = User::create([
            'name' => 'Guru Pengajar',
            'email' => 'guru@cbt.com',
            'role' => 'guru',
            'password' => bcrypt('password123'),
        ]);
        $this->actingAs($guru)->get(route('admin.mulok'))->assertStatus(403);

        $siswa = User::create([
            'name' => 'Siswa Pelajar',
            'email' => 'siswa@cbt.com',
            'role' => 'siswa',
            'password' => bcrypt('password123'),
        ]);
        $this->actingAs($siswa)->get(route('admin.mulok'))->assertStatus(403);
    }

    public function test_admin_can_toggle_mulok_module_off_and_on(): void
    {
        $admin = User::create([
            'name' => 'Admin Utama',
            'email' => 'admin@cbt.com',
            'role' => 'admin',
            'password' => bcrypt('password123'),
        ]);

        $this->assertTrue(MataPelajaran::isModuleEnabled('JPN'));

        // Toggle OFF
        Livewire::actingAs($admin)
            ->test(MulokIndex::class)
            ->call('toggleModule', 'JPN')
            ->assertDispatched('swal:toast');

        $this->assertFalse(MataPelajaran::isModuleEnabled('JPN'));
        $this->assertFalse((bool) CbtSetting::get('mulok_jepang_enabled', true));
        $this->assertFalse((bool) MataPelajaran::where('kode', 'JPN')->value('is_active'));

        // Toggle ON
        Livewire::actingAs($admin)
            ->test(MulokIndex::class)
            ->call('toggleModule', 'JPN')
            ->assertDispatched('swal:toast');

        $this->assertTrue(MataPelajaran::isModuleEnabled('JPN'));
        $this->assertTrue((bool) CbtSetting::get('mulok_jepang_enabled', true));
        $this->assertTrue((bool) MataPelajaran::where('kode', 'JPN')->value('is_active'));
    }

    public function test_admin_can_enable_all_and_disable_all_mulok_modules(): void
    {
        $admin = User::create([
            'name' => 'Admin Utama',
            'email' => 'admin@cbt.com',
            'role' => 'admin',
            'password' => bcrypt('password123'),
        ]);

        // Disable all
        Livewire::actingAs($admin)
            ->test(MulokIndex::class)
            ->call('disableAll')
            ->assertDispatched('swal:alert');

        $codes = ['JAW', 'ARB', 'FRA', 'DEU', 'JPN'];
        foreach ($codes as $code) {
            $this->assertFalse(MataPelajaran::isModuleEnabled($code), "Module {$code} should be disabled.");
        }

        // Enable all
        Livewire::actingAs($admin)
            ->test(MulokIndex::class)
            ->call('enableAll')
            ->assertDispatched('swal:alert');

        foreach ($codes as $code) {
            $this->assertTrue(MataPelajaran::isModuleEnabled($code), "Module {$code} should be enabled.");
        }
    }

    public function test_settings_index_component_syncs_mulok_settings(): void
    {
        $admin = User::create([
            'name' => 'Admin Utama',
            'email' => 'admin@cbt.com',
            'role' => 'admin',
            'password' => bcrypt('password123'),
        ]);

        Livewire::actingAs($admin)
            ->test(SettingsIndex::class)
            ->set('mulok_jawa_enabled', false)
            ->set('mulok_jepang_enabled', false)
            ->call('saveSettings')
            ->assertDispatched('swal:alert');

        $this->assertFalse(MataPelajaran::isModuleEnabled('JAW'));
        $this->assertFalse(MataPelajaran::isModuleEnabled('JPN'));
        $this->assertTrue(MataPelajaran::isModuleEnabled('DEU'));
    }
}
