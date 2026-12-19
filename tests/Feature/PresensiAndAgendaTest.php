<?php

namespace Tests\Feature;

use App\Livewire\Admin\HariLibur\Index;
use App\Livewire\Guru\Presensi\AgendaHarian as AgendaHarianComponent;
use App\Livewire\Guru\Presensi\DaftarHadir as DaftarHadirComponent;
use App\Models\AbsensiSesi;
use App\Models\AgendaHarian;
use App\Models\GuruMapel;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
use App\Services\IndonesianHolidayService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PresensiAndAgendaTest extends TestCase
{
    use RefreshDatabase;

    public function test_guru_can_save_daftar_hadir_and_link_agenda_harian(): void
    {
        $guru = User::factory()->create(['role' => 'guru', 'is_active' => true]);
        $kelas = Kelas::create(['nama' => 'VII A', 'tingkat' => '7']);
        $mapel = MataPelajaran::create(['kode' => 'PPKN', 'nama' => 'PPKn', 'is_active' => true]);
        GuruMapel::create(['guru_id' => $guru->id, 'mata_pelajaran_id' => $mapel->id, 'kelas_id' => $kelas->id]);

        $siswa1 = User::factory()->create(['role' => 'siswa', 'name' => 'Andi', 'kelas_id' => $kelas->id, 'is_active' => true]);
        $siswa2 = User::factory()->create(['role' => 'siswa', 'name' => 'Budi', 'kelas_id' => $kelas->id, 'is_active' => true]);

        $tanggal = now()->format('Y-m-d');

        $this->actingAs($guru);
        $this->get(route('guru.presensi.daftar-hadir'))->assertOk();
        $this->get(route('guru.presensi.agenda-harian'))->assertOk();

        // 1. Input & simpan Daftar Hadir
        Livewire::test(DaftarHadirComponent::class)
            ->set('kelasId', $kelas->id)
            ->set('mapelId', $mapel->id)
            ->set('tanggal', $tanggal)
            ->set('jamKe', '1-2')
            ->call('setStatus', $siswa1->id, 'H')
            ->call('setStatus', $siswa2->id, 'S')
            ->set("rows.{$siswa2->id}.keterangan", 'Surat dokter')
            ->call('save')
            ->assertHasNoErrors();

        $sesi = AbsensiSesi::where('guru_id', $guru->id)->firstOrFail();
        $this->assertDatabaseHas('absensi_detail', [
            'absensi_sesi_id' => $sesi->id,
            'siswa_id' => $siswa1->id,
            'status' => 'H',
        ]);
        $this->assertDatabaseHas('absensi_detail', [
            'absensi_sesi_id' => $sesi->id,
            'siswa_id' => $siswa2->id,
            'status' => 'S',
            'keterangan' => 'Surat dokter',
        ]);

        // 2. Input & simpan Agenda Harian (otomatis terhubung ke sesi presensi hari itu)
        Livewire::test(AgendaHarianComponent::class)
            ->call('openCreateModal')
            ->set('tanggal', $tanggal)
            ->set('kelas_id', $kelas->id)
            ->set('mata_pelajaran_id', $mapel->id)
            ->set('jam_ke_waktu', '1-2 (07.00-08.20)')
            ->set('materi_dan_kegiatan_mengajar', 'Perumusan Pancasila sebagai Dasar Negara')
            ->set('kegiatan_belajar', 'Diskusi kelompok dan presentasi')
            ->set('alat_dan_sumber_belajar', 'Buku Paket PPKn Kelas VII, Proyektor')
            ->set('evaluasi', 'Siswa aktif bertanya dan menjawab')
            ->call('save')
            ->assertHasNoErrors();

        $agenda = AgendaHarian::where('guru_id', $guru->id)->firstOrFail();
        $this->assertSame($sesi->id, $agenda->absensi_sesi_id);
        $this->assertSame('Perumusan Pancasila sebagai Dasar Negara', $agenda->materi_dan_kegiatan_mengajar);

        // 3. Deteksi otomatis Hari Libur Nasional (bawaan & custom DB untuk tahun berikutnya)
        Livewire::test(DaftarHadirComponent::class)
            ->set('tanggal', '2026-08-17')
            ->assertSee('Libur Nasional')
            ->assertSee('Hari Kemerdekaan Republik Indonesia');

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin);
        $this->get(route('admin.hari-libur'))->assertOk();

        Livewire::test(Index::class)
            ->call('openCreateModal')
            ->set('tanggal', '2028-02-28')
            ->set('nama', 'Hari Raya Idul Fitri 1449 H')
            ->set('tipe', 'nasional')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Hari Raya Idul Fitri 1449 H', app(IndonesianHolidayService::class)->getHolidayName('2028-02-28'));
    }
}
