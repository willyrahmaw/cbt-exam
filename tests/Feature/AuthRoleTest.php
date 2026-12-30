<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class AuthRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_successfully(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSeeText('CBT System');
        $response->assertSee('Email atau Nomor Induk');
    }

    public function test_admin_can_login_and_is_redirected_to_admin_dashboard(): void
    {
        $admin = User::create([
            'name' => 'Admin Utama',
            'email' => 'admin@cbt.com',
            'role' => 'admin',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);

        Livewire::test(Login::class)
            ->set('login', 'admin@cbt.com')
            ->set('password', 'password123')
            ->call('authenticate')
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_guru_can_login_with_nomor_induk_nip(): void
    {
        $guru = User::create([
            'name' => 'Guru Matematika',
            'email' => 'guru@cbt.com',
            'nomor_induk' => '198501012010011001',
            'role' => 'guru',
            'password' => bcrypt('guru12345'),
            'is_active' => true,
        ]);

        Livewire::test(Login::class)
            ->set('login', '198501012010011001')
            ->set('password', 'guru12345')
            ->call('authenticate')
            ->assertRedirect(route('guru.dashboard'));

        $this->assertAuthenticatedAs($guru);
    }

    public function test_siswa_can_login_and_is_redirected_to_siswa_dashboard(): void
    {
        $siswa = User::create([
            'name' => 'Siswa Pintar',
            'email' => 'siswa@cbt.com',
            'nomor_induk' => '0054321987',
            'role' => 'siswa',
            'password' => bcrypt('siswa12345'),
            'is_active' => true,
        ]);

        Livewire::test(Login::class)
            ->set('login', 'siswa@cbt.com')
            ->set('password', 'siswa12345')
            ->call('authenticate')
            ->assertRedirect(route('siswa.dashboard'));

        $this->assertAuthenticatedAs($siswa);
    }

    public function test_siswa_can_login_using_nomor_induk_as_both_username_and_password_from_printed_card(): void
    {
        $siswa = User::create([
            'name' => 'Sangkuriang',
            'email' => 'siswa1@cbt.com',
            'nomor_induk' => '0012345671',
            'role' => 'siswa',
            'password' => bcrypt('password'), // Awalnya di-seed 'password'
            'is_active' => true,
        ]);

        // Siswa menggunakan username (NISN) dan password (NISN) sesuai yang tertera pada kartu peserta
        Livewire::test(Login::class)
            ->set('login', '0012345671')
            ->set('password', '0012345671')
            ->call('authenticate')
            ->assertRedirect(route('siswa.dashboard'));

        $this->assertAuthenticatedAs($siswa);
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::create([
            'name' => 'Siswa Nonaktif',
            'email' => 'nonaktif@cbt.com',
            'role' => 'siswa',
            'password' => bcrypt('password123'),
            'is_active' => false,
        ]);

        Livewire::test(Login::class)
            ->set('login', 'nonaktif@cbt.com')
            ->set('password', 'password123')
            ->call('authenticate')
            ->assertHasErrors(['login']);

        $this->assertGuest();
    }

    public function test_role_authorization_and_cross_access_is_forbidden(): void
    {
        $admin = User::create([
            'name' => 'Admin CBT',
            'email' => 'admin@cbt.com',
            'role' => 'admin',
            'password' => bcrypt('password'),
        ]);

        $guru = User::create([
            'name' => 'Guru CBT',
            'email' => 'guru@cbt.com',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);

        $siswa = User::create([
            'name' => 'Siswa CBT',
            'email' => 'siswa@cbt.com',
            'role' => 'siswa',
            'password' => bcrypt('password'),
        ]);

        // 1. Admin access (Super Admin dapat mengakses semua portal non-siswa)
        $this->actingAs($admin)->get('/admin/dashboard')->assertStatus(200);
        $this->actingAs($admin)->get('/guru/dashboard')->assertStatus(200);
        $this->actingAs($admin)->get('/siswa/dashboard')->assertStatus(403);

        // 2. Guru access
        $this->actingAs($guru)->get('/guru/dashboard')->assertStatus(200);
        $this->actingAs($guru)->get('/admin/dashboard')->assertStatus(403);
        $this->actingAs($guru)->get('/siswa/dashboard')->assertStatus(403);

        // 3. Siswa access
        $this->actingAs($siswa)->get('/siswa/dashboard')->assertStatus(200);
        $this->actingAs($siswa)->get('/admin/dashboard')->assertStatus(403);
        $this->actingAs($siswa)->get('/guru/dashboard')->assertStatus(403);
    }

    public function test_login_rate_limiting_triggers_after_repeated_failures(): void
    {
        RateLimiter::clear('test@cbt.com|127.0.0.1');

        User::create([
            'name' => 'Test User',
            'email' => 'test@cbt.com',
            'role' => 'siswa',
            'password' => bcrypt('correct-password'),
        ]);

        // Kirim password salah 5 kali berturut-turut
        for ($i = 0; $i < 5; $i++) {
            Livewire::test(Login::class)
                ->set('login', 'test@cbt.com')
                ->set('password', 'wrong-password')
                ->call('authenticate')
                ->assertHasErrors(['password']);
        }

        // Percobaan ke-6 harus memicu error rate limit
        Livewire::test(Login::class)
            ->set('login', 'test@cbt.com')
            ->set('password', 'wrong-password')
            ->call('authenticate')
            ->assertHasErrors(['login']);
    }

    public function test_quick_login_works_for_admin_guru_and_siswa(): void
    {
        $admin = User::create([
            'name' => 'Admin Cepat',
            'email' => 'admin.cepat@cbt.com',
            'role' => 'admin',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $guru = User::create([
            'name' => 'Guru Cepat',
            'email' => 'guru.cepat@cbt.com',
            'role' => 'guru',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        $siswa = User::create([
            'name' => 'Siswa Cepat',
            'email' => 'siswa.cepat@cbt.com',
            'role' => 'siswa',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        // Quick login Admin
        Livewire::test(Login::class)
            ->call('quickLogin', $admin->id)
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);

        // Quick login Guru
        Livewire::test(Login::class)
            ->call('quickLogin', $guru->id)
            ->assertRedirect(route('guru.dashboard'));
        $this->assertAuthenticatedAs($guru);

        // Quick login Siswa
        Livewire::test(Login::class)
            ->call('quickLogin', $siswa->id)
            ->assertRedirect(route('siswa.dashboard'));
        $this->assertAuthenticatedAs($siswa);
    }

    public function test_quick_login_fails_for_inactive_user(): void
    {
        $inactive = User::create([
            'name' => 'User Nonaktif',
            'email' => 'user.nonaktif@cbt.com',
            'role' => 'siswa',
            'password' => bcrypt('password'),
            'is_active' => false,
        ]);

        Livewire::test(Login::class)
            ->call('quickLogin', $inactive->id)
            ->assertDispatched('swal:alert');

        $this->assertGuest();
    }

    public function test_fill_credentials_populates_login_properties(): void
    {
        Livewire::test(Login::class)
            ->call('fillCredentials', 'testuser@cbt.com', 'password123')
            ->assertSet('login', 'testuser@cbt.com')
            ->assertSet('password', 'password123')
            ->assertDispatched('scroll-to-top');
    }

    public function test_user_list_filtering_and_search_on_login_page(): void
    {
        User::create([
            'name' => 'Guru Biologi Super',
            'email' => 'guru.bio@cbt.com',
            'role' => 'guru',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Siswa Astronomi',
            'email' => 'siswa.astro@cbt.com',
            'role' => 'siswa',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        Livewire::test(Login::class)
            ->set('userRoleFilter', 'guru')
            ->assertSee('Guru Biologi Super')
            ->assertDontSee('Siswa Astronomi')
            ->set('userRoleFilter', 'siswa')
            ->assertSee('Siswa Astronomi')
            ->assertDontSee('Guru Biologi Super')
            ->set('userSearch', 'Biologi')
            ->set('userRoleFilter', 'all')
            ->assertSee('Guru Biologi Super')
            ->assertDontSee('Siswa Astronomi');
    }

    public function test_switching_from_admin_to_guru_clears_intended_url_and_sets_no_store_cache_headers(): void
    {
        $guru = User::create([
            'name' => 'Guru Switch',
            'email' => 'guru.switch@cbt.com',
            'role' => 'guru',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);

        // Simulasikan url.intended tertinggal di session (misal bekas halaman admin)
        session(['url.intended' => route('admin.users')]);

        Livewire::test(Login::class)
            ->set('login', 'guru.switch@cbt.com')
            ->set('password', 'password')
            ->call('authenticate')
            ->assertRedirect(route('guru.dashboard'));

        $this->actingAs($guru)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertHeader('Pragma', 'no-cache');
    }

    public function test_login_logout_login_across_roles_including_guru_bk_and_kesiswaan_never_hits_stale_session_403(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin.flow@cbt.com',
            'role' => 'admin',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $guruBk = User::factory()->create([
            'email' => 'bk.flow@cbt.com',
            'role' => 'guru',
            'is_bk' => true,
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        $kesiswaan = User::factory()->create([
            'email' => 'kesiswaan.flow@cbt.com',
            'role' => 'kesiswaan',
            'password' => bcrypt('password'),
            'is_active' => true,
        ]);
        Kelas::create(['nama' => 'VII-A', 'tingkat' => 7]);

        // 1. Halaman guest /login juga wajib no-store & anti-cache LiteSpeed
        $this->get(route('login'))
            ->assertOk()
            ->assertHeader('Pragma', 'no-cache')
            ->assertHeader('X-LiteSpeed-Cache-Control', 'no-cache, no-store');

        // 2. Login Admin -> Logout -> Login Guru BK (menyatu di portal Guru /guru/dashboard & /guru/bk)
        Livewire::test(Login::class)
            ->set('login', $admin->email)
            ->set('password', 'password')
            ->call('authenticate')
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);

        $this->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertHeader('X-LiteSpeed-Cache-Control', 'no-cache, no-store');
        $this->assertGuest();

        Livewire::test(Login::class)
            ->set('login', $guruBk->email)
            ->set('password', 'password')
            ->call('authenticate')
            ->assertRedirect(route('guru.dashboard'));
        $this->assertAuthenticatedAs($guruBk);
        $this->get(route('guru.bk'))->assertOk();

        // 3. Simulasi multi-tab / bfcache: sesi masih login sebagai Guru BK, lalu langsung login sebagai Kesiswaan tanpa klik logout
        session(['url.intended' => route('admin.users')]);
        Livewire::test(Login::class)
            ->set('login', $kesiswaan->email)
            ->set('password', 'password')
            ->call('authenticate')
            ->assertRedirect(route('kesiswaan.rekap-absen'));
        $this->assertAuthenticatedAs($kesiswaan);
        $this->assertNull(session('url.intended'));
        $this->get(route('kesiswaan.rekap-absen'))->assertOk();

        // 4. POST /logout saat sesi sudah kedaluwarsa (guest) tetap bersih ke /login tanpa menyisakan url.intended
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertNull(session('url.intended'));
    }
}
