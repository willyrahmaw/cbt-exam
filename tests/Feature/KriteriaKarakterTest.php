<?php

namespace Tests\Feature;

use App\Livewire\Admin\KriteriaKarakter\Index as KriteriaKarakterIndex;
use App\Models\AuditLog;
use App\Models\ExamActivityLog;
use App\Models\ExamAttempt;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Ujian;
use App\Models\User;
use App\Services\CharacterReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class KriteriaKarakterTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_criteria_and_recalculate_character_reports(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $guru = User::factory()->create(['role' => 'guru']);
        $kelas = Kelas::create(['nama' => 'IX-A', 'tingkat' => '9']);
        $mapel = MataPelajaran::create(['kode' => 'BIN', 'nama' => 'Bahasa Indonesia']);
        $siswa = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id]);

        $ujian = Ujian::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'ASAS Bahasa Indonesia',
            'durasi_menit' => 60,
            'token' => 'BIN123',
            'kategori_evaluasi' => 'asas',
            'waktu_mulai' => now(),
            'waktu_selesai' => now()->addHours(2),
            'is_active' => true,
        ]);

        $attempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $siswa->id,
            'token_used' => 'BIN123',
            'status' => 'selesai',
            'started_at' => now()->subMinutes(30),
            'finished_at' => now(),
            'violation_count' => 1,
        ]);

        ExamActivityLog::create([
            'exam_attempt_id' => $attempt->id,
            'event_type' => 'tab_hidden',
            'description' => 'Pindah tab',
        ]);

        // Default: penalty_tab_hidden = 15 => kejujuran = 85, kedisiplinan = 100, tanggung_jawab = 100 => integritas = 95 (Sangat Baik)
        $service = app(CharacterReportService::class);
        $initialReport = $service->generateForAttempt($attempt);
        $this->assertSame(85, $initialReport->kejujuran);
        $this->assertSame(95, $initialReport->integritas);
        $this->assertSame('Sangat Baik', $initialReport->predikat);

        // Admin ubah penalty_tab_hidden = 45, template kalimat, & recalculateAll
        Livewire::actingAs($admin)
            ->test(KriteriaKarakterIndex::class)
            ->set('penalty_tab_hidden', 45)
            ->set('threshold_sangat_baik', 92)
            ->set('threshold_baik', 80)
            ->set('threshold_cukup', 65)
            ->set('template_violation', 'Ditemukan {total_pelanggaran} catatan disiplin{rincian}.')
            ->set('template_closing', 'Hasil akhir karakter: {predikat}.')
            ->call('recalculateAll')
            ->assertHasNoErrors();

        $recalculated = $initialReport->fresh();
        $this->assertSame(55, $recalculated->kejujuran);
        $this->assertSame(85, $recalculated->integritas);
        $this->assertSame('Baik', $recalculated->predikat);
        $this->assertStringContainsString('Ditemukan 1 catatan disiplin (1x berpindah tab/jendela).', $recalculated->catatan_deskripsi);
        $this->assertStringContainsString('Hasil akhir karakter: Baik.', $recalculated->catatan_deskripsi);
        $this->assertTrue(AuditLog::where('action', 'karakter.criteria_updated')->exists());
        $this->assertTrue(AuditLog::where('action', 'karakter.recalculated')->exists());
    }

    public function test_fast_submit_under_threshold_applies_penalty_and_note(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);
        $kelas = Kelas::create(['nama' => 'IX-B', 'tingkat' => '9']);
        $mapel = MataPelajaran::create(['kode' => 'IPA', 'nama' => 'IPA']);
        $siswa = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id]);

        $ujian = Ujian::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'UH IPA',
            'durasi_menit' => 30,
            'token' => 'IPA123',
            'kategori_evaluasi' => 'harian',
            'waktu_mulai' => now(),
            'waktu_selesai' => now()->addHour(),
            'is_active' => true,
        ]);

        $fastAttempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $siswa->id,
            'token_used' => 'IPA123',
            'status' => 'selesai',
            'started_at' => now()->subSeconds(3),
            'finished_at' => now(),
            'violation_count' => 0,
        ]);

        $service = app(CharacterReportService::class);
        $fastReport = $service->generateForAttempt($fastAttempt);
        $this->assertSame(75, $fastReport->tanggung_jawab);
        $this->assertStringContainsString('kurang bersungguh-sungguh', $fastReport->catatan_deskripsi);

        $normalAttempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $siswa->id,
            'token_used' => 'IPA123',
            'status' => 'selesai',
            'started_at' => now()->subSeconds(60),
            'finished_at' => now(),
            'violation_count' => 0,
        ]);

        $normalReport = $service->generateForAttempt($normalAttempt);
        $this->assertSame(100, $normalReport->tanggung_jawab);
        $this->assertStringNotContainsString('kurang bersungguh-sungguh', $normalReport->catatan_deskripsi);
    }

    public function test_silent_shortcut_audit_logs_connect_to_character_report(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);
        $kelas = Kelas::create(['nama' => 'IX-C', 'tingkat' => '9']);
        $mapel = MataPelajaran::create(['kode' => 'IPS', 'nama' => 'IPS']);
        $siswa = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id]);

        $ujian = Ujian::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'UH IPS',
            'durasi_menit' => 30,
            'token' => 'IPS123',
            'kategori_evaluasi' => 'harian',
            'waktu_mulai' => now(),
            'waktu_selesai' => now()->addHour(),
            'is_active' => true,
        ]);

        $attempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $siswa->id,
            'token_used' => 'IPS123',
            'status' => 'selesai',
            'started_at' => now()->subMinutes(10),
            'finished_at' => now(),
            'violation_count' => 0,
        ]);

        ExamActivityLog::create(['exam_attempt_id' => $attempt->id, 'event_type' => 'context_menu', 'description' => 'Klik kanan']);
        ExamActivityLog::create(['exam_attempt_id' => $attempt->id, 'event_type' => 'copy', 'description' => 'Copy']);

        $report = app(CharacterReportService::class)->generateForAttempt($attempt);
        $this->assertSame(90, $report->kejujuran);
        $this->assertStringContainsString('1x klik kanan', $report->catatan_deskripsi);
        $this->assertStringContainsString('1x copy/cut/paste', $report->catatan_deskripsi);
    }

    public function test_non_admin_cannot_access_kriteria_karakter_page(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);

        $this->actingAs($guru)
            ->get(route('admin.kriteria-karakter'))
            ->assertForbidden();
    }
}
