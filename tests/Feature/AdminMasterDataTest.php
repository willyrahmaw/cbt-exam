<?php

namespace Tests\Feature;

use App\Exports\UserTemplateExport;
use App\Imports\UsersImport;
use App\Livewire\Admin\GuruMapel\Index as GuruMapelIndex;
use App\Livewire\Admin\Kelas\Index as KelasIndex;
use App\Livewire\Admin\Mapel\Index as MapelIndex;
use App\Livewire\Admin\Monitoring\Index;
use App\Livewire\Admin\Users\Index as UsersIndex;
use App\Models\ExamAttempt;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Ujian;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminMasterDataTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Penguji',
            'email' => 'admin@test.com',
            'role' => 'admin',
            'password' => bcrypt('password'),
        ]);
    }

    public function test_admin_can_manage_kelas_crud(): void
    {
        $this->actingAs($this->admin);

        // 1. Create Kelas
        Livewire::test(KelasIndex::class)
            ->set('nama', 'XI IPA 2')
            ->set('tingkat', '11')
            ->set('deskripsi', 'Kelas Peminatan MIPA')
            ->call('save');

        $this->assertDatabaseHas('kelas', ['nama' => 'XI IPA 2', 'tingkat' => '11']);
        $kelas = Kelas::where('nama', 'XI IPA 2')->first();

        // 2. Update Kelas
        Livewire::test(KelasIndex::class)
            ->call('edit', $kelas->id)
            ->set('nama', 'XI IPA 2 Unggulan')
            ->call('save');

        $this->assertDatabaseHas('kelas', ['id' => $kelas->id, 'nama' => 'XI IPA 2 Unggulan']);

        // 3. Delete Kelas
        Livewire::test(KelasIndex::class)
            ->call('delete', $kelas->id);

        $this->assertDatabaseMissing('kelas', ['id' => $kelas->id]);
    }

    public function test_admin_can_manage_mapel_crud(): void
    {
        $this->actingAs($this->admin);

        // 1. Create Mapel
        Livewire::test(MapelIndex::class)
            ->set('kode', 'BIO')
            ->set('nama', 'Biologi Molekuler')
            ->set('deskripsi', 'Studi biologi tingkat lanjut')
            ->call('save');

        $this->assertDatabaseHas('mata_pelajaran', ['kode' => 'BIO', 'nama' => 'Biologi Molekuler']);
        $mapel = MataPelajaran::where('kode', 'BIO')->first();

        // 2. Update Mapel
        Livewire::test(MapelIndex::class)
            ->call('edit', $mapel->id)
            ->set('nama', 'Biologi Umum & Molekuler')
            ->call('save');

        $this->assertDatabaseHas('mata_pelajaran', ['id' => $mapel->id, 'nama' => 'Biologi Umum & Molekuler']);

        // 3. Delete Mapel
        Livewire::test(MapelIndex::class)
            ->call('delete', $mapel->id);

        $this->assertDatabaseMissing('mata_pelajaran', ['id' => $mapel->id]);
    }

    public function test_admin_can_manage_guru_mapel_assignment(): void
    {
        $this->actingAs($this->admin);

        $guru = User::create([
            'name' => 'Guru Fisika Hebat',
            'email' => 'fisika@cbt.com',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);

        $mapel = MataPelajaran::create(['kode' => 'FIS', 'nama' => 'Fisika']);
        $kelas = Kelas::create(['nama' => 'XII MIPA 1']);

        // Assign multi-kelas sekaligus
        $kelas2 = Kelas::create(['nama' => 'XII MIPA 2']);

        Livewire::test(GuruMapelIndex::class)
            ->set('guru_id', $guru->id)
            ->set('mata_pelajaran_id', $mapel->id)
            ->set('selectedKelasIds', [$kelas->id, $kelas2->id])
            ->call('save');

        $this->assertDatabaseHas('guru_mapel', [
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'kelas_id' => $kelas->id,
        ]);
        $this->assertDatabaseHas('guru_mapel', [
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'kelas_id' => $kelas2->id,
        ]);

        // Delete grouped assignment
        Livewire::test(GuruMapelIndex::class)
            ->call('deleteGroup', $guru->id, $mapel->id);

        $this->assertDatabaseMissing('guru_mapel', [
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
        ]);
    }

    public function test_admin_can_manage_users_crud(): void
    {
        $this->actingAs($this->admin);

        $kelas = Kelas::create(['nama' => 'XII RPL 1']);

        // 1. Create Siswa
        Livewire::test(UsersIndex::class)
            ->set('name', 'Randi Siswa')
            ->set('email', 'randi@cbt.com')
            ->set('role', 'siswa')
            ->set('nomor_induk', 'NISN112233')
            ->set('kelas_id', $kelas->id)
            ->set('password', 'secret123')
            ->call('save');

        $this->assertDatabaseHas('users', [
            'email' => 'randi@cbt.com',
            'role' => 'siswa',
            'nomor_induk' => 'NISN112233',
        ]);

        $user = User::where('email', 'randi@cbt.com')->first();

        // 2. Toggle active
        Livewire::test(UsersIndex::class)
            ->call('toggleActive', $user->id);

        $this->assertFalse((bool) $user->fresh()->is_active);

        // 3. Update
        Livewire::test(UsersIndex::class)
            ->call('edit', $user->id)
            ->set('name', 'Randi Siswa Pratama')
            ->call('save');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Randi Siswa Pratama']);

        // 4. Delete
        Livewire::test(UsersIndex::class)
            ->call('delete', $user->id);

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_admin_cannot_delete_or_deactivate_self(): void
    {
        $this->actingAs($this->admin);

        Livewire::test(UsersIndex::class)
            ->call('delete', $this->admin->id)
            ->call('toggleActive', $this->admin->id);

        $this->assertDatabaseHas('users', ['id' => $this->admin->id, 'is_active' => true]);
    }

    public function test_admin_can_upload_and_delete_user_photo(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin);

        $imageFile = UploadedFile::fake()->image('foto_siswa.jpg', 300, 400);

        Livewire::test(UsersIndex::class)
            ->set('name', 'Siswa Berfoto')
            ->set('email', 'siswa.foto@cbt.com')
            ->set('role', 'siswa')
            ->set('password', 'secret123')
            ->set('foto', $imageFile)
            ->call('save');

        $user = User::where('email', 'siswa.foto@cbt.com')->first();
        $this->assertNotNull($user->foto);
        $this->assertStringEndsWith('.webp', $user->foto);
        $this->assertTrue(Storage::disk('public')->exists($user->foto));

        // Edit and delete photo
        Livewire::test(UsersIndex::class)
            ->call('edit', $user->id)
            ->call('deleteFoto');

        $user->refresh();
        $this->assertNull($user->foto);
    }

    public function test_user_template_excel_and_csv_download(): void
    {
        $responseXlsx = $this->actingAs($this->admin)->get(route('admin.users.template'));

        $responseXlsx->assertStatus(200);
        $this->assertStringContainsString('spreadsheetml.sheet', $responseXlsx->headers->get('content-type'));

        $responseCsv = $this->actingAs($this->admin)->get(route('admin.users.template', ['format' => 'csv']));

        $responseCsv->assertStatus(200);
        $this->assertStringContainsString('text/csv', $responseCsv->headers->get('content-type'));
    }

    public function test_users_import_parses_valid_and_reports_failed_rows(): void
    {
        $kelas = Kelas::create(['nama' => 'X IPA 1']);

        $importer = new UsersImport;

        // Simulasi koleksi baris dari Excel
        $rows = new Collection([
            // Baris 1 valid
            [
                'nama' => 'Siswa Valid 1',
                'email' => 'valid1@test.com',
                'role' => 'siswa',
                'nomor_induk' => 'NIS001',
                'kelas' => 'X IPA 1',
                'telepon' => '0812345678',
                'password' => 'password123',
            ],
            // Baris 2 gagal (email invalid, role tidak ada)
            [
                'nama' => 'Siswa Gagal',
                'email' => 'bukan-email',
                'role' => 'rektor',
                'nomor_induk' => 'NIS002',
                'kelas' => '',
                'telepon' => '',
                'password' => '123',
            ],
        ]);

        $importer->collection($rows);

        $this->assertEquals(1, $importer->importedCount);
        $this->assertCount(1, $importer->errors);
        $this->assertDatabaseHas('users', ['email' => 'valid1@test.com', 'kelas_id' => $kelas->id]);
    }

    public function test_users_import_excel_student_defaults(): void
    {
        $importer = new UsersImport;

        // Simulasi baris Excel siswa tanpa role (otomatis siswa) dan tanpa email (otomatis dari NISN)
        $rows = new Collection([
            [
                'nama' => 'Budi Siswa Excel',
                'email' => '',
                'role' => '',
                'nomor_induk' => '0054321981',
                'kelas' => 'XII MIPA 3',
                'telepon' => '081234567890',
                'password' => '',
            ],
        ]);

        $importer->collection($rows);

        $this->assertEquals(1, $importer->importedCount);
        $this->assertCount(0, $importer->errors);

        $this->assertDatabaseHas('kelas', ['nama' => 'XII MIPA 3']);
        $this->assertDatabaseHas('users', [
            'name' => 'Budi Siswa Excel',
            'role' => 'siswa',
            'nomor_induk' => '0054321981',
            'email' => '0054321981@siswa.cbt',
        ]);
    }

    public function test_users_import_handles_jenis_kelamin_and_template_includes_column(): void
    {
        $template = new UserTemplateExport('siswa');
        $this->assertContains('jenis_kelamin', $template->headings());

        $importer = new UsersImport;
        $rows = new Collection([
            [
                'nama' => 'Siswa Laki',
                'email' => 'siswa.l@cbt.test',
                'role' => 'siswa',
                'jenis_kelamin' => 'Laki-laki',
            ],
            [
                'nama' => 'Siswa Perempuan',
                'email' => 'siswa.p@cbt.test',
                'role' => 'siswa',
                'jk' => 'p',
            ],
            [
                'nama' => 'Siswa Invalid JK',
                'email' => 'siswa.x@cbt.test',
                'role' => 'siswa',
                'jenis_kelamin' => 'Unknown',
            ],
        ]);

        $importer->collection($rows);

        $this->assertSame(2, $importer->importedCount);
        $this->assertCount(1, $importer->errors);
        $this->assertDatabaseHas('users', ['email' => 'siswa.l@cbt.test', 'jenis_kelamin' => 'L']);
        $this->assertDatabaseHas('users', ['email' => 'siswa.p@cbt.test', 'jenis_kelamin' => 'P']);
        $this->assertDatabaseMissing('users', ['email' => 'siswa.x@cbt.test']);
    }

    public function test_admin_can_allow_resume_and_reset_attempt_from_monitoring_modal(): void
    {
        $guru = User::create([
            'name' => 'Guru Kimia',
            'email' => 'guru.kimia@cbt.com',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);

        $mapel = MataPelajaran::create(['kode' => 'KIM', 'nama' => 'Kimia']);
        $kelas = Kelas::create(['nama' => 'XII MIPA 1', 'tingkat' => 12]);

        $ujian = Ujian::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'Ujian Kimia Admin Test',
            'token' => 'ADMIN1',
            'durasi_menit' => 60,
            'waktu_mulai' => Carbon::now()->subMinutes(10),
            'waktu_selesai' => Carbon::now()->addHours(2),
            'kkm' => 75.0,
            'is_active' => true,
        ]);
        $ujian->kelas()->attach($kelas->id);

        $siswa = User::create([
            'name' => 'Siswa Kimia',
            'email' => 'siswa.kimia@cbt.com',
            'role' => 'siswa',
            'kelas_id' => $kelas->id,
            'nomor_induk' => '0099887766',
            'password' => bcrypt('password'),
        ]);

        $attempt = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $siswa->id,
            'token_used' => 'ADMIN1',
            'status' => 'dilanggar',
            'started_at' => Carbon::now()->subMinutes(20),
            'finished_at' => Carbon::now()->subMinutes(5),
            'violation_count' => 3,
        ]);

        $this->actingAs($this->admin);

        // 1. Admin izinkan lanjut
        Livewire::test(Index::class)
            ->call('viewPeserta', $ujian->id)
            ->call('allowResume', $attempt->id)
            ->assertDispatched('swal:alert');

        $attempt->refresh();
        $this->assertEquals('berlangsung', $attempt->status);
        $this->assertEquals(3, $attempt->violation_count);

        // 2. Admin reset attempt
        Livewire::test(Index::class)
            ->call('viewPeserta', $ujian->id)
            ->call('resetAttempt', $attempt->id)
            ->assertDispatched('swal:alert');

        $this->assertDatabaseMissing('exam_attempts', ['id' => $attempt->id]);
    }

    public function test_admin_can_assign_guru_as_wali_kelas_and_guru_sees_portal_link(): void
    {
        $guru = User::factory()->create([
            'name' => 'Guru Wali Kelas',
            'role' => 'guru',
            'is_active' => true,
        ]);
        $kelas = Kelas::create(['nama' => 'X IPS 1', 'tingkat' => '10']);

        Livewire::actingAs($this->admin)
            ->test(KelasIndex::class)
            ->call('edit', $kelas->id)
            ->set('wali_kelas_id', (string) $guru->id)
            ->call('save')
            ->assertDispatched('swal:alert');

        $this->assertDatabaseHas('kelas', [
            'id' => $kelas->id,
            'wali_kelas_id' => $guru->id,
        ]);

        $this->actingAs($guru)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSee('Portal Wali Kelas');

        $this->actingAs($guru)
            ->get(route('wali-kelas.rekap-absen'))
            ->assertOk()
            ->assertSee('X IPS 1');
    }
}
