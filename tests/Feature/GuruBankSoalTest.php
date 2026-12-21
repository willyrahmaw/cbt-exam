<?php

namespace Tests\Feature;

use App\Exports\SoalsExport;
use App\Imports\SoalsImport;
use App\Livewire\Guru\Soal\Editor;
use App\Livewire\Guru\Soal\Index;
use App\Livewire\Guru\Soal\PaketDetail;
use App\Models\KategoriSoal;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class GuruBankSoalTest extends TestCase
{
    use RefreshDatabase;

    private User $guru1;

    private User $guru2;

    private MataPelajaran $mapelMtk;

    private MataPelajaran $mapelKim;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->guru1 = User::create([
            'name' => 'Guru Matematika',
            'email' => 'mtk@guru.cbt',
            'role' => 'guru',
            'nomor_induk' => '198101012001',
            'password' => bcrypt('password'),
        ]);

        $this->guru2 = User::create([
            'name' => 'Guru Lain',
            'email' => 'lain@guru.cbt',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);

        $this->mapelMtk = MataPelajaran::create(['kode' => 'MTK', 'nama' => 'Matematika']);
        $this->mapelKim = MataPelajaran::create(['kode' => 'KIM', 'nama' => 'Kimia']);
    }

    public function test_guru_can_create_math_question_with_latex_formula_and_points(): void
    {
        $this->actingAs($this->guru1);

        Livewire::test(Editor::class)
            ->set('mata_pelajaran_id', $this->mapelMtk->id)
            ->set('tipe', 'pilihan_ganda')
            ->set('pertanyaan', 'Tentukan nilai dari $\int_{0}^{1} 2x \, dx$ !')
            ->set('poin', 3.5)
            ->set('opsis.0.teks', '$1$')
            ->set('opsis.1.teks', '$2$')
            ->call('setSingleCorrect', 0)
            ->call('save')
            ->assertRedirect(route('guru.soal.index'));

        $this->assertDatabaseHas('soal', [
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $this->mapelMtk->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Tentukan nilai dari $\int_{0}^{1} 2x \, dx$ !',
            'poin' => 3.5,
        ]);

        $soal = Soal::where('guru_id', $this->guru1->id)->first();
        $this->assertCount(5, $soal->opsis);
        $this->assertTrue((bool) $soal->opsis->firstWhere('label', 'A')->is_benar);
    }

    public function test_guru_can_create_chemistry_question_with_mhchem_and_upload_image(): void
    {
        $this->actingAs($this->guru1);

        $fakeImage = UploadedFile::fake()->image('diagram_reaksi.png');

        Livewire::test(Editor::class)
            ->set('mata_pelajaran_id', $this->mapelKim->id)
            ->set('tipe', 'pilihan_ganda_kompleks')
            ->set('pertanyaan', 'Perhatikan reaksi pembentukan $\ce{2H2 + O2 -> 2H2O}$ berikut:')
            ->set('poin', 4.0)
            ->set('mediaFile', $fakeImage)
            ->set('opsis.0.teks', 'Reaksi sintesis air')
            ->set('opsis.1.teks', 'Koefisien oksigen adalah 1')
            ->call('toggleComplexCorrect', 0)
            ->call('toggleComplexCorrect', 1)
            ->call('save');

        $soal = Soal::where('mata_pelajaran_id', $this->mapelKim->id)->first();
        $this->assertNotNull($soal);
        $this->assertEquals(4.0, (float) $soal->poin);
        $this->assertNotNull($soal->media_path);
        $this->assertTrue(Storage::disk('public')->exists($soal->media_path));
    }

    public function test_guru_can_create_essay_question_with_custom_points(): void
    {
        $this->actingAs($this->guru1);

        Livewire::test(Editor::class)
            ->set('mata_pelajaran_id', $this->mapelMtk->id)
            ->set('tipe', 'essay')
            ->set('pertanyaan', 'Jelaskan pembuktian teorema pythagoras $a^2 + b^2 = c^2$ secara geometris!')
            ->set('poin', 10.0)
            ->set('kunci_jawaban_singkat', 'Rubrik: Gambar segitiga dan luas persegi')
            ->call('save');

        $this->assertDatabaseHas('soal', [
            'guru_id' => $this->guru1->id,
            'tipe' => 'essay',
            'poin' => 10.0,
        ]);
    }

    public function test_soal_policy_prevents_unauthorized_editing(): void
    {
        $soal = Soal::create([
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $this->mapelMtk->id,
            'tipe' => 'essay',
            'pertanyaan' => 'Soal rahasia Guru 1',
            'poin' => 5.0,
        ]);

        // Guru 2 mencoba mengedit soal milik Guru 1
        $this->actingAs($this->guru2);

        $response = $this->get(route('guru.soal.edit', $soal->id));
        $response->assertStatus(403);
    }

    public function test_soal_template_download(): void
    {
        $this->actingAs($this->guru1);

        $response = $this->get(route('guru.soal.template'));
        $response->assertStatus(200);
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $response->headers->get('content-type')
        );
    }

    public function test_soals_import_preserves_latex_formulas(): void
    {
        $importer = new SoalsImport($this->guru1->id);

        $latexMath = 'Hitung limit $\lim_{x \to 0} \frac{\sin x}{x}$ !';
        $latexKimia = 'Reaksi pembakaran $\ce{CH4 + 2O2 -> CO2 + 2H2O}$.';

        $rows = new Collection([
            [
                'mata_pelajaran_kode' => 'MTK',
                'kategori' => 'Kalkulus Limit',
                'tipe' => 'pilihan_ganda',
                'pertanyaan' => $latexMath,
                'poin' => '2.5',
                'opsi_a' => '$1$',
                'opsi_b' => '$0$',
                'opsi_c' => '$\infty$',
                'opsi_d' => 'Tidak terdefinisi',
                'opsi_e' => '',
                'kunci_jawaban' => 'A',
                'pembahasan' => 'Nilai limit standar adalah 1.',
            ],
            [
                'mata_pelajaran_kode' => 'KIM',
                'kategori' => 'Termokimia',
                'tipe' => 'pilihan_ganda_kompleks',
                'pertanyaan' => $latexKimia,
                'poin' => '3.0',
                'opsi_a' => 'Menghasilkan gas $\ce{CO2}$',
                'opsi_b' => 'Menghasilkan uap $\ce{H2O}$',
                'opsi_c' => 'Merupakan reaksi reduksi murni',
                'opsi_d' => '',
                'opsi_e' => '',
                'kunci_jawaban' => 'A,B',
                'pembahasan' => 'Kedua zat terbentuk dalam pembakaran sempurna.',
            ],
        ]);

        $importer->collection($rows);

        $this->assertEquals(2, $importer->importedCount);
        $this->assertEmpty($importer->errors);

        // Verifikasi formula tersimpan utuh di database
        $this->assertDatabaseHas('soal', [
            'pertanyaan' => $latexMath,
            'poin' => 2.5,
        ]);
        $this->assertDatabaseHas('soal', [
            'pertanyaan' => $latexKimia,
            'poin' => 3.0,
        ]);

        $soalKim = Soal::where('pertanyaan', $latexKimia)->first();
        $this->assertTrue((bool) $soalKim->opsis->firstWhere('label', 'A')->is_benar);
        $this->assertTrue((bool) $soalKim->opsis->firstWhere('label', 'B')->is_benar);
    }

    public function test_soals_export_keeps_latex_formulas_intact(): void
    {
        $formula = 'Buktikan bahwa $\sum_{i=1}^{n} i = \frac{n(n+1)}{2}$ !';

        Soal::create([
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $this->mapelMtk->id,
            'tipe' => 'essay',
            'pertanyaan' => $formula,
            'poin' => 5.0,
        ]);

        $export = new SoalsExport($this->guru1->id);
        $collection = $export->collection();

        $this->assertCount(1, $collection);
        $this->assertEquals($formula, $collection->first()['pertanyaan']);
        $this->assertEquals('MTK', $collection->first()['mata_pelajaran_kode']);
    }

    public function test_guru_can_create_and_manage_bank_soal_packages(): void
    {
        $this->actingAs($this->guru1);

        // Buat paket bank soal UTS
        Livewire::test(Index::class)
            ->call('openCreatePaketModal')
            ->set('paketNama', 'Bank Soal UTS Matematika Peminatan X')
            ->set('paketMapelId', $this->mapelMtk->id)
            ->set('paketDeskripsi', 'Paket soal evaluasi tengah semester')
            ->call('savePaket')
            ->assertDispatched('swal:alert');

        $this->assertDatabaseHas('kategori_soal', [
            'guru_id' => $this->guru1->id,
            'nama' => 'Bank Soal UTS Matematika Peminatan X',
            'mata_pelajaran_id' => $this->mapelMtk->id,
        ]);
    }

    public function test_guru_can_view_isolated_questions_in_paket_detail(): void
    {
        $this->actingAs($this->guru1);

        $paketUTS = KategoriSoal::create([
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $this->mapelMtk->id,
            'nama' => 'Bank Soal UTS Matematika X',
        ]);

        $paketUAS = KategoriSoal::create([
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $this->mapelMtk->id,
            'nama' => 'Bank Soal UAS Matematika X',
        ]);

        // Soal untuk paket UTS
        $soalUTS = Soal::create([
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $this->mapelMtk->id,
            'kategori_soal_id' => $paketUTS->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Pertanyaan khusus UTS Matematika',
            'poin' => 10,
        ]);

        // Soal untuk paket UAS
        $soalUAS = Soal::create([
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $this->mapelMtk->id,
            'kategori_soal_id' => $paketUAS->id,
            'tipe' => 'essay',
            'pertanyaan' => 'Pertanyaan khusus UAS Matematika',
            'poin' => 20,
        ]);

        // Masuk ke halaman detail paket UTS: hanya soal UTS yang tampil!
        Livewire::test(PaketDetail::class, ['kategoriSoal' => $paketUTS])
            ->assertSee('Pertanyaan khusus UTS Matematika')
            ->assertDontSee('Pertanyaan khusus UAS Matematika');

        // Guru 2 tidak boleh mengakses paket UTS milik Guru 1 (403)
        $this->actingAs($this->guru2);
        $this->get(route('guru.soal.paket', $paketUTS->id))->assertStatus(403);
    }

    public function test_deleting_paket_removes_contained_questions(): void
    {
        $this->actingAs($this->guru1);

        $paket = KategoriSoal::create([
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $this->mapelMtk->id,
            'nama' => 'Bank Soal Ulangan Harian 1',
        ]);

        $soal = Soal::create([
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $this->mapelMtk->id,
            'kategori_soal_id' => $paket->id,
            'tipe' => 'isian_singkat',
            'pertanyaan' => 'Soal Ulangan Harian 1',
            'poin' => 5,
        ]);

        Livewire::test(Index::class)
            ->call('deletePaket', $paket->id)
            ->assertDispatched('swal:alert');

        $this->assertDatabaseMissing('kategori_soal', ['id' => $paket->id]);
        $this->assertDatabaseMissing('soal', ['id' => $soal->id]);
    }

    public function test_import_modal_renders_row_errors_without_type_error(): void
    {
        $this->actingAs($this->guru1);

        $mockErrors = [
            [
                'row' => 2,
                'preview' => 'Hasil dari operasi eksponen ...',
                'errors' => ['Kode mata pelajaran wajib diisi.', 'Kunci jawaban pilihan ganda wajib diisi.'],
            ],
        ];

        Livewire::test(Index::class)
            ->set('isImportModalOpen', true)
            ->set('importErrors', $mockErrors)
            ->assertSee('Daftar Kesalahan Baris (1 baris gagal):')
            ->assertSee('Baris 2:')
            ->assertSee('Kode mata pelajaran wajib diisi.')
            ->assertSee('Kunci jawaban pilihan ganda wajib diisi.');
    }

    public function test_guru_can_create_question_with_flexible_long_multiline_options(): void
    {
        $this->actingAs($this->guru1);

        $longOptionText = "Ini adalah paragraf pilihan jawaban yang sangat panjang.\n"
            ."Mencakup penjelasan komprehensif mengenai konsep fisika gelombang elektromagnetik dan rumus \$c = \\lambda \\cdot f\$.\n"
            .'Panjang karakter melebihi teks biasa untuk menguji fleksibilitas textarea otomatis pada formulir editor soal.';

        Livewire::test(Editor::class)
            ->set('mata_pelajaran_id', $this->mapelMtk->id)
            ->set('tipe', 'pilihan_ganda')
            ->set('pertanyaan', 'Manakah pernyataan yang paling tepat mengenai karakteristik gelombang?')
            ->set('poin', 5.0)
            ->set('opsis.0.teks', $longOptionText)
            ->set('opsis.1.teks', 'Pilihan singkat B')
            ->call('setSingleCorrect', 0)
            ->call('save')
            ->assertRedirect(route('guru.soal.index'));

        $soal = Soal::where('guru_id', $this->guru1->id)
            ->where('pertanyaan', 'Manakah pernyataan yang paling tepat mengenai karakteristik gelombang?')
            ->first();

        $this->assertNotNull($soal);
        $firstOption = $soal->opsis->firstWhere('label', 'A');
        $this->assertNotNull($firstOption);
        $this->assertEquals($longOptionText, $firstOption->teks);
        $this->assertTrue((bool) $firstOption->is_benar);
    }

    public function test_guru_can_create_arabic_and_religious_question_with_harakat_and_quranic_verse(): void
    {
        $this->actingAs($this->guru1);

        $mapelArab = MataPelajaran::create(['kode' => 'ARB', 'nama' => 'Bahasa Arab & PAI']);

        $pertanyaanArab = "Perhatikan kutipan ayat suci Al-Qur'an berikut:\n"
            ."« ذَٰلِكَ الْكِتَابُ لَا رَيْبَ ۛ فِيهِ ۛ هُدًى لِّلْمُتَّقِينَ »\n"
            .'مَا هُوَ مَعْنَى كَلِمَةِ «لَا رَيْبَ فِيهِ» فِي الآيَةِ الكَرِيمَةِ؟';

        $opsiA = 'لَا شَكَّ فِيهِ أَنَّهُ مِنْ عِنْدِ اللَّهِ (Tidak ada keraguan)';
        $opsiB = 'كِتَابٌ قَدِيمٌ لِلْعَرَبِ';
        $opsiC = 'قِرَاءَةٌ صَعْبَةٌ';
        $opsiD = 'قَصَصُ الأَوَّلِينَ';

        Livewire::test(Editor::class)
            ->set('mata_pelajaran_id', $mapelArab->id)
            ->set('tipe', 'pilihan_ganda')
            ->set('pertanyaan', $pertanyaanArab)
            ->set('poin', 4.0)
            ->set('opsis.0.teks', $opsiA)
            ->set('opsis.1.teks', $opsiB)
            ->set('opsis.2.teks', $opsiC)
            ->set('opsis.3.teks', $opsiD)
            ->call('setSingleCorrect', 0)
            ->call('save')
            ->assertRedirect(route('guru.soal.index'));

        $this->assertDatabaseHas('soal', [
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $mapelArab->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => $pertanyaanArab,
        ]);

        $savedSoal = Soal::where('mata_pelajaran_id', $mapelArab->id)->first();
        $this->assertNotNull($savedSoal);
        $this->assertStringContainsString('ذَٰلِكَ الْكِتَابُ لَا رَيْبَ', $savedSoal->pertanyaan);
        $this->assertEquals($opsiA, $savedSoal->opsis->firstWhere('label', 'A')->teks);
        $this->assertTrue((bool) $savedSoal->opsis->firstWhere('label', 'A')->is_benar);
    }

    public function test_guru_can_create_french_language_question_with_accents_and_ligatures(): void
    {
        $this->actingAs($this->guru1);

        $mapelFr = MataPelajaran::create(['kode' => 'FRA', 'nama' => 'Bahasa Prancis (Français)']);

        $pertanyaanFr = "Complétez la phrase suivante avec le pronom et la forme verbale correcte :\n"
            ."« Demain matin, nous irons à l'école avec notre sœur et nous achèterons des gâteaux délicieux. »\n"
            .'Quel est le participe passé du verbe « naître » ?';

        $opsiA = 'Né (naître au passé composé)';
        $opsiB = 'Née';
        $opsiC = 'Nés';
        $opsiD = 'Naissant';

        Livewire::test(Editor::class)
            ->set('mata_pelajaran_id', $mapelFr->id)
            ->set('tipe', 'pilihan_ganda')
            ->set('pertanyaan', $pertanyaanFr)
            ->set('poin', 5.0)
            ->set('opsis.0.teks', $opsiA)
            ->set('opsis.1.teks', $opsiB)
            ->set('opsis.2.teks', $opsiC)
            ->set('opsis.3.teks', $opsiD)
            ->call('setSingleCorrect', 0)
            ->call('save')
            ->assertRedirect(route('guru.soal.index'));

        $this->assertDatabaseHas('soal', [
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $mapelFr->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => $pertanyaanFr,
        ]);

        $savedSoal = Soal::where('mata_pelajaran_id', $mapelFr->id)->first();
        $this->assertNotNull($savedSoal);
        $this->assertStringContainsString('achèterons des gâteaux', $savedSoal->pertanyaan);
        $this->assertEquals($opsiA, $savedSoal->opsis->firstWhere('label', 'A')->teks);
        $this->assertTrue((bool) $savedSoal->opsis->firstWhere('label', 'A')->is_benar);
    }

    public function test_guru_can_create_javanese_language_question_with_hanacaraka_and_sandhangan(): void
    {
        $this->actingAs($this->guru1);

        $mapelJawa = MataPelajaran::create(['kode' => 'JAW', 'nama' => 'Basa & Sastra Jawa']);

        $pertanyaanJawa = "Wacanen ukara aksara Jawa ing ngisor iki kanthi patitis!\n"
            ."« ꦲꦤꦕꦫꦏ꧈ꦢꦠꦱꦮꦭ꧈ꦥꦝꦗꦪꦚ꧈ꦩꦒꦧꦛꦔ »\n"
            .'Aksara Jawa « ꦱꦼꦏꦺꦴꦭꦃ » yen ditulis migunakake aksara Latin unine yaiku...';

        $opsiA = 'sekolah';
        $opsiB = 'surabaya';
        $opsiC = 'sinau';
        $opsiD = 'sregep';

        Livewire::test(Editor::class)
            ->set('mata_pelajaran_id', $mapelJawa->id)
            ->set('tipe', 'pilihan_ganda')
            ->set('pertanyaan', $pertanyaanJawa)
            ->set('poin', 4.0)
            ->set('opsis.0.teks', $opsiA)
            ->set('opsis.1.teks', $opsiB)
            ->set('opsis.2.teks', $opsiC)
            ->set('opsis.3.teks', $opsiD)
            ->call('setSingleCorrect', 0)
            ->call('save')
            ->assertRedirect(route('guru.soal.index'));

        $this->assertDatabaseHas('soal', [
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $mapelJawa->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => $pertanyaanJawa,
        ]);

        $savedSoal = Soal::where('mata_pelajaran_id', $mapelJawa->id)->first();
        $this->assertNotNull($savedSoal);
        $this->assertStringContainsString('ꦲꦤꦕꦫꦏ', $savedSoal->pertanyaan);
        $this->assertStringContainsString('ꦱꦼꦏꦺꦴꦭꦃ', $savedSoal->pertanyaan);
        $this->assertEquals($opsiA, $savedSoal->opsis->firstWhere('label', 'A')->teks);
        $this->assertTrue((bool) $savedSoal->opsis->firstWhere('label', 'A')->is_benar);
    }

    public function test_guru_can_create_question_with_image_options_and_manage_them(): void
    {
        $this->actingAs($this->guru1);

        $fakeImgA = UploadedFile::fake()->image('diagram_a.png', 400, 300);
        $fakeImgB = UploadedFile::fake()->image('diagram_b.png', 400, 300);

        Livewire::test(Editor::class)
            ->set('mata_pelajaran_id', $this->mapelMtk->id)
            ->set('tipe', 'pilihan_ganda')
            ->set('pertanyaan', 'Manakah diagram Venn yang menunjukkan himpunan bagian A ⊂ B?')
            ->set('poin', 3.0)
            ->set('opsis.0.teks', 'Diagram 1')
            ->set('opsiMediaFiles.0', $fakeImgA)
            ->set('opsis.1.teks', 'Diagram 2')
            ->set('opsiMediaFiles.1', $fakeImgB)
            ->call('setSingleCorrect', 0)
            ->call('save')
            ->assertRedirect(route('guru.soal.index'));

        $soal = Soal::with('opsis')->where('pertanyaan', 'like', '%diagram Venn%')->first();
        $this->assertNotNull($soal);
        $this->assertCount(5, $soal->opsis);

        $opsiA = $soal->opsis->firstWhere('label', 'A');
        $this->assertNotNull($opsiA);
        $this->assertNotNull($opsiA->media_path);
        $this->assertTrue(Storage::disk('public')->exists($opsiA->media_path));

        $opsiB = $soal->opsis->firstWhere('label', 'B');
        $this->assertNotNull($opsiB);
        $this->assertNotNull($opsiB->media_path);
        $this->assertTrue(Storage::disk('public')->exists($opsiB->media_path));

        // Test editing: guru can load existing question and remove an option's image
        Livewire::test(Editor::class, ['soal' => $soal->id])
            ->assertSet('opsis.0.media_path', $opsiA->media_path)
            ->call('removeOptionMedia', 0)
            ->assertSet('opsis.0.media_path', null)
            ->call('save')
            ->assertRedirect(route('guru.soal.index'));

        $soal->refresh();
        $opsiARefreshed = $soal->opsis->firstWhere('label', 'A');
        $this->assertNull($opsiARefreshed->media_path);
    }

    public function test_guru_can_create_german_language_question_with_umlaute_and_eszett(): void
    {
        $this->actingAs($this->guru1);

        $mapelDeu = MataPelajaran::create(['kode' => 'DEU', 'nama' => 'Bahasa & Sastra Jerman']);

        $pertanyaanJerman = "Welche der folgenden Sätze verwenden die deutschen Umlaute (ä, ö, ü) und das Eszett (ß) korrekt?\n"
            .'„Die fleißigen Schüler essen frische Äpfel während der Pause in München und trinken süßen Saft.“';

        $opsiA = 'Die fleißigen Schüler essen frische Äpfel.';
        $opsiB = 'Mein älterer Bruder wohnt in Österreich.';

        Livewire::test(Editor::class)
            ->set('mata_pelajaran_id', $mapelDeu->id)
            ->set('tipe', 'pilihan_ganda')
            ->set('pertanyaan', $pertanyaanJerman)
            ->set('poin', 4.0)
            ->set('opsis.0.teks', $opsiA)
            ->set('opsis.1.teks', $opsiB)
            ->call('setSingleCorrect', 0)
            ->call('save')
            ->assertRedirect(route('guru.soal.index'));

        $this->assertDatabaseHas('soal', [
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $mapelDeu->id,
            'tipe' => 'pilihan_ganda',
        ]);

        $savedSoal = Soal::where('mata_pelajaran_id', $mapelDeu->id)->first();
        $this->assertNotNull($savedSoal);
        $this->assertStringContainsString('fleißigen', $savedSoal->pertanyaan);
        $this->assertStringContainsString('Äpfel', $savedSoal->pertanyaan);
        $this->assertStringContainsString('München', $savedSoal->pertanyaan);
        $this->assertEquals($opsiA, $savedSoal->opsis->firstWhere('label', 'A')->teks);
        $this->assertTrue((bool) $savedSoal->opsis->firstWhere('label', 'A')->is_benar);
    }

    public function test_guru_can_create_japanese_language_question_with_kanji_and_furigana(): void
    {
        $this->actingAs($this->guru1);

        $mapelJpn = MataPelajaran::create(['kode' => 'JPN', 'nama' => 'Bahasa & Sastra Jepang']);

        $pertanyaanJpn = "次の文を読んで、正しい助詞を選んでください。\n"
            .'「毎日<ruby>図書館<rt>としょかん</rt></ruby>で日本語を勉強します。」';

        $opsiA = '富士山 (Fujisan)';
        $opsiB = '東京タワー (Tokyo Tower)';

        Livewire::test(Editor::class)
            ->set('mata_pelajaran_id', $mapelJpn->id)
            ->set('tipe', 'pilihan_ganda')
            ->set('pertanyaan', $pertanyaanJpn)
            ->set('poin', 4.0)
            ->set('opsis.0.teks', $opsiA)
            ->set('opsis.1.teks', $opsiB)
            ->call('setSingleCorrect', 0)
            ->call('save')
            ->assertRedirect(route('guru.soal.index'));

        $this->assertDatabaseHas('soal', [
            'guru_id' => $this->guru1->id,
            'mata_pelajaran_id' => $mapelJpn->id,
            'tipe' => 'pilihan_ganda',
        ]);

        $savedSoal = Soal::where('mata_pelajaran_id', $mapelJpn->id)->first();
        $this->assertNotNull($savedSoal);
        $this->assertStringContainsString('日本語を勉強します', $savedSoal->pertanyaan);
        $this->assertStringContainsString('<ruby>図書館<rt>としょかん</rt></ruby>', $savedSoal->pertanyaan);
        $this->assertEquals($opsiA, $savedSoal->opsis->firstWhere('label', 'A')->teks);
        $this->assertTrue((bool) $savedSoal->opsis->firstWhere('label', 'A')->is_benar);
    }
}
