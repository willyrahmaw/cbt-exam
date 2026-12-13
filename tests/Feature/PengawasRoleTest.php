<?php

namespace Tests\Feature;

use App\Imports\UsersImport;
use App\Livewire\Admin\Users\Index as AdminUsersIndex;
use App\Livewire\Auth\Login;
use App\Livewire\Pengawas\Dashboard as PengawasDashboard;
use App\Livewire\Pengawas\Monitoring as PengawasMonitoring;
use App\Models\ExamAttempt;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Ujian;
use App\Models\UjianPengumuman;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class PengawasRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_import_pengawas_and_login_redirects_to_pengawas_portal(): void
    {
        $admin = User::create([
            'name' => 'Administrator',
            'email' => 'admin@cbt.test',
            'role' => 'admin',
            'password' => bcrypt('password'),
        ]);

        // 1. Admin membuat akun pengawas via Livewire Admin Users
        $this->actingAs($admin);
        Livewire::test(AdminUsersIndex::class)
            ->call('openCreateModal')
            ->set('name', 'Pengawas Ruang 1')
            ->set('email', 'pengawas1@cbt.test')
            ->set('role', 'pengawas')
            ->set('nomor_induk', '198001012026011001')
            ->set('password', 'rahasia123')
            ->call('save')
            ->assertHasNoErrors();

        $pengawas = User::where('email', 'pengawas1@cbt.test')->firstOrFail();
        $this->assertTrue($pengawas->isPengawas());
        $this->assertTrue($pengawas->hasPermission('exams.monitor'));
        $this->assertFalse($pengawas->hasPermission('questions.manage'));

        // 2. Import Excel mendukung role pengawas
        $importer = new UsersImport;
        $importer->collection(collect([
            collect([
                'nama' => 'Pengawas Ruang 2',
                'email' => 'pengawas2@cbt.test',
                'role' => 'pengawas',
                'nomor_induk' => '198001012026011002',
            ]),
        ]));
        $this->assertSame(1, $importer->importedCount);
        $this->assertSame('pengawas', User::where('email', 'pengawas2@cbt.test')->value('role'));

        // 3. Login sebagai pengawas diarahkan ke pengawas.dashboard
        Auth::logout();
        Livewire::test(Login::class)
            ->set('login', 'pengawas1@cbt.test')
            ->set('password', 'rahasia123')
            ->call('authenticate')
            ->assertRedirect(route('pengawas.dashboard'));

        $this->actingAs($pengawas)
            ->get(route('dashboard'))
            ->assertRedirect(route('pengawas.dashboard'));
    }

    public function test_pengawas_can_monitor_unlock_students_regenerate_token_broadcast_and_print_room_documents(): void
    {
        $kelas = Kelas::create(['nama' => 'VIIA', 'tingkat' => 7]);
        $mapel = MataPelajaran::create(['kode' => 'BIN', 'nama' => 'Bahasa Indonesia']);

        $guru = User::create([
            'name' => 'Guru Bahasa Indonesia',
            'email' => 'guru.bin@cbt.test',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);
        $pengawas = User::create([
            'name' => 'Pengawas Ruang 1',
            'email' => 'pengawas@cbt.test',
            'role' => 'pengawas',
            'password' => bcrypt('password'),
        ]);
        $siswa = User::create([
            'name' => 'Budi Peserta',
            'email' => 'budi@cbt.test',
            'role' => 'siswa',
            'nomor_induk' => '0055551111',
            'kelas_id' => $kelas->id,
            'password' => bcrypt('oldpass'),
        ]);

        $ujian = Ujian::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'PAS Bahasa Indonesia',
            'token' => 'BIN123',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subMinutes(10),
            'waktu_selesai' => Carbon::now()->addMinutes(50),
            'is_active' => true,
        ]);
        $ujian->kelas()->attach($kelas->id);

        $attempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $siswa->id,
            'token_used' => 'BIN123',
            'status' => 'dilanggar',
            'started_at' => Carbon::now()->subMinutes(5),
            'finished_at' => Carbon::now()->subMinutes(1),
            'violation_count' => 3,
        ]);

        $this->actingAs($pengawas);

        // 1. Akses halaman portal pengawas & dokumen cetak ruang
        $this->get(route('pengawas.dashboard'))->assertOk()->assertSee('PAS Bahasa Indonesia');
        $this->get(route('pengawas.ujian.monitoring', $ujian))->assertOk()->assertSee('Budi Peserta');
        $this->get(route('pengawas.ujian.cetak-berita-acara', $ujian))->assertOk();
        $this->get(route('pengawas.ujian.cetak-daftar-hadir', $ujian))->assertOk();
        $this->get(route('pengawas.cetak.kartu-peserta'))->assertOk();
        $this->get(route('pengawas.cetak.kartu-peserta.print', ['kelas_id' => $kelas->id]))->assertOk();
        $this->get(route('profile'))->assertOk();

        Livewire::test(PengawasDashboard::class)
            ->assertSee('PAS Bahasa Indonesia')
            ->assertSee('BIN123');

        // 2. Pengawas membuka kunci peserta, perbarui token, kirim pengumuman, & reset password siswa
        Livewire::test(PengawasMonitoring::class, ['ujian' => $ujian])
            ->call('allowResume', $attempt->id)
            ->call('regenerateToken')
            ->call('openBroadcastModal')
            ->set('broadcastPesan', 'Sisa waktu tinggal 10 menit.')
            ->set('broadcastTipe', 'warning')
            ->call('sendBroadcast')
            ->call('resetPasswordSiswa', $siswa->id);

        $attempt->refresh();
        $ujian->refresh();
        $siswa->refresh();

        $this->assertSame('berlangsung', $attempt->status);
        $this->assertNull($attempt->finished_at);
        $this->assertNotSame('BIN123', $ujian->token);
        $this->assertTrue(Hash::check('0055551111', $siswa->password));
        $this->assertDatabaseHas('ujian_pengumuman', [
            'ujian_id' => $ujian->id,
            'pesan' => 'Sisa waktu tinggal 10 menit.',
            'is_active' => true,
        ]);

        // 3. Pengawas dapat menarik pengumuman dan mereset attempt
        $pengumumanId = UjianPengumuman::where('ujian_id', $ujian->id)->value('id');
        Livewire::test(PengawasMonitoring::class, ['ujian' => $ujian])
            ->call('disableAnnouncement', $pengumumanId)
            ->call('resetAttempt', $attempt->id);

        $this->assertFalse((bool) UjianPengumuman::find($pengumumanId)?->is_active);
        $this->assertDatabaseMissing('exam_attempts', ['id' => $attempt->id]);
    }

    public function test_pengawas_is_forbidden_from_admin_guru_soal_nilai_and_cetak_soal_routes(): void
    {
        $mapel = MataPelajaran::create(['kode' => 'IPA', 'nama' => 'IPA']);
        $guru = User::create([
            'name' => 'Guru IPA',
            'email' => 'guru.ipa@cbt.test',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);
        $pengawas = User::create([
            'name' => 'Pengawas Ruang',
            'email' => 'pengawas.batas@cbt.test',
            'role' => 'pengawas',
            'password' => bcrypt('password'),
        ]);

        $ujian = Ujian::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'Ujian Rahasia',
            'token' => 'IPA999',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subMinutes(10),
            'waktu_selesai' => Carbon::now()->addMinutes(50),
        ]);

        $this->actingAs($pengawas);

        // Terlarang akses Bank Soal, Nilai, Cetak Naskah Soal, Admin, dan Siswa
        $this->get(route('guru.soal.index'))->assertForbidden();
        $this->get(route('guru.ujian.index'))->assertForbidden();
        $this->get(route('guru.ujian.cetak-soal', $ujian))->assertForbidden();
        $this->get(route('admin.ujian.cetak-soal', $ujian))->assertForbidden();
        $this->get(route('guru.penilaian.rekap'))->assertForbidden();
        $this->get(route('guru.penilaian.analisis'))->assertForbidden();
        $this->get(route('guru.penilaian.buku-nilai'))->assertForbidden();
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('admin.users'))->assertForbidden();
        $this->get(route('siswa.dashboard'))->assertForbidden();
    }
}
