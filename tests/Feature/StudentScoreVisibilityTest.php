<?php

namespace Tests\Feature;

use App\Exports\SiswaRiwayatNilaiExport;
use App\Livewire\Admin\Settings\Index as AdminSettingsIndex;
use App\Livewire\Siswa\Nilai\Index as SiswaNilaiIndex;
use App\Models\CbtSetting;
use App\Models\ExamAttempt;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StudentScoreVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_visibility_follows_exam_setting_and_admin_can_override_globally(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $guru = User::factory()->create(['role' => 'guru']);
        $kelas = Kelas::create(['nama' => 'X IPA 1', 'tingkat' => '10']);
        $mapel = MataPelajaran::create(['kode' => 'MTK', 'nama' => 'Matematika', 'is_active' => true]);
        $siswa = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id]);

        $ujianVisible = Ujian::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'UH 1 Tampil',
            'token' => 'ABC123',
            'durasi_menit' => 60,
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now()->addHour(),
            'kkm' => 75,
            'tampilkan_nilai' => true,
            'is_active' => true,
        ]);
        $ujianVisible->kelas()->attach($kelas->id);

        $ujianHidden = Ujian::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'UH 2 Sembunyi',
            'token' => 'DEF456',
            'durasi_menit' => 60,
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now()->addHour(),
            'kkm' => 75,
            'tampilkan_nilai' => false,
            'is_active' => true,
        ]);
        $ujianHidden->kelas()->attach($kelas->id);

        ExamAttempt::create([
            'ujian_id' => $ujianVisible->id,
            'user_id' => $siswa->id,
            'token_used' => 'ABC123',
            'status' => 'selesai',
            'started_at' => now()->subMinutes(40),
            'finished_at' => now()->subMinutes(10),
            'score_auto' => 80,
            'score_essay' => 10,
            'score_total' => 90,
            'needs_grading' => false,
        ]);

        ExamAttempt::create([
            'ujian_id' => $ujianHidden->id,
            'user_id' => $siswa->id,
            'token_used' => 'DEF456',
            'status' => 'selesai',
            'started_at' => now()->subMinutes(30),
            'finished_at' => now()->subMinutes(5),
            'score_auto' => 45,
            'score_essay' => 15,
            'score_total' => 60,
            'needs_grading' => false,
        ]);

        // Default global ON: mengikuti masing-masing ujian
        $this->assertTrue($ujianVisible->isScoreVisibleToStudent());
        $this->assertFalse($ujianHidden->isScoreVisibleToStudent());

        Livewire::actingAs($siswa)
            ->test(SiswaNilaiIndex::class)
            ->assertSee('90.0')
            ->assertDontSee('60.0')
            ->assertDontSee('45.0')
            ->assertSee('Menunggu Rilis');

        $exportRows = (new SiswaRiwayatNilaiExport($siswa->id))->collection();
        $rowHidden = $exportRows->firstWhere('Judul Ujian', 'UH 2 Sembunyi');
        $this->assertSame('Disembunyikan', $rowHidden['Skor Objektif']);
        $this->assertSame('Disembunyikan', $rowHidden['Nilai Akhir']);
        $this->assertSame('Menunggu Rilis', $rowHidden['Status Kelulusan']);

        // Admin matikan Tampilkan Nilai Kognitif & Karakter secara global
        Livewire::actingAs($admin)
            ->test(AdminSettingsIndex::class)
            ->set('show_score_after_exam', false)
            ->set('show_student_character_score', false)
            ->call('saveSettings')
            ->assertHasNoErrors();

        $this->assertFalse((bool) CbtSetting::get('show_score_after_exam'));
        $this->assertFalse((bool) CbtSetting::get('show_student_character_score'));
        $this->assertFalse($ujianVisible->fresh()->isScoreVisibleToStudent());

        Livewire::actingAs($siswa)
            ->test(SiswaNilaiIndex::class)
            ->assertDontSee('90.0')
            ->assertDontSee('80.0')
            ->assertViewHas('stats', fn (array $stats) => $stats['visible_count'] === 0);
    }

    public function test_exam_scheduled_release_datetime_hides_score_until_release_time(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);
        $kelas = Kelas::create(['nama' => 'X IPA 2', 'tingkat' => '10']);
        $mapel = MataPelajaran::create(['kode' => 'FIS', 'nama' => 'Fisika', 'is_active' => true]);
        $siswa = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id]);

        $ujian = Ujian::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'PTS Fisika',
            'token' => 'FIS123',
            'durasi_menit' => 60,
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now()->addHour(),
            'kkm' => 75,
            'tampilkan_nilai' => true,
            'nilai_dirilis_pada' => now()->addDay(),
            'is_active' => true,
        ]);
        $ujian->kelas()->attach($kelas->id);

        ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $siswa->id,
            'token_used' => 'FIS123',
            'status' => 'selesai',
            'started_at' => now()->subMinutes(40),
            'finished_at' => now()->subMinutes(10),
            'score_auto' => 88,
            'score_essay' => 0,
            'score_total' => 88,
            'needs_grading' => false,
        ]);

        // Belum waktunya rilis
        $this->assertFalse($ujian->isScoreVisibleToStudent());
        $this->assertTrue($ujian->isWaitingScheduledRelease());

        Livewire::actingAs($siswa)
            ->test(SiswaNilaiIndex::class)
            ->assertDontSee('88.0')
            ->assertSee('Rilis:');

        // Setelah melewati jadwal rilis otomatis
        $ujian->update(['nilai_dirilis_pada' => now()->subMinute()]);
        $this->assertTrue($ujian->fresh()->isScoreVisibleToStudent());
        $this->assertFalse($ujian->fresh()->isWaitingScheduledRelease());

        Livewire::actingAs($siswa)
            ->test(SiswaNilaiIndex::class)
            ->assertSee('88.0');
    }
}
