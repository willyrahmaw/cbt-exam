<?php

namespace Tests\Feature;

use App\Livewire\Admin\TahunPelajaran\Index as TahunPelajaranIndex;
use App\Models\AuditLog;
use App\Models\CbtSetting;
use App\Models\TahunPelajaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TahunPelajaranTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_activate_and_deactivate_tahun_pelajaran(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(TahunPelajaranIndex::class)
            ->call('openCreate')
            ->set('nama', '2025/2026')
            ->set('semester', 'Genap')
            ->set('is_active', true)
            ->call('save')
            ->assertHasNoErrors();

        $tp1 = TahunPelajaran::where('nama', '2025/2026')->where('semester', 'Genap')->firstOrFail();
        $this->assertTrue($tp1->is_active);
        $this->assertSame('2025/2026', CbtSetting::get('academic_year'));
        $this->assertSame('Genap', CbtSetting::get('semester'));

        // Tambah TP kedua & aktifkan -> TP pertama otomatis nonaktif
        Livewire::actingAs($admin)
            ->test(TahunPelajaranIndex::class)
            ->call('openCreate')
            ->set('nama', '2026/2027')
            ->set('semester', 'Ganjil')
            ->set('is_active', true)
            ->call('save')
            ->assertHasNoErrors();

        $tp2 = TahunPelajaran::where('nama', '2026/2027')->where('semester', 'Ganjil')->firstOrFail();
        $this->assertFalse($tp1->fresh()->is_active);
        $this->assertTrue($tp2->is_active);
        $this->assertSame('2026/2027', CbtSetting::get('academic_year'));
        $this->assertSame('Ganjil', CbtSetting::get('semester'));
        $this->assertTrue(in_array('2025/2026', CbtSetting::academicYearOptions(), true));

        // Nonaktifkan TP aktif
        Livewire::actingAs($admin)
            ->test(TahunPelajaranIndex::class)
            ->call('deactivate', $tp2->id);
        $this->assertFalse($tp2->fresh()->is_active);
        $this->assertTrue(AuditLog::where('action', 'tahun_pelajaran.deactivated')->exists());

        // Hapus TP nonaktif
        Livewire::actingAs($admin)
            ->test(TahunPelajaranIndex::class)
            ->call('delete', $tp1->id);
        $this->assertDatabaseMissing('tahun_pelajarans', ['id' => $tp1->id]);
    }

    public function test_admin_can_search_and_filter_tahun_pelajaran(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        TahunPelajaran::create(['nama' => '2025/2026', 'semester' => 'Genap', 'is_active' => false]);
        TahunPelajaran::create(['nama' => '2026/2027', 'semester' => 'Ganjil', 'is_active' => true]);

        Livewire::actingAs($admin)
            ->test(TahunPelajaranIndex::class)
            ->set('search', '2025')
            ->assertViewHas('items', fn ($items) => $items->count() === 1 && $items->first()->nama === '2025/2026')
            ->call('resetFilters')
            ->set('filterSemester', 'Ganjil')
            ->assertViewHas('items', fn ($items) => $items->count() === 1 && $items->first()->nama === '2026/2027')
            ->call('resetFilters')
            ->set('filterStatus', 'inactive')
            ->assertViewHas('items', fn ($items) => $items->count() === 1 && $items->first()->nama === '2025/2026');
    }

    public function test_non_admin_cannot_access_tahun_pelajaran_page(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);

        $this->actingAs($guru)
            ->get(route('admin.tahun-pelajaran'))
            ->assertForbidden();
    }
}
