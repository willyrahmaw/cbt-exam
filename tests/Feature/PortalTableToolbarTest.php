<?php

namespace Tests\Feature;

use App\Models\CatatanBk;
use App\Models\CatatanPoinSiswa;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalTableToolbarTest extends TestCase
{
    use RefreshDatabase;

    public function test_waka_dashboard_table_toolbar_filters_classes(): void
    {
        $waka = User::factory()->create(['role' => 'waka_akademik', 'is_active' => true]);
        Kelas::create(['nama' => 'X MIPA 1', 'tingkat' => '10']);
        Kelas::create(['nama' => 'X IPS 9', 'tingkat' => '10']);

        $response = $this->actingAs($waka)
            ->get(route('waka.dashboard', ['q' => 'MIPA', 'per_page' => 10]))
            ->assertOk()
            ->assertSee('Menampilkan', false)
            ->assertSee('Tampilkan', false);

        $tbody = explode('<tbody', $response->getContent())[1] ?? '';
        $this->assertStringContainsString('X MIPA 1', $tbody);
        $this->assertStringNotContainsString('X IPS 9', $tbody);
    }

    public function test_rapor_karakter_table_toolbar_renders(): void
    {
        $waka = User::factory()->create(['role' => 'waka_akademik', 'is_active' => true]);
        $kelas = Kelas::create(['nama' => 'X MIPA 1', 'tingkat' => '10']);

        $this->actingAs($waka)
            ->get(route('waka.rapor-karakter', ['kelas_id' => $kelas->id, 'per_page' => 10]))
            ->assertOk()
            ->assertSee('Menampilkan', false)
            ->assertSee('Cari siswa, NIS, ujian, predikat...', false);
    }

    public function test_rekap_absen_table_toolbar_filters_students(): void
    {
        $waka = User::factory()->create(['role' => 'waka_akademik', 'is_active' => true]);
        $kelas = Kelas::create(['nama' => 'X MIPA 1', 'tingkat' => '10']);
        User::factory()->create(['role' => 'siswa', 'name' => 'Budi Santoso', 'kelas_id' => $kelas->id, 'is_active' => true]);
        User::factory()->create(['role' => 'siswa', 'name' => 'Citra Dewi', 'kelas_id' => $kelas->id, 'is_active' => true]);

        $response = $this->actingAs($waka)
            ->get(route('waka.rekap-absen', ['kelas_id' => $kelas->id, 'q' => 'Budi', 'per_page' => 10]))
            ->assertOk()
            ->assertSee('Menampilkan', false);

        $tbody = explode('<tbody>', $response->getContent())[1] ?? '';
        $this->assertStringContainsString('Budi Santoso', $tbody);
        $this->assertStringNotContainsString('Citra Dewi', $tbody);
    }

    public function test_buku_poin_table_toolbar_filters_records(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $kelas = Kelas::create(['nama' => 'X MIPA 1', 'tingkat' => '10']);
        $s1 = User::factory()->create(['role' => 'siswa', 'name' => 'Andi Pratama', 'kelas_id' => $kelas->id, 'is_active' => true]);
        $s2 = User::factory()->create(['role' => 'siswa', 'name' => 'Zaki Rahman', 'kelas_id' => $kelas->id, 'is_active' => true]);

        CatatanPoinSiswa::create([
            'siswa_id' => $s1->id,
            'kelas_id' => $kelas->id,
            'pencatat_id' => $admin->id,
            'jenis' => 'reward',
            'poin' => 10,
            'judul' => 'Juara Kebersihan',
            'status_restitusi' => 'selesai',
            'tanggal' => now()->toDateString(),
        ]);

        CatatanPoinSiswa::create([
            'siswa_id' => $s2->id,
            'kelas_id' => $kelas->id,
            'pencatat_id' => $admin->id,
            'jenis' => 'pelanggaran',
            'poin' => 5,
            'judul' => 'Terlambat Apel',
            'status_restitusi' => 'dalam_pemantauan',
            'tanggal' => now()->toDateString(),
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.buku-poin', ['q' => 'Kebersihan', 'per_page' => 10]))
            ->assertOk()
            ->assertSee('Menampilkan', false);

        $tbody = explode('<tbody', $response->getContent())[1] ?? '';
        $this->assertStringContainsString('Andi Pratama', $tbody);
        $this->assertStringNotContainsString('Zaki Rahman', $tbody);
    }

    public function test_catatan_bk_table_toolbar_renders_and_filters(): void
    {
        $kesiswaan = User::factory()->create(['role' => 'kesiswaan', 'is_active' => true]);
        $bk = User::factory()->create(['role' => 'guru', 'is_active' => true]);
        $kelas = Kelas::create(['nama' => 'X MIPA 1', 'tingkat' => '10']);
        $s1 = User::factory()->create(['role' => 'siswa', 'name' => 'Dina Melati', 'kelas_id' => $kelas->id, 'is_active' => true]);
        $s2 = User::factory()->create(['role' => 'siswa', 'name' => 'Raka Wijaya', 'kelas_id' => $kelas->id, 'is_active' => true]);

        CatatanBk::create([
            'siswa_id' => $s1->id,
            'kelas_id' => $kelas->id,
            'guru_bk_id' => $bk->id,
            'tanggal' => now()->toDateString(),
            'jenis_layanan' => 'individu',
            'kategori' => 'pribadi',
            'permasalahan' => 'Motivasi belajar menurun',
            'status' => 'proses',
            'tampil_di_kesiswaan' => true,
        ]);

        CatatanBk::create([
            'siswa_id' => $s2->id,
            'kelas_id' => $kelas->id,
            'guru_bk_id' => $bk->id,
            'tanggal' => now()->toDateString(),
            'jenis_layanan' => 'individu',
            'kategori' => 'sosial',
            'permasalahan' => 'Konflik teman sebangku',
            'status' => 'selesai',
            'tampil_di_kesiswaan' => true,
        ]);

        $response = $this->actingAs($kesiswaan)
            ->get(route('kesiswaan.catatan-bk', ['q' => 'Motivasi', 'per_page' => 10]))
            ->assertOk()
            ->assertSee('Menampilkan', false);

        $tbody = explode('<tbody', $response->getContent())[1] ?? '';
        $this->assertStringContainsString('Dina Melati', $tbody);
        $this->assertStringNotContainsString('Raka Wijaya', $tbody);
    }
}
