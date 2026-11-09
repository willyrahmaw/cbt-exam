<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_404_error_page_renders_with_custom_template(): void
    {
        $response = $this->get('/halaman-yang-pasti-tidak-ada-123456');
        $response->assertStatus(404);
        $response->assertSee('Halaman Portal CBT Tidak Ditemukan');
        $response->assertSee('404');
        $response->assertSee('CBT System');
    }

    public function test_403_error_view_renders_correctly(): void
    {
        $siswa = User::factory()->create(['role' => 'siswa', 'is_active' => true]);

        // Siswa mencoba akses area admin
        $this->actingAs($siswa);
        $response = $this->get('/admin/dashboard');
        $response->assertStatus(403);
        $response->assertSee('Akses Ditolak');
        $response->assertSee('403');
    }

    public function test_error_views_can_be_rendered(): void
    {
        $view404 = view('errors.404')->render();
        $this->assertStringContainsString('404', $view404);
        $this->assertStringContainsString('Halaman Portal CBT Tidak Ditemukan', $view404);

        $view403 = view('errors.403')->render();
        $this->assertStringContainsString('403', $view403);
        $this->assertStringContainsString('Akses', $view403);

        $view419 = view('errors.419')->render();
        $this->assertStringContainsString('419', $view419);
        $this->assertStringContainsString('Sesi Halaman CBT', $view419);

        $view500 = view('errors.500')->render();
        $this->assertStringContainsString('500', $view500);
        $this->assertStringContainsString('Kendala pada Mesin Server', $view500);

        $view503 = view('errors.503')->render();
        $this->assertStringContainsString('503', $view503);
        $this->assertStringContainsString('Sistem CBT Sedang Ditingkatkan', $view503);

        $view401 = view('errors.401')->render();
        $this->assertStringContainsString('401', $view401);
        $this->assertStringContainsString('Autentikasi Akun Diperlukan', $view401);

        $view429 = view('errors.429')->render();
        $this->assertStringContainsString('429', $view429);
        $this->assertStringContainsString('Terlalu Banyak Permintaan Akses', $view429);
    }
}
