<?php

namespace Tests\Feature;

use App\Livewire\Admin\Monitoring\Index as AdminMonitoringIndex;
use App\Livewire\Admin\Settings\Index as AdminSettingsIndex;
use App\Livewire\Auth\Login;
use App\Models\CbtSetting;
use App\Models\ExamActivityLog;
use App\Models\ExamAttempt;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Ujian;
use App\Models\User;
use App\Services\ProctorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DeviceBindingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_toggle_device_binding_setting(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(AdminSettingsIndex::class)
            ->set('enable_device_binding', false)
            ->call('saveSettings')
            ->assertHasNoErrors();

        $this->assertFalse((bool) CbtSetting::get('enable_device_binding'));

        Livewire::actingAs($admin)
            ->test(AdminSettingsIndex::class)
            ->set('enable_device_binding', true)
            ->call('saveSettings')
            ->assertHasNoErrors();

        $this->assertTrue((bool) CbtSetting::get('enable_device_binding'));
    }

    public function test_allow_device_switch_clears_session_and_device_id_without_losing_attempt(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $guru = User::factory()->create(['role' => 'guru']);
        $kelas = Kelas::create(['nama' => 'X IPA 1', 'tingkat' => '10']);
        $mapel = MataPelajaran::create(['kode' => 'MTK', 'nama' => 'Matematika', 'is_active' => true]);
        $siswa = User::factory()->create([
            'role' => 'siswa',
            'kelas_id' => $kelas->id,
            'active_session_id' => 'old-phone-session-id',
            'last_seen_at' => now(),
        ]);

        $ujian = Ujian::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'UTS Matematika',
            'token' => 'MTK123',
            'durasi_menit' => 90,
            'waktu_mulai' => now()->subMinutes(10),
            'waktu_selesai' => now()->addHour(),
            'kkm' => 75,
            'is_anti_cheat' => true,
            'is_active' => true,
        ]);
        $ujian->kelas()->attach($kelas->id);

        $startedAt = now()->subMinutes(15);
        $attempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $siswa->id,
            'token_used' => 'MTK123',
            'status' => 'berlangsung',
            'device_id' => 'old-phone-session-id',
            'started_at' => $startedAt,
            'violation_count' => 0,
        ]);

        Livewire::actingAs($admin)
            ->test(AdminMonitoringIndex::class)
            ->call('allowDeviceSwitch', $attempt->id, app(ProctorService::class));

        $attempt->refresh();
        $siswa->refresh();

        $this->assertSame('berlangsung', $attempt->status);
        $this->assertNull($attempt->device_id);
        $this->assertSame(0, (int) $attempt->violation_count);
        $this->assertSame($startedAt->toDateTimeString(), $attempt->started_at->toDateTimeString());
        $this->assertNull($siswa->active_session_id);
        $this->assertTrue(ExamActivityLog::where('exam_attempt_id', $attempt->id)->where('event_type', 'pindah_perangkat')->exists());
    }

    public function test_student_login_respects_device_binding_toggle(): void
    {
        $siswa = User::factory()->create([
            'email' => 'siswa.bind@cbt.com',
            'password' => bcrypt('secret123'),
            'role' => 'siswa',
            'active_session_id' => 'device-lama-session',
            'last_seen_at' => now(),
        ]);

        // Saat binding OFF -> siswa boleh login dari perangkat baru
        CbtSetting::set('enable_device_binding', false, 'exam', 'boolean');

        Livewire::test(Login::class)
            ->set('login', $siswa->email)
            ->set('password', 'secret123')
            ->call('authenticate')
            ->assertHasNoErrors();

        $this->assertAuthenticatedAs($siswa);
    }
}
