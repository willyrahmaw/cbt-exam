<?php

namespace Tests\Feature;

use App\Models\IjazahEntry;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use App\Services\IjazahService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class IjazahImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_download_template_and_import_csv_respects_mode_and_empty_cells(): void
    {
        $waka = User::factory()->create(['role' => 'waka_akademik', 'is_active' => true]);
        $kelas = Kelas::create(['nama' => 'IX-B', 'tingkat' => '9']);
        $mapel = MataPelajaran::create(['kode' => 'BIN', 'nama' => 'Bahasa Indonesia']);
        $siswa = User::factory()->create([
            'role' => 'siswa',
            'kelas_id' => $kelas->id,
            'nis' => '123456',
            'nomor_induk' => '123456',
            'nomor_peserta' => 'CBT-9001',
            'is_active' => true,
        ]);

        // Set mode 1-5 untuk TP 2026/2027 dan simpan nilai awal S6 = 99
        app(IjazahService::class)->setNrMode('2026/2027', IjazahService::MODE_1_TO_5);
        IjazahEntry::create([
            'siswa_id' => $siswa->id,
            'kelas_id' => $kelas->id,
            'mata_pelajaran_id' => $mapel->id,
            'tahun_pelajaran' => '2026/2027',
            'nr_sem_6' => 99,
        ]);

        // Download template Excel berhasil
        $this->actingAs($waka)
            ->get(route('waka.nilai-ijazah.template', [
                'kelas_id' => $kelas->id,
                'mapel_id' => $mapel->id,
                'tahun_pelajaran' => '2026/2027',
            ]))
            ->assertOk();

        // Import CSV dengan desimal koma dan S6 kosong (tidak boleh menimpa S6 = 99)
        $csv = implode("\n", [
            'NIS,No. Peserta,Nama Siswa,S1,S2,S3,S4,S5,S6,Ada UP?,UT,UP',
            '123456,CBT-9001,'.$siswa->name.',80,80,80,80,"80,0",,Tidak,90,',
            '999999,UNKNOWN,Siswa Tidak Ada,70,70,70,70,70,70,Tidak,70,',
        ]);
        $file = UploadedFile::fake()->createWithContent('nilai.csv', $csv);

        $this->actingAs($waka)
            ->post(route('waka.nilai-ijazah.import'), [
                'kelas_id' => $kelas->id,
                'mata_pelajaran_id' => $mapel->id,
                'tahun_pelajaran' => '2026/2027',
                'file' => $file,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $entry = IjazahEntry::where('siswa_id', $siswa->id)
            ->where('tahun_pelajaran', '2026/2027')
            ->firstOrFail();

        $this->assertEquals(99.0, $entry->nr_sem_6);
        $this->assertEquals(80.0, $entry->nr_rata);
        $this->assertEquals(90.0, $entry->as_score);
        $this->assertEquals(84.0, $entry->nilai_ijazah);
    }

    public function test_unauthorized_role_cannot_import_ijazah(): void
    {
        $waliKelas = User::factory()->create(['role' => 'wali_kelas', 'is_active' => true]);
        $kelas = Kelas::create(['nama' => 'IX-C', 'tingkat' => '9']);
        $mapel = MataPelajaran::create(['kode' => 'IPA', 'nama' => 'IPA']);

        $file = UploadedFile::fake()->createWithContent('nilai.csv', "NIS,No. Peserta,Nama Siswa,S1\n");

        $this->actingAs($waliKelas)
            ->post(route('waka.nilai-ijazah.import'), [
                'kelas_id' => $kelas->id,
                'mata_pelajaran_id' => $mapel->id,
                'tahun_pelajaran' => '2026/2027',
                'file' => $file,
            ])
            ->assertForbidden();
    }
}
