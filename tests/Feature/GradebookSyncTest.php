<?php

namespace Tests\Feature;

use App\Livewire\Guru\Penilaian\BukuNilai;
use App\Models\Gradebook;
use App\Models\GradebookEntry;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use App\Services\GradebookExcelSyncService;
use App\Services\GradebookPackageSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class GradebookSyncTest extends TestCase
{
    use RefreshDatabase;

    private function createFixtures(): array
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $guru = User::factory()->create(['role' => 'guru', 'is_active' => true, 'email' => 'guru.mtk@sekolah.test']);
        $kelas = Kelas::create(['nama' => 'VII A', 'tingkat' => 7]);
        $mapel = MataPelajaran::create(['kode' => 'MTK', 'nama' => 'Matematika', 'is_active' => true]);

        $siswa1 = User::factory()->create([
            'role' => 'siswa',
            'kelas_id' => $kelas->id,
            'name' => 'Andi Pratama',
            'nomor_induk' => '0091111111',
            'nis' => '2401',
            'nomor_peserta' => 'PST-001',
            'is_active' => true,
        ]);

        $siswa2 = User::factory()->create([
            'role' => 'siswa',
            'kelas_id' => $kelas->id,
            'name' => 'Budi Santoso',
            'nomor_induk' => '0092222222',
            'nis' => '2402',
            'nomor_peserta' => 'PST-002',
            'is_active' => true,
        ]);

        $gradebook = Gradebook::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'kelas_id' => $kelas->id,
            'semester' => '1(Ganjil)',
            'tahun_pelajaran' => '2026/2027',
        ]);

        $entry1 = GradebookEntry::create([
            'gradebook_id' => $gradebook->id,
            'siswa_id' => $siswa1->id,
            'sumatif_data' => [
                '1' => ['ttls' => 88, 'rp' => null, 'tgs' => 90, 'source' => 'manual'],
            ],
            'sas_nontes_prkt' => 85,
            'sas_nontes_rp' => null,
            'sas_tes_ttls' => null,
            'sas_tes_rp' => null,
            'sas_tes_source' => 'manual',
        ]);

        $entry2 = GradebookEntry::create([
            'gradebook_id' => $gradebook->id,
            'siswa_id' => $siswa2->id,
            'sumatif_data' => [
                '1' => ['ttls' => 75, 'rp' => null, 'tgs' => 80, 'source' => 'manual'],
            ],
            'sas_nontes_prkt' => 78,
            'sas_tes_ttls' => 70,
            'sas_tes_source' => 'manual',
        ]);

        return compact('admin', 'guru', 'kelas', 'mapel', 'siswa1', 'siswa2', 'gradebook', 'entry1', 'entry2');
    }

    public function test_super_admin_can_access_admin_buku_nilai_and_loads_existing_teacher_gradebook(): void
    {
        $f = $this->createFixtures();

        $this->actingAs($f['admin'])
            ->get(route('admin.akademik.buku-nilai'))
            ->assertOk();

        Livewire::actingAs($f['admin'])
            ->test(BukuNilai::class)
            ->set('mataPelajaranId', $f['mapel']->id)
            ->set('kelasId', $f['kelas']->id)
            ->assertSet('gradebookId', $f['gradebook']->id);

        $this->assertSame(1, Gradebook::count(), 'Admin harus membuka Gradebook guru yang ada, bukan membuat duplikat.');
    }

    public function test_non_admin_cannot_access_sinkron_nilai_routes(): void
    {
        $f = $this->createFixtures();

        $this->actingAs($f['guru'])
            ->get(route('admin.akademik.sinkron-nilai'))
            ->assertForbidden();

        $this->actingAs($f['guru'])
            ->get(route('admin.akademik.sinkron-nilai.export'))
            ->assertForbidden();
    }

    public function test_excel_import_matches_natural_keys_and_protects_sumatif_and_nontes_by_default(): void
    {
        $f = $this->createFixtures();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['NISN', 'NIS', 'NO_PESERTA', 'NAMA_SISWA', 'S1_TTLS', 'SAS_NONTES_PRKT', 'SAS_TES_TTLS', 'SAS_TES_RP'],
            // Siswa 1 cocok via NISN, mencoba menimpa S1_TTLS & SAS_NONTES_PRKT -> harus dilindungi!
            ['0091111111', '', '', 'Andi', 40, 45, 92, null],
            // Siswa 2 cocok via No. Peserta saja, sas_tes_ttls sudah 70 -> mode fill_empty harus skip!
            ['', '', 'PST-002', 'Budi', 30, 35, 95, 96],
            // Baris tak cocok -> dilewati
            ['9999999999', '', '', 'Hantu', 80, 80, 80, null],
        ]);

        $tmpPath = tempnam(sys_get_temp_dir(), 'gb_sync_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tmpPath);

        try {
            /** @var GradebookExcelSyncService $service */
            $service = app(GradebookExcelSyncService::class);
            $groups = ['sas_tes' => true, 'sas_nontes' => false, 'sumatif' => false];

            $preview = $service->previewImport($f['gradebook'], $tmpPath, $groups, 'fill_empty');
            $this->assertSame(3, $preview['total_rows']);
            $this->assertSame(2, $preview['matched_count']);
            $this->assertSame(1, $preview['unmatched_count']);
            $this->assertSame(2, $preview['will_update_count']);

            $result = $service->applyImport($f['gradebook'], $tmpPath, $groups, 'fill_empty', $f['admin']);
            $this->assertSame(2, $result['updated_students']);

            $f['entry1']->refresh();
            $f['entry2']->refresh();

            // Field terproteksi harus 100% utuh
            $this->assertEquals(88, $f['entry1']->sumatif_data['1']['ttls']);
            $this->assertEquals(85.0, $f['entry1']->sas_nontes_prkt);
            $this->assertEquals(92.0, $f['entry1']->sas_tes_ttls);

            // fill_empty: nilai sas_tes_ttls Budi (70) tidak tertimpa, sas_tes_rp kosong diisi 96
            $this->assertEquals(70.0, $f['entry2']->sas_tes_ttls);
            $this->assertEquals(96.0, $f['entry2']->sas_tes_rp);
            $this->assertEquals(75, $f['entry2']->sumatif_data['1']['ttls']);

            // Idempotensi: import ulang file yang sama tidak mengubah apa pun
            $secondRun = $service->applyImport($f['gradebook'], $tmpPath, $groups, 'fill_empty', $f['admin']);
            $this->assertSame(0, $secondRun['updated_students']);
            $this->assertSame(0, $secondRun['updated_fields']);

            // Overwrite hanya menimpa kolom yang dicentang (sas_tes), sumatif tetap aman
            $overwriteRun = $service->applyImport($f['gradebook'], $tmpPath, $groups, 'overwrite', $f['admin']);
            $this->assertSame(1, $overwriteRun['updated_students']);
            $f['entry2']->refresh();
            $this->assertEquals(95.0, $f['entry2']->sas_tes_ttls);
            $this->assertEquals(75, $f['entry2']->sumatif_data['1']['ttls']);
            $this->assertEquals(78.0, $f['entry2']->sas_nontes_prkt);
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_json_package_sync_protects_fields_and_skips_locked_gradebooks(): void
    {
        $f = $this->createFixtures();

        /** @var GradebookPackageSyncService $service */
        $service = app(GradebookPackageSyncService::class);
        $package = $service->exportPackage('1(Ganjil)', '2026/2027');

        $this->assertSame(GradebookPackageSyncService::SCHEMA, $package['schema']);
        $this->assertCount(1, $package['gradebooks']);

        // Simulasikan paket dari Server Dinas dengan nilai sumatif/nontes berbeda & sas_tes baru
        $package['gradebooks'][0]['entries'][0]['sumatif_data'] = ['1' => ['ttls' => 10, 'rp' => null, 'tgs' => 10, 'source' => 'cbt']];
        $package['gradebooks'][0]['entries'][0]['sas_nontes_prkt'] = 12;
        $package['gradebooks'][0]['entries'][0]['sas_tes_ttls'] = 94;

        $groups = ['sas_tes' => true, 'sas_nontes' => false, 'sumatif' => false];
        $result = $service->applyPackage($package, $groups, 'fill_empty', $f['admin'], 'Sync Test');

        $this->assertSame(1, $result['updated_gradebooks']);
        $this->assertSame(1, $result['updated_students']);

        $f['entry1']->refresh();
        $this->assertEquals(94.0, $f['entry1']->sas_tes_ttls);
        $this->assertEquals(88, $f['entry1']->sumatif_data['1']['ttls']);
        $this->assertEquals(85.0, $f['entry1']->sas_nontes_prkt);

        // Kunci gradebook -> paket berikutnya wajib melewati (skip)
        $f['gradebook']->update(['is_locked' => true]);
        $package['gradebooks'][0]['entries'][0]['sas_tes_ttls'] = 50;

        $lockedResult = $service->applyPackage($package, $groups, 'overwrite', $f['admin'], 'Should Skip');
        $this->assertSame(1, $lockedResult['skipped_locked']);
        $this->assertSame(0, $lockedResult['updated_gradebooks']);

        $f['entry1']->refresh();
        $this->assertEquals(94.0, $f['entry1']->sas_tes_ttls);
    }
}
