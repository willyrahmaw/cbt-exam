<?php

namespace Tests\Feature;

use App\Livewire\Admin\Cetak\KartuPeserta as AdminKartuPeserta;
use App\Livewire\Admin\Users\Index as AdminUsersIndex;
use App\Livewire\Auth\Login;
use App\Livewire\Guru\Cetak\KartuPeserta as GuruKartuPeserta;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class NomorPesertaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $guru;

    private User $siswa;

    private Kelas $kelas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->guru = User::factory()->create([
            'role' => 'guru',
            'is_active' => true,
        ]);

        $this->kelas = Kelas::create([
            'nama' => 'X MIPA 1',
            'tingkat' => 10,
        ]);

        $this->siswa = User::factory()->create([
            'name' => 'Ahmad Santoso',
            'email' => 'ahmad@cbt.com',
            'role' => 'siswa',
            'nomor_induk' => '10001',
            'nomor_peserta' => 'SAT967-001',
            'kelas_id' => $this->kelas->id,
            'password' => Hash::make('secret123'),
            'is_active' => true,
        ]);
    }

    public function test_siswa_can_login_using_nomor_peserta(): void
    {
        Livewire::test(Login::class)
            ->set('login', 'SAT967-001')
            ->set('password', 'secret123')
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertRedirect(route('siswa.dashboard'));

        $this->assertAuthenticatedAs($this->siswa);
    }

    public function test_admin_can_set_and_update_nomor_peserta_in_user_crud(): void
    {
        Livewire::actingAs($this->admin)
            ->test(AdminUsersIndex::class)
            ->call('openCreateModal')
            ->set('name', 'Budi Pratama')
            ->set('email', 'budi@cbt.com')
            ->set('role', 'siswa')
            ->set('nomor_induk', '10002')
            ->set('nomor_peserta', 'SAT967-002')
            ->set('kelas_id', $this->kelas->id)
            ->set('password', 'password123')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', [
            'email' => 'budi@cbt.com',
            'nomor_peserta' => 'SAT967-002',
        ]);

        $userBudi = User::where('email', 'budi@cbt.com')->first();

        // Edit nomor peserta
        Livewire::actingAs($this->admin)
            ->test(AdminUsersIndex::class)
            ->call('edit', $userBudi->id)
            ->assertSet('nomor_peserta', 'SAT967-002')
            ->set('nomor_peserta', 'SAT967-999')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $userBudi->id,
            'nomor_peserta' => 'SAT967-999',
        ]);
    }

    public function test_admin_can_bulk_generate_nomor_peserta(): void
    {
        $siswa2 = User::factory()->create([
            'name' => 'Citra Dewi',
            'email' => 'citra@cbt.com',
            'role' => 'siswa',
            'nomor_induk' => '10003',
            'nomor_peserta' => null,
            'kelas_id' => $this->kelas->id,
        ]);

        $siswa3 = User::factory()->create([
            'name' => 'Doni Saputra',
            'email' => 'doni@cbt.com',
            'role' => 'siswa',
            'nomor_induk' => '10004',
            'nomor_peserta' => null,
            'kelas_id' => $this->kelas->id,
        ]);

        Livewire::actingAs($this->admin)
            ->test(AdminKartuPeserta::class)
            ->set('selectedKelasId', $this->kelas->id)
            ->call('openGenerateModal')
            ->set('generateTarget', 'kelas')
            ->set('generatePrefix', 'SAT967-')
            ->set('generateStartNumber', 10)
            ->set('generateDigits', 3)
            ->set('generateOverwrite', false)
            ->call('processGenerateNomorPeserta')
            ->assertHasNoErrors()
            ->assertDispatched('swal:alert');

        $siswa2->refresh();
        $siswa3->refresh();
        $this->siswa->refresh();

        // Siswa yang sudah punya nomor peserta tidak ditimpa karena overwrite=false
        $this->assertEquals('SAT967-001', $this->siswa->nomor_peserta);

        // Siswa yang belum punya nomor peserta digenerate berurutan
        $this->assertEquals('SAT967-010', $siswa2->nomor_peserta);
        $this->assertEquals('SAT967-011', $siswa3->nomor_peserta);
    }

    public function test_print_kartu_peserta_displays_nomor_peserta_and_toggles_nomor_induk(): void
    {
        $this->actingAs($this->admin);

        // Dengan show_nomor_induk = 1 (default)
        $responseWithNoInduk = $this->get(route('admin.cetak.kartu-peserta.print', [
            'kelas_id' => $this->kelas->id,
            'show_nomor_induk' => 1,
        ]));
        $responseWithNoInduk->assertOk();
        $responseWithNoInduk->assertSee('No. Peserta');
        $responseWithNoInduk->assertSee('SAT967-001');
        $responseWithNoInduk->assertSee('No. Induk');
        $responseWithNoInduk->assertSee('10001');

        // Dengan show_nomor_induk = 0
        $responseWithoutNoInduk = $this->get(route('admin.cetak.kartu-peserta.print', [
            'kelas_id' => $this->kelas->id,
            'show_nomor_induk' => 0,
        ]));
        $responseWithoutNoInduk->assertOk();
        $responseWithoutNoInduk->assertSee('SAT967-001');
        // Username di kartu tetap menampilkan NISN (10001) bukan nomor peserta
        $responseWithoutNoInduk->assertSee('<span class="font-mono font-bold text-primary">10001</span>', false);
        // Baris no-induk-row memiliki class hidden ketika show_nomor_induk = 0
        $responseWithoutNoInduk->assertSee('no-induk-row hidden', false);
    }

    public function test_admin_and_guru_livewire_cetak_kartu_contains_show_nomor_induk_toggle(): void
    {
        Livewire::actingAs($this->admin)
            ->test(AdminKartuPeserta::class)
            ->assertSet('showNomorInduk', true)
            ->set('showNomorInduk', false)
            ->assertSet('showNomorInduk', false);

        Livewire::actingAs($this->guru)
            ->test(GuruKartuPeserta::class)
            ->assertSet('showNomorInduk', true)
            ->set('showNomorInduk', false)
            ->assertSet('showNomorInduk', false);
    }
}
