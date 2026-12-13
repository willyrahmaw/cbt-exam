<?php

namespace Tests\Feature;

use App\Exports\SoalsExport;
use App\Imports\SoalsImport;
use App\Livewire\Guru\Soal\Editor as SoalEditor;
use App\Livewire\Siswa\Ujian\Kerjakan;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\SoalOpsi;
use App\Models\Ujian;
use App\Models\User;
use App\Services\ExamQuestionCache;
use App\Services\ExamScoringService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PenjodohanQuestionTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private User $siswa;

    private Kelas $kelas;

    private MataPelajaran $mapel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kelas = Kelas::create(['nama' => 'XI MIPA 1', 'tingkat' => 11]);
        $this->guru = User::create([
            'name' => 'Guru Fisika',
            'email' => 'guru.match@cbt.test',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);
        $this->siswa = User::create([
            'name' => 'Siswa Penjodohan',
            'email' => 'siswa.match@cbt.test',
            'role' => 'siswa',
            'kelas_id' => $this->kelas->id,
            'password' => bcrypt('password'),
        ]);
        $this->mapel = MataPelajaran::create(['kode' => 'FIS-M', 'nama' => 'Fisika']);
    }

    public function test_guru_can_create_penjodohan_question_with_pairs_and_distractor(): void
    {
        $this->actingAs($this->guru);

        Livewire::test(SoalEditor::class)
            ->set('mata_pelajaran_id', $this->mapel->id)
            ->set('tipe', 'penjodohan')
            ->set('pertanyaan', 'Pasangkan besaran fisika berikut dengan satuan SI-nya.')
            ->set('poin', '9')
            ->set('opsis.0.teks', 'Gaya')
            ->set('opsis.0.pair_teks', 'Newton')
            ->set('opsis.1.teks', 'Usaha')
            ->set('opsis.1.pair_teks', 'Joule')
            ->set('opsis.2.teks', 'Daya')
            ->set('opsis.2.pair_teks', 'Watt')
            ->call('addMatchDistractor')
            ->set('opsis.3.pair_teks', 'Pascal')
            ->call('save')
            ->assertRedirect(route('guru.soal.index'));

        $soal = Soal::with('opsis')->where('guru_id', $this->guru->id)->firstOrFail();
        $this->assertTrue($soal->isPenjodohan());
        $this->assertEquals(9.0, (float) $soal->poin);
        $this->assertCount(4, $soal->opsis);
        $this->assertEquals(3, $soal->opsis->where('is_benar', true)->count());
        $this->assertEquals(1, $soal->opsis->where('is_benar', false)->count());
        $this->assertSame('Newton', $soal->opsis->firstWhere('teks', 'Gaya')->pair_teks);
        $this->assertSame('Pascal', $soal->opsis->firstWhere('is_benar', false)->pair_teks);
    }

    public function test_siswa_can_answer_penjodohan_and_receive_all_or_nothing_and_full_score(): void
    {
        $soal = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'tipe' => 'penjodohan',
            'pertanyaan' => 'Jodohkan besaran dengan satuannya:',
            'poin' => 9.0,
        ]);

        $op1 = SoalOpsi::create(['soal_id' => $soal->id, 'label' => '1', 'teks' => 'Gaya', 'pair_teks' => 'Newton', 'is_benar' => true, 'urutan' => 1]);
        $op2 = SoalOpsi::create(['soal_id' => $soal->id, 'label' => '2', 'teks' => 'Usaha', 'pair_teks' => 'Joule', 'is_benar' => true, 'urutan' => 2]);
        $op3 = SoalOpsi::create(['soal_id' => $soal->id, 'label' => '3', 'teks' => 'Daya', 'pair_teks' => 'Watt', 'is_benar' => true, 'urutan' => 3]);
        $opDist = SoalOpsi::create(['soal_id' => $soal->id, 'label' => 'P1', 'teks' => '', 'pair_teks' => 'Pascal', 'is_benar' => false, 'urutan' => 4]);

        $ujian = Ujian::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'judul' => 'Ujian Fisika Penjodohan',
            'token' => 'JODOH1',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subMinutes(5),
            'waktu_selesai' => Carbon::now()->addMinutes(55),
            'kkm' => 75,
            'is_anti_cheat' => false,
            'is_active' => true,
        ]);
        $ujian->kelas()->attach($this->kelas->id);
        $ujian->soals()->sync([$soal->id => ['urutan' => 1]]);

        // Pastikan cache bundle memuat data matching dengan aman
        $bundle = ExamQuestionCache::getBundle($ujian->id);
        $this->assertArrayHasKey('matching', $bundle['soals'][$soal->id]);
        $this->assertCount(3, $bundle['soals'][$soal->id]['matching']['left']);
        $this->assertCount(4, $bundle['soals'][$soal->id]['matching']['right']);

        $attempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $this->siswa->id,
            'token_used' => 'JODOH1',
            'status' => 'berlangsung',
            'started_at' => Carbon::now(),
        ]);
        ExamAnswer::create(['exam_attempt_id' => $attempt->id, 'soal_id' => $soal->id]);

        $this->actingAs($this->siswa);

        $component = Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->assertSet('currentTipe', 'penjodohan')
            ->assertSee('Soal Penjodohan')
            ->assertSee('Newton')
            ->assertSee('Pascal');

        $rightItems = collect($component->get('matchRightItems'));
        $tokenNewton = $rightItems->firstWhere('teks', 'Newton')['token'];
        $tokenJoule = $rightItems->firstWhere('teks', 'Joule')['token'];
        $tokenPascal = $rightItems->firstWhere('teks', 'Pascal')['token'];
        $tokenWatt = $rightItems->firstWhere('teks', 'Watt')['token'];

        // Pastikan token browser buram (bukan ID mentah opsi)
        $this->assertStringStartsWith('r_', $tokenNewton);

        // Pasangkan 2 benar (Gaya -> Newton, Usaha -> Joule) dan 1 salah (Daya -> Pascal pengecoh)
        $component->call('selectMatchLeft', $op1->id)
            ->call('selectMatchRight', $tokenNewton)
            ->call('setMatchPairFromDropdown', $op2->id, $tokenJoule)
            ->call('setMatchPairFromDropdown', $op3->id, $tokenPascal);

        $savedAnswer = ExamAnswer::where('exam_attempt_id', $attempt->id)->where('soal_id', $soal->id)->firstOrFail();
        $decoded = json_decode((string) $savedAnswer->jawaban_teks, true);
        $this->assertSame($op1->id, $decoded[(string) $op1->id]);
        $this->assertSame($op2->id, $decoded[(string) $op2->id]);
        $this->assertSame($opDist->id, $decoded[(string) $op3->id]);

        // Hitung skor all-or-nothing: 2 dari 3 benar pada bobot 9.0 -> 0.0 poin (salah 1 = 0)
        $scoringService = new ExamScoringService;
        $scoringService->gradeAttempt($attempt, 'berlangsung');
        $attempt->refresh();
        $savedAnswer->refresh();
        $this->assertEquals(0.0, (float) $savedAnswer->score_obtained);
        $this->assertFalse((bool) $savedAnswer->is_correct);
        $this->assertEquals(0.0, (float) $attempt->score_total);

        // Perbaiki pasangan ke-3 (Daya -> Watt), submit -> skor penuh 9.0 poin
        $component->call('setMatchPairFromDropdown', $op3->id, $tokenWatt)
            ->call('submitExam');

        $attempt->refresh();
        $savedAnswer->refresh();
        $this->assertEquals(9.0, (float) $savedAnswer->score_obtained);
        $this->assertTrue((bool) $savedAnswer->is_correct);
        $this->assertEquals(9.0, (float) $attempt->score_total);

        // Pastikan cetak Naskah Soal A4 merender Penjodohan dengan baik
        $this->actingAs($this->guru)
            ->get(route('guru.ujian.cetak-soal', ['ujian' => $ujian, 'kunci' => 1]))
            ->assertStatus(200)
            ->assertSee('(Penjodohan)')
            ->assertSee('[KUNCI PENJODOHAN]');
    }

    public function test_excel_import_and_export_support_penjodohan(): void
    {
        // Uji valid row dengan format Kiri => Kanan + Pengecoh
        $soalImport = new SoalsImport($this->guru->id);
        $soalImport->collection(collect([
            collect([
                'mata_pelajaran_kode' => $this->mapel->kode,
                'kategori' => 'Bab Gerak',
                'tipe' => 'penjodohan',
                'pertanyaan' => 'Pasangkan negara dan ibu kota',
                'poin' => '6',
                'opsi_a' => 'Indonesia => Jakarta',
                'opsi_b' => 'Jepang => Tokyo',
                'opsi_c' => 'Perancis => Paris',
                'opsi_d' => 'Bandung',
                'opsi_e' => '',
                'kunci_jawaban' => '',
                'pembahasan' => 'Ibu kota negara.',
            ]),
        ]));

        $this->assertEmpty($soalImport->errors);
        $this->assertSame(1, $soalImport->importedCount);

        $exported = (new SoalsExport($this->guru->id))->collection();
        $this->assertCount(1, $exported);
        $this->assertSame('penjodohan', $exported[0]['tipe']);
        $this->assertSame('Indonesia => Jakarta', $exported[0]['opsi_a']);
        $this->assertSame('Bandung', $exported[0]['opsi_d']);
    }
}
