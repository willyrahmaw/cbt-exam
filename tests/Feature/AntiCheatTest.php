<?php

namespace Tests\Feature;

use App\Livewire\Siswa\Ujian\Index;
use App\Livewire\Siswa\Ujian\Kerjakan;
use App\Models\CbtSetting;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\SoalOpsi;
use App\Models\Ujian;
use App\Models\User;
use App\Services\ExamTokenService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AntiCheatTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private User $siswa;

    private Kelas $kelas;

    private MataPelajaran $mapel;

    private Ujian $ujian;

    private Soal $soal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guru = User::create([
            'name' => 'Guru Pengawas',
            'email' => 'pengawas@guru.cbt',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);

        $this->kelas = Kelas::create(['nama' => 'XII IPA 1', 'tingkat' => 12]);

        $this->siswa = User::create([
            'name' => 'Doni Siswa',
            'email' => 'doni@siswa.cbt',
            'role' => 'siswa',
            'kelas_id' => $this->kelas->id,
            'nomor_induk' => '20261100',
            'password' => bcrypt('password'),
        ]);

        $this->mapel = MataPelajaran::create(['kode' => 'KIM', 'nama' => 'Kimia']);

        $this->soal = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Unsur dengan nomor atom 11 adalah...',
            'poin' => 10.0,
        ]);

        SoalOpsi::create([
            'soal_id' => $this->soal->id,
            'label' => 'A',
            'teks' => 'Natrium (Na)',
            'is_benar' => true,
        ]);

        $this->ujian = Ujian::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'judul' => 'Ujian Kimia Unsur',
            'token' => 'UNSUR1',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subMinutes(10),
            'waktu_selesai' => Carbon::now()->addHours(2),
            'kkm' => 75.0,
            'is_active' => true,
        ]);
        $this->ujian->kelas()->attach($this->kelas->id);
        $this->ujian->soals()->attach($this->soal->id, ['urutan' => 1, 'poin_override' => 10.0]);
    }

    public function test_violation_terminates_exam_and_creates_activity_log(): void
    {
        $attempt = ExamAttempt::create([
            'ujian_id' => $this->ujian->id,
            'user_id' => $this->siswa->id,
            'token_used' => 'UNSUR1',
            'status' => 'berlangsung',
            'started_at' => Carbon::now(),
        ]);

        ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $this->soal->id,
            'is_ragu' => false,
        ]);

        $this->actingAs($this->siswa);

        // Siswa memicu pelanggaran keluar fullscreen
        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->call('recordViolation', 'fullscreen_exit', 'Siswa keluar dari mode layar penuh (Fullscreen Exit).')
            ->assertRedirect(route('siswa.ujian.index'));

        // Status attempt harus berubah menjadi 'dilanggar' di server
        $attempt->refresh();
        $this->assertEquals('dilanggar', $attempt->status);
        $this->assertEquals(1, $attempt->violation_count);
        $this->assertNotNull($attempt->finished_at);

        // Verifikasi log tercatat di tabel exam_activity_logs
        $this->assertDatabaseHas('exam_activity_logs', [
            'exam_attempt_id' => $attempt->id,
            'event_type' => 'fullscreen_exit',
            'description' => 'Siswa keluar dari mode layar penuh (Fullscreen Exit).',
        ]);
    }

    public function test_student_cannot_continue_exam_after_violation_via_refresh_or_direct_url(): void
    {
        // Attempt sudah berstatus dilanggar
        $attempt = ExamAttempt::create([
            'ujian_id' => $this->ujian->id,
            'user_id' => $this->siswa->id,
            'token_used' => 'UNSUR1',
            'status' => 'dilanggar',
            'started_at' => Carbon::now()->subMinutes(15),
            'finished_at' => Carbon::now()->subMinutes(5),
            'violation_count' => 1,
        ]);

        $this->actingAs($this->siswa);

        // Mencoba akses HTTP langsung ke ruang ujian
        $response = $this->get(route('siswa.ujian.kerjakan', $attempt));
        $response->assertRedirect(route('siswa.ujian.index'));

        // Mencoba mounting Livewire
        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->assertRedirect(route('siswa.ujian.index'));
    }

    public function test_student_cannot_reuse_same_token_after_violation(): void
    {
        // Attempt pertama dilanggar menggunakan token 'UNSUR1'
        ExamAttempt::create([
            'ujian_id' => $this->ujian->id,
            'user_id' => $this->siswa->id,
            'token_used' => 'UNSUR1',
            'status' => 'dilanggar',
            'started_at' => Carbon::now()->subMinutes(20),
            'finished_at' => Carbon::now()->subMinutes(10),
            'violation_count' => 1,
        ]);

        $this->actingAs($this->siswa);

        // Siswa memasukkan kembali token yang sama
        Livewire::test(Index::class)
            ->call('startExam', $this->ujian->id, 'UNSUR1')
            ->assertDispatched('swal:alert');

        // Tidak boleh terbentuk attempt baru
        $this->assertDatabaseMissing('exam_attempts', [
            'ujian_id' => $this->ujian->id,
            'user_id' => $this->siswa->id,
            'status' => 'berlangsung',
        ]);
    }

    public function test_student_can_enter_exam_with_new_token_after_guru_regenerates(): void
    {
        // Attempt pertama dilanggar menggunakan token 'UNSUR1'
        ExamAttempt::create([
            'ujian_id' => $this->ujian->id,
            'user_id' => $this->siswa->id,
            'token_used' => 'UNSUR1',
            'status' => 'dilanggar',
            'started_at' => Carbon::now()->subMinutes(20),
            'finished_at' => Carbon::now()->subMinutes(10),
            'violation_count' => 1,
        ]);

        // Guru meregenerasi token baru untuk ujian
        $tokenService = app(ExamTokenService::class);
        $newToken = $tokenService->regenerateForUjian($this->ujian);
        $this->assertNotEquals('UNSUR1', $newToken);

        $this->actingAs($this->siswa);

        // Siswa memasukkan token baru
        Livewire::test(Index::class)
            ->call('startExam', $this->ujian->id, $newToken)
            ->assertRedirect();

        // Attempt baru terbentuk dengan status 'berlangsung' dan token baru
        $this->assertDatabaseHas('exam_attempts', [
            'ujian_id' => $this->ujian->id,
            'user_id' => $this->siswa->id,
            'token_used' => $newToken,
            'status' => 'berlangsung',
        ]);
    }

    public function test_student_resumes_saved_answers_and_does_not_start_from_scratch_after_entering_new_token(): void
    {
        // 1. Siswa mulai ujian dan sudah menjawab soal 1
        $attempt = ExamAttempt::create([
            'ujian_id' => $this->ujian->id,
            'user_id' => $this->siswa->id,
            'token_used' => 'UNSUR1',
            'status' => 'berlangsung',
            'started_at' => Carbon::now()->subMinutes(15),
        ]);

        $opsiBenar = $this->soal->opsis->firstWhere('label', 'A');

        $answer = ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $this->soal->id,
            'selected_opsi_ids' => [$opsiBenar->id],
            'is_ragu' => true,
        ]);

        // 2. Terjadi pelanggaran dan attempt dikunci sebagai 'dilanggar'
        $attempt->update([
            'status' => 'dilanggar',
            'finished_at' => Carbon::now()->subMinutes(5),
            'violation_count' => 1,
        ]);

        // 3. Guru meregenerasi token baru
        $tokenService = app(ExamTokenService::class);
        $newToken = $tokenService->regenerateForUjian($this->ujian);

        $this->actingAs($this->siswa);

        // 4. Siswa memasukkan token baru untuk melanjutkan ujian
        Livewire::test(Index::class)
            ->call('startExam', $this->ujian->id, $newToken)
            ->assertRedirect(route('siswa.ujian.kerjakan', $attempt));

        // 5. Verifikasi bahwa attempt yang sama diaktifkan kembali
        $attempt->refresh();
        $this->assertEquals('berlangsung', $attempt->status);
        $this->assertEquals($newToken, $attempt->token_used);
        $this->assertNull($attempt->finished_at);

        // 6. Verifikasi bahwa jawaban yang sudah tersimpan tetap utuh (tidak di-reset atau mulai dari nol)
        $answer->refresh();
        $this->assertEquals([$opsiBenar->id], $answer->selected_opsi_ids);
        $this->assertTrue((bool) $answer->is_ragu);

        // Tidak boleh ada duplikasi attempt di database
        $this->assertEquals(1, ExamAttempt::where('ujian_id', $this->ujian->id)->where('user_id', $this->siswa->id)->count());
    }

    public function test_non_critical_activity_is_logged_without_immediate_termination(): void
    {
        $attempt = ExamAttempt::create([
            'ujian_id' => $this->ujian->id,
            'user_id' => $this->siswa->id,
            'token_used' => 'UNSUR1',
            'status' => 'berlangsung',
            'started_at' => Carbon::now(),
        ]);

        ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $this->soal->id,
            'is_ragu' => false,
        ]);

        $this->actingAs($this->siswa);

        // Log aktivitas non-terminating (misal klik kanan atau copy)
        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->call('logActivity', 'context_menu', 'Mencoba membuka menu klik kanan.')
            ->assertOk();

        $attempt->refresh();
        $this->assertEquals('berlangsung', $attempt->status);
        $this->assertEquals(1, $attempt->violation_count);

        $this->assertDatabaseHas('exam_activity_logs', [
            'exam_attempt_id' => $attempt->id,
            'event_type' => 'context_menu',
        ]);
    }

    public function test_multi_session_detection_terminates_second_session(): void
    {
        // Sesi pertama sudah terikat dengan device ID 'session-device-1'
        $attempt = ExamAttempt::create([
            'ujian_id' => $this->ujian->id,
            'user_id' => $this->siswa->id,
            'token_used' => 'UNSUR1',
            'status' => 'berlangsung',
            'started_at' => Carbon::now(),
            'device_id' => 'session-device-1',
        ]);

        $this->actingAs($this->siswa);

        // Siswa membuka attempt yang sama dari sesi lain (session id berbeda)
        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->assertRedirect(route('siswa.ujian.index'));

        $attempt->refresh();
        $this->assertEquals('dilanggar', $attempt->status);
        $this->assertDatabaseHas('exam_activity_logs', [
            'exam_attempt_id' => $attempt->id,
            'event_type' => 'sesi_ganda',
        ]);
    }

    public function test_violation_dispatches_warning_alert_first_before_reaching_max_limit(): void
    {
        // Konfigurasi 3 kali batas pelanggaran
        CbtSetting::set('max_violation_count', 3, 'exam', 'integer');

        $attempt = ExamAttempt::create([
            'ujian_id' => $this->ujian->id,
            'user_id' => $this->siswa->id,
            'token_used' => 'UNSUR1',
            'status' => 'berlangsung',
            'started_at' => Carbon::now(),
            'violation_count' => 0,
        ]);

        $this->actingAs($this->siswa);

        // Pelanggaran ke-1: Harus memicu warning alert, TIDAK redirect, status tetap berlangsung
        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->call('recordViolation', 'fullscreen_exit', 'Keluar fullscreen pertama.')
            ->assertDispatched('anti-cheat:warning')
            ->assertNoRedirect();

        $attempt->refresh();
        $this->assertEquals('berlangsung', $attempt->status);
        $this->assertEquals(1, $attempt->violation_count);

        // Pelanggaran ke-2: Masih warning
        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->call('recordViolation', 'tab_hidden', 'Pindah tab kedua.')
            ->assertDispatched('anti-cheat:warning')
            ->assertNoRedirect();

        $attempt->refresh();
        $this->assertEquals('berlangsung', $attempt->status);
        $this->assertEquals(2, $attempt->violation_count);

        // Pelanggaran ke-3 (Batas Habis): Harus terminated & redirect
        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->call('recordViolation', 'split_screen', 'Split screen ketiga.')
            ->assertDispatched('anti-cheat:terminated')
            ->assertRedirect(route('siswa.ujian.index'));

        $attempt->refresh();
        $this->assertEquals('dilanggar', $attempt->status);
        $this->assertEquals(3, $attempt->violation_count);
    }

    public function test_exam_with_anti_cheat_disabled_ignores_violations_and_allows_flexible_learning(): void
    {
        // Buat ujian dengan is_anti_cheat = false
        $ujianFleksibel = Ujian::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'judul' => 'Kuis Latihan Mandiri',
            'token' => 'LTIH01',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subMinutes(10),
            'waktu_selesai' => Carbon::now()->addHours(2),
            'kkm' => 70.0,
            'is_anti_cheat' => false,
            'is_active' => true,
        ]);

        $attempt = ExamAttempt::create([
            'ujian_id' => $ujianFleksibel->id,
            'user_id' => $this->siswa->id,
            'token_used' => 'LTIH01',
            'status' => 'berlangsung',
            'started_at' => Carbon::now(),
            'violation_count' => 0,
        ]);

        $this->actingAs($this->siswa);

        // Siswa memicu event pelanggaran (misal keluar fullscreen atau ganti tab)
        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->assertSet('isAntiCheat', false)
            ->call('recordViolation', 'fullscreen_exit', 'Siswa keluar fullscreen.')
            ->call('recordViolation', 'tab_hidden', 'Siswa ganti tab.')
            ->call('logActivity', 'context_menu', 'Klik kanan.')
            ->assertNoRedirect();

        $attempt->refresh();
        // Status tetap 'berlangsung', violation_count tetap 0, dan tidak ada log pelanggaran
        $this->assertEquals('berlangsung', $attempt->status);
        $this->assertEquals(0, $attempt->violation_count);
        $this->assertDatabaseMissing('exam_activity_logs', [
            'exam_attempt_id' => $attempt->id,
        ]);
    }

    public function test_floating_overlay_violation_is_recorded_and_handled(): void
    {
        $attempt = ExamAttempt::create([
            'ujian_id' => $this->ujian->id,
            'user_id' => $this->siswa->id,
            'token_used' => 'UNSUR1',
            'status' => 'berlangsung',
            'started_at' => Carbon::now(),
            'violation_count' => 0,
        ]);

        ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $this->soal->id,
            'is_ragu' => false,
        ]);

        $this->actingAs($this->siswa);

        // Siswa memicu event pelanggaran floating_overlay
        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->call('recordViolation', 'floating_overlay', 'Terdeteksi interaksi pada aplikasi mengambang (Floating Window / Pop-up View).')
            ->assertRedirect(route('siswa.ujian.index'));

        $attempt->refresh();
        $this->assertEquals('dilanggar', $attempt->status);
        $this->assertEquals(1, $attempt->violation_count);

        $this->assertDatabaseHas('exam_activity_logs', [
            'exam_attempt_id' => $attempt->id,
            'event_type' => 'floating_overlay',
            'description' => 'Terdeteksi interaksi pada aplikasi mengambang (Floating Window / Pop-up View).',
        ]);
    }
}
