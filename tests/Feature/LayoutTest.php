<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_layout_renders_with_categorized_sidebar_and_navbar(): void
    {
        $admin = User::create([
            'name' => 'Bapak Administrator',
            'email' => 'admin@cbt.com',
            'role' => 'admin',
            'password' => bcrypt('password'),
        ]);

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertStatus(200);
        $response->assertSee('CBT ADMIN');
        $response->assertSee('SMA Negeri 1 CBT Unggulan');
        $response->assertSee('Tahun Ajaran 2026/2027');
        $response->assertSee('Menu Utama');
        $response->assertSee('Master Data');
        $response->assertSee('Monitoring');
        $response->assertSee('Bapak Administrator');
        $response->assertSee('Keluar (Logout)');
    }

    public function test_guru_layout_renders_with_categorized_sidebar_and_navbar(): void
    {
        $guru = User::create([
            'name' => 'Ibu Guru Fisika',
            'email' => 'guru@cbt.com',
            'role' => 'guru',
            'nomor_induk' => 'NIP19890101',
            'password' => bcrypt('password'),
        ]);

        $response = $this->actingAs($guru)->get('/guru/dashboard');

        $response->assertStatus(200);
        $response->assertSee('CBT GURU');
        $response->assertSee('SMA Negeri 1 CBT Unggulan');
        $response->assertSee('Tahun Ajaran 2026/2027');
        $response->assertSee('Menu Utama');
        $response->assertSee('Bank Soal');
        $response->assertSee('Ujian');
        $response->assertSee('Ibu Guru Fisika');
        $response->assertSee('NIP19890101');
        $response->assertSee('Keluar (Logout)');
    }

    public function test_siswa_layout_renders_with_categorized_sidebar_and_navbar(): void
    {
        $kelas = Kelas::create(['nama' => 'X IPA 1']);
        $siswa = User::create([
            'name' => 'Ahmad Siswa',
            'email' => 'ahmad@cbt.com',
            'role' => 'siswa',
            'nomor_induk' => 'NISN998877',
            'kelas_id' => $kelas->id,
            'password' => bcrypt('password'),
        ]);

        $response = $this->actingAs($siswa)->get('/siswa/dashboard');

        $response->assertStatus(200);
        $response->assertSee('CBT SISWA');
        $response->assertSee('SMA Negeri 1 CBT Unggulan');
        $response->assertSee('Tahun Ajaran 2026/2027');
        $response->assertSee('Menu Utama');
        $response->assertSee('Ujian');
        $response->assertSee('Tata Tertib');
        $response->assertSee('Ahmad Siswa');
        $response->assertSee('NISN998877');
        $response->assertSee('Keluar (Logout)');
    }

    public function test_all_sidebar_menus_are_clickable_without_dead_hash_links(): void
    {
        $admin = User::create([
            'name' => 'Admin Utama',
            'email' => 'admin@test.com',
            'role' => 'admin',
            'password' => bcrypt('password'),
        ]);

        $kelas = Kelas::create(['nama' => 'X MIPA 1']);
        $siswa = User::create([
            'name' => 'Siswa Utama',
            'email' => 'siswa@test.com',
            'nomor_induk' => 'NISN1122',
            'role' => 'siswa',
            'kelas_id' => $kelas->id,
            'password' => bcrypt('password'),
        ]);

        // Verifikasi tidak ada lagi href="#" di sidebar admin
        $adminRes = $this->actingAs($admin)->get('/admin/dashboard');
        $adminRes->assertStatus(200);
        $adminRes->assertDontSee('href="#"', false);

        // Verifikasi seluruh rute menu admin bisa diakses langsung
        $this->actingAs($admin)->get(route('admin.monitoring'))->assertStatus(200)->assertSee('Monitoring Pelaksanaan Ujian');
        $this->actingAs($admin)->get(route('admin.rekap'))->assertStatus(200)->assertSee('Statistik & Rekapitulasi');
        $this->actingAs($admin)->get(route('admin.naik-kelas'))->assertStatus(200)->assertSee('Kenaikan Kelas');

        // Verifikasi tidak ada lagi href="#" di sidebar siswa
        $siswaRes = $this->actingAs($siswa)->get('/siswa/dashboard');
        $siswaRes->assertStatus(200);
        $siswaRes->assertDontSee('href="#"', false);

        // Verifikasi rute menu siswa bisa diakses langsung
        $this->actingAs($siswa)->get(route('siswa.ujian.index', ['tab' => 'riwayat']))->assertStatus(200)->assertSee('Riwayat & Hasil');
        $this->actingAs($siswa)->get(route('siswa.tata-tertib'))->assertStatus(200)->assertSee('Tata Tertib');
    }

    public function test_navbar_renders_dark_mode_toggle_button(): void
    {
        $admin = User::create([
            'name' => 'Admin Utama',
            'email' => 'admin@test.com',
            'role' => 'admin',
            'password' => bcrypt('password'),
        ]);

        $response = $this->actingAs($admin)->get('/admin/dashboard');
        $response->assertStatus(200);
        $response->assertSee('aria-label="Toggle Dark Mode"', false);
        $response->assertSee('toggleDark()', false);
    }

    public function test_layout_renders_ui_customizer_for_floating_and_docked_sidebar(): void
    {
        $guru = User::create([
            'name' => 'Guru Customizer',
            'email' => 'customizer@test.com',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);

        $response = $this->actingAs($guru)->get('/guru/dashboard');
        $response->assertStatus(200);
        $response->assertSee('aria-label="Kustomisasi Tampilan"', false);
        $response->assertSee('cbtLayoutShell()', false);
        $response->assertSee('Kustomisasi Tampilan');
        $response->assertSee("setSidebarMode('floating')", false);
        $response->assertSee("setSidebarMode('docked')", false);
        $response->assertSee("setRadiusMode('sharp')", false);
        $response->assertSee("setRadiusMode('smooth')", false);
        $response->assertSee('data-radius-mode', false);
        $response->assertSee('Tetap (Docked)');
        $response->assertSee('aria-label="Breadcrumb"', false);

        // Verifikasi breadcrumb sub-halaman guru
        $this->actingAs($guru)
            ->get(route('guru.soal.create'))
            ->assertStatus(200)
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertSee('Buat Soal Baru');
    }
}
