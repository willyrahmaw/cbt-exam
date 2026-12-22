<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\User;
use App\Services\ExamQualityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class ExamQualityAndArchiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_exam_quality_service_detects_missing_keys_zero_poin_and_duplicates(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);
        $mapel = MataPelajaran::create(['kode' => 'MTK', 'nama' => 'Matematika', 'is_active' => true]);

        $soalNoKey = Soal::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Berapa hasil 2 + 2?',
            'poin' => 0,
        ]);

        $soalDup = Soal::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'tipe' => 'isian_singkat',
            'pertanyaan' => 'Berapa hasil 2 + 2?',
            'kunci_jawaban_singkat' => '4',
            'poin' => 10,
        ]);

        $report = app(ExamQualityService::class)->analyzeSoalIds([$soalNoKey->id, $soalDup->id]);

        $this->assertCount(1, $report['missing_key']);
        $this->assertCount(1, $report['missing_poin']);
        $this->assertCount(1, $report['duplicates']);
    }

    public function test_admin_can_download_semester_archive_zip_per_class(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $kelas = Kelas::create(['nama' => 'X MIPA 1', 'tingkat' => '10']);
        User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id]);

        $response = $this->actingAs($admin)
            ->get(route('admin.akademik.export-arsip-zip', ['kelas' => $kelas->id]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/zip');

        $zipPath = $response->getFile()->getPathname();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($zipPath) === true);
        $this->assertSame(3, $zip->numFiles);
        $zip->close();
    }
}
