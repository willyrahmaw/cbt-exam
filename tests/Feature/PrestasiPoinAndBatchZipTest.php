<?php

namespace Tests\Feature;

use App\Livewire\Guru\Prestasi\Index as PrestasiIndex;
use App\Models\CatatanPoinSiswa;
use App\Models\Kelas;
use App\Models\PrestasiSiswa;
use App\Models\User;
use App\Services\PrestasiPoinService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;
use ZipArchive;

class PrestasiPoinAndBatchZipTest extends TestCase
{
    use RefreshDatabase;

    public function test_calculate_points_matrix_by_tingkat_and_peringkat(): void
    {
        $this->assertSame(40, PrestasiPoinService::calculatePoints('Provinsi', 'Juara 1'));
        $this->assertSame(20, PrestasiPoinService::calculatePoints('Kabupaten', 'Juara 2'));
        $this->assertSame(60, PrestasiPoinService::calculatePoints('Nasional', 'Medali Emas'));
        $this->assertSame(50, PrestasiPoinService::calculatePoints('Internasional', 'Juara 3'));
        $this->assertSame(5, PrestasiPoinService::calculatePoints('Sekolah', 'Finalis'));
    }

    public function test_saving_prestasi_auto_syncs_and_deleting_removes_buku_poin(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $kelas = Kelas::create(['nama' => 'IX-A', 'tingkat' => 'IX']);
        $siswa = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id, 'is_active' => true]);

        Livewire::actingAs($admin)
            ->test(PrestasiIndex::class)
            ->call('openCreate')
            ->set('siswa_id', $siswa->id)
            ->set('kategori_lomba', 'OSN')
            ->set('penyelenggara_tipe', 'dinas_pendidikan')
            ->set('nama_penyelenggara', 'Dinas Pendidikan Provinsi')
            ->set('nama_lomba', 'OSN Matematika')
            ->set('tingkat', 'Provinsi')
            ->set('peringkat', 'Juara 1')
            ->set('tanggal_lomba', '2026-12-20')
            ->set('auto_sync_poin', true)
            ->call('save')
            ->assertHasNoErrors();

        $prestasi = PrestasiSiswa::firstOrFail();
        $this->assertNotNull($prestasi->catatan_poin_id);
        $this->assertSame(40, $prestasi->poin_apresiasi);

        $catatan = CatatanPoinSiswa::findOrFail($prestasi->catatan_poin_id);
        $this->assertSame('reward', $catatan->jenis);
        $this->assertSame('Prestasi Akademik', $catatan->kategori_masalah);
        $this->assertSame(40, $catatan->poin);
        $this->assertSame($siswa->id, $catatan->siswa_id);

        Livewire::actingAs($admin)
            ->test(PrestasiIndex::class)
            ->call('delete', $prestasi->id);

        $this->assertDatabaseMissing('prestasi_siswas', ['id' => $prestasi->id]);
        $this->assertDatabaseMissing('catatan_poin_siswa', ['id' => $catatan->id]);
    }

    public function test_batch_flyer_page_loads_selected_items_and_creates_valid_zip(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $kelas = Kelas::create(['nama' => 'VIII-B', 'tingkat' => 'VIII']);
        $siswa1 = User::factory()->create(['role' => 'siswa', 'name' => 'Budi Santoso', 'kelas_id' => $kelas->id, 'is_active' => true]);
        $siswa2 = User::factory()->create(['role' => 'siswa', 'name' => 'Siti Aminah', 'kelas_id' => $kelas->id, 'is_active' => true]);

        $p1 = PrestasiSiswa::create([
            'siswa_id' => $siswa1->id,
            'kelas_id' => $kelas->id,
            'pencatat_id' => $admin->id,
            'tahun_pelajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'kategori_lomba' => 'O2SN',
            'penyelenggara_tipe' => 'dinas_pendidikan',
            'nama_penyelenggara' => 'Disdik',
            'nama_lomba' => 'Lari 100m',
            'tingkat' => 'Kabupaten',
            'peringkat' => 'Juara 1',
            'tanggal_lomba' => '2026-12-10',
        ]);

        $p2 = PrestasiSiswa::create([
            'siswa_id' => $siswa2->id,
            'kelas_id' => $kelas->id,
            'pencatat_id' => $admin->id,
            'tahun_pelajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'kategori_lomba' => 'FLSN',
            'penyelenggara_tipe' => 'dinas_pendidikan',
            'nama_penyelenggara' => 'Disdik',
            'nama_lomba' => 'Menyanyi Solo',
            'tingkat' => 'Provinsi',
            'peringkat' => 'Juara 2',
            'tanggal_lomba' => '2026-12-12',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.prestasi.flyer.batch', ['ids' => "{$p1->id},{$p2->id}"]))
            ->assertOk()
            ->assertSee('Mode Download Massal (Batch ZIP)')
            ->assertSee('Budi Santoso')
            ->assertSee('Siti Aminah');

        $tinyPngDataUrl = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+X2ZkAAAAASUVORK5CYII=';

        $response = $this->actingAs($admin)->postJson(route('admin.prestasi.flyer.batch-zip'), [
            'format' => 'png',
            'items' => [
                ['filename' => '01_budi_santoso_juara_1.png', 'data_url' => $tinyPngDataUrl],
                ['filename' => '02_siti_aminah_juara_2.png', 'data_url' => $tinyPngDataUrl],
            ],
        ]);

        $response->assertOk();
        $response->assertHeader('content-type', 'application/zip');

        $baseResponse = $response->baseResponse;
        $this->assertInstanceOf(BinaryFileResponse::class, $baseResponse);
        $tmpZip = $baseResponse->getFile()->getPathname();
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($tmpZip) === true);
        $this->assertSame(2, $zip->numFiles);
        $zip->close();
    }
}
