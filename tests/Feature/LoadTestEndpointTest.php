<?php

namespace Tests\Feature;

use App\Models\ExamAttempt;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\SoalOpsi;
use App\Models\Ujian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoadTestEndpointTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private User $siswa;

    private Kelas $kelas;

    private MataPelajaran $mapel;

    private Ujian $ujian;

    private Soal $soalPg;

    private SoalOpsi $opsiA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kelas = Kelas::create([
            'nama' => 'Kelas Uji Load',
            'tingkat' => 12,
        ]);

        $this->guru = User::create([
            'name' => 'Guru Penguji',
            'email' => 'guru@test.cbt',
            'password' => Hash::make('password123'),
            'role' => 'guru',
            'nomor_induk' => '111111',
            'is_active' => true,
        ]);

        $this->siswa = User::create([
            'name' => 'Siswa Penguji',
            'email' => 'siswa@test.cbt',
            'password' => Hash::make('password123'),
            'role' => 'siswa',
            'nomor_induk' => '222222',
            'kelas_id' => $this->kelas->id,
            'is_active' => true,
        ]);

        $this->mapel = MataPelajaran::create([
            'kode' => 'TST-1',
            'nama' => 'Mapel Pengujian',
        ]);

        $this->ujian = Ujian::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'judul' => 'Ujian Load Testing',
            'durasi_menit' => 60,
            'waktu_mulai' => now()->subHour(),
            'waktu_selesai' => now()->addHour(),
            'kkm' => 75,
            'token' => 'TESTOK',
            'is_active' => true,
        ]);

        $this->ujian->kelas()->attach($this->kelas->id);

        $this->soalPg = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Apakah load testing k6 cepat?',
            'poin' => 50,
        ]);

        $this->opsiA = SoalOpsi::create([
            'soal_id' => $this->soalPg->id,
            'label' => 'A',
            'teks' => 'Ya, sangat cepat',
            'is_benar' => true,
            'urutan' => 1,
        ]);

        $this->ujian->soals()->attach($this->soalPg->id, ['urutan' => 1]);
    }

    public function test_load_test_login_success(): void
    {
        $response = $this->postJson(route('load-test.login'), [
            'login' => $this->siswa->email,
            'password' => 'password123',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
            'user' => [
                'id' => $this->siswa->id,
                'email' => $this->siswa->email,
            ],
        ]);
    }

    public function test_load_test_login_fails_with_invalid_credentials(): void
    {
        $response = $this->postJson(route('load-test.login'), [
            'login' => $this->siswa->email,
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401);
    }

    public function test_load_test_start_exam_creates_attempt(): void
    {
        $response = $this->postJson(route('load-test.start-exam'), [
            'user_id' => $this->siswa->id,
            'ujian_id' => $this->ujian->id,
            'token' => 'TESTOK',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
            'total_soal' => 1,
        ]);

        $this->assertDatabaseHas('exam_attempts', [
            'ujian_id' => $this->ujian->id,
            'user_id' => $this->siswa->id,
            'status' => 'berlangsung',
        ]);
    }

    public function test_load_test_save_answer_and_finish_exam(): void
    {
        $attempt = ExamAttempt::create([
            'ujian_id' => $this->ujian->id,
            'user_id' => $this->siswa->id,
            'status' => 'berlangsung',
            'token_used' => 'TESTOK',
            'started_at' => now(),
        ]);

        // Simpan jawaban
        $saveResponse = $this->postJson(route('load-test.save-answer'), [
            'attempt_id' => $attempt->id,
            'soal_id' => $this->soalPg->id,
            'selected_opsi_ids' => [$this->opsiA->id],
            'is_ragu' => false,
        ]);

        $saveResponse->assertStatus(200);
        $saveResponse->assertJson(['status' => 'success']);

        $this->assertDatabaseHas('exam_answers', [
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $this->soalPg->id,
        ]);

        // Selesaikan ujian
        $finishResponse = $this->postJson(route('load-test.finish-exam'), [
            'attempt_id' => $attempt->id,
        ]);

        $finishResponse->assertStatus(200);
        $finishResponse->assertJson([
            'status' => 'success',
            'score_total' => 50,
        ]);

        $this->assertDatabaseHas('exam_attempts', [
            'id' => $attempt->id,
            'status' => 'selesai',
            'score_total' => 50,
        ]);
    }

    public function test_artisan_prepare_load_test_command(): void
    {
        $this->artisan('cbt:prepare-load-test', [
            '--count' => 5,
            '--output' => 'tests/k6/data/test_temp_users.json',
        ])->assertSuccessful();

        $this->assertFileExists(base_path('tests/k6/data/test_temp_users.json'));

        // Bersihkan data
        $this->artisan('cbt:prepare-load-test', [
            '--cleanup' => true,
            '--output' => 'tests/k6/data/test_temp_users.json',
        ])->assertSuccessful();

        $this->assertFileDoesNotExist(base_path('tests/k6/data/test_temp_users.json'));
    }
}
