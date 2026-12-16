<?php

namespace Tests\Feature;

use App\Livewire\Admin\RuangUjian\Index as AdminRuangIndex;
use App\Livewire\Pengawas\Monitoring as PengawasMonitoring;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\RuangUjian;
use App\Models\Ujian;
use App\Models\UjianRuang;
use App\Models\UjianRuangSiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RuangUjianAndPengawasTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_plot_rooms_and_auto_distribute_students_by_capacity(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $guruPembuat = User::factory()->create(['role' => 'guru']);
        $guruPengawas = User::factory()->create(['role' => 'guru', 'name' => 'Guru Pengawas Lab', 'nomor_induk' => '198801012015011001']);
        $pengawas = User::factory()->create(['role' => 'pengawas', 'name' => 'Pengawas Utama', 'nomor_induk' => '198001012009031001']);

        $kelas = Kelas::create(['nama' => 'X MIPA 1', 'tingkat' => '10']);
        $mapel = MataPelajaran::create(['nama' => 'Matematika', 'kode' => 'MTK', 'is_active' => true]);

        $ujian = Ujian::create([
            'guru_id' => $guruPembuat->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'ASAS Matematika',
            'token' => 'MTK123',
            'durasi_menit' => 60,
            'waktu_mulai' => now()->subMinutes(10),
            'waktu_selesai' => now()->addHours(2),
            'kkm' => 75,
            'is_active' => true,
        ]);
        $ujian->kelas()->attach($kelas->id);

        for ($i = 1; $i <= 10; $i++) {
            User::factory()->create([
                'role' => 'siswa',
                'kelas_id' => $kelas->id,
                'name' => sprintf('Siswa %02d', $i),
                'is_active' => true,
            ]);
        }

        $lab1 = RuangUjian::create(['kode' => 'LAB-01', 'nama' => 'Lab Komputer 1', 'jenis' => 'lab', 'kapasitas' => 7, 'is_active' => true]);
        $ruangKelas = RuangUjian::create(['kode' => 'R-01', 'nama' => 'Ruang Kelas X MIPA 1', 'jenis' => 'kelas', 'kapasitas' => 36, 'is_active' => true]);

        $this->actingAs($admin);
        Livewire::test(AdminRuangIndex::class)
            ->set('selectedUjianId', $ujian->id)
            ->set('plotRuangId', $lab1->id)
            ->set('plotPengawasId', $pengawas->id)
            ->set('plotSesi', 'Sesi 1')
            ->call('addPlotting')
            ->set('plotRuangId', $ruangKelas->id)
            ->set('plotPengawasId', $guruPengawas->id)
            ->set('plotSesi', 'Sesi 1')
            ->call('addPlotting')
            ->call('autoDistributeSiswa');

        $urLab1 = UjianRuang::where('ujian_id', $ujian->id)->where('ruang_ujian_id', $lab1->id)->firstOrFail();
        $urKelas = UjianRuang::where('ujian_id', $ujian->id)->where('ruang_ujian_id', $ruangKelas->id)->firstOrFail();

        $this->assertEquals(7, UjianRuangSiswa::where('ujian_ruang_id', $urLab1->id)->count());
        $this->assertEquals(3, UjianRuangSiswa::where('ujian_ruang_id', $urKelas->id)->count());

        // Assigned guru only sees their 3 students in monitoring, and unassigned guru gets 403
        $this->actingAs($guruPengawas);
        Livewire::test(PengawasMonitoring::class, ['ujian' => $ujian])
            ->assertSee('Ruang Kelas X MIPA 1')
            ->assertDontSee('Siswa 01')
            ->assertSee('Siswa 08');

        $this->actingAs($guruPembuat)
            ->get(route('pengawas.ujian.monitoring', $ujian))
            ->assertForbidden();

        // Daftar Hadir & Berita Acara for assigned guru auto-fills guru's name, NIP, and filters students
        $this->actingAs($guruPengawas)
            ->get(route('pengawas.ujian.cetak-daftar-hadir', ['ujian' => $ujian->id, 'ruang_id' => $urKelas->id]))
            ->assertOk()
            ->assertSee('Guru Pengawas Lab')
            ->assertSee('198801012015011001')
            ->assertSee('Siswa 08')
            ->assertDontSee('Siswa 01');

        $this->actingAs($pengawas)
            ->get(route('pengawas.ujian.cetak-berita-acara', ['ujian' => $ujian->id, 'ruang_id' => $urLab1->id]))
            ->assertOk()
            ->assertSee('Pengawas Utama')
            ->assertSee('198001012009031001')
            ->assertSee('Lab Komputer 1');
    }
}
