<?php

namespace Tests\Feature;

use App\Livewire\Guru\Penilaian\KoreksiAttempt;
use App\Models\ExamActivityLog;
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

class GuruPenilaianTest extends TestCase
{
    use RefreshDatabase;

    private User $guru1;

    private User $guru2;

    private User $siswa;

    private Kelas $kelas;

    private MataPelajaran $mapelFisika;

    private Ujian $ujianFisika;

    private Soal $soalPG;

    private Soal $soalEssay;

    private ExamAttempt $attempt;

    private ExamAnswer $ansEssay;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guru1 = User::create([
            'name' => 'Guru Penilai',
            'email' => 'penilai@guru.cbt',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);

        $this->guru2 = User::create([
            'name' => 'Guru Lain',
            'email' => 'lain@guru.cbt',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);

        $this->kelas = Kelas::create(['nama' => 'XI MIPA 1', 'tingkat' => 11]);

        $this->siswa = User::create([
            'name' => 'Rian Siswa',
            'email' => 'rian@siswa.cbt',
            'role' => 'siswa',
            'kelas_id' => $this->kelas->id,
            'nomor_induk' => '20261150',
            'password' => bcrypt('password'),
        ]);

        $this->mapelFisika = MataPelajaran::create(['kode' => 'FIS', 'nama' => 'Fisika']);

        // Soal 1: PG (10 poin)
        $this->soalPG = Soal::create([
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $this->mapelFisika->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Gaya tarik bumi disebut...',
            'poin' => 10.0,
        ]);

        SoalOpsi::create([
            'soal_id' => $this->soalPG->id,
            'label' => 'A',
            'teks' => 'Gravitasi',
            'is_benar' => true,
        ]);

        // Soal 2: Essay (30 poin)
        $this->soalEssay = Soal::create([
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $this->mapelFisika->id,
            'tipe' => 'essay',
            'pertanyaan' => 'Jelaskan hukum gravitasi Newton dan tuliskan rumusnya!',
            'poin' => 30.0,
            'pembahasan' => 'Rumus: $F = G \\frac{m_1 m_2}{r^2}$. Menyatakan gaya tarik menarik sebanding dengan massa dan berbanding terbalik kuadrat jarak.',
        ]);

        $this->ujianFisika = Ujian::create([
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $this->mapelFisika->id,
            'judul' => 'Penilaian Harian Gravitasi',
            'token' => 'GRAVIT',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subHours(2),
            'waktu_selesai' => Carbon::now()->addHour(),
            'kkm' => 75.0,
            'is_active' => true,
        ]);
        $this->ujianFisika->kelas()->attach($this->kelas->id);
        $this->ujianFisika->soals()->attach([
            $this->soalPG->id => ['urutan' => 1, 'poin_override' => 10.0],
            $this->soalEssay->id => ['urutan' => 2, 'poin_override' => 30.0],
        ]);

        // Attempt siswa selesai dengan kebutuhan koreksi essay
        $this->attempt = ExamAttempt::create([
            'ujian_id' => $this->ujianFisika->id,
            'user_id' => $this->siswa->id,
            'token_used' => 'GRAVIT',
            'status' => 'selesai',
            'started_at' => Carbon::now()->subMinutes(50),
            'finished_at' => Carbon::now()->subMinutes(10),
            'score_auto' => 10.0,
            'score_essay' => 0.0,
            'score_total' => 10.0,
            'needs_grading' => true,
            'violation_count' => 1,
        ]);

        // Jawaban PG (sudah dinilai auto)
        ExamAnswer::create([
            'exam_attempt_id' => $this->attempt->id,
            'soal_id' => $this->soalPG->id,
            'is_ragu' => false,
            'is_correct' => true,
            'score_obtained' => 10.0,
            'is_graded' => true,
        ]);

        // Jawaban Essay (menunggu koreksi)
        $this->ansEssay = ExamAnswer::create([
            'exam_attempt_id' => $this->attempt->id,
            'soal_id' => $this->soalEssay->id,
            'jawaban_teks' => 'Hukum gravitasi menyatakan bahwa setiap massa menarik massa lain dengan gaya $F = G(m1*m2)/r^2$.',
            'is_ragu' => false,
            'is_graded' => false,
            'score_obtained' => 0.0,
        ]);

        // Catatan log aktivitas siswa
        ExamActivityLog::create([
            'exam_attempt_id' => $this->attempt->id,
            'event_type' => 'fullscreen_exit',
            'description' => 'Siswa keluar dari layar penuh / fullscreen',
            'created_at' => Carbon::now()->subMinutes(30),
        ]);
    }

    public function test_guru_can_view_koreksi_list_and_sees_only_attempts_needing_grading(): void
    {
        $this->actingAs($this->guru1);

        $response = $this->get(route('guru.penilaian.koreksi-list'));
        $response->assertOk();
        $response->assertSee('Rian Siswa');
        $response->assertSee('Penilaian Harian Gravitasi');
        $response->assertSee('Menunggu Koreksi');

        // Guru lain tidak boleh melihat attempt ujian milik guru 1
        $this->actingAs($this->guru2);
        $responseLain = $this->get(route('guru.penilaian.koreksi-list'));
        $responseLain->assertOk();
        $responseLain->assertDontSee('Rian Siswa');
    }

    public function test_guru_can_view_koreksi_attempt_page_with_student_answers_and_activity_logs(): void
    {
        $this->actingAs($this->guru1);

        $response = $this->get(route('guru.penilaian.koreksi', $this->attempt));
        $response->assertOk();
        $response->assertSee('Lembar Koreksi: Rian Siswa');
        $response->assertSee('Jelaskan hukum gravitasi Newton dan tuliskan rumusnya!');
        $response->assertSee('Hukum gravitasi menyatakan bahwa setiap massa menarik massa lain');
        // Verifikasi log mencurigakan tampil di halaman koreksi siswa
        $response->assertSee('Perhatian: Terdeteksi 1 Aktivitas Pelanggaran');
        $response->assertSee('fullscreen_exit');
    }

    public function test_guru_can_grade_essay_and_needs_grading_becomes_false_and_scores_are_updated(): void
    {
        $this->actingAs($this->guru1);

        Livewire::test(KoreksiAttempt::class, ['attempt' => $this->attempt])
            ->set("scores.{$this->ansEssay->id}", 25.0)
            ->set("notes.{$this->ansEssay->id}", 'Jawaban lengkap dan rumus benar.')
            ->call('saveGrades')
            ->assertRedirect(route('guru.penilaian.koreksi-list'));

        $this->attempt->refresh();
        $this->ansEssay->refresh();

        // Verifikasi skor essay dan total terupdate
        $this->assertEquals(25.0, (float) $this->attempt->score_essay);
        $this->assertEquals(35.0, (float) $this->attempt->score_total); // 10 (auto) + 25 (essay)
        $this->assertFalse((bool) $this->attempt->needs_grading); // Status menunggu koreksi berubah jadi false!

        // Verifikasi detail jawaban essay
        $this->assertTrue((bool) $this->ansEssay->is_graded);
        $this->assertEquals(25.0, (float) $this->ansEssay->score_obtained);
        $this->assertEquals('Jawaban lengkap dan rumus benar.', $this->ansEssay->catatan_guru);
        $this->assertEquals($this->guru1->id, $this->ansEssay->graded_by);
    }

    public function test_essay_grade_cannot_exceed_max_points(): void
    {
        $this->actingAs($this->guru1);

        // Maksimal poin adalah 30.0, beri nilai 35.0 (melebihi batas)
        Livewire::test(KoreksiAttempt::class, ['attempt' => $this->attempt])
            ->set("scores.{$this->ansEssay->id}", 35.0)
            ->call('saveGrades')
            ->assertHasErrors(["scores.{$this->ansEssay->id}"]);

        $this->attempt->refresh();
        $this->assertTrue((bool) $this->attempt->needs_grading);
    }

    public function test_guru_can_view_rekap_nilai_with_kkm_and_statistics(): void
    {
        $this->actingAs($this->guru1);

        $response = $this->get(route('guru.penilaian.rekap', ['filterUjianId' => $this->ujianFisika->id]));
        $response->assertOk();
        $response->assertSee('Rekapitulasi Nilai Siswa');
        $response->assertSee('Penilaian Harian Gravitasi');
        $response->assertSee('Rian Siswa');
    }

    public function test_guru_can_export_nilai_to_excel_and_csv(): void
    {
        $this->actingAs($this->guru1);

        $responseExcel = $this->get(route('guru.penilaian.export', ['ujian' => $this->ujianFisika->id, 'format' => 'xlsx']));
        $responseExcel->assertOk();
        $responseExcel->assertHeader('content-disposition');

        $responseCsv = $this->get(route('guru.penilaian.export', ['ujian' => $this->ujianFisika->id, 'format' => 'csv']));
        $responseCsv->assertOk();
        $responseCsv->assertHeader('content-disposition');
    }

    public function test_guru_cannot_access_or_grade_another_gurus_exam_attempt(): void
    {
        $this->actingAs($this->guru2);

        $response = $this->get(route('guru.penilaian.koreksi', $this->attempt));
        $response->assertForbidden();

        $responseExport = $this->get(route('guru.penilaian.export', ['ujian' => $this->ujianFisika->id]));
        $responseExport->assertForbidden();
    }
}
