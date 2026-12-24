<?php

namespace Tests\Feature;

use App\Models\Gradebook;
use App\Models\GradebookEntry;
use App\Models\IjazahEntry;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use App\Services\IjazahService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IjazahNrModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_mode_is_per_tahun_pelajaran_and_recalculates_without_deleting_s6(): void
    {
        $waka = User::factory()->create(['role' => 'waka_akademik', 'is_active' => true]);
        $kelas = Kelas::create(['nama' => 'IX-A', 'tingkat' => '9']);
        $mapel = MataPelajaran::create(['kode' => 'MTK', 'nama' => 'Matematika']);
        $siswa = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id, 'is_active' => true]);

        $service = app(IjazahService::class);

        // Simpan nilai S1..S6 di TP 2026/2027 (default mode 1-6)
        $service->saveEntries($kelas->id, $mapel->id, '2026/2027', [
            $siswa->id => [
                'nr_sem_1' => 80,
                'nr_sem_2' => 80,
                'nr_sem_3' => 80,
                'nr_sem_4' => 80,
                'nr_sem_5' => 80,
                'nr_sem_6' => 98,
                'ut_score' => 90,
                'has_praktik' => false,
            ],
        ], $waka->id);

        $entry = IjazahEntry::where('siswa_id', $siswa->id)
            ->where('tahun_pelajaran', '2026/2027')
            ->firstOrFail();

        // Mode 1-6: (80*5 + 98) / 6 = 83.00; NI = 0.6*83 + 0.4*90 = 49.8 + 36 = 85.80
        $this->assertSame('1-6', $service->getNrMode('2026/2027'));
        $this->assertEquals(83.0, $entry->nr_rata);
        $this->assertEquals(85.8, $entry->nilai_ijazah);

        // Ubah TP 2026/2027 menjadi mode 1-5 melalui endpoint waka
        $response = $this->actingAs($waka)->post(route('waka.nilai-ijazah.nr-mode'), [
            'tahun_pelajaran' => '2026/2027',
            'nr_mode' => '1-5',
        ]);
        $response->assertRedirect();

        $entry->refresh();
        // Mode 1-5: S6 diabaikan -> (80*5)/5 = 80.00; NI = 0.6*80 + 0.4*90 = 48 + 36 = 84.00
        $this->assertSame('1-5', $service->getNrMode('2026/2027'));
        $this->assertSame('1-6', $service->getNrMode('2025/2026'));
        $this->assertEquals(98.0, $entry->nr_sem_6);
        $this->assertEquals(80.0, $entry->nr_rata);
        $this->assertEquals(84.0, $entry->nilai_ijazah);

        // Halaman detail menampilkan label mode 1-5 dan peringatan S6 tidak dihitung
        $this->actingAs($waka)
            ->get(route('waka.nilai-ijazah', [
                'kelas_id' => $kelas->id,
                'tahun_pelajaran' => '2026/2027',
                'mode' => 'detail',
                'mapel_id' => $mapel->id,
            ]))
            ->assertOk()
            ->assertSee('Sem 1–5')
            ->assertSee('tidak dihitung');
    }

    public function test_non_editor_role_cannot_change_nr_mode(): void
    {
        $waliKelas = User::factory()->create(['role' => 'wali_kelas', 'is_active' => true]);

        $this->actingAs($waliKelas)
            ->post(route('waka.nilai-ijazah.nr-mode'), [
                'tahun_pelajaran' => '2026/2027',
                'nr_mode' => '1-5',
            ])
            ->assertForbidden();
    }

    public function test_rekap_semester_filter_switches_between_1_5_and_1_6_accurately(): void
    {
        $waka = User::factory()->create(['role' => 'waka_akademik', 'is_active' => true]);
        $kelas = Kelas::create(['nama' => 'IX-B', 'tingkat' => '9']);
        $mapel = MataPelajaran::create(['kode' => 'BIN', 'nama' => 'Bahasa Indonesia']);
        $siswa = User::factory()->create(['role' => 'siswa', 'name' => 'Rani Dewi', 'kelas_id' => $kelas->id, 'is_active' => true]);

        // 6 semester kronologis: [80, 81, 82, 83, 84, 98]
        // Sem 1-5 avg = 410 / 5 = 82,00
        // Sem 1-6 avg = 508 / 6 = 84,6666... -> truncated 84,66
        $plan = [
            ['2024/2025', '1(Ganjil)', 80],
            ['2024/2025', '2(Genap)', 81],
            ['2025/2026', '1(Ganjil)', 82],
            ['2025/2026', '2(Genap)', 83],
            ['2026/2027', '1(Ganjil)', 84],
            ['2026/2027', '2(Genap)', 98],
        ];

        foreach ($plan as [$tp, $sem, $score]) {
            $gb = Gradebook::create([
                'guru_id' => $waka->id,
                'mata_pelajaran_id' => $mapel->id,
                'kelas_id' => $kelas->id,
                'tahun_pelajaran' => $tp,
                'semester' => $sem,
            ]);
            GradebookEntry::create([
                'gradebook_id' => $gb->id,
                'siswa_id' => $siswa->id,
                'nilai_rapor' => $score,
            ]);
        }

        // Filter 1-5: Sem 6 disembunyikan & rata-rata = 82,00
        $this->actingAs($waka)
            ->get(route('waka.rekap-semester', [
                'kelas_id' => $kelas->id,
                'mapel_id' => $mapel->id,
                'nr_mode' => '1-5',
            ]))
            ->assertOk()
            ->assertSee('Rata-rata NR (1-5)')
            ->assertSee('82,00')
            ->assertDontSee('>Sem 6</th>', false)
            ->assertDontSee('84,66');

        // Filter 1-6: Sem 6 tampil & rata-rata = 84,66 (tanpa pembulatan ke 84,67)
        $this->actingAs($waka)
            ->get(route('waka.rekap-semester', [
                'kelas_id' => $kelas->id,
                'mapel_id' => $mapel->id,
                'nr_mode' => '1-6',
            ]))
            ->assertOk()
            ->assertSee('Rata-rata NR (1-6)')
            ->assertSee('>Sem 6</th>', false)
            ->assertSee('84,66')
            ->assertDontSee('84,67');
    }

    public function test_readonly_role_can_filter_nilai_ijazah_between_1_5_and_1_6_live(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $wali = User::factory()->create(['role' => 'wali_kelas', 'is_active' => true]);
        $kelas = Kelas::create(['nama' => 'IX-C', 'tingkat' => '9', 'wali_kelas_id' => $wali->id]);
        $mapel = MataPelajaran::create(['kode' => 'IPA', 'nama' => 'IPA']);
        $siswa = User::factory()->create(['role' => 'siswa', 'name' => 'Bima Sakti', 'kelas_id' => $kelas->id, 'is_active' => true]);

        // Tersimpan default mode 1-6: (80*5 + 98)/6 = 83.00, NI = 85.80
        app(IjazahService::class)->saveEntries($kelas->id, $mapel->id, '2026/2027', [
            $siswa->id => [
                'nr_sem_1' => 80, 'nr_sem_2' => 80, 'nr_sem_3' => 80,
                'nr_sem_4' => 80, 'nr_sem_5' => 80, 'nr_sem_6' => 98,
                'ut_score' => 90, 'has_praktik' => false,
            ],
        ], $admin->id);

        // Wali Kelas (read-only) memfilter nr_mode=1-5 -> melihat 80.00 / 84.00 tanpa mengubah DB
        $this->actingAs($wali)
            ->get(route('wali-kelas.nilai-ijazah', [
                'kelas_id' => $kelas->id,
                'tahun_pelajaran' => '2026/2027',
                'mode' => 'detail',
                'mapel_id' => $mapel->id,
                'nr_mode' => '1-5',
            ]))
            ->assertOk()
            ->assertSee('name="nr_mode"', false)
            ->assertSee('80')
            ->assertSee('84');

        // Wali Kelas tidak boleh melihat tombol Cetak SKL
        $this->actingAs($wali)
            ->get(route('wali-kelas.nilai-ijazah', [
                'kelas_id' => $kelas->id,
                'tahun_pelajaran' => '2026/2027',
                'mode' => 'leger',
            ]))
            ->assertOk()
            ->assertDontSee('Cetak SKL 1 Kelas')
            ->assertDontSee('>SKL</th>', false);

        // Nilai tersimpan di DB tetap tidak berubah (masih 85.80)
        $this->assertEquals(85.8, IjazahEntry::where('siswa_id', $siswa->id)->firstOrFail()->nilai_ijazah);
    }
}
