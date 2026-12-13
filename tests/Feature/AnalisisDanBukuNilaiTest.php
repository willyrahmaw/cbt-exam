<?php

namespace Tests\Feature;

use App\Livewire\Guru\Penilaian\AnalisisSoal;
use App\Livewire\Guru\Penilaian\BukuNilai;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Gradebook;
use App\Models\GradebookEntry;
use App\Models\GuruMapel;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\SoalOpsi;
use App\Models\Ujian;
use App\Models\User;
use App\Services\GradebookCalculatorService;
use App\Services\ItemAnalysisService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class AnalisisDanBukuNilaiTest extends TestCase
{
    use RefreshDatabase;

    public function test_gradebook_calculator_matches_ebantu_formulas_and_handles_blank_values(): void
    {
        $calculator = new GradebookCalculatorService;

        // Data Persis Baris 9 pada E-BANTU GANJIL 2026 2027.xlsx:
        // Sumatif 1: Ttls=80, R/P=90, Tgs=98 -> Eff=90 -> NAS1 = (90*6 + 98*4)/10 = 93.2
        // Sumatif 2: Ttls=60, R/P=75, Tgs=90 -> Eff=75 -> NAS2 = (75*6 + 90*4)/10 = 81.0
        // Sumatif 3: Ttls=75, R/P=90, Tgs=80 -> Eff=90 -> NAS3 = 86.0
        // Sumatif 4: Ttls=60, R/P=75, Tgs=80 -> Eff=75 -> NAS4 = 77.0
        // Sumatif 5-8: 90, 90, 90 -> NAS = 90.0
        // NR(AS) = (93.2 + 81 + 86 + 77 + 90 + 90 + 90 + 90) / 8 = 87.15
        // SAS: NonTes=(80, R/P 90 -> 90), Tes=(60, R/P 75 -> 75) -> NA(SAS) = 82.5
        // N RAPOR = ROUND(((87.15 * 3) + 82.5) / 4, 0) = 86
        $calc = $calculator->calculateEntry([
            '1' => ['ttls' => 80, 'rp' => 90, 'tgs' => 98, 'source' => 'cbt'],
            '2' => ['ttls' => 60, 'rp' => 75, 'tgs' => 90, 'source' => 'manual'],
            '3' => ['ttls' => 75, 'rp' => 90, 'tgs' => 80, 'source' => 'manual'],
            '4' => ['ttls' => 60, 'rp' => 75, 'tgs' => 80, 'source' => 'manual'],
            '5' => ['ttls' => 90, 'rp' => 90, 'tgs' => 90, 'source' => 'manual'],
            '6' => ['ttls' => 90, 'rp' => 90, 'tgs' => 90, 'source' => 'manual'],
            '7' => ['ttls' => 90, 'rp' => 90, 'tgs' => 90, 'source' => 'manual'],
            '8' => ['ttls' => 90, 'rp' => 90, 'tgs' => 90, 'source' => 'manual'],
        ], 80, 90, 60, 75, 'cbt');

        $this->assertSame(93.2, $calc['slots'][1]['nas']);
        $this->assertSame(81.0, $calc['slots'][2]['nas']);
        $this->assertSame(86.0, $calc['slots'][3]['nas']);
        $this->assertSame(77.0, $calc['slots'][4]['nas']);
        $this->assertSame(87.15, $calc['nr_as']);
        $this->assertSame(82.5, $calc['na_sas']);
        $this->assertSame(86, $calc['nilai_rapor']);

        // Kasus nilai sebagian kosong: tanpa R/P pakai Ttls, tanpa Tgs maka NAS = EffTes, jika SAS kosong maka N Rapor = null
        $partial = $calculator->calculateEntry([
            '1' => ['ttls' => 84, 'rp' => null, 'tgs' => null, 'source' => 'cbt'],
        ], null, null, null, null);

        $this->assertSame(84.0, $partial['slots'][1]['nas']);
        $this->assertSame(84.0, $partial['nr_as']);
        $this->assertNull($partial['na_sas']);
        $this->assertNull($partial['nilai_rapor']);
    }

    public function test_guru_can_pull_cbt_scores_edit_manual_pbt_and_export_ebantu_and_erapor(): void
    {
        $kelas = Kelas::create(['nama' => 'VIIA', 'tingkat' => 7]);
        $mapel = MataPelajaran::create(['kode' => 'MTK', 'nama' => 'Matematika']);

        $guru = User::create([
            'name' => 'Pak Guru Matematika',
            'email' => 'guru.mtk@cbt.test',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);
        $otherGuru = User::create([
            'name' => 'Guru Lain',
            'email' => 'guru.lain@cbt.test',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);

        $siswa1 = User::create([
            'name' => 'Adhiyasta',
            'email' => 'adhi@cbt.test',
            'role' => 'siswa',
            'nomor_induk' => '0051110001',
            'kelas_id' => $kelas->id,
            'agama' => 'Islam',
            'password' => bcrypt('password'),
        ]);
        $siswa2 = User::create([
            'name' => 'Budi Santoso',
            'email' => 'budi@cbt.test',
            'role' => 'siswa',
            'nomor_induk' => '0051110002',
            'kelas_id' => $kelas->id,
            'agama' => 'Kristen',
            'password' => bcrypt('password'),
        ]);

        $ujianSumatif = Ujian::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'Sumatif 1 Aljabar',
            'token' => 'MTK001',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subHour(),
            'waktu_selesai' => Carbon::now()->addHour(),
        ]);
        $ujianSumatif->kelas()->attach($kelas->id);

        ExamAttempt::create([
            'ujian_id' => $ujianSumatif->id,
            'user_id' => $siswa1->id,
            'token_used' => 'MTK001',
            'status' => 'selesai',
            'started_at' => Carbon::now()->subMinutes(30),
            'finished_at' => Carbon::now()->subMinutes(5),
            'score_auto' => 80,
            'score_total' => 80,
        ]);

        // 1. Guru membuka BukuNilai, menarik nilai Sumatif 1 dari CBT & input manual PBT ke draft (belum tersimpan ke DB!)
        $this->actingAs($guru);

        $lw = Livewire::test(BukuNilai::class)
            ->set('mataPelajaranId', $mapel->id)
            ->set('kelasId', $kelas->id)
            ->call('openPullModal', 's1')
            ->set('pullUjianId', $ujianSumatif->id)
            ->call('executePullFromCbt')
            ->assertSet('hasUnsavedChanges', true)
            // Siswa 1 belum punya nilai tugas & SAS -> input manual PBT untuk Siswa 1 & Siswa 2 (simulasi PBT TKA)
            ->call('setDraftCell', $siswa1->id, 's1.tgs', 90)
            ->call('setDraftCell', $siswa1->id, 'sas_tes_ttls', 88)
            ->call('setDraftCell', $siswa2->id, 's1.ttls', 76) // Siswa 2 tidak ikut CBT, diisi manual PBT
            ->call('setDraftCell', $siswa2->id, 'sas_tes_ttls', 84);

        $gradebook = Gradebook::where('guru_id', $guru->id)
            ->where('mata_pelajaran_id', $mapel->id)
            ->where('kelas_id', $kelas->id)
            ->firstOrFail();

        // Pastikan BELUM otomatis tersimpan ke DB sebelum menekan tombol Simpan Nilai
        $this->assertSame(0, GradebookEntry::where('gradebook_id', $gradebook->id)->count());

        // Klik tombol Simpan Nilai (saveAll) -> sekarang baru tersimpan permanen
        $lw->call('saveAll')
            ->assertSet('hasUnsavedChanges', false);

        $entry1 = GradebookEntry::where('gradebook_id', $gradebook->id)->where('siswa_id', $siswa1->id)->firstOrFail();
        $entry2 = GradebookEntry::where('gradebook_id', $gradebook->id)->where('siswa_id', $siswa2->id)->firstOrFail();

        // Siswa 1: S1 NAS = (80*6 + 90*4)/10 = 84.0 -> NR(AS) = 84, SAS = 88 -> Rapor = ROUND((84*3 + 88)/4) = 85
        $this->assertSame('cbt', $entry1->sumatif_data['1']['source']);
        $this->assertSame(84.0, $entry1->nr_as);
        $this->assertSame(88.0, $entry1->na_sas);
        $this->assertSame(85, $entry1->nilai_rapor);

        // Siswa 2: S1 manual PBT = 76 -> NR(AS) = 76, SAS = 84 -> Rapor = ROUND((76*3 + 84)/4) = 78
        $this->assertSame('manual', $entry2->sumatif_data['1']['source']);
        $this->assertSame(78, $entry2->nilai_rapor);

        // 2. Uji fitur Tarik CBT tanpa menimpa nilai manual PBT yang sudah ada + test Batal Perubahan (discardChanges)
        ExamAttempt::create([
            'ujian_id' => $ujianSumatif->id,
            'user_id' => $siswa2->id,
            'token_used' => 'MTK001',
            'status' => 'selesai',
            'started_at' => Carbon::now()->subMinutes(20),
            'score_total' => 50,
        ]);

        $lw->call('openPullModal', 's1')
            ->set('pullUjianId', $ujianSumatif->id)
            ->set('pullOverwriteManual', false)
            ->call('executePullFromCbt')
            ->call('saveAll');

        $entry2->refresh();
        $this->assertSame(76.0, (float) $entry2->sumatif_data['1']['ttls']);
        $this->assertSame('manual', $entry2->sumatif_data['1']['source']);

        // Uji edit draft lalu discardChanges -> nilai DB tidak berubah
        $lw->set("entries.{$siswa2->id}.sumatifs.1.ttls", 10)
            ->call('discardChanges')
            ->assertSet("entries.{$siswa2->id}.sumatifs.1.ttls", 76.0)
            ->assertSet('hasUnsavedChanges', false);

        // 3. Test Download Excel E-Bantu (cek rumus & isi sel)
        $ebantuRes = $this->get(route('guru.penilaian.buku-nilai.export-ebantu', $gradebook));
        $spreadsheetEbantu = $this->loadSpreadsheetFromDownload($ebantuRes);
        $sheetEbantu = $spreadsheetEbantu->getActiveSheet();

        $this->assertSame('DAFTAR NILAI SUMATIF', $sheetEbantu->getCell('A1')->getValue());
        $this->assertSame('Adhiyasta', $sheetEbantu->getCell('B9')->getValue());
        $this->assertSame(80, (int) $sheetEbantu->getCell('C9')->getValue());
        $this->assertStringStartsWith('=IF(OR(AQ9="",AX9=""),"",ROUND(((AQ9*3)+AX9)/4,0))', (string) $sheetEbantu->getCell('AY9')->getValue());

        // 4. Test Download Excel Siap Paste e-Rapor
        $eraporRes = $this->get(route('guru.penilaian.buku-nilai.export-erapor', $gradebook));
        $spreadsheetErapor = $this->loadSpreadsheetFromDownload($eraporRes);
        $sheetErapor = $spreadsheetErapor->getActiveSheet();

        $this->assertSame('0051110001', (string) $sheetErapor->getCell('B2')->getValue());
        $this->assertSame('Adhiyasta', $sheetErapor->getCell('C2')->getValue());
        $this->assertSame(85, (int) $sheetErapor->getCell('F2')->getValue());
        $this->assertSame(78, (int) $sheetErapor->getCell('F3')->getValue());

        // 5. Security Boundary: Guru lain dan siswa dilarang mengekspor gradebook orang lain
        $this->actingAs($otherGuru)
            ->get(route('guru.penilaian.buku-nilai.export-ebantu', $gradebook))
            ->assertForbidden();

        $this->actingAs($siswa1)
            ->get(route('guru.penilaian.buku-nilai.export-erapor', $gradebook))
            ->assertForbidden();
    }

    public function test_item_analysis_service_computes_binary_01_difficulty_discrimination_and_excel_export(): void
    {
        $kelas = Kelas::create(['nama' => 'VIIIA', 'tingkat' => 8]);
        $mapel = MataPelajaran::create(['kode' => 'IPA', 'nama' => 'Ilmu Pengetahuan Alam']);

        $guru = User::create([
            'name' => 'Bu Guru IPA',
            'email' => 'guru.ipa@cbt.test',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);
        $otherGuru = User::create([
            'name' => 'Guru Asing',
            'email' => 'asing@cbt.test',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);

        // Soal 1: Pilihan Ganda pembeda bagus (semua atas benar, semua bawah salah -> D = 1.0, P = 0.5)
        $soal1 = Soal::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Organel penghasil energi pada sel adalah?',
            'poin' => 50,
        ]);
        $s1OpsiA = SoalOpsi::create(['soal_id' => $soal1->id, 'label' => 'A', 'teks' => 'Mitokondria', 'is_benar' => true, 'urutan' => 1]);
        $s1OpsiB = SoalOpsi::create(['soal_id' => $soal1->id, 'label' => 'B', 'teks' => 'Ribosom', 'is_benar' => false, 'urutan' => 2]);

        // Soal 2: Soal mudah (3 dari 4 benar -> P = 0.75)
        $soal2 = Soal::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'tipe' => 'benar_salah',
            'pertanyaan' => 'Air mendidih pada suhu 100C di tekanan 1 atm.',
            'poin' => 50,
        ]);
        $s2Benar = SoalOpsi::create(['soal_id' => $soal2->id, 'label' => 'A', 'teks' => 'Benar', 'is_benar' => true, 'urutan' => 1]);
        $s2Salah = SoalOpsi::create(['soal_id' => $soal2->id, 'label' => 'B', 'teks' => 'Salah', 'is_benar' => false, 'urutan' => 2]);

        $ujian = Ujian::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'UH Sel & Zat',
            'token' => 'IPA001',
            'durasi_menit' => 45,
            'waktu_mulai' => Carbon::now()->subHour(),
            'waktu_selesai' => Carbon::now()->addHour(),
        ]);
        $ujian->kelas()->attach($kelas->id);
        $ujian->soals()->attach([
            $soal1->id => ['urutan' => 1],
            $soal2->id => ['urutan' => 2],
        ]);

        // 4 Siswa:
        // Andi (100): S1=1, S2=1
        // Bima (100): S1=1, S2=1
        // Citra (50): S1=0, S2=1
        // Dodi  (0):  S1=0, S2=0
        $studentsData = [
            ['Andi', '001', true, true, 100],
            ['Bima', '002', true, true, 100],
            ['Citra', '003', false, true, 50],
            ['Dodi', '004', false, false, 0],
        ];

        foreach ($studentsData as [$nama, $nisn, $ok1, $ok2, $total]) {
            $siswa = User::create([
                'name' => $nama,
                'email' => strtolower($nama).'@cbt.test',
                'role' => 'siswa',
                'nomor_induk' => $nisn,
                'kelas_id' => $kelas->id,
                'password' => bcrypt('password'),
            ]);
            $attempt = ExamAttempt::create([
                'ujian_id' => $ujian->id,
                'user_id' => $siswa->id,
                'token_used' => 'IPA001',
                'status' => 'selesai',
                'started_at' => Carbon::now()->subMinutes(30),
                'finished_at' => Carbon::now()->subMinutes(5),
                'score_auto' => $total,
                'score_total' => $total,
            ]);
            ExamAnswer::create([
                'exam_attempt_id' => $attempt->id,
                'soal_id' => $soal1->id,
                'selected_opsi_ids' => [$ok1 ? $s1OpsiA->id : $s1OpsiB->id],
                'is_correct' => $ok1,
                'score_obtained' => $ok1 ? 50 : 0,
            ]);
            ExamAnswer::create([
                'exam_attempt_id' => $attempt->id,
                'soal_id' => $soal2->id,
                'selected_opsi_ids' => [$ok2 ? $s2Benar->id : $s2Salah->id],
                'is_correct' => $ok2,
                'score_obtained' => $ok2 ? 50 : 0,
            ]);
        }

        $service = app(ItemAnalysisService::class);
        $analysis = $service->analyze($ujian);

        $this->assertSame(4, $analysis['summary']['total_peserta']);
        $this->assertSame(2, $analysis['summary']['group_size']); // N < 20 -> 50% atas & bawah = 2

        // Item 1: 2 benar dari 4 (P = 0.5 Sedang), Atas=2/2 (1.0), Bawah=0/2 (0.0) -> D = 1.0 (Sangat Baik)
        $item1 = $analysis['items'][0];
        $this->assertSame(2, $item1['jumlah_benar']);
        $this->assertSame(0.5, $item1['p']);
        $this->assertSame('Sedang', $item1['kesukaran_kategori']);
        $this->assertSame(1.0, $item1['d']);
        $this->assertSame('Sangat Baik', $item1['daya_pembeda_kategori']);
        $this->assertSame(50.0, $item1['distractors'][0]['percentage']); // A dipilih 2/4 = 50%
        $this->assertSame(50.0, $item1['distractors'][1]['percentage']); // B dipilih 2/4 = 50%

        // Item 2: 3 benar dari 4 (P = 0.75 Mudah), Atas=2/2 (1.0), Bawah=1/2 (0.5) -> D = 0.5 (Baik)
        $item2 = $analysis['items'][1];
        $this->assertSame(3, $item2['jumlah_benar']);
        $this->assertSame(0.75, $item2['p']);
        $this->assertSame('Mudah', $item2['kesukaran_kategori']);
        $this->assertSame(0.5, $item2['d']);
        $this->assertSame('Baik', $item2['daya_pembeda_kategori']);

        // Verifikasi halaman Livewire AnalisisSoal & Export 3-Sheet Excel
        $this->actingAs($guru);

        Livewire::test(AnalisisSoal::class)
            ->set('filterUjianId', $ujian->id)
            ->assertSee('Organel penghasil energi pada sel adalah?')
            ->call('setTab', 'matriks')
            ->assertSee('Andi')
            ->call('setTab', 'pengecoh')
            ->assertSee('Mitokondria');

        $exportRes = $this->get(route('guru.penilaian.analisis.export', $ujian));
        $wb = $this->loadSpreadsheetFromDownload($exportRes);

        $this->assertSame(['Matriks 0 dan 1', 'Analisis Butir Soal', 'Analisis Pengecoh'], $wb->getSheetNames());
        // Baris 5 = Andi -> F5 = Soal 1 (1), G5 = Soal 2 (1), H5 = =SUM(F5:G5)
        $matriksSheet = $wb->getSheet(0);
        $this->assertSame('Andi', $matriksSheet->getCell('C5')->getValue());
        $this->assertSame(1, (int) $matriksSheet->getCell('F5')->getValue());
        $this->assertSame(1, (int) $matriksSheet->getCell('G5')->getValue());
        $this->assertSame('Dodi', $matriksSheet->getCell('C8')->getValue());
        $this->assertSame(0, (int) $matriksSheet->getCell('F8')->getValue());

        // Security Boundary: Guru lain ditolak
        $this->actingAs($otherGuru)
            ->get(route('guru.penilaian.analisis.export', $ujian))
            ->assertForbidden();
    }

    public function test_buku_nilai_supports_paste_column_agama_filter_and_route_authorization(): void
    {
        $kelas = Kelas::create(['nama' => 'IXA', 'tingkat' => 9]);
        $mapelPai = MataPelajaran::create(['kode' => 'PAI', 'nama' => 'Pendidikan Agama']);

        $guru = User::create([
            'name' => 'Guru PAI',
            'email' => 'pai@cbt.test',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);

        $siswaIslamA = User::create([
            'name' => 'Ahmad',
            'email' => 'ahmad@cbt.test',
            'role' => 'siswa',
            'nomor_induk' => '9001',
            'kelas_id' => $kelas->id,
            'agama' => 'Islam',
            'password' => bcrypt('password'),
        ]);
        $siswaKristen = User::create([
            'name' => 'Clara',
            'email' => 'clara@cbt.test',
            'role' => 'siswa',
            'nomor_induk' => '9002',
            'kelas_id' => $kelas->id,
            'agama' => 'Kristen',
            'password' => bcrypt('password'),
        ]);
        $siswaIslamB = User::create([
            'name' => 'Zaki',
            'email' => 'zaki@cbt.test',
            'role' => 'siswa',
            'nomor_induk' => '9003',
            'kelas_id' => $kelas->id,
            'agama' => 'Islam',
            'password' => bcrypt('password'),
        ]);

        $this->actingAs($guru);

        // Route pages dapat dibuka guru, ditolak untuk siswa
        $this->get(route('guru.penilaian.analisis'))->assertOk();
        $this->get(route('guru.penilaian.buku-nilai'))->assertOk();

        // Mapel PAI otomatis mendeteksi siswa Islam (Ahmad & Zaki saja, Clara tidak ikut) tanpa dropdown Filter Agama, tempel kolom lalu simpan eksplisit
        Livewire::test(BukuNilai::class)
            ->set('mataPelajaranId', $mapelPai->id)
            ->set('kelasId', $kelas->id)
            ->assertDontSee('Filter Agama')
            ->assertSee('Ahmad')
            ->assertSee('Zaki')
            ->assertDontSee('Clara')
            ->call('openPasteModal', 's1.ttls')
            ->set('pasteText', "82\n94")
            ->call('applyPasteColumn')
            ->assertSet('hasUnsavedChanges', true)
            ->call('saveAll')
            ->assertSet('hasUnsavedChanges', false);

        $gradebook = Gradebook::where('guru_id', $guru->id)
            ->where('mata_pelajaran_id', $mapelPai->id)
            ->where('kelas_id', $kelas->id)
            ->firstOrFail();

        $this->assertSame(82.0, (float) GradebookEntry::where('gradebook_id', $gradebook->id)->where('siswa_id', $siswaIslamA->id)->firstOrFail()->sumatif_data['1']['ttls']);
        $this->assertSame(94.0, (float) GradebookEntry::where('gradebook_id', $gradebook->id)->where('siswa_id', $siswaIslamB->id)->firstOrFail()->sumatif_data['1']['ttls']);
        $this->assertNull(GradebookEntry::where('gradebook_id', $gradebook->id)->where('siswa_id', $siswaKristen->id)->first());

        $this->actingAs($siswaIslamA)->get(route('guru.penilaian.buku-nilai'))->assertForbidden();
        $this->actingAs($siswaIslamA)->get(route('guru.penilaian.analisis'))->assertForbidden();
    }

    public function test_buku_nilai_locks_mata_pelajaran_to_guru_mapel_assignment(): void
    {
        $kelas = Kelas::create(['nama' => 'XA', 'tingkat' => 10]);
        $mapelFisika = MataPelajaran::create(['kode' => 'FIS', 'nama' => 'Fisika']);
        $mapelKimia = MataPelajaran::create(['kode' => 'KIM', 'nama' => 'Kimia']);

        $guruFisika = User::create([
            'name' => 'Guru Fisika',
            'email' => 'fisika@cbt.test',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);

        GuruMapel::create([
            'guru_id' => $guruFisika->id,
            'mata_pelajaran_id' => $mapelFisika->id,
            'kelas_id' => $kelas->id,
        ]);

        $this->actingAs($guruFisika);

        Livewire::test(BukuNilai::class)
            ->assertSet('mataPelajaranId', $mapelFisika->id)
            ->assertSet('isMapelLocked', true)
            ->assertDontSee('Filter Agama')
            ->assertSee('Fisika')
            ->assertDontSee('Kimia')
            ->set('mataPelajaranId', $mapelKimia->id)
            ->assertForbidden();

        $this->assertNull(
            Gradebook::where('guru_id', $guruFisika->id)->where('mata_pelajaran_id', $mapelFisika->id)->value('target_agama')
        );
    }

    public function test_buku_nilai_auto_detects_agama_in_background_without_ui_dropdown(): void
    {
        $kelas = Kelas::create(['nama' => 'XIA', 'tingkat' => 11]);
        $mapelPabp = MataPelajaran::create(['kode' => 'PABP', 'nama' => 'Pendidikan Agama & Budi Pekerti']);

        $guruPabp = User::create([
            'name' => 'Guru PABP Kristen',
            'email' => 'pabp@cbt.test',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);
        GuruMapel::create(['guru_id' => $guruPabp->id, 'mata_pelajaran_id' => $mapelPabp->id, 'kelas_id' => $kelas->id]);

        Ujian::create([
            'guru_id' => $guruPabp->id,
            'mata_pelajaran_id' => $mapelPabp->id,
            'judul' => 'Sumatif PAK',
            'token' => 'PAK001',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subHour(),
            'waktu_selesai' => Carbon::now()->addHour(),
            'is_mapel_agama' => true,
            'target_agama' => 'Kristen',
        ]);

        $this->actingAs($guruPabp);
        Livewire::test(BukuNilai::class)
            ->assertDontSee('Filter Agama')
            ->assertSet('targetAgama', 'Kristen');

        $this->assertSame(
            'Kristen',
            Gradebook::where('guru_id', $guruPabp->id)->where('mata_pelajaran_id', $mapelPabp->id)->value('target_agama')
        );
    }

    private function loadSpreadsheetFromDownload(TestResponse $response): Spreadsheet
    {
        $response->assertOk();
        $baseResponse = $response->baseResponse;
        $this->assertInstanceOf(BinaryFileResponse::class, $baseResponse);

        return IOFactory::load($baseResponse->getFile()->getPathname());
    }
}
