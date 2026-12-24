<?php

namespace Tests\Feature;

use App\Livewire\Guru\Penilaian\BukuNilai;
use App\Models\GradeAuditLog;
use App\Models\Gradebook;
use App\Models\GradebookEntry;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use App\Services\GradeLockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class GradeLockAndAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_waka_can_lock_and_unlock_semester_gradebooks(): void
    {
        $waka = User::factory()->create(['role' => 'waka_akademik', 'is_active' => true]);
        $guru = User::factory()->create(['role' => 'guru', 'is_active' => true]);
        $kelas = Kelas::create(['nama' => 'X MIPA 1', 'tingkat' => '10']);
        $mapel = MataPelajaran::create(['nama' => 'Matematika', 'kode' => 'MTK']);

        $gb = Gradebook::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'kelas_id' => $kelas->id,
            'semester' => '1(Ganjil)',
            'tahun_pelajaran' => '2026/2027',
        ]);

        $this->actingAs($waka)
            ->post(route('waka.kunci-nilai.bulk'), [
                'semester' => '1(Ganjil)',
                'tahun_pelajaran' => '2026/2027',
                'action' => 'lock',
                'reason' => 'Pasca rapat pleno',
            ])
            ->assertRedirect();

        $gb->refresh();
        $this->assertTrue($gb->is_locked);
        $this->assertEquals($waka->id, $gb->locked_by);
        $this->assertDatabaseHas('grade_audit_logs', [
            'gradebook_id' => $gb->id,
            'action' => 'lock',
            'reason' => 'Pasca rapat pleno',
        ]);

        $this->actingAs($waka)
            ->post(route('waka.kunci-nilai.toggle', $gb->id), [
                'action' => 'unlock',
                'reason' => 'Revisi salah ketik nilai',
            ])
            ->assertRedirect();

        $gb->refresh();
        $this->assertFalse($gb->is_locked);
        $this->assertTrue($gb->was_reopened);
        $this->assertDatabaseHas('grade_audit_logs', [
            'gradebook_id' => $gb->id,
            'action' => 'unlock',
            'reason' => 'Revisi salah ketik nilai',
        ]);

        $this->actingAs($waka)
            ->get(route('waka.kunci-nilai', ['semester' => '1(Ganjil)', 'tahun_pelajaran' => '2026/2027', 'tab' => 'audit']))
            ->assertOk()
            ->assertSee('Revisi salah ketik nilai')
            ->assertSee('Pasca rapat pleno');
    }

    public function test_locked_gradebook_blocks_save_and_reopened_requires_reason_and_logs_diff(): void
    {
        $waka = User::factory()->create(['role' => 'waka_akademik', 'is_active' => true]);
        $guru = User::factory()->create(['role' => 'guru', 'is_active' => true]);
        $kelas = Kelas::create(['nama' => 'X MIPA 1', 'tingkat' => '10']);
        $mapel = MataPelajaran::create(['nama' => 'Fisika', 'kode' => 'FIS']);
        $siswa = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id, 'is_active' => true]);

        $gb = Gradebook::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'kelas_id' => $kelas->id,
            'semester' => '1(Ganjil)',
            'tahun_pelajaran' => '2026/2027',
        ]);

        $entry = GradebookEntry::create([
            'gradebook_id' => $gb->id,
            'siswa_id' => $siswa->id,
            'sas_tes_ttls' => 70,
            'na_sas' => 70,
            'nilai_rapor' => 70,
        ]);

        $lockService = app(GradeLockService::class);
        $lockService->lockGradebook($gb, $waka, 'Kunci pleno');

        $this->actingAs($guru);
        $component = Livewire::test(BukuNilai::class)
            ->set('gradebookId', $gb->id)
            ->set("entries.{$siswa->id}.sas_tes_ttls", 95)
            ->call('saveAll');

        $entry->refresh();
        $this->assertSame(70.0, (float) $entry->sas_tes_ttls);

        // Buka kunci sementara
        $lockService->unlockGradebook($gb, $waka, 'Perbaikan nilai');

        // Simpan tanpa alasan -> ditolak
        Livewire::test(BukuNilai::class)
            ->set('gradebookId', $gb->id)
            ->set("entries.{$siswa->id}.sas_tes_ttls", 85)
            ->set('revisionReason', '')
            ->call('saveAll');

        $entry->refresh();
        $this->assertSame(70.0, (float) $entry->sas_tes_ttls);

        // Simpan dengan alasan -> tersimpan & tercatat di grade_audit_logs
        Livewire::test(BukuNilai::class)
            ->set('gradebookId', $gb->id)
            ->set("entries.{$siswa->id}.sas_tes_ttls", 85)
            ->set('revisionReason', 'Koreksi lembar jawaban fisik')
            ->call('saveAll');

        $entry->refresh();
        $this->assertSame(85.0, (float) $entry->sas_tes_ttls);

        $log = GradeAuditLog::query()
            ->where('gradebook_id', $gb->id)
            ->where('action', 'update')
            ->where('field', 'sas_tes_ttls')
            ->first();

        $this->assertNotNull($log);
        $this->assertSame('70', $log->old_value);
        $this->assertSame('85', $log->new_value);
        $this->assertSame('Koreksi lembar jawaban fisik', $log->reason);
        $this->assertSame($guru->id, $log->user_id);
    }

    public function test_wali_kelas_cannot_access_grade_lock_page(): void
    {
        $wali = User::factory()->create(['role' => 'wali_kelas', 'is_active' => true]);
        Kelas::create(['nama' => 'X IPS 1', 'tingkat' => '10', 'wali_kelas_id' => $wali->id]);

        $this->actingAs($wali)
            ->get(route('wali-kelas.kunci-nilai'))
            ->assertForbidden();
    }
}
