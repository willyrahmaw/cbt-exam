<?php

namespace Tests\Feature;

use App\Livewire\Profile\Index as ProfileIndex;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_profile_page(): void
    {
        $admin = User::create([
            'name' => 'Admin Penguji',
            'email' => 'admin.test@cbt.com',
            'role' => 'admin',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.profile'));
        $response->assertStatus(200);
        $response->assertSee('Admin Penguji');
        $response->assertSee('admin.test@cbt.com');
    }

    public function test_guru_can_access_profile_page(): void
    {
        $guru = User::create([
            'name' => 'Guru Pengajar',
            'email' => 'guru.test@cbt.com',
            'role' => 'guru',
            'nomor_induk' => '198501012010011001',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->actingAs($guru)->get(route('guru.profile'));
        $response->assertStatus(200);
        $response->assertSee('Guru Pengajar');
        $response->assertSee('198501012010011001');
    }

    public function test_siswa_can_access_profile_page(): void
    {
        $siswa = User::create([
            'name' => 'Siswa Belajar',
            'email' => 'siswa.test@cbt.com',
            'role' => 'siswa',
            'nomor_induk' => '0098765432',
            'password' => bcrypt('password123'),
        ]);

        $response = $this->actingAs($siswa)->get(route('siswa.profile'));
        $response->assertStatus(200);
        $response->assertSee('Siswa Belajar');
        $response->assertSee('0098765432');
    }

    public function test_user_can_update_profile_info(): void
    {
        $user = User::create([
            'name' => 'Nama Lama',
            'email' => 'lama@cbt.com',
            'role' => 'guru',
            'password' => bcrypt('password123'),
        ]);

        Livewire::actingAs($user)
            ->test(ProfileIndex::class)
            ->set('name', 'Nama Baru Terverifikasi')
            ->set('email', 'baru@cbt.com')
            ->set('telepon', '081234567899')
            ->call('updateProfile')
            ->assertDispatched('swal:alert');

        $user->refresh();
        $this->assertEquals('Nama Baru Terverifikasi', $user->name);
        $this->assertEquals('baru@cbt.com', $user->email);
        $this->assertEquals('081234567899', $user->telepon);
    }

    public function test_user_can_update_password_with_correct_current_password(): void
    {
        $user = User::create([
            'name' => 'Test Ganti Sandi',
            'email' => 'sandi@cbt.com',
            'role' => 'siswa',
            'password' => Hash::make('password_lama'),
        ]);

        Livewire::actingAs($user)
            ->test(ProfileIndex::class)
            ->set('current_password', 'password_lama')
            ->set('password', 'password_baru123')
            ->set('password_confirmation', 'password_baru123')
            ->call('updatePassword')
            ->assertDispatched('swal:alert');

        $user->refresh();
        $this->assertTrue(Hash::check('password_baru123', $user->password));
    }

    public function test_user_fails_to_update_password_with_wrong_current_password(): void
    {
        $user = User::create([
            'name' => 'Test Sandi Salah',
            'email' => 'sandisalah@cbt.com',
            'role' => 'admin',
            'password' => Hash::make('password_asli'),
        ]);

        Livewire::actingAs($user)
            ->test(ProfileIndex::class)
            ->set('current_password', 'password_salah')
            ->set('password', 'password_baru123')
            ->set('password_confirmation', 'password_baru123')
            ->call('updatePassword')
            ->assertHasErrors(['current_password']);

        $user->refresh();
        $this->assertTrue(Hash::check('password_asli', $user->password));
    }
}
