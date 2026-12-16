<?php

namespace Tests\Feature;

use App\Livewire\Admin\Users\Index as AdminUsersIndex;
use App\Livewire\Auth\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class StudentSingleSessionLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_cannot_login_from_another_device_before_logout(): void
    {
        $student = User::factory()->create([
            'role' => 'siswa',
            'email' => 'siswa1@cbt.com',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        // 1. Login dari perangkat pertama
        Livewire::test(Login::class)
            ->set('login', 'siswa1@cbt.com')
            ->set('password', 'password')
            ->call('authenticate')
            ->assertRedirect(route('siswa.dashboard'));

        $student->refresh();
        $this->assertNotNull($student->active_session_id);

        // Simulasikan perangkat kedua dengan session berbeda (tanpa logout dari perangkat pertama)
        Auth::logout();
        // Kembalikan active_session_id perangkat pertama (karena Auth::logout test lokal memicu event Logout)
        $student->forceFill([
            'active_session_id' => 'device-1-session-id',
            'last_seen_at' => now(),
        ])->saveQuietly();
        $this->app['session']->setId('device-2-session-id');

        // 2. Percobaan login di perangkat kedua ditolak selama sesi perangkat pertama masih aktif
        Livewire::test(Login::class)
            ->set('login', 'siswa1@cbt.com')
            ->set('password', 'password')
            ->call('authenticate')
            ->assertHasErrors('login');

        $this->assertGuest();

        // 3. Setelah Admin melepas kunci sesi login, siswa dapat login kembali
        $admin = User::factory()->create(['role' => 'admin']);
        Livewire::actingAs($admin)
            ->test(AdminUsersIndex::class)
            ->call('resetLoginSession', $student->id)
            ->assertDispatched('swal:alert');

        $this->assertNull($student->fresh()->active_session_id);

        Auth::logout();
        Livewire::test(Login::class)
            ->set('login', 'siswa1@cbt.com')
            ->set('password', 'password')
            ->call('authenticate')
            ->assertRedirect(route('siswa.dashboard'));
    }

    public function test_student_logout_clears_active_session_so_they_can_login_again(): void
    {
        $student = User::factory()->create([
            'role' => 'siswa',
            'email' => 'siswa2@cbt.com',
            'password' => Hash::make('password'),
            'active_session_id' => 'old-session-id',
            'last_seen_at' => now(),
            'is_active' => true,
        ]);

        $this->actingAs($student)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertNull($student->fresh()->active_session_id);

        Livewire::test(Login::class)
            ->set('login', 'siswa2@cbt.com')
            ->set('password', 'password')
            ->call('authenticate')
            ->assertRedirect(route('siswa.dashboard'));
    }
}
