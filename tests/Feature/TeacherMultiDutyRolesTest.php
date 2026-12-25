<?php

namespace Tests\Feature;

use App\Livewire\Admin\GuruMapel\Index as GuruMapelIndex;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TeacherMultiDutyRolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_assign_and_revoke_structural_duties_from_penugasan_guru(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $guru = User::factory()->create(['role' => 'guru', 'name' => 'Pak Budi', 'is_active' => true]);

        $this->actingAs($admin);

        Livewire::test(GuruMapelIndex::class)
            ->set('quickDutyGuruId', $guru->id)
            ->set('quickDutyKey', 'is_waka_akademik')
            ->call('assignStructuralDuty');

        $guru->refresh();
        $this->assertTrue($guru->is_waka_akademik);
        $this->assertTrue($guru->isWakaAkademik());
        $this->assertContains('waka_akademik', $guru->effectiveRoleKeys());
        $this->assertContains('Waka Akademik', $guru->structuralDutyLabels());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'duty.tugas_tambahan_assigned',
            'target_id' => $guru->id,
        ]);

        Livewire::test(GuruMapelIndex::class)
            ->call('revokeStructuralDuty', $guru->id, 'is_waka_akademik');

        $guru->refresh();
        $this->assertFalse($guru->is_waka_akademik);
        $this->assertFalse($guru->isWakaAkademik());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'duty.tugas_tambahan_revoked',
            'target_id' => $guru->id,
        ]);
    }

    public function test_guru_with_waka_akademik_duty_can_access_both_guru_and_waka_portals(): void
    {
        Kelas::create(['nama' => 'X MIPA 1', 'tingkat' => '10']);

        $guruWaka = User::factory()->create([
            'role' => 'guru',
            'is_active' => true,
            'is_waka_akademik' => true,
        ]);

        $this->actingAs($guruWaka)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSee('Portal Waka Akademik');

        $this->actingAs($guruWaka)
            ->get(route('waka.dashboard'))
            ->assertOk();

        $this->actingAs($guruWaka)
            ->get(route('waka.kunci-nilai'))
            ->assertOk();
    }

    public function test_guru_with_waka_kesiswaan_duty_can_access_kesiswaan_and_regular_guru_is_blocked(): void
    {
        Kelas::create(['nama' => 'X MIPA 1', 'tingkat' => '10']);

        $guruKesiswaan = User::factory()->create([
            'role' => 'guru',
            'is_active' => true,
            'is_waka_kesiswaan' => true,
        ]);

        $regularGuru = User::factory()->create([
            'role' => 'guru',
            'is_active' => true,
        ]);

        $this->actingAs($guruKesiswaan)
            ->get(route('kesiswaan.rekap-absen'))
            ->assertOk();

        $this->actingAs($guruKesiswaan)
            ->get(route('kesiswaan.catatan-bk'))
            ->assertOk();

        $this->actingAs($regularGuru)
            ->get(route('waka.dashboard'))
            ->assertForbidden();

        $this->actingAs($regularGuru)
            ->get(route('kesiswaan.rekap-absen'))
            ->assertForbidden();
    }
}
