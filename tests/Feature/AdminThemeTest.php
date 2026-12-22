<?php

namespace Tests\Feature;

use App\Livewire\Admin\TemaWarna\Index as TemaWarnaIndex;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\ThemeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_switch_color_theme_and_it_renders_on_admin_and_login(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        foreach (['tosca', 'biru', 'hijau', 'merah', 'abu'] as $key) {
            $this->assertArrayHasKey($key, ThemeService::themes());
        }

        Livewire::actingAs($admin)
            ->test(TemaWarnaIndex::class)
            ->call('selectTheme', 'tosca')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('tosca', ThemeService::getActiveKey());
        $this->assertTrue(AuditLog::where('action', 'theme.updated')->exists());

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-brand-theme="tosca"', false)
            ->assertSee('--color-primary: #0088cc;', false);

        auth()->logout();

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-brand-theme="tosca"', false)
            ->assertSee('--color-primary: #0088cc;', false);
    }

    public function test_non_admin_cannot_access_tema_warna_module(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);

        $this->actingAs($guru)
            ->get(route('admin.tema-warna'))
            ->assertForbidden();
    }
}
