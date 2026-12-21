<?php

namespace Tests\Feature;

use App\Livewire\Admin\MasterPoin\Index as AdminMasterPoinIndex;
use App\Livewire\Guru\Bk\Index as GuruBkIndex;
use App\Livewire\Guru\BukuPoin\Index as GuruBukuPoinIndex;
use App\Models\AuditLog;
use App\Models\CatatanPoinSiswa;
use App\Models\CbtSetting;
use App\Models\Kelas;
use App\Models\MasterPoinSiswa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BukuPoinTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_configure_sp_thresholds_and_manage_master_poin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(AdminMasterPoinIndex::class)
            ->set('thresholdSp1', 15)
            ->set('thresholdSp2', 35)
            ->set('thresholdSp3', 60)
            ->call('saveThresholds')
            ->assertHasNoErrors();

        $this->assertSame(15, (int) CbtSetting::get('poin_threshold_sp1'));
        $this->assertSame(35, (int) CbtSetting::get('poin_threshold_sp2'));
        $this->assertSame(60, (int) CbtSetting::get('poin_threshold_sp3'));
        $this->assertTrue(AuditLog::where('action', 'poin.threshold_update')->exists());

        Livewire::actingAs($admin)
            ->test(AdminMasterPoinIndex::class)
            ->call('openCreate')
            ->set('kode', 'P-99')
            ->set('jenis', 'pelanggaran')
            ->set('kategori', 'Kedisiplinan')
            ->set('nama', 'Terlambat Apel Pagi')
            ->set('poin', 10)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('master_poin_siswa', [
            'kode' => 'P-99',
            'nama' => 'Terlambat Apel Pagi',
            'poin' => 10,
        ]);
    }

    public function test_guru_can_record_points_and_cannot_edit_other_guru_entries(): void
    {
        $kelas = Kelas::create(['nama' => 'VIII-A', 'tingkat' => '8']);
        $guruA = User::factory()->create(['role' => 'guru']);
        $guruB = User::factory()->create(['role' => 'guru']);
        $siswa = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id, 'name' => 'Budi Santoso']);

        $master = MasterPoinSiswa::create([
            'kode' => 'P-10',
            'jenis' => 'pelanggaran',
            'kategori' => 'Kedisiplinan',
            'nama' => 'Membolos Jam Pelajaran',
            'poin' => 20,
            'is_active' => true,
        ]);

        Livewire::actingAs($guruA)
            ->test(GuruBukuPoinIndex::class)
            ->call('openCreate', 'pelanggaran')
            ->set('formSiswaId', (string) $siswa->id)
            ->set('masterPoinId', (string) $master->id)
            ->set('tanggal', now()->toDateString())
            ->set('keterangan', 'Tidak ada di kelas saat jam ke-3')
            ->call('save')
            ->assertHasNoErrors();

        $record = CatatanPoinSiswa::firstOrFail();
        $this->assertSame($guruA->id, $record->pencatat_id);
        $this->assertSame(20, $record->poin);
        $this->assertSame('Membolos Jam Pelajaran', $record->judul);

        // Guru B tidak boleh mengedit atau menghapus catatan Guru A
        Livewire::actingAs($guruB)
            ->test(GuruBukuPoinIndex::class)
            ->call('openEdit', $record->id)
            ->assertForbidden();

        Livewire::actingAs($guruB)
            ->test(GuruBukuPoinIndex::class)
            ->call('delete', $record->id)
            ->assertForbidden();
    }

    public function test_bk_alert_respects_custom_admin_sp_threshold(): void
    {
        CbtSetting::set('poin_threshold_sp1', 10, 'buku_poin', 'integer');
        CbtSetting::set('poin_threshold_sp2', 30, 'buku_poin', 'integer');
        CbtSetting::set('poin_threshold_sp3', 50, 'buku_poin', 'integer');

        $kelas = Kelas::create(['nama' => 'IX-B', 'tingkat' => '9']);
        $guruBk = User::factory()->create(['role' => 'guru', 'is_bk' => true]);
        $siswa = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id, 'name' => 'Siti Aminah']);

        CatatanPoinSiswa::create([
            'siswa_id' => $siswa->id,
            'kelas_id' => $kelas->id,
            'pencatat_id' => $guruBk->id,
            'jenis' => 'pelanggaran',
            'judul' => 'Terlambat',
            'poin' => 15,
            'tanggal' => now()->toDateString(),
            'status' => 'aktif',
        ]);

        Livewire::actingAs($guruBk)
            ->test(GuruBkIndex::class)
            ->assertSee('Peringatan Buku Poin')
            ->assertSee('Siti Aminah')
            ->assertSee('15 poin')
            ->assertSee('SP 1');
    }

    public function test_admin_and_wali_kelas_can_view_recap_and_export_excel(): void
    {
        $kelasA = Kelas::create(['nama' => 'VII-A', 'tingkat' => '7']);
        $kelasB = Kelas::create(['nama' => 'VII-B', 'tingkat' => '7']);
        $admin = User::factory()->create(['role' => 'admin']);
        $waliA = User::factory()->create(['role' => 'guru']);
        $kelasA->update(['wali_kelas_id' => $waliA->id]);

        $siswaA = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelasA->id, 'name' => 'Andi Kelas A']);
        $siswaB = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelasB->id, 'name' => 'Rina Kelas B']);

        CatatanPoinSiswa::create([
            'siswa_id' => $siswaA->id,
            'kelas_id' => $kelasA->id,
            'pencatat_id' => $admin->id,
            'jenis' => 'reward',
            'judul' => 'Juara Kelas',
            'poin' => 20,
            'tanggal' => now()->toDateString(),
        ]);
        CatatanPoinSiswa::create([
            'siswa_id' => $siswaB->id,
            'kelas_id' => $kelasB->id,
            'pencatat_id' => $admin->id,
            'jenis' => 'pelanggaran',
            'judul' => 'Terlambat',
            'poin' => 5,
            'tanggal' => now()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.buku-poin'))
            ->assertOk()
            ->assertSee('Andi Kelas A')
            ->assertSee('Rina Kelas B');

        $this->actingAs($admin)
            ->get(route('admin.buku-poin.export'))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($waliA)
            ->get(route('wali-kelas.buku-poin'))
            ->assertOk()
            ->assertSee('Andi Kelas A')
            ->assertDontSee('Rina Kelas B');
    }
}
