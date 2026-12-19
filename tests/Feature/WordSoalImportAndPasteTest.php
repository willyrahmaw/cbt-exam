<?php

namespace Tests\Feature;

use App\Livewire\Guru\Soal\Editor;
use App\Livewire\Guru\Soal\Index;
use App\Livewire\Guru\Soal\PaketDetail;
use App\Models\KategoriSoal;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\User;
use App\Services\ImageOptimizerService;
use App\Services\SoalBulkImportService;
use App\Services\WordDocxParser;
use App\Services\WordTemplateExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;
use ZipArchive;

class WordSoalImportAndPasteTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private MataPelajaran $mapel;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->guru = User::create([
            'name' => 'Guru Bahasa & Sains',
            'email' => 'guru.word@cbt.test',
            'role' => 'guru',
            'can_manage_central_exam' => true,
            'nomor_induk' => '198501012010',
            'password' => bcrypt('password'),
        ]);

        $this->mapel = MataPelajaran::create([
            'kode' => 'IPA',
            'nama' => 'Ilmu Pengetahuan Alam',
            'is_active' => true,
        ]);
    }

    private function createMinimalPngBinary(): string
    {
        $im = imagecreatetruecolor(24, 24);
        $bg = imagecolorallocate($im, 37, 99, 235);
        imagefill($im, 0, 0, $bg);
        ob_start();
        imagepng($im);
        $png = (string) ob_get_clean();
        imagedestroy($im);

        return $png;
    }

    private function buildDocxFile(string $documentXml, array $mediaFiles = [], ?string $numberingXml = null, array $extraRels = []): string
    {
        $path = tempnam(sys_get_temp_dir(), 'test_docx_');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE | ZipArchive::CREATE);

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Default Extension="png" ContentType="image/png"/>'
            .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            .'</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            .'</Relationships>');

        $rels = '';
        foreach ($extraRels as $rId => $target) {
            $rels .= '<Relationship Id="'.$rId.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="'.$target.'"/>';
        }
        $zip->addFromString('word/_rels/document.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$rels.'</Relationships>');

        $zip->addFromString('word/document.xml', $documentXml);

        if ($numberingXml !== null) {
            $zip->addFromString('word/numbering.xml', $numberingXml);
        }

        foreach ($mediaFiles as $entry => $binary) {
            $zip->addFromString($entry, $binary);
        }

        $zip->close();

        return $path;
    }

    public function test_guru_can_download_word_docx_template_in_list_and_table_formats(): void
    {
        $this->actingAs($this->guru);

        $response = $this->get(route('guru.soal.word-template'));
        $response->assertStatus(200);
        $this->assertStringContainsString(
            'wordprocessingml.document',
            (string) $response->headers->get('content-type')
        );

        $tplService = app(WordTemplateExportService::class);
        $parser = app(WordDocxParser::class);

        $listPath = $tplService->buildTemplateFile('list');
        $parsedList = $parser->parse($listPath);
        $this->assertEquals('paragraph', $parsedList['mode']);
        $this->assertCount(12, $parsedList['items']);
        foreach (WordTemplateExportService::SUPPORTED_TYPES as $idx => $expectedType) {
            $this->assertEquals($expectedType, $parsedList['items'][$idx]['tipe']);
            $this->assertEmpty($parsedList['items'][$idx]['warnings'], "Warnings pada tipe {$expectedType} (list)");
        }
        @unlink($listPath);

        $tablePath = $tplService->buildTemplateFile('tabel');
        $parsedTable = $parser->parse($tablePath);
        $this->assertEquals('table', $parsedTable['mode']);
        $this->assertCount(12, $parsedTable['items']);
        foreach (WordTemplateExportService::SUPPORTED_TYPES as $idx => $expectedType) {
            $this->assertEquals($expectedType, $parsedTable['items'][$idx]['tipe']);
            $this->assertEmpty($parsedTable['items'][$idx]['warnings'], "Warnings pada tipe {$expectedType} (tabel)");
        }
        @unlink($tablePath);
    }

    public function test_word_docx_import_extracts_table_questions_and_embedded_images_to_webp(): void
    {
        $this->actingAs($this->guru);

        $png1 = $this->createMinimalPngBinary();
        $png2 = $this->createMinimalPngBinary();

        $drawingQ = '<w:drawing><a:blip xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" r:embed="rIdImgQ"/></w:drawing>';
        $drawingOptA = '<w:drawing><a:blip xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" r:embed="rIdImgOptA"/></w:drawing>';

        $docXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:body><w:tbl>'
            .'<w:tr><w:tc><w:p><w:r><w:t>No</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Pertanyaan</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Opsi A</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Opsi B</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Opsi C</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Kunci</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Poin</w:t></w:r></w:p></w:tc></w:tr>'
            .'<w:tr><w:tc><w:p><w:r><w:t>1</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Perhatikan gambar sel berikut!</w:t>'.$drawingQ.'</w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Mitokondria</w:t>'.$drawingOptA.'</w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Ribosom</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>Lisosom</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>A</w:t></w:r></w:p></w:tc><w:tc><w:p><w:r><w:t>4</w:t></w:r></w:p></w:tc></w:tr>'
            .'</w:tbl></w:body></w:document>';

        $docxPath = $this->buildDocxFile(
            $docXml,
            ['word/media/image1.png' => $png1, 'word/media/image2.png' => $png2],
            null,
            ['rIdImgQ' => 'media/image1.png', 'rIdImgOptA' => 'media/image2.png']
        );

        $uploadedDocx = UploadedFile::fake()->createWithContent(
            'soal_ipa.docx',
            (string) file_get_contents($docxPath)
        );

        Livewire::test(Index::class)
            ->call('openWordDocxModal')
            ->set('wordTargetMapelId', $this->mapel->id)
            ->set('wordDocxFile', $uploadedDocx)
            ->assertSet('wordPreviewMode', 'table')
            ->assertCount('wordParsedItems', 1)
            ->assertSet('wordParsedItems.0.has_media', true)
            ->assertSet('wordParsedItems.0.opsis.0.has_media', true)
            ->call('processWordDocxImport')
            ->assertSet('isWordDocxModalOpen', false);

        $soal = Soal::with('opsis')->where('guru_id', $this->guru->id)->first();
        $this->assertNotNull($soal);
        $this->assertEquals('Perhatikan gambar sel berikut!', $soal->pertanyaan);
        $this->assertEquals(4.0, (float) $soal->poin);
        $this->assertNotNull($soal->media_path);
        $this->assertStringEndsWith('.webp', $soal->media_path);
        $this->assertTrue(Storage::disk('public')->exists($soal->media_path));

        $opsiA = $soal->opsis->firstWhere('label', 'A');
        $this->assertTrue($opsiA->is_benar);
        $this->assertNotNull($opsiA->media_path);
        $this->assertTrue(Storage::disk('public')->exists($opsiA->media_path));

        @unlink($docxPath);
    }

    public function test_word_docx_parser_supports_paragraph_auto_numbering_and_inline_image(): void
    {
        $png = $this->createMinimalPngBinary();
        $numberingXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:numbering xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:abstractNum w:abstractNumId="10"><w:lvl w:ilvl="0"><w:numFmt w:val="decimal"/></w:lvl><w:lvl w:ilvl="1"><w:numFmt w:val="upperLetter"/></w:lvl></w:abstractNum>'
            .'<w:num w:numId="1"><w:abstractNumId w:val="10"/></w:num>'
            .'</w:numbering>';

        $drawing = '<w:drawing><a:blip xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" r:embed="rId2"/></w:drawing>';

        $docXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            .'<w:body>'
            .'<w:p><w:pPr><w:numPr><w:ilvl w:val="0"/><w:numId w:val="1"/></w:numPr></w:pPr><w:r><w:t>Organ apakah ini?</w:t>'.$drawing.'</w:r></w:p>'
            .'<w:p><w:pPr><w:numPr><w:ilvl w:val="1"/><w:numId w:val="1"/></w:numPr></w:pPr><w:r><w:t>Jantung</w:t></w:r></w:p>'
            .'<w:p><w:pPr><w:numPr><w:ilvl w:val="1"/><w:numId w:val="1"/></w:numPr></w:pPr><w:r><w:t>Paru-paru</w:t></w:r></w:p>'
            .'<w:p><w:r><w:t>Kunci: B</w:t></w:r></w:p>'
            .'</w:body></w:document>';

        $docxPath = $this->buildDocxFile(
            $docXml,
            ['word/media/image1.png' => $png],
            $numberingXml,
            ['rId2' => 'media/image1.png']
        );

        $parsed = app(WordDocxParser::class)->parse($docxPath, 2.5);

        $this->assertEquals('paragraph', $parsed['mode']);
        $this->assertCount(1, $parsed['items']);
        $this->assertEquals('Organ apakah ini?', $parsed['items'][0]['pertanyaan']);
        $this->assertEquals('rId2', $parsed['items'][0]['media_ref']);
        $this->assertFalse($parsed['items'][0]['opsis'][0]['is_benar']);
        $this->assertTrue($parsed['items'][0]['opsis'][1]['is_benar']);

        @unlink($docxPath);
    }

    public function test_guru_can_copy_paste_multiple_questions_in_bank_soal_and_paket_detail(): void
    {
        $this->actingAs($this->guru);

        $pastedText = <<<'TEXT'
1. Bagian sel tumbuhan yang berfungsi untuk fotosintesis adalah ...
A. Mitokondria
B. Kloroplas
C. Ribosom
D. Vakuola
Kunci: B
Pembahasan: Kloroplas mengandung klorofil untuk fotosintesis.

2. Manakah yang termasuk besaran pokok?
A. Massa
B. Kecepatan
C. Panjang
D. Gaya
Kunci: A, C
Poin: 3.5

3. Air mendidih pada suhu 100 derajat Celsius pada tekanan 1 atm.
Tipe: benar_salah
Kunci: Benar
TEXT;

        $paket = KategoriSoal::create([
            'guru_id' => $this->guru->id,
            'mata_pelajaran_id' => $this->mapel->id,
            'nama' => 'Paket UTS IPA',
        ]);

        Livewire::test(PaketDetail::class, ['kategoriSoal' => $paket])
            ->call('openWordPasteModal')
            ->set('pasteWordText', $pastedText)
            ->assertCount('pasteParsedItems', 3)
            ->assertSet('pasteParsedItems.0.tipe', 'pilihan_ganda')
            ->assertSet('pasteParsedItems.1.tipe', 'pilihan_ganda_kompleks')
            ->assertSet('pasteParsedItems.2.tipe', 'benar_salah')
            ->call('processWordPasteImport')
            ->assertSet('isWordPasteModalOpen', false);

        $soals = Soal::with('opsis')->where('kategori_soal_id', $paket->id)->orderBy('id')->get();
        $this->assertCount(3, $soals);

        $this->assertEquals('pilihan_ganda', $soals[0]->tipe);
        $this->assertTrue($soals[0]->opsis->firstWhere('label', 'B')->is_benar);
        $this->assertEquals('Kloroplas mengandung klorofil untuk fotosintesis.', $soals[0]->pembahasan);

        $this->assertEquals('pilihan_ganda_kompleks', $soals[1]->tipe);
        $this->assertEquals(3.5, (float) $soals[1]->poin);
        $this->assertTrue($soals[1]->opsis->firstWhere('label', 'A')->is_benar);
        $this->assertTrue($soals[1]->opsis->firstWhere('label', 'C')->is_benar);
        $this->assertFalse($soals[1]->opsis->firstWhere('label', 'B')->is_benar);

        $this->assertEquals('benar_salah', $soals[2]->tipe);
        $this->assertTrue($soals[2]->opsis->firstWhere('label', 'Benar')->is_benar);
    }

    public function test_soal_editor_smart_paste_populates_single_question_form(): void
    {
        $this->actingAs($this->guru);

        $singleBlock = <<<'TEXT'
5. Gaya tarik menarik antara dua benda bermassa disebut ...
A. Gaya magnet
B. Gaya gesek
C. Gaya gravitasi
D. Gaya pegas
Kunci: C
Poin: 2.5
Pembahasan: Hukum gravitasi universal Newton.
TEXT;

        Livewire::test(Editor::class)
            ->set('mata_pelajaran_id', $this->mapel->id)
            ->call('toggleSmartPaste')
            ->assertSet('isSmartPasteOpen', true)
            ->set('smartPasteText', $singleBlock)
            ->call('applySmartPaste')
            ->assertSet('isSmartPasteOpen', false)
            ->assertSet('tipe', 'pilihan_ganda')
            ->assertSet('pertanyaan', 'Gaya tarik menarik antara dua benda bermassa disebut ...')
            ->assertSet('poin', 2.5)
            ->assertSet('singleCorrectIndex', 2)
            ->assertSet('opsis.2.teks', 'Gaya gravitasi')
            ->assertSet('opsis.2.is_benar', true)
            ->call('save')
            ->assertRedirect(route('guru.soal.index'));

        $this->assertDatabaseHas('soal', [
            'guru_id' => $this->guru->id,
            'pertanyaan' => 'Gaya tarik menarik antara dua benda bermassa disebut ...',
            'poin' => 2.5,
        ]);
    }

    public function test_non_image_binary_is_safely_rejected_by_optimizer_and_invalid_docx_fails_cleanly(): void
    {
        $optimizer = app(ImageOptimizerService::class);
        $this->assertNull($optimizer->convertBinaryToWebp('<?php echo "evil"; ?>'));

        $tmpInvalid = tempnam(sys_get_temp_dir(), 'not_docx_');
        file_put_contents($tmpInvalid, 'plain text not a zip archive');

        $result = app(WordDocxParser::class)->parse($tmpInvalid);
        $this->assertEmpty($result['items']);
        $this->assertNotEmpty($result['errors']);

        @unlink($tmpInvalid);
    }

    public function test_float_and_comma_points_work_smoothly_in_editor_and_word_import_modals(): void
    {
        $this->actingAs($this->guru);

        // 1. Editor: menghapus sementara (''), mengetik '2,25' atau '1.0' tidak error
        Livewire::test(Editor::class)
            ->set('mata_pelajaran_id', $this->mapel->id)
            ->set('tipe', 'essay')
            ->set('pertanyaan', 'Jelaskan proses fotosintesis!')
            ->set('poin', '')
            ->set('poin', '2,25')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('soal', [
            'guru_id' => $this->guru->id,
            'pertanyaan' => 'Jelaskan proses fotosintesis!',
            'poin' => 2.25,
        ]);

        // 2. Modal Copas Word: default poin desimal dengan koma ('2,5') atau titik ('1.75')
        Livewire::test(Index::class)
            ->call('openWordPasteModal')
            ->set('pasteTargetMapelId', $this->mapel->id)
            ->set('pasteDefaultPoin', '')
            ->set('pasteDefaultPoin', '1,75')
            ->set('pasteWordText', "1. Simbol air adalah ...\nA. H2O\nB. CO2\nKunci: A")
            ->assertSet('pasteParsedItems.0.poin', 1.75)
            ->call('processWordPasteImport')
            ->assertSet('isWordPasteModalOpen', false);

        $this->assertDatabaseHas('soal', [
            'guru_id' => $this->guru->id,
            'pertanyaan' => 'Simbol air adalah ...',
            'poin' => 1.75,
        ]);
    }

    public function test_per_type_word_templates_download_parse_and_import_all_12_types(): void
    {
        $this->actingAs($this->guru);
        $parser = app(WordDocxParser::class);
        $service = app(WordTemplateExportService::class);

        $this->assertSame(array_keys(Soal::typeLabels()), WordTemplateExportService::SUPPORTED_TYPES);

        foreach (WordTemplateExportService::SUPPORTED_TYPES as $tipe) {
            $this->get(route('guru.soal.word-template', ['tipe' => $tipe]))
                ->assertOk()
                ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

            $path = $service->buildTemplateFile('list', $tipe);
            $parsed = $parser->parse($path, 2.0);
            @unlink($path);

            $this->assertNotEmpty($parsed['items'], "Template list untuk tipe {$tipe} harus menghasilkan soal.");
            $this->assertSame($tipe, $parsed['items'][0]['tipe']);
            $this->assertEmpty($parsed['items'][0]['warnings'], "Template {$tipe} tidak boleh memiliki warning.");
        }

        // Pastikan seluruh 12 tipe dari template gabungan berhasil diimpor ke database
        $combinedPath = $service->buildTemplateFile('list');
        $parsedCombined = $parser->parse($combinedPath, 2.0);
        @unlink($combinedPath);

        $importer = app(SoalBulkImportService::class);
        $importResult = $importer->import(
            $this->guru->id,
            $this->mapel->id,
            null,
            $parsedCombined['items'],
            $parsedCombined['media_binaries']
        );

        $this->assertSame(12, $importResult['importedCount']);
        $this->assertEmpty($importResult['errors']);

        foreach (WordTemplateExportService::SUPPORTED_TYPES as $tipe) {
            $this->assertDatabaseHas('soal', [
                'guru_id' => $this->guru->id,
                'mata_pelajaran_id' => $this->mapel->id,
                'tipe' => $tipe,
            ]);
        }
    }

    public function test_wacana_terpadu_template_parses_and_imports_linked_questions(): void
    {
        $this->actingAs($this->guru)
            ->get(route('guru.soal.word-template', ['tipe' => WordTemplateExportService::WACANA_TYPE]))
            ->assertOk();

        $service = app(WordTemplateExportService::class);
        $parser = app(WordDocxParser::class);

        $path = $service->buildTemplateFile('list', WordTemplateExportService::WACANA_TYPE);
        $parsed = $parser->parse($path, 2.0);
        @unlink($path);

        $this->assertEmpty($parsed['errors']);
        $this->assertCount(4, $parsed['items']);
        $this->assertSame('Ekosistem Hutan Hujan Tropis', $parsed['items'][0]['wacana_judul']);
        $this->assertSame(1, $parsed['items'][0]['wacana_urutan']);
        $this->assertSame(3, $parsed['items'][2]['wacana_urutan']);
        $this->assertSame('Energi Terbarukan di Sekolah', $parsed['items'][3]['wacana_judul']);
        $this->assertSame(1, $parsed['items'][3]['wacana_urutan']);

        $result = app(SoalBulkImportService::class)->import(
            $this->guru->id,
            $this->mapel->id,
            null,
            $parsed['items'],
            $parsed['media_binaries']
        );

        $this->assertSame(4, $result['importedCount']);
        $this->assertEmpty($result['errors']);
        $this->assertDatabaseCount('wacana', 2);
        $this->assertDatabaseHas('wacana', ['judul' => 'Ekosistem Hutan Hujan Tropis']);
        $this->assertDatabaseHas('wacana', ['judul' => 'Energi Terbarukan di Sekolah']);

        $this->assertSame(
            3,
            Soal::whereHas('wacana', fn ($q) => $q->where('judul', 'Ekosistem Hutan Hujan Tropis'))->count()
        );
        $this->assertSame(
            1,
            Soal::whereHas('wacana', fn ($q) => $q->where('judul', 'Energi Terbarukan di Sekolah'))->count()
        );
    }
}
