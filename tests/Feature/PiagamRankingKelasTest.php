<?php

namespace Tests\Feature;

use App\Models\Gradebook;
use App\Models\GradebookEntry;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use App\Services\AcademicRecapService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PiagamRankingKelasTest extends TestCase
{
    use RefreshDatabase;

    public function test_piagam_ranking_defaults_to_top_10_ordered_by_average(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $guru = User::factory()->create(['role' => 'guru', 'is_active' => true]);
        $kelas = Kelas::create(['nama' => 'IX-A', 'tingkat' => 'IX', 'wali_kelas_id' => $guru->id]);
        $mapel = MataPelajaran::create(['nama' => 'Matematika', 'kode' => 'MTK']);

        $gb = Gradebook::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'kelas_id' => $kelas->id,
            'semester' => '1(Ganjil)',
            'tahun_pelajaran' => '2026/2027',
        ]);

        for ($i = 1; $i <= 12; $i++) {
            $siswa = User::factory()->create([
                'role' => 'siswa',
                'name' => sprintf('Siswa Rank %02d', $i),
                'kelas_id' => $kelas->id,
                'is_active' => true,
            ]);

            GradebookEntry::create([
                'gradebook_id' => $gb->id,
                'siswa_id' => $siswa->id,
                'nilai_rapor' => 100 - $i,
            ]);
        }

        $response = $this->actingAs($admin)->get(route('admin.akademik.piagam-ranking', [
            'kelas_id' => $kelas->id,
            'semester' => '1(Ganjil)',
            'tahun_pelajaran' => '2026/2027',
        ]));

        $response->assertOk()
            ->assertSee('PIAGAM PENGHARGAAN')
            ->assertSee('10 penerima');

        $html = $response->getContent();
        $this->assertSame(10, substr_count($html, 'class="cert-page"'));

        $sheetsHtml = explode('<div class="sheets-wrap">', $html)[1] ?? '';
        $this->assertStringContainsString('Siswa Rank 01', $sheetsHtml);
        $this->assertStringContainsString('Siswa Rank 10', $sheetsHtml);
        $this->assertStringNotContainsString('Siswa Rank 11', $sheetsHtml);
        $this->assertStringNotContainsString('Siswa Rank 12', $sheetsHtml);
        $this->assertStringContainsString('ASAS', $sheetsHtml);
    }

    public function test_piagam_ranking_options_theme_nomor_and_hide_avg(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $guru = User::factory()->create(['role' => 'guru', 'is_active' => true]);
        $kelas = Kelas::create(['nama' => 'VIII-B', 'tingkat' => 'VIII', 'wali_kelas_id' => $guru->id]);
        $mapel = MataPelajaran::create(['nama' => 'Bahasa Indonesia', 'kode' => 'BIN']);

        $gb = Gradebook::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'kelas_id' => $kelas->id,
            'semester' => '2(Genap)',
            'tahun_pelajaran' => '2026/2027',
        ]);

        $siswa = User::factory()->create([
            'role' => 'siswa',
            'name' => 'Aulia Rahman',
            'kelas_id' => $kelas->id,
            'is_active' => true,
        ]);

        GradebookEntry::create([
            'gradebook_id' => $gb->id,
            'siswa_id' => $siswa->id,
            'nilai_rapor' => 94,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.akademik.piagam-ranking', [
            'kelas_id' => $kelas->id,
            'semester' => '2(Genap)',
            'tahun_pelajaran' => '2026/2027',
            'theme' => 'maroon-filigree',
            'show_avg' => '0',
            'show_nomor' => '1',
            'nomor_piagam' => '421.3/145/VIII-B/2026',
            'tempat' => 'Yogyakarta',
            'tanggal' => '23 Desember 2026',
        ]));

        $response->assertOk()
            ->assertSee('theme-maroon-filigree')
            ->assertSee('frame-maroon-filigree.png')
            ->assertSee('421.3/145/VIII-B/2026')
            ->assertSee('Yogyakarta, 23 Desember 2026')
            ->assertDontSee('Rata-rata Nilai</td>');
    }

    public function test_wali_kelas_is_scoped_to_own_class_only(): void
    {
        $wali = User::factory()->create(['role' => 'wali_kelas', 'is_active' => true]);
        $kelasA = Kelas::create(['nama' => 'VII-A', 'tingkat' => 'VII', 'wali_kelas_id' => $wali->id]);
        $kelasB = Kelas::create(['nama' => 'VII-B', 'tingkat' => 'VII', 'wali_kelas_id' => null]);

        $mapel = MataPelajaran::create(['nama' => 'IPA', 'kode' => 'IPA']);
        $gbA = Gradebook::create([
            'guru_id' => $wali->id,
            'mata_pelajaran_id' => $mapel->id,
            'kelas_id' => $kelasA->id,
            'semester' => '1(Ganjil)',
            'tahun_pelajaran' => '2026/2027',
        ]);
        $gbB = Gradebook::create([
            'guru_id' => $wali->id,
            'mata_pelajaran_id' => $mapel->id,
            'kelas_id' => $kelasB->id,
            'semester' => '1(Ganjil)',
            'tahun_pelajaran' => '2026/2027',
        ]);

        $siswaA = User::factory()->create(['role' => 'siswa', 'name' => 'Siswa Kelas Sendiri', 'kelas_id' => $kelasA->id, 'is_active' => true]);
        $siswaB = User::factory()->create(['role' => 'siswa', 'name' => 'Siswa Kelas Lain', 'kelas_id' => $kelasB->id, 'is_active' => true]);

        GradebookEntry::create(['gradebook_id' => $gbA->id, 'siswa_id' => $siswaA->id, 'nilai_rapor' => 92]);
        GradebookEntry::create(['gradebook_id' => $gbB->id, 'siswa_id' => $siswaB->id, 'nilai_rapor' => 98]);

        $response = $this->actingAs($wali)->get(route('wali-kelas.piagam-ranking', [
            'kelas_id' => $kelasB->id,
            'semester' => '1(Ganjil)',
            'tahun_pelajaran' => '2026/2027',
        ]));

        $response->assertOk()
            ->assertSee('Siswa Kelas Sendiri')
            ->assertDontSee('Siswa Kelas Lain');
    }

    public function test_average_is_truncated_without_rounding_and_true_ties_share_rank(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $guru = User::factory()->create(['role' => 'guru', 'is_active' => true]);
        $kelas = Kelas::create(['nama' => 'IX-C', 'tingkat' => 'IX', 'wali_kelas_id' => $guru->id]);

        $mapels = [
            MataPelajaran::create(['nama' => 'MTK', 'kode' => 'MTK']),
            MataPelajaran::create(['nama' => 'BIN', 'kode' => 'BIN']),
            MataPelajaran::create(['nama' => 'IPA', 'kode' => 'IPA']),
        ];

        $gbs = array_map(fn (MataPelajaran $m) => Gradebook::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $m->id,
            'kelas_id' => $kelas->id,
            'semester' => '1(Ganjil)',
            'tahun_pelajaran' => '2026/2027',
        ]), $mapels);

        $s1 = User::factory()->create(['role' => 'siswa', 'name' => 'Andi', 'kelas_id' => $kelas->id, 'is_active' => true]);
        $s2 = User::factory()->create(['role' => 'siswa', 'name' => 'Budi', 'kelas_id' => $kelas->id, 'is_active' => true]);
        $s3 = User::factory()->create(['role' => 'siswa', 'name' => 'Cici', 'kelas_id' => $kelas->id, 'is_active' => true]);

        // Andi & Budi: (92 + 92 + 91) / 3 = 91.6666... -> truncated 91.66 (bukan 91.67), rank kembar 1
        foreach ([92, 92, 91] as $i => $score) {
            GradebookEntry::create(['gradebook_id' => $gbs[$i]->id, 'siswa_id' => $s1->id, 'nilai_rapor' => $score]);
            GradebookEntry::create(['gradebook_id' => $gbs[$i]->id, 'siswa_id' => $s2->id, 'nilai_rapor' => $score]);
        }
        // Cici: (91 + 91 + 92) / 3 = 91.3333... -> truncated 91.33, rank 2 (dense ranking: 1, 1 -> 2)
        foreach ([91, 91, 92] as $i => $score) {
            GradebookEntry::create(['gradebook_id' => $gbs[$i]->id, 'siswa_id' => $s3->id, 'nilai_rapor' => $score]);
        }

        $matrix = app(AcademicRecapService::class)->getClassMatrix($kelas->id, '1(Ganjil)', '2026/2027', 'nilai_rapor');
        $byName = collect($matrix['rows'])->keyBy('name');

        $this->assertSame(91.66, $byName['Andi']['avg']);
        $this->assertSame(1, $byName['Andi']['rank']);
        $this->assertSame(91.66, $byName['Budi']['avg']);
        $this->assertSame(1, $byName['Budi']['rank']);
        $this->assertSame(91.33, $byName['Cici']['avg']);
        $this->assertSame(2, $byName['Cici']['rank']);
    }

    public function test_parallel_ranking_merges_classes_in_same_tingkat_and_shares_ties(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $guru = User::factory()->create(['role' => 'guru', 'is_active' => true]);
        $kelasA = Kelas::create(['nama' => 'X-A', 'tingkat' => '10', 'wali_kelas_id' => $guru->id]);
        $kelasB = Kelas::create(['nama' => 'X-B', 'tingkat' => '10', 'wali_kelas_id' => $guru->id]);
        $kelasLain = Kelas::create(['nama' => 'XI-A', 'tingkat' => '11', 'wali_kelas_id' => $guru->id]);
        $mapel = MataPelajaran::create(['nama' => 'Matematika', 'kode' => 'MTK']);

        $gbA = Gradebook::create(['guru_id' => $guru->id, 'mata_pelajaran_id' => $mapel->id, 'kelas_id' => $kelasA->id, 'semester' => '1(Ganjil)', 'tahun_pelajaran' => '2026/2027']);
        $gbB = Gradebook::create(['guru_id' => $guru->id, 'mata_pelajaran_id' => $mapel->id, 'kelas_id' => $kelasB->id, 'semester' => '1(Ganjil)', 'tahun_pelajaran' => '2026/2027']);
        $gbLain = Gradebook::create(['guru_id' => $guru->id, 'mata_pelajaran_id' => $mapel->id, 'kelas_id' => $kelasLain->id, 'semester' => '1(Ganjil)', 'tahun_pelajaran' => '2026/2027']);

        $sA1 = User::factory()->create(['role' => 'siswa', 'name' => 'Alpha', 'kelas_id' => $kelasA->id, 'is_active' => true]);
        $sB1 = User::factory()->create(['role' => 'siswa', 'name' => 'Beta', 'kelas_id' => $kelasB->id, 'is_active' => true]);
        $sA2 = User::factory()->create(['role' => 'siswa', 'name' => 'Gamma', 'kelas_id' => $kelasA->id, 'is_active' => true]);
        $sLain = User::factory()->create(['role' => 'siswa', 'name' => 'Delta Lain', 'kelas_id' => $kelasLain->id, 'is_active' => true]);

        GradebookEntry::create(['gradebook_id' => $gbA->id, 'siswa_id' => $sA1->id, 'nilai_rapor' => 95]);
        GradebookEntry::create(['gradebook_id' => $gbB->id, 'siswa_id' => $sB1->id, 'nilai_rapor' => 95]);
        GradebookEntry::create(['gradebook_id' => $gbA->id, 'siswa_id' => $sA2->id, 'nilai_rapor' => 90]);
        GradebookEntry::create(['gradebook_id' => $gbLain->id, 'siswa_id' => $sLain->id, 'nilai_rapor' => 99]);

        $response = $this->actingAs($admin)->get(route('admin.akademik.piagam-ranking', [
            'mode' => 'paralel',
            'tingkat' => '10',
            'semester' => '1(Ganjil)',
            'tahun_pelajaran' => '2026/2027',
        ]));

        $response->assertOk()
            ->assertSee('Paralel Tingkat 10')
            ->assertSee('Alpha')
            ->assertSee('Beta')
            ->assertSee('Gamma')
            ->assertDontSee('Delta Lain')
            ->assertSee('Peringkat ke-1')
            ->assertSee('Peringkat ke-2')
            ->assertDontSee('(Paralel Tingkat 10)');
    }
}
