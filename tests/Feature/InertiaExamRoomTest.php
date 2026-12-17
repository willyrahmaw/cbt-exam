<?php

namespace Tests\Feature;

use App\Models\CbtSetting;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\SoalOpsi;
use App\Models\Ujian;
use App\Models\UjianPengumuman;
use App\Models\User;
use App\Models\Wacana;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InertiaExamRoomTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private User $siswa;

    private User $otherSiswa;

    private Kelas $kelas;

    private MataPelajaran $mapel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kelas = Kelas::create(['nama' => 'XII IPA 1', 'tingkat' => 12]);
        $this->guru = User::create([
            'name' => 'Guru Inertia',
            'email' => 'guru.inertia@cbt.test',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);
        $this->siswa = User::create([
            'name' => 'Siswa Inertia',
            'email' => 'siswa.inertia@cbt.test',
            'role' => 'siswa',
            'kelas_id' => $this->kelas->id,
            'nomor_peserta' => '2026-001',
            'password' => bcrypt('password'),
        ]);
        $this->otherSiswa = User::create([
            'name' => 'Siswa Lain',
            'email' => 'other.inertia@cbt.test',
            'role' => 'siswa',
            'kelas_id' => $this->kelas->id,
            'password' => bcrypt('password'),
        ]);
        $this->mapel = MataPelajaran::create(['nama' => 'Fisika', 'kode' => 'FIS']);
    }

    /**
     * @return array{ujian: Ujian, attempt: ExamAttempt, pgSoal: Soal, pgBenar: SoalOpsi, matchSoal: Soal, matchOpsi: SoalOpsi}
     */
    private function createExamAttemptFixture(bool $isAntiCheat = true): array
    {
        $wacana = Wacana::create([
            'mata_pelajaran_id' => $this->mapel->id,
            'guru_id' => $this->guru->id,
            'judul' => 'Hukum Newton',
            'konten' => 'Sebuah benda bermassa $m = 2\text{ kg}$ bergerak lurus.',
        ]);

        $pgSoal = Soal::create([
            'mata_pelajaran_id' => $this->mapel->id,
            'guru_id' => $this->guru->id,
            'wacana_id' => $wacana->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Berapakah percepatan jika $F = 10\text{ N}$?',
            'poin' => 50,
        ]);
        $pgBenar = SoalOpsi::create([
            'soal_id' => $pgSoal->id,
            'label' => 'A',
            'teks' => '5 m/s^2',
            'is_benar' => true,
            'urutan' => 1,
        ]);
        SoalOpsi::create([
            'soal_id' => $pgSoal->id,
            'label' => 'B',
            'teks' => '10 m/s^2',
            'is_benar' => false,
            'urutan' => 2,
        ]);

        $matchSoal = Soal::create([
            'mata_pelajaran_id' => $this->mapel->id,
            'guru_id' => $this->guru->id,
            'tipe' => 'penjodohan',
            'pertanyaan' => 'Cocokkan besaran dengan satuannya.',
            'poin' => 50,
        ]);
        $matchOpsi = SoalOpsi::create([
            'soal_id' => $matchSoal->id,
            'label' => '1',
            'teks' => 'Gaya',
            'pair_teks' => 'Newton',
            'is_benar' => true,
            'urutan' => 1,
        ]);

        $ujian = Ujian::create([
            'judul' => 'Ujian Fisika Inertia',
            'mata_pelajaran_id' => $this->mapel->id,
            'guru_id' => $this->guru->id,
            'token' => 'INER01',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subMinutes(10),
            'waktu_selesai' => Carbon::now()->addHours(2),
            'status' => 'aktif',
            'is_anti_cheat' => $isAntiCheat,
            'acak_opsi' => false,
        ]);
        $ujian->soals()->attach([
            $pgSoal->id => ['urutan' => 1],
            $matchSoal->id => ['urutan' => 2],
        ]);

        $attempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $this->siswa->id,
            'token_used' => 'INER01',
            'started_at' => Carbon::now()->subMinute(),
            'status' => 'berlangsung',
        ]);

        ExamAnswer::create(['exam_attempt_id' => $attempt->id, 'soal_id' => $pgSoal->id]);
        ExamAnswer::create(['exam_attempt_id' => $attempt->id, 'soal_id' => $matchSoal->id]);

        return compact('ujian', 'attempt', 'pgSoal', 'pgBenar', 'matchSoal', 'matchOpsi');
    }

    public function test_inertia_exam_room_renders_with_questions_wacana_and_hmac_matching_tokens(): void
    {
        $fixture = $this->createExamAttemptFixture();

        $response = $this->actingAs($this->siswa)
            ->get(route('siswa.ujian.kerjakan', $fixture['attempt']));

        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Siswa/Ujian/Kerjakan')
                ->where('ujian.judul', 'Ujian Fisika Inertia')
                ->where('student.nomor_peserta', '2026-001')
                ->has('questions', 2)
                ->where('questions.0.wacana.judul', 'Hukum Newton')
                ->where('questions.1.tipe', 'penjodohan')
                ->has('questions.1.matching.right', 1)
            );
    }

    public function test_other_student_cannot_access_exam_room(): void
    {
        $fixture = $this->createExamAttemptFixture();

        $this->actingAs($this->otherSiswa)
            ->get(route('siswa.ujian.kerjakan', $fixture['attempt']))
            ->assertForbidden();
    }

    public function test_save_answer_and_submit_grades_pg_and_penjodohan_correctly(): void
    {
        $fixture = $this->createExamAttemptFixture(false);

        $pageResponse = $this->actingAs($this->siswa)
            ->get(route('siswa.ujian.kerjakan', $fixture['attempt']));

        $props = $pageResponse->inertiaProps();
        $rightToken = $props['questions'][1]['matching']['right'][0]['token'];

        // Save PG answer
        $this->actingAs($this->siswa)
            ->putJson(route('siswa.ujian.api.answer', $fixture['attempt']), [
                'soal_id' => $fixture['pgSoal']->id,
                'selected_opsi_ids' => [$fixture['pgBenar']->id],
                'is_ragu' => false,
            ])
            ->assertOk()
            ->assertJson(['saved' => true]);

        // Save Penjodohan answer using opaque HMAC token
        $this->actingAs($this->siswa)
            ->putJson(route('siswa.ujian.api.answer', $fixture['attempt']), [
                'soal_id' => $fixture['matchSoal']->id,
                'selected_pairs' => [(string) $fixture['matchOpsi']->id => $rightToken],
                'is_ragu' => false,
            ])
            ->assertOk()
            ->assertJson(['saved' => true]);

        // Submit exam
        $this->actingAs($this->siswa)
            ->postJson(route('siswa.ujian.api.submit', $fixture['attempt']), [
                'reason' => 'selesai',
            ])
            ->assertOk()
            ->assertJsonStructure(['redirect_url']);

        $attempt = $fixture['attempt']->fresh();
        $this->assertSame('selesai', $attempt->status);
        $this->assertEquals(100.0, (float) $attempt->score_total);
    }

    public function test_violation_endpoint_warns_then_locks_attempt_when_limit_reached(): void
    {
        CbtSetting::set('max_violation_count', '2');
        $fixture = $this->createExamAttemptFixture(true);

        // First violation: warning only
        $this->actingAs($this->siswa)
            ->postJson(route('siswa.ujian.api.violation', $fixture['attempt']), [
                'event_type' => 'tab_hidden',
                'description' => 'Siswa beralih tab.',
            ])
            ->assertOk()
            ->assertJson([
                'locked' => false,
                'sisa' => 1,
            ]);

        // Second violation: locked
        $this->actingAs($this->siswa)
            ->postJson(route('siswa.ujian.api.violation', $fixture['attempt']), [
                'event_type' => 'fullscreen_exit',
                'description' => 'Siswa keluar fullscreen.',
            ])
            ->assertOk()
            ->assertJson([
                'locked' => true,
            ]);

        $this->assertSame('dilanggar', $fixture['attempt']->fresh()->status);
    }

    public function test_confirmation_page_and_start_endpoint_work_with_biodata_and_token(): void
    {
        $fixture = $this->createExamAttemptFixture(true);
        $fixture['ujian']->kelas()->attach($this->kelas->id);
        $fixture['ujian']->update(['is_active' => true]);
        $fixture['attempt']->delete();

        $this->actingAs($this->siswa)
            ->get(route('siswa.ujian.konfirmasi', $fixture['ujian']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Siswa/Ujian/Konfirmasi')
                ->where('student.name', 'Siswa Inertia')
                ->where('student.kelas', 'XII IPA 1')
                ->where('ujian.judul', 'Ujian Fisika Inertia')
                ->where('ujian.jumlah_soal', 2)
            );

        // Wrong token returns 422
        $this->actingAs($this->siswa)
            ->postJson(route('siswa.ujian.api.start', $fixture['ujian']), [
                'token' => 'WRONG1',
            ])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);

        // Correct token creates attempt and returns redirect_url
        $this->actingAs($this->siswa)
            ->postJson(route('siswa.ujian.api.start', $fixture['ujian']), [
                'token' => 'INER01',
            ])
            ->assertOk()
            ->assertJson(['ok' => true])
            ->assertJsonStructure(['redirect_url']);

        $this->assertDatabaseHas('exam_attempts', [
            'ujian_id' => $fixture['ujian']->id,
            'user_id' => $this->siswa->id,
            'status' => 'berlangsung',
        ]);
    }

    public function test_announcement_is_included_in_props_and_poll_endpoint(): void
    {
        $fixture = $this->createExamAttemptFixture(false);

        UjianPengumuman::create([
            'ujian_id' => $fixture['ujian']->id,
            'guru_id' => $this->guru->id,
            'pesan' => 'Soal nomor 2 bonus untuk semua peserta.',
            'tipe' => 'warning',
            'is_active' => true,
        ]);

        $this->actingAs($this->siswa)
            ->get(route('siswa.ujian.kerjakan', $fixture['attempt']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('pengumuman.pesan', 'Soal nomor 2 bonus untuk semua peserta.')
                ->where('pengumuman.tipe', 'warning')
            );

        $this->actingAs($this->siswa)
            ->getJson(route('siswa.ujian.api.announcement', $fixture['attempt']))
            ->assertOk()
            ->assertJsonPath('pengumuman.pesan', 'Soal nomor 2 bonus untuk semua peserta.');
    }

    public function test_min_submit_minutes_blocks_early_submit_and_allows_after_threshold(): void
    {
        $fixture = $this->createExamAttemptFixture(false);
        $fixture['ujian']->update([
            'durasi_menit' => 90,
            'min_submit_minutes' => 75,
        ]);
        $fixture['attempt']->update([
            'started_at' => now()->subMinutes(10),
        ]);

        // Belum mencapai menit ke-75 -> ditolak 422
        $this->actingAs($this->siswa)
            ->postJson(route('siswa.ujian.api.submit', $fixture['attempt']), [
                'reason' => 'selesai',
            ])
            ->assertStatus(422)
            ->assertJsonFragment(['message' => 'Tombol selesai baru dapat digunakan setelah mengerjakan minimal 75 menit.']);

        // Setelah melewati menit ke-75 -> diizinkan submit
        $fixture['attempt']->update([
            'started_at' => now()->subMinutes(76),
        ]);

        $this->actingAs($this->siswa)
            ->postJson(route('siswa.ujian.api.submit', $fixture['attempt']), [
                'reason' => 'selesai',
            ])
            ->assertOk()
            ->assertJsonStructure(['redirect_url']);

        $this->assertSame('selesai', $fixture['attempt']->fresh()->status);
    }
}
