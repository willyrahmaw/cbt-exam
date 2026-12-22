<?php

namespace Tests\Feature;

use App\Livewire\Admin\TampilanLogin\Index as TampilanLoginIndex;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminLoginAppearanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_customize_login_header_and_looping_text_background(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(TampilanLoginIndex::class)
            ->set('show_school_header', true)
            ->set('school_name', 'SMP Negeri 2 Wonosari')
            ->set('school_address', 'Jl. Baron KM 2, Wonosari, Gunungkidul')
            ->set('bg_mode', 'text')
            ->set('bg_text', 'UJIAN CBT RESMI')
            ->set('bg_text_color', '#475569')
            ->set('bg_color', '#e2e8f0')
            ->set('bg_opacity', 30)
            ->set('bg_text_size', 24)
            ->set('bg_text_rotate', -25)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(AuditLog::where('action', 'login.appearance_updated')->exists());

        auth()->logout();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('SMP Negeri 2 Wonosari')
            ->assertSee('Jl. Baron KM 2, Wonosari, Gunungkidul')
            ->assertSee('UJIAN CBT RESMI')
            ->assertSee('transform: rotate(-25deg);', false);
    }

    public function test_admin_can_upload_custom_login_logo_cover_and_background_image(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(TampilanLoginIndex::class)
            ->set('bg_mode', 'image')
            ->set('logoUpload', UploadedFile::fake()->image('logo.png', 200, 200))
            ->set('coverUpload', UploadedFile::fake()->image('cover.jpg', 800, 600))
            ->set('bgImageUpload', UploadedFile::fake()->image('bg.jpg', 1200, 800))
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNotEmpty(Storage::disk('public')->allFiles('login_branding'));
        $this->assertCount(3, Storage::disk('public')->allFiles('login_branding'));
    }

    public function test_non_admin_cannot_access_tampilan_login_module(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);

        $this->actingAs($guru)
            ->get(route('admin.tampilan-login'))
            ->assertForbidden();
    }
}
