<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\PrestasiSiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrestasiFlyerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_bk_and_anggota_kesiswaan_can_open_flyer_generator(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $bk = User::factory()->create(['role' => 'guru', 'is_bk' => true]);
        $kelas = Kelas::create(['nama' => 'IX-A', 'tingkat' => '9']);
        $siswa = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id, 'name' => 'Budi Juara']);

        $prestasi = PrestasiSiswa::create([
            'siswa_id' => $siswa->id,
            'kelas_id' => $kelas->id,
            'pencatat_id' => $bk->id,
            'tahun_pelajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'kategori_lomba' => 'OSN',
            'penyelenggara_tipe' => 'dinas_pendidikan',
            'nama_penyelenggara' => 'Dinas Pendidikan',
            'nama_lomba' => 'OSN Matematika',
            'tingkat' => 'Kabupaten',
            'peringkat' => 'Juara 1',
            'tanggal_lomba' => now()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.prestasi.flyer', $prestasi))
            ->assertOk()
            ->assertSee('Generator Flyer')
            ->assertSee('Budi Juara');

        $this->actingAs($bk)
            ->get(route('guru.prestasi.flyer.manual'))
            ->assertOk()
            ->assertSee('Download JPG');
    }

    public function test_regular_teacher_cannot_open_flyer_generator(): void
    {
        $guruBiasa = User::factory()->create(['role' => 'guru', 'is_bk' => false, 'is_anggota_kesiswaan' => false]);

        $this->actingAs($guruBiasa)
            ->get(route('guru.prestasi.flyer.manual'))
            ->assertForbidden();
    }
}
