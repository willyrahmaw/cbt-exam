<?php

namespace Tests\Feature;

use App\Models\CbtSetting;
use App\Models\Gradebook;
use App\Models\GradebookEntry;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\PrestasiSiswa;
use App\Models\User;
use App\Services\PrestasiPoinService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParentPortalPrestasiAndCustomFrameTest extends TestCase
{
    use RefreshDatabase;

    public function test_piagam_page_includes_client_side_custom_frame_upload(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $kelas = Kelas::create(['nama' => 'X-A', 'tingkat' => '10']);

        $this->actingAs($admin)
            ->get(route('admin.akademik.piagam-ranking', ['kelas_id' => $kelas->id]))
            ->assertOk()
            ->assertSee('custom-frame-upload')
            ->assertSee('Bingkai Custom (Sementara / Lokal)')
            ->assertSee('custom-frame-margin')
            ->assertSee('custom-frame-reset');
    }

    public function test_parent_portal_shows_prestasi_points_and_optional_class_rank(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $kelas = Kelas::create(['nama' => 'IX-A', 'tingkat' => '9']);
        $siswa = User::factory()->create(['role' => 'siswa', 'name' => 'Rafa Satria', 'kelas_id' => $kelas->id, 'is_active' => true]);
        $mapel = MataPelajaran::create(['nama' => 'Matematika', 'kode' => 'MTK']);

        $gb = Gradebook::create([
            'guru_id' => $admin->id,
            'mata_pelajaran_id' => $mapel->id,
            'kelas_id' => $kelas->id,
            'semester' => '1(Ganjil)',
            'tahun_pelajaran' => '2026/2027',
        ]);
        GradebookEntry::create(['gradebook_id' => $gb->id, 'siswa_id' => $siswa->id, 'nilai_rapor' => 96]);

        CbtSetting::set('academic_year', '2026/2027');
        CbtSetting::set('semester', 'Ganjil');
        CbtSetting::set('show_parent_rank', '0', 'exam', 'boolean');

        $visible = PrestasiSiswa::create([
            'siswa_id' => $siswa->id,
            'kelas_id' => $kelas->id,
            'pencatat_id' => $admin->id,
            'tahun_pelajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'kategori_lomba' => 'OSN',
            'penyelenggara_tipe' => 'dinas_pendidikan',
            'nama_penyelenggara' => 'Dinas Pendidikan Provinsi',
            'nama_lomba' => 'OSN Matematika Provinsi',
            'tingkat' => 'Provinsi',
            'peringkat' => 'Juara 1',
            'tanggal_lomba' => '2026-12-10',
            'tampil_di_ortu' => true,
        ]);
        PrestasiPoinService::syncToBukuPoin($visible, $admin->id);

        PrestasiSiswa::create([
            'siswa_id' => $siswa->id,
            'kelas_id' => $kelas->id,
            'pencatat_id' => $admin->id,
            'tahun_pelajaran' => '2026/2027',
            'semester' => 'Ganjil',
            'kategori_lomba' => 'Luar Dinas',
            'penyelenggara_tipe' => 'luar_dinas',
            'nama_penyelenggara' => 'Komunitas Privat',
            'nama_lomba' => 'Lomba Tersembunyi',
            'tingkat' => 'Sekolah',
            'peringkat' => 'Finalis',
            'tanggal_lomba' => '2026-12-11',
            'tampil_di_ortu' => false,
        ]);

        // show_parent_rank = false
        $this->withSession(['parent_portal_student_id' => $siswa->id])
            ->get(route('portal.orang-tua'))
            ->assertOk()
            ->assertSee('Prestasi &amp; Poin Apresiasi', false)
            ->assertSee('OSN Matematika Provinsi')
            ->assertSee('+40 Poin Apresiasi')
            ->assertDontSee('Lomba Tersembunyi')
            ->assertDontSee('Peringkat ke-1 Kelas IX-A');

        // show_parent_rank = true
        CbtSetting::set('show_parent_rank', '1', 'exam', 'boolean');

        $this->withSession(['parent_portal_student_id' => $siswa->id])
            ->get(route('portal.orang-tua'))
            ->assertOk()
            ->assertSee('Peringkat ke-1 Kelas IX-A');
    }
}
