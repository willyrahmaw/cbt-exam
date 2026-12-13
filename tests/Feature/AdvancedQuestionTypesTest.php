<?php

namespace Tests\Feature;

use App\Livewire\Guru\Soal\Editor as SoalEditor;
use App\Livewire\Guru\Soal\Index as SoalIndex;
use App\Livewire\Guru\Ujian\Editor as UjianEditor;
use App\Livewire\Siswa\Ujian\Index as SiswaUjianIndex;
use App\Livewire\Siswa\Ujian\Kerjakan;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\SoalOpsi;
use App\Models\Ujian;
use App\Models\User;
use App\Models\Wacana;
use App\Services\ExamQuestionCache;
use App\Services\ExamScoringService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdvancedQuestionTypesTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private User $siswa;

    private Kelas $kelas;

    private MataPelajaran $mapel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kelas = Kelas::create(['nama' => 'XII IPA 1', 'tingkat' => 12]);
        $this->guru = User::create([
            'name' => 'Guru AKM',
            'email' => 'guru.akm@cbt.test',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);
        $this->siswa = User::create([
            'name' => 'Siswa AKM',
            'email' => 'siswa.akm@cbt.test',
            'role' => 'siswa',
            'kelas_id' => $this->kelas->id,
            'password' => bcrypt('password'),
        ]);
        $this->mapel = MataPelajaran::create(['kode' => 'AKM-1', 'nama' => 'Literasi & Numerasi']);
    }

    private function createUjianWithSoals(array $soals, bool $acakSoal = false): array
    {
        $ujian = Ujian::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'judul' => 'Ujian AKM Lengkap',
            'token' => 'AKM'.random_int(100, 999),
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subMinutes(5),
            'waktu_selesai' => Carbon::now()->addMinutes(55),
            'kkm' => 75,
            'acak_soal' => $acakSoal,
            'is_anti_cheat' => false,
            'is_active' => true,
        ]);
        $ujian->kelas()->attach($this->kelas->id);

        $sync = [];
        foreach ($soals as $idx => $s) {
            $sync[$s->id] = ['urutan' => $idx + 1];
        }
        $ujian->soals()->sync($sync);

        $attempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $this->siswa->id,
            'token_used' => $ujian->token,
            'status' => 'berlangsung',
            'started_at' => Carbon::now(),
        ]);

        foreach ($soals as $s) {
            ExamAnswer::create([
                'exam_attempt_id' => $attempt->id,
                'soal_id' => $s->id,
                'is_ragu' => false,
            ]);
        }

        return [$ujian, $attempt];
    }

    public function test_matrik_benar_salah_create_answer_and_all_or_nothing_scoring(): void
    {
        $this->actingAs($this->guru);

        Livewire::test(SoalEditor::class)
            ->set('mata_pelajaran_id', $this->mapel->id)
            ->set('tipe', 'matrik_benar_salah')
            ->set('pertanyaan', 'Tentukan Benar atau Salah untuk pernyataan berikut.')
            ->set('poin', '10')
            ->set('opsis.0.teks', 'Air mendidih pada suhu 100 C di tekanan 1 atm')
            ->call('setMatrixRowTruth', 0, true)
            ->set('opsis.1.teks', 'Matahari mengelilingi Bumi')
            ->call('setMatrixRowTruth', 1, false)
            ->set('opsis.2.teks', '2 adalah bilangan prima genap')
            ->call('setMatrixRowTruth', 2, true)
            ->call('save')
            ->assertRedirect(route('guru.soal.index'));

        $soal = Soal::with('opsis')->where('tipe', 'matrik_benar_salah')->firstOrFail();
        $this->assertTrue($soal->isMatrikBenarSalah());
        $this->assertCount(3, $soal->opsis);

        [$ujian, $attempt] = $this->createUjianWithSoals([$soal]);

        $this->actingAs($this->siswa);
        $ops = $soal->opsis;

        // Salah satu pernyataan salah -> harus dapat 0 poin (All-or-Nothing)
        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->call('setMatrixChoice', $ops[0]->id, 'benar')
            ->call('setMatrixChoice', $ops[1]->id, 'benar') // kunci: false/salah
            ->call('setMatrixChoice', $ops[2]->id, 'benar');

        app(ExamScoringService::class)->gradeAttempt($attempt->fresh());
        $ans = ExamAnswer::where('exam_attempt_id', $attempt->id)->firstOrFail();
        $this->assertFalse($ans->is_correct);
        $this->assertEquals(0.0, (float) $ans->score_obtained);

        // Semua benar -> poin penuh 10
        $attempt->update(['status' => 'berlangsung', 'finished_at' => null]);
        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->call('setMatrixChoice', $ops[1]->id, 'salah');

        app(ExamScoringService::class)->gradeAttempt($attempt->fresh());
        $ans->refresh();
        $this->assertTrue($ans->is_correct);
        $this->assertEquals(10.0, (float) $ans->score_obtained);
    }

    public function test_mengurutkan_create_reorder_and_all_or_nothing_scoring(): void
    {
        $this->actingAs($this->guru);

        Livewire::test(SoalEditor::class)
            ->set('mata_pelajaran_id', $this->mapel->id)
            ->set('tipe', 'mengurutkan')
            ->set('pertanyaan', 'Urutkan siklus hidup kupu-kupu dari awal hingga akhir.')
            ->set('poin', '8')
            ->set('opsis.0.teks', 'Telur')
            ->set('opsis.1.teks', 'Ulat')
            ->set('opsis.2.teks', 'Kepompong')
            ->call('addOrderItem')
            ->set('opsis.3.teks', 'Kupu-kupu')
            ->call('save')
            ->assertRedirect(route('guru.soal.index'));

        $soal = Soal::with('opsis')->where('tipe', 'mengurutkan')->firstOrFail();
        $this->assertTrue($soal->isMengurutkan());
        $correctIds = $soal->opsis->sortBy('urutan')->pluck('id')->map(fn ($i) => (int) $i)->values()->all();

        [$ujian, $attempt] = $this->createUjianWithSoals([$soal]);

        $this->actingAs($this->siswa);
        $wrongIds = [$correctIds[0], $correctIds[2], $correctIds[1], $correctIds[3]];

        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->call('reorderItems', $wrongIds);

        app(ExamScoringService::class)->gradeAttempt($attempt->fresh());
        $ans = ExamAnswer::where('exam_attempt_id', $attempt->id)->firstOrFail();
        $this->assertFalse($ans->is_correct);
        $this->assertEquals(0.0, (float) $ans->score_obtained);

        $attempt->update(['status' => 'berlangsung', 'finished_at' => null]);
        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->call('reorderItems', $correctIds);

        app(ExamScoringService::class)->gradeAttempt($attempt->fresh());
        $ans->refresh();
        $this->assertTrue($ans->is_correct);
        $this->assertEquals(8.0, (float) $ans->score_obtained);
    }

    public function test_pg_kategori_and_klasifikasi_create_answer_and_scoring(): void
    {
        $this->actingAs($this->guru);

        // 1. PG Kategori
        Livewire::test(SoalEditor::class)
            ->set('mata_pelajaran_id', $this->mapel->id)
            ->set('tipe', 'pg_kategori')
            ->set('pertanyaan', 'Klasifikasikan kesesuaian pernyataan dengan teks.')
            ->set('poin', '6')
            ->set('categories', ['Sesuai', 'Kurang Sesuai', 'Tidak Sesuai'])
            ->set('opsis.0.teks', 'Energi surya terbarukan')
            ->set('opsis.0.pair_teks', 'Sesuai')
            ->set('opsis.1.teks', 'Batu bara bebas emisi')
            ->set('opsis.1.pair_teks', 'Tidak Sesuai')
            ->set('opsis.2.teks', 'Panel surya butuh cahaya')
            ->set('opsis.2.pair_teks', 'Sesuai')
            ->call('save')
            ->assertRedirect(route('guru.soal.index'));

        // 2. Tarik dan Letakkan Klasifikasi
        Livewire::test(SoalEditor::class)
            ->set('mata_pelajaran_id', $this->mapel->id)
            ->set('tipe', 'klasifikasi')
            ->set('pertanyaan', 'Kelompokkan zat berikut.')
            ->set('poin', '12')
            ->set('categories', ['Unsur', 'Senyawa'])
            ->set('opsis.0.teks', 'Oksigen (O2)')
            ->set('opsis.0.pair_teks', 'Unsur')
            ->set('opsis.1.teks', 'Air (H2O)')
            ->set('opsis.1.pair_teks', 'Senyawa')
            ->set('opsis.2.teks', 'Emas (Au)')
            ->set('opsis.2.pair_teks', 'Unsur')
            ->call('save')
            ->assertRedirect(route('guru.soal.index'));

        $pgKat = Soal::with('opsis')->where('tipe', 'pg_kategori')->firstOrFail();
        $klas = Soal::with('opsis')->where('tipe', 'klasifikasi')->firstOrFail();
        $this->assertTrue($pgKat->isPgKategori());
        $this->assertTrue($klas->isKlasifikasi());

        [$ujian, $attempt] = $this->createUjianWithSoals([$pgKat, $klas]);

        // Pastikan bundle cache menyertakan categories tapi tidak membocorkan kunci
        $bundle = ExamQuestionCache::getBundle($ujian->id);
        $this->assertSame(['Sesuai', 'Kurang Sesuai', 'Tidak Sesuai'], $bundle['soals'][$pgKat->id]['categories']);
        $this->assertArrayNotHasKey('pair_teks', $bundle['soals'][$klas->id]['opsis'][0]);

        $this->actingAs($this->siswa);

        // PG Kategori salah 1 -> 0 poin
        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->call('setMatrixChoice', $pgKat->opsis[0]->id, 'Sesuai')
            ->call('setMatrixChoice', $pgKat->opsis[1]->id, 'Sesuai') // salah
            ->call('setMatrixChoice', $pgKat->opsis[2]->id, 'Sesuai')
            ->call('goToQuestion', 1)
            ->call('selectClassifyItem', $klas->opsis[0]->id)
            ->call('assignClassifyItemToCategory', 'Unsur')
            ->call('setMatrixChoice', $klas->opsis[1]->id, 'Senyawa')
            ->call('setMatrixChoice', $klas->opsis[2]->id, 'Unsur');

        app(ExamScoringService::class)->gradeAttempt($attempt->fresh());

        $ansKat = ExamAnswer::where('exam_attempt_id', $attempt->id)->where('soal_id', $pgKat->id)->firstOrFail();
        $ansKlas = ExamAnswer::where('exam_attempt_id', $attempt->id)->where('soal_id', $klas->id)->firstOrFail();
        $this->assertFalse($ansKat->is_correct);
        $this->assertEquals(0.0, (float) $ansKat->score_obtained);
        $this->assertTrue($ansKlas->is_correct);
        $this->assertEquals(12.0, (float) $ansKlas->score_obtained);
    }

    public function test_isian_angka_toleransi_accepts_within_tolerance_and_comma(): void
    {
        $this->actingAs($this->guru);

        Livewire::test(SoalEditor::class)
            ->set('mata_pelajaran_id', $this->mapel->id)
            ->set('tipe', 'isian_angka')
            ->set('pertanyaan', 'Berapakah nilai konstanta pi (2 desimal)?')
            ->set('poin', '5')
            ->set('kunci_jawaban_singkat', '3.14')
            ->set('numericTolerance', '0.02')
            ->call('save')
            ->assertRedirect(route('guru.soal.index'));

        $soal = Soal::where('tipe', 'isian_angka')->firstOrFail();
        $this->assertTrue($soal->isIsianAngka());

        [$ujian, $attempt] = $this->createUjianWithSoals([$soal]);

        $this->actingAs($this->siswa);

        // Dalam batas toleransi (3.14 +/- 0.02 -> 3,15 diterima dengan koma)
        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->set('jawabanTeks', '3,15');

        app(ExamScoringService::class)->gradeAttempt($attempt->fresh());
        $ans = ExamAnswer::where('exam_attempt_id', $attempt->id)->firstOrFail();
        $this->assertTrue($ans->is_correct);
        $this->assertEquals(5.0, (float) $ans->score_obtained);

        // Di luar toleransi -> 0 poin
        $attempt->update(['status' => 'berlangsung', 'finished_at' => null]);
        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->set('jawabanTeks', '3.18');

        app(ExamScoringService::class)->gradeAttempt($attempt->fresh());
        $this->assertEquals(0.0, (float) $ans->fresh()->score_obtained);
    }

    public function test_penjodohan_banyak_create_answer_via_opaque_tokens_and_scoring(): void
    {
        $this->actingAs($this->guru);

        Livewire::test(SoalEditor::class)
            ->set('mata_pelajaran_id', $this->mapel->id)
            ->set('tipe', 'penjodohan_banyak')
            ->set('pertanyaan', 'Pasangkan kelompok hewan dengan contohnya (boleh lebih dari satu).')
            ->set('poin', '15')
            ->set('multiRights.0.teks', 'Sapi')
            ->set('multiRights.1.teks', 'Paus')
            ->set('multiRights.2.teks', 'Komodo')
            ->call('addMultiRight')
            ->set('multiRights.3.teks', 'Katak')
            ->set('multiLefts.0.teks', 'Mamalia')
            ->set('multiLefts.0.targets', ['R1', 'R2'])
            ->set('multiLefts.1.teks', 'Pemakan Tumbuhan / Reptil')
            ->set('multiLefts.1.targets', ['R1', 'R3'])
            ->call('save')
            ->assertRedirect(route('guru.soal.index'));

        $soal = Soal::with('opsis')->where('tipe', 'penjodohan_banyak')->firstOrFail();
        $this->assertTrue($soal->isPenjodohanBanyak());

        $lefts = $soal->opsis->where('is_benar', true)->values();
        $rightsByLabel = $soal->opsis->where('is_benar', false)->keyBy('label');
        $this->assertCount(2, $lefts);
        $this->assertCount(4, $rightsByLabel);

        [$ujian, $attempt] = $this->createUjianWithSoals([$soal]);

        $bundle = ExamQuestionCache::getBundle($ujian->id);
        $this->assertArrayHasKey('multi_matching', $bundle['soals'][$soal->id]);

        $tokenFor = fn (int $rightId) => 'r_'.substr(
            hash_hmac('sha256', "{$attempt->id}:{$soal->id}:{$rightId}", (string) config('app.key')),
            0,
            12
        );

        $this->actingAs($this->siswa);

        // Semua pasangan tepat (termasuk R1 dipakai oleh L1 & L2, R4 sebagai pengecoh tidak dipilih)
        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->call('selectMultiMatchLeft', $lefts[0]->id)
            ->call('toggleMultiMatchRight', $tokenFor($rightsByLabel['R1']->id))
            ->call('toggleMultiMatchRight', $tokenFor($rightsByLabel['R2']->id))
            ->call('selectMultiMatchLeft', $lefts[1]->id)
            ->call('toggleMultiMatchRight', $tokenFor($rightsByLabel['R1']->id))
            ->call('toggleMultiMatchRight', $tokenFor($rightsByLabel['R3']->id));

        app(ExamScoringService::class)->gradeAttempt($attempt->fresh());
        $ans = ExamAnswer::where('exam_attempt_id', $attempt->id)->firstOrFail();
        $this->assertTrue($ans->is_correct);
        $this->assertEquals(15.0, (float) $ans->score_obtained);

        // Jika satu pasangan kurang -> 0 poin
        $attempt->update(['status' => 'berlangsung', 'finished_at' => null]);
        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->call('selectMultiMatchLeft', $lefts[1]->id)
            ->call('toggleMultiMatchRight', $tokenFor($rightsByLabel['R3']->id)); // lepas R3

        app(ExamScoringService::class)->gradeAttempt($attempt->fresh());
        $ans->refresh();
        $this->assertFalse($ans->is_correct);
        $this->assertEquals(0.0, (float) $ans->score_obtained);
    }

    public function test_wacana_terpadu_multisoal_keeps_child_questions_grouped_and_renders_in_exam_and_print(): void
    {
        $this->actingAs($this->guru);

        // Buat wacana lewat Guru\Soal\Index
        Livewire::test(SoalIndex::class)
            ->set('wacanaJudul', 'Teks Energi Terbarukan Indonesia')
            ->set('wacanaMapelId', $this->mapel->id)
            ->set('wacanaKonten', 'Indonesia memiliki potensi energi surya dan panas bumi yang sangat besar.')
            ->call('saveWacana');

        $wacana = Wacana::where('guru_id', $this->guru->id)->firstOrFail();

        // Buat 2 soal anak di bawah wacana + 1 soal mandiri
        $anak1 = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'wacana_id' => $wacana->id,
            'wacana_urutan' => 1,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Potensi energi apa yang dibahas?',
            'poin' => 5,
        ]);
        $a1Op = SoalOpsi::create(['soal_id' => $anak1->id, 'label' => 'A', 'teks' => 'Surya & Panas Bumi', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $anak1->id, 'label' => 'B', 'teks' => 'Nuklir', 'is_benar' => false, 'urutan' => 2]);

        $anak2 = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'wacana_id' => $wacana->id,
            'wacana_urutan' => 2,
            'tipe' => 'benar_salah',
            'pertanyaan' => 'Wacana menyebut potensi panas bumi.',
            'poin' => 5,
        ]);
        SoalOpsi::create(['soal_id' => $anak2->id, 'label' => 'Benar', 'teks' => 'Benar', 'is_benar' => true, 'urutan' => 1]);
        SoalOpsi::create(['soal_id' => $anak2->id, 'label' => 'Salah', 'teks' => 'Salah', 'is_benar' => false, 'urutan' => 2]);

        $mandiri = Soal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'tipe' => 'essay',
            'pertanyaan' => 'Soal mandiri di luar wacana.',
            'poin' => 5,
        ]);

        // Guru bisa memilih semua soal wacana sekaligus di Editor Ujian
        $ujianEditor = Livewire::test(UjianEditor::class)
            ->call('selectAllFromWacana', $wacana->id)
            ->call('toggleSelectSoal', $mandiri->id);
        $this->assertEquals([$anak1->id, $anak2->id, $mandiri->id], $ujianEditor->get('selectedSoalIds'));

        // Buat ujian dengan acak_soal = true
        $ujian = Ujian::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'judul' => 'Ujian Wacana Terpadu',
            'token' => 'WACANA1',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subMinutes(5),
            'waktu_selesai' => Carbon::now()->addMinutes(55),
            'kkm' => 75,
            'acak_soal' => true,
            'is_anti_cheat' => false,
            'is_active' => true,
        ]);
        $ujian->kelas()->attach($this->kelas->id);
        $ujian->soals()->sync([
            $anak1->id => ['urutan' => 1],
            $mandiri->id => ['urutan' => 2],
            $anak2->id => ['urutan' => 3],
        ]);

        // Siswa memulai ujian -> soal wacana harus tetap bersebelahan dan berurutan (#1 sebelum #2)
        $this->actingAs($this->siswa);
        Livewire::test(SiswaUjianIndex::class)
            ->call('startExam', $ujian->id, 'WACANA1');

        $attempt = ExamAttempt::where('ujian_id', $ujian->id)->where('user_id', $this->siswa->id)->firstOrFail();
        $orderedIds = ExamAnswer::where('exam_attempt_id', $attempt->id)->orderBy('id')->pluck('soal_id')->toArray();

        $pos1 = array_search($anak1->id, $orderedIds, true);
        $pos2 = array_search($anak2->id, $orderedIds, true);
        $this->assertNotFalse($pos1);
        $this->assertSame($pos1 + 1, $pos2);

        Livewire::test(Kerjakan::class, ['attempt' => $attempt])
            ->call('goToQuestion', $pos1)
            ->assertSet('currentWacana.judul', 'Teks Energi Terbarukan Indonesia')
            ->assertCount('wacanaSiblingNavs', 2);

        // Cetak Naskah Soal menampilkan Wacana Terpadu
        $this->actingAs($this->guru)
            ->get(route('guru.ujian.cetak-soal', $ujian))
            ->assertOk()
            ->assertSee('WACANA TERPADU: Teks Energi Terbarukan Indonesia');
    }
}
