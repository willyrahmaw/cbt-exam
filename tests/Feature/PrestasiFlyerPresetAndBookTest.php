<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\PrestasiSiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrestasiFlyerPresetAndBookTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_and_delete_flyer_preset(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $store = $this->actingAs($admin)
            ->postJson(route('admin.prestasi.flyer.presets.store'), [
                'name' => 'Standar OSN',
                'config' => [
                    'template' => 'royal_gold',
                    'ratio' => 'portrait',
                    'selectedFont' => 'cinzel',
                ],
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $presetKey = $store->json('presets.0.key');
        $this->assertNotEmpty($presetKey);

        $this->actingAs($admin)
            ->get(route('admin.prestasi.flyer.manual'))
            ->assertOk()
            ->assertSee('Standar OSN');

        $this->actingAs($admin)
            ->deleteJson(route('admin.prestasi.flyer.presets.destroy', ['presetKey' => $presetKey]))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonCount(0, 'presets');
    }

    public function test_cetak_buku_prestasi_renders_and_filters_accurately(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $kelas = Kelas::create(['nama' => 'IX-A', 'tingkat' => '9']);
        $siswa1 = User::factory()->create(['name' => 'Rafa Tirta', 'role' => 'siswa', 'kelas_id' => $kelas->id, 'is_active' => true]);
        $siswa2 = User::factory()->create(['name' => 'Siti Aminah', 'role' => 'siswa', 'kelas_id' => $kelas->id, 'is_active' => true]);

        PrestasiSiswa::create([
            'siswa_id' => $siswa1->id,
            'kelas_id' => $kelas->id,
            'pencatat_id' => $admin->id,
            'tahun_pelajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'kategori_lomba' => 'OSN',
            'penyelenggara_tipe' => 'dinas_pendidikan',
            'nama_penyelenggara' => 'Dinas Pendidikan',
            'nama_lomba' => 'OSN Matematika',
            'tingkat' => 'Nasional',
            'peringkat' => 'Juara 1',
            'tanggal_lomba' => now()->toDateString(),
            'tampil_di_ortu' => true,
        ]);

        PrestasiSiswa::create([
            'siswa_id' => $siswa2->id,
            'kelas_id' => $kelas->id,
            'pencatat_id' => $admin->id,
            'tahun_pelajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'kategori_lomba' => 'O2SN',
            'penyelenggara_tipe' => 'dinas_pendidikan',
            'nama_penyelenggara' => 'Dinas Pendidikan',
            'nama_lomba' => 'Lari 100m',
            'tingkat' => 'Kabupaten',
            'peringkat' => 'Juara 2',
            'tanggal_lomba' => now()->toDateString(),
            'tampil_di_ortu' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.prestasi.cetak-buku', ['kategori' => 'OSN']))
            ->assertOk()
            ->assertSee('Rafa Tirta')
            ->assertSee('OSN Matematika')
            ->assertDontSee('Lari 100m');
    }
}
