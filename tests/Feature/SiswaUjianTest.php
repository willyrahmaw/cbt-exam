<?php

namespace Tests\Feature;

use App\Livewire\Siswa\Ujian\Index;
use App\Livewire\Siswa\Ujian\Kerjakan;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\SoalOpsi;
use App\Models\Ujian;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SiswaUjianTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private User $siswa1;

    private User $siswaLain;

    private Kelas $kelasA;

    private Kelas $kelasB;

    private MataPelajaran $mapelFisika;

    private Ujian $ujianFisika;

    private Soal $soalPG;

    private Soal $soalEssay;

    private SoalOpsi $opsiA;

    private SoalOpsi $opsiB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guru = User::create([
            'name' => 'Pak Guru Fisika',
            'email' => 'guru@cbt.com',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);

        $this->kelasA = Kelas::create(['nama' => 'X MIPA 1', 'tingkat' => 10]);
        $this->kelasB = Kelas::create(['nama' => 'X MIPA 2', 'tingkat' => 10]);

        $this->siswa1 = User::create([
            'name' => 'Ahmad Siswa',
            'email' => 'ahmad@siswa.cbt',
            'role' => 'siswa',
            'kelas_id' => $this->kelasA->id,
            'nomor_induk' => 'NISN1001',
            'password' => bcrypt('password'),
        ]);

        $this->siswaLain = User::create([
            'name' => 'Siswa Kelas Lain',
            'email' => 'lain@siswa.cbt',
            'role' => 'siswa',
            'kelas_id' => $this->kelasB->id,
            'nomor_induk' => 'NISN1002',
            'password' => bcrypt('password'),
        ]);

        $this->mapelFisika = MataPelajaran::create(['kode' => 'FIS', 'nama' => 'Fisika']);

        // Soal 1: Pilihan Ganda (10 Poin)
        $this->soalPG = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapelFisika->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Satuan SI dari gaya adalah...',
            'poin' => 10.0,
        ]);

        $this->opsiA = SoalOpsi::create([
            'soal_id' => $this->soalPG->id,
            'label' => 'A',
            'teks' => 'Newton',
            'is_benar' => true,
        ]);

        $this->opsiB = SoalOpsi::create([
            'soal_id' => $this->soalPG->id,
            'label' => 'B',
            'teks' => 'Joule',
            'is_benar' => false,
        ]);

        // Soal 2: Essay (25 Poin)
        $this->soalEssay = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapelFisika->id,
            'tipe' => 'essay',
            'pertanyaan' => 'Jelaskan perbedaan antara kecepatan dan kelajuan!',
            'poin' => 25.0,
        ]);

        // Ujian aktif
        $this->ujianFisika = Ujian::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapelFisika->id,
            'judul' => 'Ulangan Harian Kinematika',
            'token' => 'KINEMA',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subMinutes(10),
            'waktu_selesai' => Carbon::now()->addHours(2),
            'kkm' => 75.0,
            'is_active' => true,
        ]);
        $this->ujianFisika->kelas()->attach($this->kelasA->id);
        $this->ujianFisika->soals()->attach([
            $this->soalPG->id => ['urutan' => 1, 'poin_override' => 10.0],
            $this->soalEssay->id => ['urutan' => 2, 'poin_override' => 25.0],
        ]);
    }

    public function test_student_sees_only_exams_scheduled_for_their_class(): void
    {
        $this->actingAs($this->siswa1);
        $res1 = $this->get(route('siswa.ujian.index'));
        $res1->assertOk();
        $res1->assertSee('Ulangan Harian Kinematika');

        // Siswa di kelas B tidak boleh melihat ujian kelas A
        $this->actingAs($this->siswaLain);
        $res2 = $this->get(route('siswa.ujian.index'));
        $res2->assertOk();
        $res2->assertDontSee('Ulangan Harian Kinematika');
    }

    public function test_student_must_input_correct_token_to_start_exam(): void
    {
        $this->actingAs($this->siswa1);

        // Token salah
        Livewire::test(Index::class)
            ->call('startExam', $this->ujianFisika->id, 'WRONGG')
            ->assertDispatched('swal:alert');

        $this->assertDatabaseMissing('exam_attempts', [
            'ujian_id' => $this->ujianFisika->id,
            'user_id' => $this->siswa1->id,
        ]);

        // Token benar
        Livewire::test(Index::class)
            ->call('startExam', $this->ujianFisika->id, 'KINEMA')
            ->assertRedirect();

        $this->assertDatabaseHas('exam_attempts', [
            'ujian_id' => $this->ujianFisika->id,
            'user_id' => $this->siswa1->id,
            'token_used' => 'KINEMA',
            'status' => 'berlangsung',
        ]);

        $attempt = ExamAttempt::where('user_id', $this->siswa1->id)->first();
        $this->assertEquals(2, $attempt->answers()->count());
    }

    public function test_student_cannot_reuse_same_token_if_previous_attempt_was_dilanggar(): void
    {
        // Buat attempt sebelumnya yang terkena pelanggaran dengan token 'KINEMA'
        ExamAttempt::create([
            'ujian_id' => $this->ujianFisika->id,
            'user_id' => $this->siswa1->id,
            'token_used' => 'KINEMA',
            'status' => 'dilanggar',
            'started_at' => Carbon::now()->subMinutes(30),
            'finished_at' => Carbon::now()->subMinutes(20),
            'violation_count' => 1,
        ]);

        $this->actingAs($this->siswa1);

        // Mencoba masuk kembali memakai token yang sama persis
        Livewire::test(Index::class)
            ->call('startExam', $this->ujianFisika->id, 'KINEMA')
            ->assertDispatched('swal:alert');

        // Tidak boleh ada attempt baru yang berstatus berlangsung dengan token KINEMA
        $this->assertDatabaseMissing('exam_attempts', [
            'ujian_id' => $this->ujianFisika->id,
            'user_id' => $this->siswa1->id,
            'status' => 'berlangsung',
        ]);
    }

    public function test_student_can_answer_questions_and_answers_are_autosaved(): void
    {
        $attempt = ExamAttempt::create([
            'ujian_id' => $this->ujianFisika->id,
            'user_id' => $this->siswa1->id,
            'token_used' => 'KINEMA',
            'status' => 'berlangsung',
            'started_at' => Carbon::now(),
        ]);

        $ans1 = ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $this->soalPG->id,
            'is_ragu' => false,
        ]);

        $ans2 = ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $this->soalEssay->id,
            'is_ragu' => false,
        ]);

        $this->actingAs($this->siswa1);

        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->assertSee('Satuan SI dari gaya adalah...')
            ->call('selectSingleOpsi', $this->opsiA->id);

        // Verifikasi jawaban PG tersimpan di database
        $this->assertDatabaseHas('exam_answers', [
            'id' => $ans1->id,
            'selected_opsi_ids' => json_encode([$this->opsiA->id]),
        ]);

        // Pindah ke soal nomor 2 (Essay)
        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->call('goToQuestion', 1)
            ->assertSee('Jelaskan perbedaan antara kecepatan dan kelajuan!')
            ->set('jawabanTeks', 'Kecepatan adalah besaran vektor sedangkan kelajuan adalah besaran skalar.')
            ->call('saveCurrentAnswer');

        // Verifikasi jawaban Essay tersimpan di database
        $this->assertDatabaseHas('exam_answers', [
            'id' => $ans2->id,
            'jawaban_teks' => 'Kecepatan adalah besaran vektor sedangkan kelajuan adalah besaran skalar.',
        ]);
    }

    public function test_student_can_toggle_ragu_ragu_status(): void
    {
        $attempt = ExamAttempt::create([
            'ujian_id' => $this->ujianFisika->id,
            'user_id' => $this->siswa1->id,
            'token_used' => 'KINEMA',
            'status' => 'berlangsung',
            'started_at' => Carbon::now(),
        ]);

        $ans1 = ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $this->soalPG->id,
            'is_ragu' => false,
        ]);

        $this->actingAs($this->siswa1);

        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->call('toggleRagu')
            ->assertSet('isRagu', true);

        $this->assertTrue((bool) $ans1->fresh()->is_ragu);

        // Toggle kembali
        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->call('toggleRagu')
            ->assertSet('isRagu', false);

        $this->assertFalse((bool) $ans1->fresh()->is_ragu);
    }

    public function test_student_refresh_persists_saved_answers_and_navigation_status(): void
    {
        $attempt = ExamAttempt::create([
            'ujian_id' => $this->ujianFisika->id,
            'user_id' => $this->siswa1->id,
            'token_used' => 'KINEMA',
            'status' => 'berlangsung',
            'started_at' => Carbon::now(),
        ]);

        $ans1 = ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $this->soalPG->id,
            'is_ragu' => false,
        ]);

        $ans2 = ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $this->soalEssay->id,
            'is_ragu' => false,
        ]);

        $this->actingAs($this->siswa1);

        // Siswa menjawab soal 1
        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->call('selectSingleOpsi', $this->opsiA->id);

        // Simulasikan browser refresh / reload halaman ujian
        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->assertSet('currentQuestionIndex', 0)
            ->assertSet('selectedOpsiIds', [$this->opsiA->id])
            ->assertSee('Newton');
    }

    public function test_student_submits_exam_auto_grades_objective_and_flags_needs_grading_for_essay(): void
    {
        $attempt = ExamAttempt::create([
            'ujian_id' => $this->ujianFisika->id,
            'user_id' => $this->siswa1->id,
            'token_used' => 'KINEMA',
            'status' => 'berlangsung',
            'started_at' => Carbon::now(),
        ]);

        // Jawaban PG Benar
        $ans1 = ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $this->soalPG->id,
            'selected_opsi_ids' => [$this->opsiA->id],
            'is_ragu' => false,
        ]);

        // Jawaban Essay
        $ans2 = ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $this->soalEssay->id,
            'jawaban_teks' => 'Penjelasan essay siswa.',
            'is_ragu' => false,
        ]);

        $this->actingAs($this->siswa1);

        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->call('submitExam')
            ->assertDispatched('exam:finished')
            ->assertRedirect(route('siswa.ujian.index'));

        $attempt->refresh();
        $this->assertEquals('selesai', $attempt->status);
        $this->assertEquals(10.0, (float) $attempt->score_auto); // PG benar dapat 10 poin
        $this->assertEquals(0.0, (float) $attempt->score_essay); // Essay belum dinilai
        $this->assertEquals(10.0, (float) $attempt->score_total);
        $this->assertTrue((bool) $attempt->needs_grading); // Wajib true karena ada soal essay
    }

    public function test_server_timer_expiration_auto_submits_as_waktu_habis(): void
    {
        $attempt = ExamAttempt::create([
            'ujian_id' => $this->ujianFisika->id,
            'user_id' => $this->siswa1->id,
            'token_used' => 'KINEMA',
            'status' => 'berlangsung',
            'started_at' => Carbon::now()->subMinutes(10),
        ]);

        ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $this->soalPG->id,
            'selected_opsi_ids' => [$this->opsiA->id],
        ]);

        $this->actingAs($this->siswa1);

        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->call('timeExpired')
            ->assertDispatched('exam:finished')
            ->assertRedirect(route('siswa.ujian.index'));

        $attempt->refresh();
        $this->assertEquals('waktu_habis', $attempt->status);
    }

    public function test_exam_screen_renders_font_resizing_and_high_contrast_accessibility_controls(): void
    {
        $attempt = ExamAttempt::create([
            'ujian_id' => $this->ujianFisika->id,
            'user_id' => $this->siswa1->id,
            'token_used' => 'KINEMA',
            'status' => 'berlangsung',
            'started_at' => Carbon::now(),
        ]);

        $this->actingAs($this->siswa1);

        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->assertSee('A-')
            ->assertSee('A+')
            ->assertSee('Kontras')
            ->assertSee('setFontSize', false)
            ->assertSee('toggleHighContrast', false);
    }

    public function test_cannot_submit_exam_if_any_question_is_marked_ragu_ragu(): void
    {
        $attempt = ExamAttempt::create([
            'ujian_id' => $this->ujianFisika->id,
            'user_id' => $this->siswa1->id,
            'token_used' => 'KINEMA',
            'status' => 'berlangsung',
            'started_at' => Carbon::now(),
        ]);

        ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $this->soalPG->id,
            'selected_opsi_ids' => [$this->opsiA->id],
            'is_ragu' => true,
        ]);

        $this->actingAs($this->siswa1);

        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->assertSee('Masih Ada 1 Soal Ragu-Ragu')
            ->call('submitExam')
            ->assertDispatched('swal:alert');

        $attempt->refresh();
        // Status tetap berlangsung, tidak boleh selesai
        $this->assertEquals('berlangsung', $attempt->status);

        // Setelah ragu-ragu dihilangkan (Tandai Yakin)
        ExamAnswer::where('exam_attempt_id', $attempt->id)->update(['is_ragu' => false]);

        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->call('submitExam')
            ->assertDispatched('exam:finished')
            ->assertRedirect(route('siswa.ujian.index'));

        $attempt->refresh();
        $this->assertEquals('selesai', $attempt->status);
    }

    public function test_exam_screen_renders_mobile_friendly_elements(): void
    {
        $attempt = ExamAttempt::create([
            'ujian_id' => $this->ujianFisika->id,
            'user_id' => $this->siswa1->id,
            'token_used' => 'KINEMA',
            'status' => 'berlangsung',
            'started_at' => Carbon::now(),
        ]);

        $this->actingAs($this->siswa1);

        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->assertSee('safe-bottom', false)
            ->assertSee('showMobileNav', false)
            ->assertSee('Peta Soal', false)
            ->assertSee('SOAL NO. 1')
            ->assertSee('Prev')
            ->assertSee('Kumpulkan');
    }

    public function test_student_can_answer_french_and_javanese_questions_with_multibyte_case_insensitive_scoring(): void
    {
        $mapelFr = MataPelajaran::create(['kode' => 'FRA', 'nama' => 'Bahasa Prancis']);

        // Soal 1: Isian singkat Prancis dengan aksen
        $soalFr = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $mapelFr->id,
            'tipe' => 'isian_singkat',
            'pertanyaan' => 'Traduisez en français le mot « sekolah » :',
            'poin' => 50,
            'kunci_jawaban_singkat' => 'école',
        ]);

        // Soal 2: Isian singkat Jawa dengan Aksara Jawa
        $soalJv = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $mapelFr->id,
            'tipe' => 'isian_singkat',
            'pertanyaan' => 'Tulisen tembung « sekolah » nganggo aksara Jawa :',
            'poin' => 50,
            'kunci_jawaban_singkat' => 'ꦱꦼꦏꦺꦴꦭꦃ',
        ]);

        $ujian = Ujian::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $mapelFr->id,
            'judul' => 'Ujian Bahasa & Aksara',
            'token' => 'LANG99',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subMinute(),
            'waktu_selesai' => Carbon::now()->addHour(),
            'kkm' => 75,
            'is_active' => true,
        ]);
        $ujian->soals()->attach([$soalFr->id, $soalJv->id]);
        $ujian->kelas()->attach($this->kelasA->id);

        $attempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $this->siswa1->id,
            'token_used' => 'LANG99',
            'status' => 'berlangsung',
            'started_at' => Carbon::now(),
        ]);

        ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $soalFr->id,
            'is_ragu' => false,
        ]);

        ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $soalJv->id,
            'is_ragu' => false,
        ]);

        $this->actingAs($this->siswa1);

        // Siswa menjawab Soal 1 dengan huruf kapital beraksen (ÉCOLE)
        // Dan Soal 2 dengan aksara Jawa (ꦱꦼꦏꦺꦴꦭꦃ)
        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->assertSee('Karakter Khusus (Jepang / Jerman / Prancis / Jawa)', false)
            ->set('jawabanTeks', 'ÉCOLE')
            ->call('nextQuestion')
            ->set('jawabanTeks', 'ꦱꦼꦏꦺꦴꦭꦃ')
            ->call('submitExam');

        $attempt->refresh();
        $this->assertEquals('selesai', $attempt->status);
        // Nilai otomatis harus 100 karena kedua isian singkat benar (termasuk case-insensitive multibyte ÉCOLE -> école)
        $this->assertEquals(100.0, (float) $attempt->score_auto);
        $this->assertEquals(100.0, (float) $attempt->score_total);
    }

    public function test_student_can_view_and_answer_question_with_image_options(): void
    {
        $soalGambar = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapelFisika->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Perhatikan gambar rangkaian listrik berikut! Manakah konfigurasi paralel yang tepat?',
            'poin' => 10,
        ]);

        $opsi1 = SoalOpsi::create([
            'soal_id' => $soalGambar->id,
            'label' => 'A',
            'teks' => 'Rangkaian 1',
            'media_path' => 'soal_images/sample_paralel.webp',
            'is_benar' => true,
            'urutan' => 1,
        ]);

        $opsi2 = SoalOpsi::create([
            'soal_id' => $soalGambar->id,
            'label' => 'B',
            'teks' => 'Rangkaian 2',
            'media_path' => 'soal_images/sample_seri.webp',
            'is_benar' => false,
            'urutan' => 2,
        ]);

        $ujian = Ujian::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapelFisika->id,
            'judul' => 'Ujian Fisika Bergambar',
            'token' => 'GAMBAR',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subMinute(),
            'waktu_selesai' => Carbon::now()->addHour(),
            'kkm' => 70,
            'is_active' => true,
        ]);
        $ujian->soals()->attach([$soalGambar->id]);
        $ujian->kelas()->attach($this->kelasA->id);

        $attempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $this->siswa1->id,
            'token_used' => 'GAMBAR',
            'status' => 'berlangsung',
            'started_at' => Carbon::now(),
        ]);

        $ans = ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $soalGambar->id,
            'is_ragu' => false,
        ]);

        $this->actingAs($this->siswa1);

        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->assertSee('sample_paralel.webp')
            ->assertSee('sample_seri.webp')
            ->assertSee('Klik untuk perbesar gambar')
            ->call('selectSingleOpsi', $opsi1->id)
            ->call('submitExam');

        $attempt->refresh();
        $this->assertEquals('selesai', $attempt->status);
        $this->assertEquals(10.0, (float) $attempt->score_auto);
        $this->assertEquals(10.0, (float) $attempt->score_total);

        $ans->refresh();
        $this->assertEquals([$opsi1->id], $ans->selected_opsi_ids);
    }

    public function test_student_can_answer_german_questions_with_multibyte_and_eszett_scoring(): void
    {
        $mapelDeu = MataPelajaran::create(['kode' => 'DEU', 'nama' => 'Bahasa & Sastra Jerman']);

        $soal1 = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $mapelDeu->id,
            'tipe' => 'isian_singkat',
            'pertanyaan' => 'Wie heißt das deutsche Wort für « sekolah »?',
            'poin' => 50,
            'kunci_jawaban_singkat' => 'die Schule | Schule',
        ]);

        $soal2 = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $mapelDeu->id,
            'tipe' => 'isian_singkat',
            'pertanyaan' => 'Gegenteil von « klein » mit Eszett (ß):',
            'poin' => 50,
            'kunci_jawaban_singkat' => 'groß',
        ]);

        $ujian = Ujian::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $mapelDeu->id,
            'judul' => 'Ujian Bahasa Jerman',
            'token' => 'DEUTSCH',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subMinute(),
            'waktu_selesai' => Carbon::now()->addHour(),
            'kkm' => 70,
            'is_active' => true,
        ]);
        $ujian->soals()->attach([$soal1->id, $soal2->id]);
        $ujian->kelas()->attach($this->kelasA->id);

        $attempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $this->siswa1->id,
            'token_used' => 'DEUTSCH',
            'status' => 'berlangsung',
            'started_at' => Carbon::now(),
        ]);

        ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $soal1->id,
            'is_ragu' => false,
        ]);

        ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $soal2->id,
            'is_ragu' => false,
        ]);

        $this->actingAs($this->siswa1);

        // Siswa menjawab Soal 1 dengan 'SCHULE' (kapital) dan Soal 2 dengan 'gross' (fleksibilitas ss untuk ß)
        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->assertSee('Karakter Khusus (Jepang / Jerman / Prancis / Jawa)')
            ->set('jawabanTeks', 'SCHULE')
            ->call('nextQuestion')
            ->set('jawabanTeks', 'gross')
            ->call('submitExam');

        $attempt->refresh();
        $this->assertEquals('selesai', $attempt->status);
        $this->assertEquals(100.0, (float) $attempt->score_auto);
        $this->assertEquals(100.0, (float) $attempt->score_total);
    }

    public function test_student_can_answer_japanese_questions_with_kana_kanji_and_zenkaku_normalization(): void
    {
        $soalJpn1 = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapelFisika->id,
            'tipe' => 'isian_singkat',
            'pertanyaan' => 'Bagaimanakah penulisan kosakata bahasa Jepang untuk « sekolah »?',
            'poin' => 50,
            'kunci_jawaban_singkat' => 'がっこう | 学校 | gakkou',
        ]);

        $soalJpn2 = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapelFisika->id,
            'tipe' => 'isian_singkat',
            'pertanyaan' => 'Sebutkan nama ibukota Jepang (Tokyo) dalam huruf Katakana:',
            'poin' => 50,
            'kunci_jawaban_singkat' => 'トウキョウ | とうきょう | tokyo',
        ]);

        $ujian = Ujian::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapelFisika->id,
            'judul' => 'Ujian Bahasa Jepang Nihongo N5',
            'deskripsi' => 'Ujian bahasa Jepang',
            'waktu_mulai' => Carbon::now()->subHour(),
            'waktu_selesai' => Carbon::now()->addHour(),
            'durasi_menit' => 60,
            'token' => 'NIHONGO',
            'is_active' => true,
        ]);

        $ujian->soals()->attach([$soalJpn1->id, $soalJpn2->id]);
        $ujian->kelas()->attach($this->kelasA->id);

        $attempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $this->siswa1->id,
            'token_used' => 'NIHONGO',
            'status' => 'berlangsung',
            'started_at' => Carbon::now(),
        ]);

        ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $soalJpn1->id,
            'is_ragu' => false,
        ]);

        ExamAnswer::create([
            'exam_attempt_id' => $attempt->id,
            'soal_id' => $soalJpn2->id,
            'is_ragu' => false,
        ]);

        $this->actingAs($this->siswa1);

        // Siswa menjawab Soal 1 dengan Hiragana 'がっこう' dan Soal 2 dengan Katakana 'トウキョウ'
        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->assertSee('Karakter Khusus (Jepang / Jerman / Prancis / Jawa)')
            ->set('jawabanTeks', 'がっこう')
            ->call('nextQuestion')
            ->set('jawabanTeks', 'トウキョウ。') // dengan tanda baca titik jepang, tetap benar
            ->call('submitExam');

        $attempt->refresh();
        $this->assertEquals('selesai', $attempt->status);
        $this->assertEquals(100.0, (float) $attempt->score_auto);
        $this->assertEquals(100.0, (float) $attempt->score_total);
    }
}
