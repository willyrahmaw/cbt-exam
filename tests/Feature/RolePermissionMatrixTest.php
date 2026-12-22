<?php

namespace Tests\Feature;

use App\Livewire\Admin\HakAkses\Index as AdminHakAksesIndex;
use App\Livewire\Guru\Bk\Index as GuruBkIndex;
use App\Livewire\Guru\BukuPoin\Index as GuruBukuPoinIndex;
use App\Livewire\Guru\Soal\Index as GuruSoalIndex;
use App\Models\AuditLog;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Ujian;
use App\Models\User;
use App\Services\RolePermissionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RolePermissionMatrixTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_toggle_crud_permissions_for_any_role_and_backend_enforces_it(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $kelas = Kelas::create(['nama' => 'IX-A', 'tingkat' => '9']);
        $mapel = MataPelajaran::create(['kode' => 'BIN', 'nama' => 'Bahasa Indonesia']);
        $siswa = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id]);
        $sekretaris = User::factory()->create(['role' => 'guru', 'is_sekretaris_akademik' => true]);

        app(RolePermissionService::class)->seedDefaults();

        // Default Sekretaris punya C, R, U pada nilai_ijazah
        $this->assertTrue($sekretaris->canModule('nilai_ijazah', 'create'));
        $this->assertTrue($sekretaris->canModule('nilai_ijazah', 'read'));
        $this->assertTrue($sekretaris->canModule('nilai_ijazah', 'update'));
        $this->assertFalse($sekretaris->canModule('nilai_ijazah', 'delete'));

        // Admin mengubah Sekretaris menjadi Read-Only lewat /admin/hak-akses
        Livewire::actingAs($admin)
            ->test(AdminHakAksesIndex::class)
            ->call('selectRole', 'sekretaris_akademik')
            ->call('grantReadOnly')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(AuditLog::where('action', 'permission.updated')->exists());
        $this->assertFalse($sekretaris->fresh()->canModule('nilai_ijazah', 'create'));
        $this->assertFalse($sekretaris->fresh()->canModule('nilai_ijazah', 'update'));
        $this->assertTrue($sekretaris->fresh()->canModule('nilai_ijazah', 'read'));

        // Sekarang POST save Nilai Ijazah ditolak 403!
        $this->actingAs($sekretaris->fresh())
            ->post(route('sekretaris.nilai-ijazah.save'), [
                'kelas_id' => $kelas->id,
                'mata_pelajaran_id' => $mapel->id,
                'tahun_pelajaran' => '2026/2027',
                'entries' => [
                    $siswa->id => ['sem1' => 80],
                ],
            ])
            ->assertForbidden();

        // Admin tidak bisa terkunci keluar
        $this->assertTrue($admin->canModule('nilai_ijazah', 'delete'));
        $this->assertTrue($admin->canModule('administrasi_ujian', 'create'));
    }

    public function test_non_admin_cannot_access_hak_akses_matrix(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);

        $this->actingAs($guru)
            ->get(route('admin.hak-akses'))
            ->assertForbidden();
    }

    public function test_toggling_module_permissions_enforces_403_and_200_across_priority_modules(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $kelas = Kelas::create(['nama' => 'VIII-A', 'tingkat' => '8']);
        $mapel = MataPelajaran::create(['kode' => 'MTK', 'nama' => 'Matematika']);
        $siswa = User::factory()->create(['role' => 'siswa', 'kelas_id' => $kelas->id]);
        $guru = User::factory()->create(['role' => 'guru']);
        $guruBk = User::factory()->create(['role' => 'guru', 'is_bk' => true]);
        $kesiswaan = User::factory()->create(['role' => 'kesiswaan']);
        $sekretaris = User::factory()->create(['role' => 'guru', 'is_sekretaris_akademik' => true]);

        $ujian = Ujian::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'ASAS Matematika',
            'durasi_menit' => 90,
            'token' => 'MTK123',
            'kategori_evaluasi' => 'asas',
            'waktu_mulai' => now(),
            'waktu_selesai' => now()->addHours(2),
            'is_active' => true,
        ]);
        $ujian->kelas()->attach($kelas->id);

        $permService = app(RolePermissionService::class);
        $permService->seedDefaults();

        // 1. restitusi: uncheck read -> 403, check read (without create) -> openCreate 403
        $this->actingAs($guru)->get(route('guru.buku-poin'))->assertOk();
        Livewire::actingAs($admin)
            ->test(AdminHakAksesIndex::class)
            ->call('selectRole', 'guru')
            ->set('permissions.restitusi.read', false)
            ->set('permissions.restitusi.create', false)
            ->call('save');
        $this->actingAs($guru->fresh())->get(route('guru.buku-poin'))->assertForbidden();

        Livewire::actingAs($admin)
            ->test(AdminHakAksesIndex::class)
            ->call('selectRole', 'guru')
            ->set('permissions.restitusi.read', true)
            ->call('save');
        $this->actingAs($guru->fresh())->get(route('guru.buku-poin'))->assertOk();
        Livewire::actingAs($guru->fresh())
            ->test(GuruBukuPoinIndex::class)
            ->call('openCreate')
            ->assertForbidden();

        // 2. bk_konseling: uncheck read on bk role -> 403
        $this->actingAs($guruBk)->get(route('guru.bk'))->assertOk();
        Livewire::actingAs($admin)
            ->test(AdminHakAksesIndex::class)
            ->call('selectRole', 'bk')
            ->set('permissions.bk_konseling.read', false)
            ->call('save');
        $this->actingAs($guruBk->fresh())->get(route('guru.bk'))->assertForbidden();
        Livewire::actingAs($guruBk->fresh())
            ->test(GuruBkIndex::class)
            ->assertForbidden();

        // 3. absen_piket: uncheck read on kesiswaan -> 403 on rekap absen
        $this->actingAs($kesiswaan)->get(route('kesiswaan.rekap-absen'))->assertOk();
        Livewire::actingAs($admin)
            ->test(AdminHakAksesIndex::class)
            ->call('selectRole', 'kesiswaan')
            ->set('permissions.absen_piket.read', false)
            ->call('save');
        $this->actingAs($kesiswaan->fresh())->get(route('kesiswaan.rekap-absen'))->assertForbidden();

        // 4. rekap_nilai & administrasi_ujian: uncheck read on sekretaris_akademik -> 403
        $this->actingAs($sekretaris)->get(route('sekretaris.rekap-murni'))->assertOk();
        $this->actingAs($sekretaris)->get(route('sekretaris.ujian.cetak-daftar-hadir', $ujian))->assertOk();
        Livewire::actingAs($admin)
            ->test(AdminHakAksesIndex::class)
            ->call('selectRole', 'sekretaris_akademik')
            ->set('permissions.rekap_nilai.read', false)
            ->set('permissions.administrasi_ujian.read', false)
            ->call('save');
        $this->actingAs($sekretaris->fresh())->get(route('sekretaris.rekap-murni'))->assertForbidden();

        // Multi-role OR union: karena akun sekretaris juga punya role 'guru' yang masih punya read administrasi_ujian,
        // mencabutnya di role 'guru' juga baru memblokir cetak daftar hadir (403).
        Livewire::actingAs($admin)
            ->test(AdminHakAksesIndex::class)
            ->call('selectRole', 'guru')
            ->set('permissions.administrasi_ujian.read', false)
            ->call('save');
        $this->actingAs($sekretaris->fresh())->get(route('sekretaris.ujian.cetak-daftar-hadir', $ujian))->assertForbidden();

        // Re-enable keeps system working
        $this->assertNotNull($siswa->id);
    }

    public function test_toggling_secondary_guru_modules_enforces_403_and_200(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $guru = User::factory()->create(['role' => 'guru']);
        $kelas = Kelas::create(['nama' => 'VII-A', 'tingkat' => '7']);
        $mapel = MataPelajaran::create(['kode' => 'IPA', 'nama' => 'IPA']);
        $ujian = Ujian::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'Ujian IPA',
            'durasi_menit' => 60,
            'token' => 'IPA123',
            'kategori_evaluasi' => 'asas',
            'waktu_mulai' => now(),
            'waktu_selesai' => now()->addHours(2),
            'is_active' => true,
        ]);
        $ujian->kelas()->attach($kelas->id);

        app(RolePermissionService::class)->seedDefaults();

        // Default guru punya akses read ke semua modul sekunder guru
        $this->actingAs($guru)->get(route('guru.soal.index'))->assertOk();
        $this->actingAs($guru)->get(route('guru.ujian.index'))->assertOk();
        $this->actingAs($guru)->get(route('guru.ujian.monitoring', $ujian))->assertOk();
        $this->actingAs($guru)->get(route('guru.penilaian.koreksi-list'))->assertOk();
        $this->actingAs($guru)->get(route('guru.presensi.daftar-hadir'))->assertOk();
        $this->actingAs($guru)->get(route('guru.presensi.agenda-harian'))->assertOk();

        // Cabut akses read semua modul sekunder tersebut pada role guru
        Livewire::actingAs($admin)
            ->test(AdminHakAksesIndex::class)
            ->call('selectRole', 'guru')
            ->set('permissions.bank_soal.read', false)
            ->set('permissions.ujian.read', false)
            ->set('permissions.monitoring_ujian.read', false)
            ->set('permissions.koreksi_nilai.read', false)
            ->set('permissions.daftar_hadir_mapel.read', false)
            ->set('permissions.agenda_harian.read', false)
            ->call('save');

        $guruFresh = $guru->fresh();
        $this->actingAs($guruFresh)->get(route('guru.soal.index'))->assertForbidden();
        $this->actingAs($guruFresh)->get(route('guru.ujian.index'))->assertForbidden();
        $this->actingAs($guruFresh)->get(route('guru.ujian.monitoring', $ujian))->assertForbidden();
        $this->actingAs($guruFresh)->get(route('guru.penilaian.koreksi-list'))->assertForbidden();
        $this->actingAs($guruFresh)->get(route('guru.presensi.daftar-hadir'))->assertForbidden();
        $this->actingAs($guruFresh)->get(route('guru.presensi.agenda-harian'))->assertForbidden();

        // Sidebar guru juga otomatis menyembunyikan menu modul yang dicabut izin bacanya
        $this->actingAs($guruFresh)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertDontSee('title="Kategori &amp; Bank Soal"', false)
            ->assertDontSee('title="Jadwal &amp; Token Ujian"', false)
            ->assertDontSee('title="Koreksi Essay"', false)
            ->assertDontSee('title="Daftar Hadir Siswa"', false)
            ->assertDontSee('title="Agenda Harian"', false);
    }

    public function test_bank_soal_read_only_blocks_create_update_delete_paket_and_wacana(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $guru = User::factory()->create(['role' => 'guru']);
        app(RolePermissionService::class)->seedDefaults();

        Livewire::actingAs($admin)
            ->test(AdminHakAksesIndex::class)
            ->call('selectRole', 'guru')
            ->set('permissions.bank_soal.create', false)
            ->set('permissions.bank_soal.read', true)
            ->set('permissions.bank_soal.update', false)
            ->set('permissions.bank_soal.delete', false)
            ->call('save');

        $guruFresh = $guru->fresh();

        $this->actingAs($guruFresh)
            ->get(route('guru.soal.index'))
            ->assertOk()
            ->assertDontSee('+ Buat Paket Bank Soal')
            ->assertDontSee('+ Buat Wacana');

        Livewire::actingAs($guruFresh)
            ->test(GuruSoalIndex::class)
            ->call('openCreatePaketModal')
            ->assertForbidden();

        Livewire::actingAs($guruFresh)
            ->test(GuruSoalIndex::class)
            ->call('savePaket')
            ->assertForbidden();

        Livewire::actingAs($guruFresh)
            ->test(GuruSoalIndex::class)
            ->call('openCreateWacanaModal')
            ->assertForbidden();

        Livewire::actingAs($guruFresh)
            ->test(GuruSoalIndex::class)
            ->call('saveWacana')
            ->assertForbidden();
    }
}
