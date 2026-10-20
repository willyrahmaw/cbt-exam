<?php

namespace Tests\Feature;

use App\Livewire\Admin\Settings\Index as SettingsIndex;
use App\Livewire\Admin\Users\Index;
use App\Models\CbtSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_cbt_settings_page(): void
    {
        $admin = User::create([
            'name' => 'Admin Utama',
            'email' => 'admin@cbt.com',
            'role' => 'admin',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.settings'));
        $response->assertStatus(200);
        $response->assertSeeText('Pengaturan Sistem CBT');
        $response->assertSeeText('Identitas Institusi & Tahun Ajaran');
        $response->assertSeeText('Kebijakan Pengawasan & Anti-Cheat Browser');
    }

    public function test_guru_and_siswa_cannot_access_cbt_settings_page(): void
    {
        $guru = User::create([
            'name' => 'Guru Pengajar',
            'email' => 'guru@cbt.com',
            'role' => 'guru',
            'password' => bcrypt('password123'),
        ]);

        $this->actingAs($guru)->get(route('admin.settings'))->assertStatus(403);

        $siswa = User::create([
            'name' => 'Siswa Pelajar',
            'email' => 'siswa@cbt.com',
            'role' => 'siswa',
            'password' => bcrypt('password123'),
        ]);

        $this->actingAs($siswa)->get(route('admin.settings'))->assertStatus(403);
    }

    public function test_admin_can_save_cbt_settings(): void
    {
        $admin = User::create([
            'name' => 'Admin Utama',
            'email' => 'admin@cbt.com',
            'role' => 'admin',
            'password' => bcrypt('password123'),
        ]);

        Livewire::actingAs($admin)
            ->test(SettingsIndex::class)
            ->set('school_name', 'SMA Negeri 1 Terpadu')
            ->set('academic_year', '2027/2028')
            ->set('semester', 'Genap')
            ->set('headmaster_name', 'Budi Utomo, M.Pd.')
            ->set('timezone', 'Asia/Jayapura')
            ->set('default_password', 'cbt2026unggul')
            ->set('enable_anti_cheat', true)
            ->set('auto_fullscreen', true)
            ->set('max_violation_count', 4)
            ->set('token_lifetime_minutes', 90)
            ->call('saveSettings')
            ->assertDispatched('swal:alert');

        $this->assertEquals('SMA Negeri 1 Terpadu', CbtSetting::get('school_name'));
        $this->assertEquals('2027/2028', CbtSetting::get('academic_year'));
        $this->assertEquals('Genap', CbtSetting::get('semester'));
        $this->assertEquals('Budi Utomo, M.Pd.', CbtSetting::get('headmaster_name'));
        $this->assertEquals('Asia/Jayapura', CbtSetting::get('timezone'));
        $this->assertEquals('Asia/Jayapura', config('app.timezone'));
        $this->assertEquals('cbt2026unggul', CbtSetting::get('default_password'));
        $this->assertTrue(CbtSetting::get('enable_anti_cheat'));
        $this->assertTrue(CbtSetting::get('auto_fullscreen'));
        $this->assertEquals(4, CbtSetting::get('max_violation_count'));
        $this->assertEquals(90, CbtSetting::get('token_lifetime_minutes'));
    }

    public function test_admin_can_reset_user_password_with_one_click(): void
    {
        $admin = User::create([
            'name' => 'Admin Utama',
            'email' => 'admin@cbt.com',
            'role' => 'admin',
            'password' => bcrypt('password123'),
        ]);

        $siswa = User::create([
            'name' => 'Siswa Pelupa',
            'email' => 'siswa.pelupa@cbt.com',
            'role' => 'siswa',
            'password' => bcrypt('passwordlama_sulit_diingat'),
        ]);

        // Atur default password di pengaturan CBT
        CbtSetting::set('default_password', 'rahasia123', 'auth', 'string');

        // Admin melakukan reset password 1-klik
        Livewire::actingAs($admin)
            ->test(Index::class)
            ->call('resetPassword', $siswa->id)
            ->assertDispatched('swal:alert');

        // Verifikasi password siswa berubah ke password default dari pengaturan
        $siswa->refresh();
        $this->assertTrue(Hash::check('rahasia123', $siswa->password));
    }
}
