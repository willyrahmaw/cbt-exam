<?php

namespace Tests\Feature;

use App\Models\Gradebook;
use App\Models\GradebookEntry;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RemedialAndClassComparisonTest extends TestCase
{
    use RefreshDatabase;

    public function test_remedial_list_detects_below_kktp_and_exports_excel(): void
    {
        $waka = User::factory()->create(['role' => 'waka_akademik', 'is_active' => true]);
        $kelas = Kelas::create(['nama' => 'X MIPA 1', 'tingkat' => '10']);
        $mapel = MataPelajaran::create(['nama' => 'Fisika', 'kode' => 'FIS']);

        $gb = Gradebook::create([
            'guru_id' => $waka->id,
            'mata_pelajaran_id' => $mapel->id,
            'kelas_id' => $kelas->id,
            'semester' => '1(Ganjil)',
            'tahun_pelajaran' => '2026/2027',
            'kktp' => 75,
        ]);

        $remedialSiswa = User::factory()->create(['role' => 'siswa', 'name' => 'Siswa Kurang', 'kelas_id' => $kelas->id, 'is_active' => true]);
        $tuntasSiswa = User::factory()->create(['role' => 'siswa', 'name' => 'Siswa Tuntas', 'kelas_id' => $kelas->id, 'is_active' => true]);

        GradebookEntry::create(['gradebook_id' => $gb->id, 'siswa_id' => $remedialSiswa->id, 'nilai_rapor' => 68]);
        GradebookEntry::create(['gradebook_id' => $gb->id, 'siswa_id' => $tuntasSiswa->id, 'nilai_rapor' => 75]);

        $this->actingAs($waka)
            ->get(route('waka.remedial', ['semester' => '1(Ganjil)', 'tahun_pelajaran' => '2026/2027']))
            ->assertOk()
            ->assertSee('Siswa Kurang')
            ->assertSee('-7,00')
            ->assertDontSee('Siswa Tuntas');

        $this->actingAs($waka)
            ->get(route('waka.remedial.export', ['semester' => '1(Ganjil)', 'tahun_pelajaran' => '2026/2027']))
            ->assertOk();
    }

    public function test_wali_kelas_remedial_is_scoped_to_own_class_and_cannot_open_comparison(): void
    {
        $wali = User::factory()->create(['role' => 'wali_kelas', 'is_active' => true]);
        $kelasA = Kelas::create(['nama' => 'X-A', 'tingkat' => '10', 'wali_kelas_id' => $wali->id]);
        $kelasB = Kelas::create(['nama' => 'X-B', 'tingkat' => '10']);
        $mapel = MataPelajaran::create(['nama' => 'Kimia', 'kode' => 'KIM']);

        $gbA = Gradebook::create(['guru_id' => $wali->id, 'mata_pelajaran_id' => $mapel->id, 'kelas_id' => $kelasA->id, 'semester' => '1(Ganjil)', 'tahun_pelajaran' => '2026/2027', 'kktp' => 75]);
        $gbB = Gradebook::create(['guru_id' => $wali->id, 'mata_pelajaran_id' => $mapel->id, 'kelas_id' => $kelasB->id, 'semester' => '1(Ganjil)', 'tahun_pelajaran' => '2026/2027', 'kktp' => 75]);

        $sA = User::factory()->create(['role' => 'siswa', 'name' => 'Remedi Kelas Sendiri', 'kelas_id' => $kelasA->id, 'is_active' => true]);
        $sB = User::factory()->create(['role' => 'siswa', 'name' => 'Remedi Kelas Lain', 'kelas_id' => $kelasB->id, 'is_active' => true]);

        GradebookEntry::create(['gradebook_id' => $gbA->id, 'siswa_id' => $sA->id, 'nilai_rapor' => 60]);
        GradebookEntry::create(['gradebook_id' => $gbB->id, 'siswa_id' => $sB->id, 'nilai_rapor' => 55]);

        $this->actingAs($wali)
            ->get(route('wali-kelas.remedial', ['kelas_id' => $kelasB->id, 'semester' => '1(Ganjil)', 'tahun_pelajaran' => '2026/2027']))
            ->assertOk()
            ->assertSee('Remedi Kelas Sendiri')
            ->assertDontSee('Remedi Kelas Lain');

        $this->actingAs($wali)
            ->get(route('wali-kelas.perbandingan-kelas'))
            ->assertForbidden();
    }

    public function test_class_comparison_calculates_averages_ketuntasan_and_exports(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $kelas1 = Kelas::create(['nama' => 'X MIPA 1', 'tingkat' => '10']);
        $kelas2 = Kelas::create(['nama' => 'X IPS 1', 'tingkat' => '10']);
        $mapel = MataPelajaran::create(['nama' => 'Matematika', 'kode' => 'MTK']);

        $gb1 = Gradebook::create(['guru_id' => $admin->id, 'mata_pelajaran_id' => $mapel->id, 'kelas_id' => $kelas1->id, 'semester' => '1(Ganjil)', 'tahun_pelajaran' => '2026/2027', 'kktp' => 75]);
        $gb2 = Gradebook::create(['guru_id' => $admin->id, 'mata_pelajaran_id' => $mapel->id, 'kelas_id' => $kelas2->id, 'semester' => '1(Ganjil)', 'tahun_pelajaran' => '2026/2027', 'kktp' => 75]);

        $s1 = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas1->id, 'is_active' => true]);
        $s2 = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas1->id, 'is_active' => true]);
        $s3 = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas2->id, 'is_active' => true]);
        $s4 = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas2->id, 'is_active' => true]);

        GradebookEntry::create(['gradebook_id' => $gb1->id, 'siswa_id' => $s1->id, 'nilai_rapor' => 90]);
        GradebookEntry::create(['gradebook_id' => $gb1->id, 'siswa_id' => $s2->id, 'nilai_rapor' => 80]);
        GradebookEntry::create(['gradebook_id' => $gb2->id, 'siswa_id' => $s3->id, 'nilai_rapor' => 70]);
        GradebookEntry::create(['gradebook_id' => $gb2->id, 'siswa_id' => $s4->id, 'nilai_rapor' => 80]);

        // X MIPA 1 avg = 85.00 (100% tuntas), X IPS 1 avg = 75.00 (50% tuntas), Jenjang avg = 80.00 (75% tuntas)
        $this->actingAs($admin)
            ->get(route('admin.akademik.perbandingan-kelas', ['tingkat' => '10', 'semester' => '1(Ganjil)', 'tahun_pelajaran' => '2026/2027']))
            ->assertOk()
            ->assertSee('X MIPA 1')
            ->assertSee('X IPS 1')
            ->assertSee('85,00')
            ->assertSee('75,00')
            ->assertSee('80,00')
            ->assertSee('75%');

        $this->actingAs($admin)
            ->get(route('admin.akademik.perbandingan-kelas.export', ['tingkat' => '10', 'semester' => '1(Ganjil)', 'tahun_pelajaran' => '2026/2027']))
            ->assertOk();
    }
}
