<?php

namespace Tests\Feature;

use App\Models\ExamAttempt;
use App\Models\Gradebook;
use App\Models\GradebookEntry;
use App\Models\GuruMapel;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Ujian;
use App\Models\User;
use App\Services\ExamRekapSyncService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamRekapSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_export_rekap_package(): void
    {
        $guru = User::factory()->create(['role' => 'guru', 'is_active' => true]);

        $this->actingAs($guru)
            ->get(route('admin.rekap.export-package'))
            ->assertForbidden();
    }

    public function test_exam_rekap_package_exports_imports_syncs_kelas_and_preserves_gradebooks(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $guruLain = User::factory()->create(['role' => 'guru', 'is_active' => true, 'email' => 'guru.dinas@sekolah.test']);
        $guruLokal = User::factory()->create(['role' => 'guru', 'is_active' => true, 'email' => 'guru.lokal@sekolah.test']);
        $kelas = Kelas::create(['nama' => 'VIII A', 'tingkat' => 8]);
        $mapel = MataPelajaran::create(['kode' => 'IPA', 'nama' => 'IPA Terpadu', 'is_active' => true]);

        GuruMapel::create([
            'guru_id' => $guruLokal->id,
            'mata_pelajaran_id' => $mapel->id,
            'kelas_id' => $kelas->id,
        ]);

        $siswa1 = User::factory()->create([
            'role' => 'siswa',
            'kelas_id' => $kelas->id,
            'nomor_induk' => '0081111111',
            'nis' => '3101',
            'nomor_peserta' => 'SAS-001',
            'is_active' => true,
        ]);

        $siswa2 = User::factory()->create([
            'role' => 'siswa',
            'kelas_id' => $kelas->id,
            'nomor_induk' => '0082222222',
            'nis' => '3102',
            'nomor_peserta' => 'SAS-002',
            'is_active' => true,
        ]);

        // Simulasikan ujian SAS di Server Dinas + Buku Nilai lokal di Hosting Mandiri
        $ujian = Ujian::create([
            'guru_id' => $guruLain->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'SAS Ganjil IPA VIII',
            'kategori_evaluasi' => 'sas',
            'token' => 'ABCD12',
            'durasi_menit' => 90,
            'kkm' => 75,
            'waktu_mulai' => Carbon::parse('2026-12-10 08:00:00'),
            'waktu_selesai' => Carbon::parse('2026-12-10 09:30:00'),
            'is_active' => true,
        ]);
        $ujian->kelas()->attach($kelas->id);

        ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $siswa1->id,
            'token_used' => 'ABCD12',
            'status' => 'selesai',
            'started_at' => Carbon::parse('2026-12-10 08:00:00'),
            'finished_at' => Carbon::parse('2026-12-10 09:10:00'),
            'score_auto' => 80,
            'score_essay' => 10,
            'score_total' => 90,
        ]);

        ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $siswa2->id,
            'token_used' => 'ABCD12',
            'status' => 'waktu_habis',
            'started_at' => Carbon::parse('2026-12-10 08:00:00'),
            'finished_at' => Carbon::parse('2026-12-10 09:30:00'),
            'score_auto' => 65,
            'score_essay' => 15,
            'score_total' => 80,
        ]);

        $gb = Gradebook::create([
            'guru_id' => $guruLokal->id,
            'mata_pelajaran_id' => $mapel->id,
            'kelas_id' => $kelas->id,
            'semester' => '1(Ganjil)',
            'tahun_pelajaran' => '2026/2027',
        ]);
        $gbEntry = GradebookEntry::create([
            'gradebook_id' => $gb->id,
            'siswa_id' => $siswa1->id,
            'sumatif_data' => ['1' => ['ttls' => 88, 'rp' => null, 'tgs' => 90, 'source' => 'manual']],
            'sas_nontes_prkt' => 84,
        ]);

        /** @var ExamRekapSyncService $service */
        $service = app(ExamRekapSyncService::class);
        $package = $service->exportPackage($ujian->id);

        $this->assertSame(ExamRekapSyncService::SCHEMA, $package['schema']);
        $this->assertSame(['VIII A'], $package['ujians'][0]['kelas_names']);
        $this->assertCount(2, $package['ujians'][0]['attempts']);

        // Hapus ujian & attempt untuk simulasi import di server Hosting Mandiri yang belum punya ujian tsb
        $ujian->kelas()->detach();
        ExamAttempt::query()->delete();
        $ujian->delete();

        // Ubah guru_email menjadi tidak ada agar menguji fallback ke GuruMapel + relasi ujian_kelas
        $package['ujians'][0]['guru_email'] = 'tidak.ada@dinas.test';

        $preview = $service->previewPackage($package, 'skip_existing');
        $this->assertTrue($preview['schema_ok']);
        $this->assertSame(1, $preview['new_ujians']);
        $this->assertSame(2, $preview['will_import_attempts']);

        $result = $service->applyPackage($package, 'skip_existing', $admin);
        $this->assertSame(1, $result['created_ujians']);
        $this->assertSame(2, $result['imported_attempts']);

        // Ujian terpusat (SAS) wajib otomatis terlihat oleh Guru pengampu mapel + kelas
        $visibleToGuru = Ujian::accessibleForGuru($guruLokal)->get();
        $this->assertCount(1, $visibleToGuru);
        $this->assertSame('SAS Ganjil IPA VIII', $visibleToGuru->first()->judul);

        // Buku Nilai (Ulangan Harian & Praktik) 100% tidak tersentuh
        $gbEntry->refresh();
        $this->assertEquals(88, $gbEntry->sumatif_data['1']['ttls']);
        $this->assertEquals(84.0, $gbEntry->sas_nontes_prkt);

        // Idempotensi pada mode skip_existing
        $secondRun = $service->applyPackage($package, 'skip_existing', $admin);
        $this->assertSame(0, $secondRun['imported_attempts']);
        $this->assertSame(0, $secondRun['updated_attempts']);
        $this->assertSame(2, $secondRun['skipped_attempts']);

        // Overwrite memperbarui skor bila ada perubahan koreksi essay di Server Dinas
        $package['ujians'][0]['attempts'][0]['score_essay'] = 15;
        $package['ujians'][0]['attempts'][0]['score_total'] = 95;
        $overwriteRun = $service->applyPackage($package, 'overwrite', $admin);
        $this->assertSame(1, $overwriteRun['updated_attempts']);

        $updatedAttempt = ExamAttempt::where('user_id', $siswa1->id)->first();
        $this->assertEquals(95.0, $updatedAttempt->score_total);
    }
}
