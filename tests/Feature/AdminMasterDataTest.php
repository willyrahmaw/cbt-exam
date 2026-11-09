<?php

namespace Tests\Feature;

use App\Imports\UsersImport;
use App\Livewire\Admin\GuruMapel\Index as GuruMapelIndex;
use App\Livewire\Admin\Kelas\Index as KelasIndex;
use App\Livewire\Admin\Mapel\Index as MapelIndex;
use App\Livewire\Admin\Users\Index as UsersIndex;
use App\Models\GuruMapel;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\User;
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

        // Assign
        Livewire::test(GuruMapelIndex::class)
            ->set('guru_id', $guru->id)
            ->set('mata_pelajaran_id', $mapel->id)
            ->set('kelas_id', $kelas->id)
            ->call('save');

        $this->assertDatabaseHas('guru_mapel', [
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'kelas_id' => $kelas->id,
        ]);

        $assignment = GuruMapel::first();

        // Delete
        Livewire::test(GuruMapelIndex::class)
            ->call('delete', $assignment->id);

        $this->assertDatabaseMissing('guru_mapel', ['id' => $assignment->id]);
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
        Storage::disk('public')->assertExists($user->foto);

        // Edit and delete photo
        Livewire::test(UsersIndex::class)
            ->call('edit', $user->id)
            ->call('deleteFoto');

        $user->refresh();
        $this->assertNull($user->foto);
    }

    public function test_user_template_csv_download(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.users.template'));

        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));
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
}
