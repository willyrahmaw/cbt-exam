<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Livewire\Livewire;
use Tests\TestCase;

class KartuPesertaQrTest extends TestCase
{
    use RefreshDatabase;

    public function test_kartu_peserta_renders_qr_code_svg_for_students(): void
    {
        $admin = User::create([
            'name' => 'Admin QR',
            'email' => 'admin.qr@cbt.test',
            'role' => 'admin',
            'password' => bcrypt('password'),
        ]);
        $kelas = Kelas::create(['nama' => 'X IPA 1', 'tingkat' => 10]);
        $siswa = User::create([
            'name' => 'Siswa QR',
            'email' => 'siswa.qr@cbt.test',
            'role' => 'siswa',
            'kelas_id' => $kelas->id,
            'nomor_induk' => '2026001',
            'nomor_peserta' => 'CBT-001',
            'password' => bcrypt('2026001'),
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.cetak.kartu-peserta.print', ['kelas_id' => $kelas->id]));

        $response->assertOk();
        $response->assertSee('data:image/svg+xml;base64,', false);
        $response->assertSee('QR Login '.$siswa->name);
    }

    public function test_login_page_prefills_credentials_from_valid_qr_token_without_auto_login(): void
    {
        $token = Crypt::encryptString((string) json_encode([
            'u' => '2026001',
            'p' => '2026001',
        ]));

        $this->withViewErrors([]);
        $response = $this->get(route('login', ['qr' => $token]));
        $response->assertOk();
        $this->assertGuest();

        Livewire::withQueryParams(['qr' => $token])
            ->test(Login::class)
            ->assertSet('login', '2026001')
            ->assertSet('password', '2026001')
            ->assertSet('prefilledFromQr', true);
    }

    public function test_login_page_ignores_invalid_qr_token(): void
    {
        Livewire::withQueryParams(['qr' => 'invalid-corrupted-token'])
            ->test(Login::class)
            ->assertSet('login', '')
            ->assertSet('password', '')
            ->assertSet('prefilledFromQr', false);
    }
}
