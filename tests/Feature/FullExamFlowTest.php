<?php

namespace Tests\Feature;

use App\Livewire\Guru\Penilaian\KoreksiAttempt;
use App\Livewire\Guru\Ujian\Monitoring;
use App\Livewire\Siswa\Ujian\Index as SiswaUjianIndex;
use App\Livewire\Siswa\Ujian\Kerjakan;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\GuruMapel;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\SoalOpsi;
use App\Models\Ujian;
use App\Models\UjianKelas;
use App\Models\UjianSoal;
use App\Models\User;
use App\Services\ExamScoringService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FullExamFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $guru;

    private User $guruLain;

    private User $siswa;

    private Kelas $kelas;

    private MataPelajaran $mapel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Utama',
            'email' => 'admin@cbt.com',
            'role' => 'admin',
            'nomor_induk' => 'ADM001',
            'password' => bcrypt('password'),
        ]);

        $this->kelas = Kelas::create([
            'nama' => 'XII MIPA 1',
            'tingkat' => '12',
            'deskripsi' => 'Kelas Uji',
        ]);

        $this->guru = User::create([
            'name' => 'Guru Sains',
            'email' => 'guru.sains@cbt.com',
            'role' => 'guru',
            'nomor_induk' => '198001012010011001',
            'password' => bcrypt('password'),
        ]);

        $this->guruLain = User::create([
            'name' => 'Guru Lain',
            'email' => 'guru.lain@cbt.com',
            'role' => 'guru',
            'nomor_induk' => '198001012010011002',
            'password' => bcrypt('password'),
        ]);

        $this->mapel = MataPelajaran::create([
            'kode' => 'KIM',
            'nama' => 'Kimia Terpadu',
        ]);

        GuruMapel::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'kelas_id' => $this->kelas->id,
        ]);

        $this->siswa = User::create([
            'name' => 'Budi Siswa',
            'email' => 'budi@siswa.cbt',
            'role' => 'siswa',
            'nomor_induk' => '20260001',
            'kelas_id' => $this->kelas->id,
            'password' => bcrypt('password'),
        ]);
    }

    /**
     * Uji alur lengkap end-to-end:
     * 1. Guru buat soal (LaTeX formula) dan jadwal ujian + token.
     * 2. Siswa memasukkan token dan mulai mengerjakan.
     * 3. Siswa menjawab soal (autosave).
     * 4. Terjadi pelanggaran anti-cheat -> status dilanggar, token hangus.
     * 5. Siswa tidak bisa menggunakan token yang sama.
     * 6. Guru me-regenerate token baru di panel monitoring.
     * 7. Siswa masuk kembali dengan token baru dan menyelesaikan ujian.
     * 8. Guru melihat log pelanggaran pada attempt dan menilai soal essay.
     * 9. Skor total terakumulasi dan status needs_grading = false.
     */
    public function test_full_cbt_exam_lifecycle(): void
    {
        // 1. Guru membuat soal berumus matematika/kimia
        $soalPG = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Hitung mol $\\ce{H2O}$ jika massa adalah $36\\text{ gram}$ ($Mr = 18$).',
            'poin' => 50,
        ]);

        $opsiA = SoalOpsi::create([
            'soal_id' => $soalPG->id,
            'label' => 'A',
            'teks' => '$2\\text{ mol}$',
            'is_benar' => true,
            'urutan' => 1,
        ]);

        $opsiB = SoalOpsi::create([
            'soal_id' => $soalPG->id,
            'label' => 'B',
            'teks' => '$1\\text{ mol}$',
            'is_benar' => false,
            'urutan' => 2,
        ]);

        $soalEssay = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'tipe' => 'essay',
            'pertanyaan' => 'Jelaskan hukum Proust tentang perbandingan tetap pada senyawa $\\ce{H2O}$!',
            'poin' => 50,
        ]);

        // Buat Ujian
        $tokenAwal = 'TOKEN1';
        $ujian = Ujian::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'judul' => 'Ujian Stoikiometri Kimia',
            'token' => $tokenAwal,
            'waktu_mulai' => Carbon::now()->subMinutes(10),
            'waktu_selesai' => Carbon::now()->addHours(2),
            'durasi_menit' => 60,
            'kkm' => 75,
            'is_active' => true,
        ]);

        UjianKelas::create(['ujian_id' => $ujian->id, 'kelas_id' => $this->kelas->id]);
        UjianSoal::create(['ujian_id' => $ujian->id, 'soal_id' => $soalPG->id, 'urutan' => 1, 'poin_override' => 50]);
        UjianSoal::create(['ujian_id' => $ujian->id, 'soal_id' => $soalEssay->id, 'urutan' => 2, 'poin_override' => 50]);

        // 2. Siswa memasukkan token yang benar
        $this->actingAs($this->siswa);
        Livewire::test(SiswaUjianIndex::class)
            ->call('startExam', $ujian->id, 'WRONGT')
            ->assertDispatched('swal:alert');

        Livewire::test(SiswaUjianIndex::class)
            ->call('startExam', $ujian->id, $tokenAwal)
            ->assertRedirect();

        $attempt1 = ExamAttempt::where('ujian_id', $ujian->id)->where('user_id', $this->siswa->id)->first();
        $this->assertNotNull($attempt1);
        $this->assertEquals('berlangsung', $attempt1->status);
        $this->assertEquals($tokenAwal, $attempt1->token_used);

        // 3. Siswa menjawab soal PG & Essay
        Livewire::test(Kerjakan::class, ['attempt' => $attempt1])
            ->call('selectSingleOpsi', $opsiA->id)
            ->call('nextQuestion')
            ->set('jawabanTeks', 'Perbandingan massa unsur penyusunnya adalah selalu tetap 1:8.')
            ->call('saveCurrentAnswer');

        $this->assertDatabaseHas('exam_answers', [
            'exam_attempt_id' => $attempt1->id,
            'soal_id' => $soalPG->id,
            'jawaban_teks' => null,
        ]);

        // 4. Terjadi pelanggaran anti-cheat (misal keluar fullscreen)
        Livewire::test(Kerjakan::class, ['attempt' => $attempt1])
            ->call('recordViolation', 'fullscreen_exit', 'Peserta keluar dari mode fullscreen.', ['test' => true])
            ->assertRedirect(route('siswa.ujian.index'));

        $attempt1->refresh();
        $this->assertEquals('dilanggar', $attempt1->status);
        $this->assertEquals(1, $attempt1->violation_count);
        $this->assertDatabaseHas('exam_activity_logs', [
            'exam_attempt_id' => $attempt1->id,
            'event_type' => 'fullscreen_exit',
        ]);

        // 5. Siswa mencoba menggunakan token lama yang sudah dilanggar -> DITOLAK
        Livewire::test(SiswaUjianIndex::class)
            ->call('startExam', $ujian->id, $tokenAwal)
            ->assertDispatched('swal:alert');

        // 6. Guru meregenerasi token baru di panel monitoring
        $this->actingAs($this->guru);
        Livewire::test(Monitoring::class, ['ujian' => $ujian])
            ->call('regenerateToken')
            ->assertDispatched('swal:alert');

        $ujian->refresh();
        $tokenBaru = $ujian->token;
        $this->assertNotEquals($tokenAwal, $tokenBaru);

        // 7. Siswa masuk kembali dengan token baru dan menyelesaikan ujian
        $this->actingAs($this->siswa);
        Livewire::test(SiswaUjianIndex::class)
            ->call('startExam', $ujian->id, $tokenBaru)
            ->assertRedirect();

        $attempt2 = ExamAttempt::where('ujian_id', $ujian->id)
            ->where('user_id', $this->siswa->id)
            ->where('token_used', $tokenBaru)
            ->first();
        $this->assertNotNull($attempt2);
        $this->assertEquals('berlangsung', $attempt2->status);

        // Siswa menjawab dan submit
        Livewire::test(Kerjakan::class, ['attempt' => $attempt2])
            ->call('selectSingleOpsi', $opsiA->id)
            ->call('nextQuestion')
            ->set('jawabanTeks', 'Perbandingan hidrogen dan oksigen selalu 1:8 menurut Proust.')
            ->call('saveCurrentAnswer')
            ->call('submitExam')
            ->assertRedirect(route('siswa.ujian.index'));

        $attempt2->refresh();
        $this->assertEquals('selesai', $attempt2->status);
        $this->assertTrue((bool) $attempt2->needs_grading);
        $this->assertEquals(50.00, (float) $attempt2->score_auto); // PG benar 50 poin

        // 8. Guru memeriksa attempt siswa: melihat log aktivitas dan memberi nilai essay
        $this->actingAs($this->guru);

        $answerEssay = ExamAnswer::where('exam_attempt_id', $attempt2->id)->where('soal_id', $soalEssay->id)->first();

        // Guru mengoreksi essay siswa
        Livewire::test(KoreksiAttempt::class, ['attempt' => $attempt2])
            ->assertSee('Perbandingan hidrogen dan oksigen selalu 1:8 menurut Proust.')
            ->set('scores.'.$answerEssay->id, 45)
            ->set('notes.'.$answerEssay->id, 'Penjelasan sangat bagus!')
            ->call('saveGrades')
            ->assertRedirect(route('guru.penilaian.koreksi-list'));

        // 9. Skor total terakumulasi dan status needs_grading = false
        $attempt2->refresh();
        $this->assertFalse((bool) $attempt2->needs_grading);
        $this->assertEquals(50.00, (float) $attempt2->score_auto);
        $this->assertEquals(45.00, (float) $attempt2->score_essay);
        $this->assertEquals(95.00, (float) $attempt2->score_total);

        $answerEssay = ExamAnswer::where('exam_attempt_id', $attempt2->id)->where('soal_id', $soalEssay->id)->first();
        $this->assertEquals(45.00, (float) $answerEssay->score_obtained);
        $this->assertTrue((bool) $answerEssay->is_graded);
        $this->assertEquals('Penjelasan sangat bagus!', $answerEssay->catatan_guru);
    }

    /**
     * Uji otorisasi role dan isolasi data:
     * - Siswa tidak boleh akses rute admin & guru.
     * - Guru tidak boleh akses ujian milik guru lain.
     */
    public function test_role_authorization_and_isolation(): void
    {
        // Siswa ditolak dari area guru dan admin
        $this->actingAs($this->siswa);
        $this->get('/admin/users')->assertStatus(403);
        $this->get('/guru/ujian')->assertStatus(403);

        // Guru ditolak dari area admin
        $this->actingAs($this->guru);
        $this->get('/admin/users')->assertStatus(403);

        // Guru lain ditolak memonitor ujian guru pertama
        $ujian = Ujian::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'judul' => 'Ujian Rahasia',
            'token' => 'SECRET',
            'waktu_mulai' => Carbon::now()->subMinutes(10),
            'waktu_selesai' => Carbon::now()->addHours(2),
            'durasi_menit' => 60,
            'is_active' => true,
        ]);

        $this->actingAs($this->guruLain);
        $this->get(route('guru.ujian.monitoring', $ujian))->assertStatus(403);
        $this->get(route('guru.ujian.edit', $ujian))->assertStatus(403);
    }

    /**
     * Uji kalkulasi penilaian otomatis untuk semua tipe objektif.
     */
    public function test_automatic_scoring_service(): void
    {
        $soalPGK = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'tipe' => 'pilihan_ganda_kompleks',
            'pertanyaan' => 'Pilih bilangan genap:',
            'poin' => 40,
        ]);
        $opsi1 = SoalOpsi::create(['soal_id' => $soalPGK->id, 'label' => 'A', 'teks' => '2', 'is_benar' => true, 'urutan' => 1]);
        $opsi2 = SoalOpsi::create(['soal_id' => $soalPGK->id, 'label' => 'B', 'teks' => '4', 'is_benar' => true, 'urutan' => 2]);
        $opsi3 = SoalOpsi::create(['soal_id' => $soalPGK->id, 'label' => 'C', 'teks' => '3', 'is_benar' => false, 'urutan' => 3]);

        $soalBS = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'tipe' => 'benar_salah',
            'pertanyaan' => 'Matahari terbit dari timur.',
            'poin' => 30,
        ]);
        $opsiBSBenar = SoalOpsi::create(['soal_id' => $soalBS->id, 'label' => 'Benar', 'teks' => 'Benar', 'is_benar' => true, 'urutan' => 1]);
        $opsiBSSalah = SoalOpsi::create(['soal_id' => $soalBS->id, 'label' => 'Salah', 'teks' => 'Salah', 'is_benar' => false, 'urutan' => 2]);

        $soalIsian = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'tipe' => 'isian_singkat',
            'pertanyaan' => 'Simbol kimia emas adalah...',
            'kunci_jawaban_singkat' => 'Au',
            'poin' => 30,
        ]);

        $ujian = Ujian::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'judul' => 'Ujian Objektif Lengkap',
            'token' => 'AUTO01',
            'waktu_mulai' => Carbon::now()->subMinutes(10),
            'waktu_selesai' => Carbon::now()->addHours(2),
            'durasi_menit' => 60,
            'is_active' => true,
        ]);
        UjianSoal::create(['ujian_id' => $ujian->id, 'soal_id' => $soalPGK->id, 'urutan' => 1, 'poin_override' => 40]);
        UjianSoal::create(['ujian_id' => $ujian->id, 'soal_id' => $soalBS->id, 'urutan' => 2, 'poin_override' => 30]);
        UjianSoal::create(['ujian_id' => $ujian->id, 'soal_id' => $soalIsian->id, 'urutan' => 3, 'poin_override' => 30]);

        $attempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $this->siswa->id,
            'token_used' => 'AUTO01',
            'status' => 'berlangsung',
            'started_at' => Carbon::now()->subMinutes(20),
        ]);

        // Jawab PGK benar sempurna (opsi1 & opsi2)
        ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $soalPGK->id,
            'selected_opsi_ids' => [$opsi1->id, $opsi2->id],
        ]);

        // Jawab Benar/Salah benar
        ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $soalBS->id,
            'selected_opsi_ids' => [$opsiBSBenar->id],
        ]);

        // Jawab Isian benar (case-insensitive "au")
        ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $soalIsian->id,
            'jawaban_teks' => ' au ',
        ]);

        // Evaluasi skor dengan ExamScoringService
        $scoringService = app(ExamScoringService::class);
        $scoringService->gradeAttempt($attempt);

        $attempt->refresh();
        $this->assertEquals(100.00, (float) $attempt->score_auto);
        $this->assertEquals(100.00, (float) $attempt->score_total);
        $this->assertFalse((bool) $attempt->needs_grading);
    }
}
