<?php

namespace Tests\Feature;

use App\Models\Gradebook;
use App\Models\GradebookEntry;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgresInputNilaiTest extends TestCase
{
    use RefreshDatabase;

    public function test_progres_input_nilai_detects_selesai_sebagian_and_belum(): void
    {
        $waka = User::factory()->create(['role' => 'waka_akademik', 'is_active' => true]);
        $guru = User::factory()->create(['role' => 'guru', 'name' => 'Pak Budi', 'is_active' => true]);
        $kelas = Kelas::create(['nama' => 'X-A', 'tingkat' => '10']);

        $mSelesai = MataPelajaran::create(['nama' => 'Matematika', 'kode' => 'MTK']);
        $mSebagian = MataPelajaran::create(['nama' => 'Bahasa Inggris', 'kode' => 'BIG']);
        $mBelum = MataPelajaran::create(['nama' => 'Sejarah', 'kode' => 'SEJ']);

        $s1 = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id, 'is_active' => true]);
        $s2 = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id, 'is_active' => true]);

        $gbSelesai = Gradebook::create(['guru_id' => $guru->id, 'mata_pelajaran_id' => $mSelesai->id, 'kelas_id' => $kelas->id, 'semester' => '1(Ganjil)', 'tahun_pelajaran' => '2026/2027']);
        GradebookEntry::create(['gradebook_id' => $gbSelesai->id, 'siswa_id' => $s1->id, 'nilai_rapor' => 88]);
        GradebookEntry::create(['gradebook_id' => $gbSelesai->id, 'siswa_id' => $s2->id, 'nilai_rapor' => 92]);

        $gbSebagian = Gradebook::create(['guru_id' => $guru->id, 'mata_pelajaran_id' => $mSebagian->id, 'kelas_id' => $kelas->id, 'semester' => '1(Ganjil)', 'tahun_pelajaran' => '2026/2027']);
        GradebookEntry::create(['gradebook_id' => $gbSebagian->id, 'siswa_id' => $s1->id, 'nilai_rapor' => 80]);

        // mBelum tidak punya Gradebook sama sekali -> status 'belum'

        $this->actingAs($waka)
            ->get(route('waka.progres-nilai', ['semester' => '1(Ganjil)', 'tahun_pelajaran' => '2026/2027']))
            ->assertOk()
            ->assertSee('Pak Budi')
            ->assertSee('Matematika')
            ->assertSee('Bahasa Inggris')
            ->assertSee('Sejarah')
            ->assertSee('2 / 2')
            ->assertSee('1 / 2')
            ->assertSee('0 / 2')
            ->assertSee('Belum Input')
            ->assertSee('Sebagian')
            ->assertSee('Selesai');

        // Filter incomplete menyembunyikan yang sudah selesai
        $this->actingAs($waka)
            ->get(route('waka.progres-nilai', ['semester' => '1(Ganjil)', 'tahun_pelajaran' => '2026/2027', 'status' => 'incomplete']))
            ->assertOk()
            ->assertSee('Bahasa Inggris')
            ->assertSee('Sejarah')
            ->assertDontSee('2 / 2');

        $this->actingAs($waka)
            ->get(route('waka.progres-nilai.export', ['semester' => '1(Ganjil)', 'tahun_pelajaran' => '2026/2027']))
            ->assertOk();
    }

    public function test_wali_kelas_cannot_access_progres_input_nilai(): void
    {
        $wali = User::factory()->create(['role' => 'wali_kelas', 'is_active' => true]);
        Kelas::create(['nama' => 'X-A', 'tingkat' => '10', 'wali_kelas_id' => $wali->id]);

        $this->actingAs($wali)
            ->get(route('wali-kelas.progres-nilai'))
            ->assertForbidden();
    }

    public function test_datatable_toolbar_search_and_per_page_filter_work(): void
    {
        $waka = User::factory()->create(['role' => 'waka_akademik', 'is_active' => true]);
        $kelas = Kelas::create(['nama' => 'X-A', 'tingkat' => '10']);
        MataPelajaran::create(['nama' => 'Fisika', 'kode' => 'FIS']);
        MataPelajaran::create(['nama' => 'Kimia', 'kode' => 'KIM']);

        $response = $this->actingAs($waka)
            ->get(route('waka.progres-nilai', ['q' => 'Kimia', 'per_page' => 10]))
            ->assertOk()
            ->assertSee('Menampilkan', false);

        $tbody = explode('<tbody>', $response->getContent())[1] ?? '';
        $this->assertStringContainsString('Kimia', $tbody);
        $this->assertStringNotContainsString('Fisika', $tbody);
    }
}
