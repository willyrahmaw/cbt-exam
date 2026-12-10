<?php

namespace Tests\Feature;

use App\Livewire\Guru\Penilaian\KoreksiAttempt;
use App\Livewire\Guru\Soal\Editor as SoalEditor;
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
use App\Services\DynamicQuestionService;
use App\Services\ExamScoringService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DynamicQuestionTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private User $siswaSatu;

    private User $siswaDua;

    private Kelas $kelas;

    private MataPelajaran $mapel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kelas = Kelas::create([
            'nama' => 'XI IPA 1',
            'tingkat' => '11',
            'deskripsi' => 'Kelas Eksperimen',
        ]);

        $this->guru = User::create([
            'name' => 'Guru Matematika',
            'email' => 'guru.mtk@cbt.com',
            'role' => 'guru',
            'nomor_induk' => '198505052010011005',
            'password' => bcrypt('password'),
        ]);

        $this->mapel = MataPelajaran::create([
            'kode' => 'MTK',
            'nama' => 'Matematika Lanjut',
        ]);

        GuruMapel::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'kelas_id' => $this->kelas->id,
        ]);

        $this->siswaSatu = User::create([
            'name' => 'Siswa Satu',
            'email' => 'satu@siswa.cbt',
            'role' => 'siswa',
            'kelas_id' => $this->kelas->id,
            'nomor_induk' => '20261001',
            'password' => bcrypt('password'),
        ]);

        $this->siswaDua = User::create([
            'name' => 'Siswa Dua',
            'email' => 'dua@siswa.cbt',
            'role' => 'siswa',
            'kelas_id' => $this->kelas->id,
            'nomor_induk' => '20261002',
            'password' => bcrypt('password'),
        ]);
    }

    public function test_dynamic_service_evaluates_math_katex_and_avoids_option_collisions(): void
    {
        $service = app(DynamicQuestionService::class);

        $this->assertEquals(17, $service->evaluateExpression('2 + 3 * 5'));
        $this->assertEquals(512, $service->evaluateExpression('2 ^ 3 ^ 2'));
        $this->assertEquals(5, $service->evaluateExpression('sqrt(a * a + b * b)', ['a' => 3, 'b' => 4]));
        $this->assertEquals(6, $service->evaluateExpression('gcd(12, 18)'));
        $this->assertEquals(0.5, round((float) $service->evaluateExpression('sin_deg(30)'), 4));

        $renderedKatexTriple = $service->renderText('$\frac{{{a}}}{{{b}}} = {{a + b}}$', ['a' => 6, 'b' => 2]);
        $this->assertSame('$\frac{6}{2} = 8$', $renderedKatexTriple);

        $renderedKatexSpaced = $service->renderText('$\frac{ {{a}} }{ {{b}} }$', ['a' => 6, 'b' => 2]);
        $this->assertSame('$\frac{ 6 }{ 2 }$', $renderedKatexSpaced);

        // Bila a=2 & b=2, a+b == a*b (sama-sama 4). Generator wajib menghindari kombinasi bertabrakan!
        $params = $service->generateParams([
            'variables' => [
                ['name' => 'a', 'type' => 'int', 'min' => 2, 'max' => 3, 'step' => 1],
                ['name' => 'b', 'type' => 'int', 'min' => 2, 'max' => 3, 'step' => 1],
            ],
        ], 12345, ['{{a + b}}', '{{a * b}}']);

        $opt1 = $service->renderText('{{a + b}}', $params);
        $opt2 = $service->renderText('{{a * b}}', $params);
        $this->assertNotSame($opt1, $opt2);

        $this->assertTrue($service->isAnswerMatch('7.5', '7,5', 0.01));
        $this->assertTrue($service->isAnswerMatch('3.14', '3.15', 0.02));
        $this->assertFalse($service->isAnswerMatch('3.14', '3.50', 0.01));
    }

    public function test_guru_can_save_dynamic_question_and_invalid_formula_is_rejected(): void
    {
        $this->actingAs($this->guru);

        // Ketika mode dinamis diaktifkan, panduan penggunaan dan tombol sisip cepat variabel muncul
        Livewire::test(SoalEditor::class)
            ->set('is_dynamic', true)
            ->assertSee('Panduan Cara Penggunaan Soal Dinamis')
            ->assertSeeHtml("insertChar('{{a}}')");

        // Formula dengan variabel tak dikenal harus ditolak validasi editor
        Livewire::test(SoalEditor::class)
            ->set('mata_pelajaran_id', $this->mapel->id)
            ->set('tipe', 'pilihan_ganda')
            ->set('is_dynamic', true)
            ->set('dynamicVariables', [
                ['name' => 'a', 'type' => 'int', 'min' => 2, 'max' => 8, 'step' => 1, 'options' => ''],
            ])
            ->set('dynamicConstraints', '')
            ->set('pertanyaan', 'Hitung nilai {{a + z}}!')
            ->set('opsis', [
                ['label' => 'A', 'teks' => '{{a}}', 'media_path' => null, 'is_benar' => true],
                ['label' => 'B', 'teks' => '{{a + 1}}', 'media_path' => null, 'is_benar' => false],
            ])
            ->call('save')
            ->assertHasErrors(['dynamicConfig']);

        // Formula valid berhasil disimpan ke tabel soal
        Livewire::test(SoalEditor::class)
            ->set('mata_pelajaran_id', $this->mapel->id)
            ->set('tipe', 'pilihan_ganda')
            ->set('poin', '10')
            ->set('is_dynamic', true)
            ->set('dynamicVariables', [
                ['name' => 'a', 'type' => 'int', 'min' => 2, 'max' => 9, 'step' => 1, 'options' => ''],
                ['name' => 'b', 'type' => 'int', 'min' => 3, 'max' => 11, 'step' => 1, 'options' => ''],
            ])
            ->set('dynamicConstraints', 'a != b')
            ->set('pertanyaan', 'Luas persegi panjang ${{a}}$ x ${{b}}$ adalah?')
            ->set('opsis', [
                ['label' => 'A', 'teks' => '{{a * b}}', 'media_path' => null, 'is_benar' => true],
                ['label' => 'B', 'teks' => '{{a + b}}', 'media_path' => null, 'is_benar' => false],
                ['label' => 'C', 'teks' => '{{2 * (a + b)}}', 'media_path' => null, 'is_benar' => false],
                ['label' => 'D', 'teks' => '{{a * b + 1}}', 'media_path' => null, 'is_benar' => false],
            ])
            ->call('save')
            ->assertHasNoErrors();

        $saved = Soal::where('guru_id', $this->guru->id)->latest('id')->firstOrFail();
        $this->assertTrue($saved->isDynamic());
        $this->assertCount(2, $saved->param_config['variables'] ?? []);
    }

    public function test_students_receive_rendered_dynamic_numbers_and_are_graded_independently(): void
    {
        $pgSoal = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'tipe' => 'pilihan_ganda',
            'is_dynamic' => true,
            'param_config' => [
                'variables' => [
                    ['name' => 'a', 'type' => 'int', 'min' => 3, 'max' => 25, 'step' => 1],
                    ['name' => 'b', 'type' => 'int', 'min' => 2, 'max' => 15, 'step' => 1],
                ],
                'constraints' => ['a > b'],
                'tolerance' => 0.01,
            ],
            'pertanyaan' => 'Hasil pengurangan ${{a}} - {{b}}$ adalah ...',
            'poin' => 50,
        ]);

        $pgCorrect = SoalOpsi::create(['soal_id' => $pgSoal->id, 'label' => 'A', 'teks' => '{{a - b}}', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $pgSoal->id, 'label' => 'B', 'teks' => '{{a + b}}', 'is_benar' => false, 'urutan' => 2]);
        SoalOpsi::create(['soal_id' => $pgSoal->id, 'label' => 'C', 'teks' => '{{a * b}}', 'is_benar' => false, 'urutan' => 3]);

        $isianSoal = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'tipe' => 'isian_singkat',
            'is_dynamic' => true,
            'param_config' => [
                'variables' => [
                    ['name' => 'p', 'type' => 'int', 'min' => 3, 'max' => 19, 'step' => 2],
                ],
                'constraints' => [],
                'tolerance' => 0.01,
            ],
            'pertanyaan' => 'Setengah dari {{p}} adalah ...',
            'kunci_jawaban_singkat' => '{{p / 2}}',
            'poin' => 50,
        ]);

        $essaySoal = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'tipe' => 'essay',
            'is_dynamic' => true,
            'param_config' => [
                'variables' => [
                    ['name' => 'r', 'type' => 'int', 'min' => 5, 'max' => 20, 'step' => 1],
                ],
                'constraints' => [],
                'tolerance' => 0.01,
            ],
            'pertanyaan' => 'Jelaskan cara menghitung luas lingkaran berjari-jari {{r}} cm!',
            'pembahasan' => 'Gunakan L = pi * {{r}}^2 = {{round(pi * r * r, 2)}}',
            'poin' => 20,
        ]);

        $ujian = Ujian::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'judul' => 'Ujian Matematika Dinamis',
            'token' => 'DYN123',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subMinutes(10),
            'waktu_selesai' => Carbon::now()->addHours(2),
            'kkm' => 75,
            'acak_soal' => false,
            'acak_opsi' => false,
            'is_anti_cheat' => false,
            'is_active' => true,
        ]);

        UjianKelas::create(['ujian_id' => $ujian->id, 'kelas_id' => $this->kelas->id]);
        UjianSoal::create(['ujian_id' => $ujian->id, 'soal_id' => $pgSoal->id, 'urutan' => 1]);
        UjianSoal::create(['ujian_id' => $ujian->id, 'soal_id' => $isianSoal->id, 'urutan' => 2]);
        UjianSoal::create(['ujian_id' => $ujian->id, 'soal_id' => $essaySoal->id, 'urutan' => 3]);

        // Siswa 1 mulai ujian
        $this->actingAs($this->siswaSatu);
        Livewire::test(SiswaUjianIndex::class)->call('startExam', $ujian->id, 'DYN123');
        $attempt1 = ExamAttempt::where('user_id', $this->siswaSatu->id)->firstOrFail();

        $ans1Pg = ExamAnswer::where('exam_attempt_id', $attempt1->id)->where('soal_id', $pgSoal->id)->firstOrFail();
        $ans1Isian = ExamAnswer::where('exam_attempt_id', $attempt1->id)->where('soal_id', $isianSoal->id)->firstOrFail();

        $this->assertIsArray($ans1Pg->rendered_params);
        $this->assertGreaterThan($ans1Pg->rendered_params['b'], $ans1Pg->rendered_params['a']);
        $this->assertNotNull($ans1Isian->expected_answer);

        $expectedPertanyaan1 = 'Hasil pengurangan $'.$ans1Pg->rendered_params['a'].' - '.$ans1Pg->rendered_params['b'].'$ adalah ...';
        $expectedOpsi1 = (string) ($ans1Pg->rendered_params['a'] - $ans1Pg->rendered_params['b']);

        $kerjakan1 = Livewire::test(Kerjakan::class, ['attempt' => $attempt1])
            ->assertSet('currentPertanyaan', $expectedPertanyaan1);

        $renderedOpsis1 = $kerjakan1->get('currentOpsis');
        $this->assertSame($expectedOpsi1, $renderedOpsis1[0]['teks']);

        // Siswa 1 jawab PG benar + isian singkat pakai koma desimal
        $kerjakan1->call('selectSingleOpsi', $pgCorrect->id);
        $kerjakan1->call('goToQuestion', 1);
        $kerjakan1->set('jawabanTeks', str_replace('.', ',', (string) $ans1Isian->expected_answer));
        $kerjakan1->call('saveCurrentAnswer');

        app(ExamScoringService::class)->gradeAttempt($attempt1->fresh(), 'selesai');
        $attempt1->refresh();
        $this->assertSame(100.0, (float) $attempt1->score_auto);
        $this->assertTrue($attempt1->needs_grading);

        // Siswa 2 mulai ujian
        $this->actingAs($this->siswaDua);
        Livewire::test(SiswaUjianIndex::class)->call('startExam', $ujian->id, 'DYN123');
        $attempt2 = ExamAttempt::where('user_id', $this->siswaDua->id)->firstOrFail();
        $ans2Isian = ExamAnswer::where('exam_attempt_id', $attempt2->id)->where('soal_id', $isianSoal->id)->firstOrFail();

        $this->assertIsArray($ans2Isian->rendered_params);

        // Pastikan guru pada halaman Koreksi Essay melihat angka ter-render milik Siswa 1 (bukan placeholder {{r}})
        $ans1Essay = ExamAnswer::where('exam_attempt_id', $attempt1->id)->where('soal_id', $essaySoal->id)->firstOrFail();
        $r1 = $ans1Essay->rendered_params['r'];

        $this->actingAs($this->guru);
        Livewire::test(KoreksiAttempt::class, ['attempt' => $attempt1])
            ->assertSee("berjari-jari {$r1} cm")
            ->assertDontSee('{{r}}');
    }
}
