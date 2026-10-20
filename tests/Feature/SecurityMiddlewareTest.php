<?php

namespace Tests\Feature;

use App\Http\Middleware\AuditSuspiciousRequests;
use App\Livewire\Auth\Login;
use App\Livewire\Guru\Soal\Editor;
use App\Models\ExamAttempt;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Soal;
use App\Models\Ujian;
use App\Models\User;
use App\Services\Security\SafeUrlService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class SecurityMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 1. Uji hadirnya HTTP Security Headers pada response.
     */
    public function test_security_headers_are_present_on_web_response(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('X-Permitted-Cross-Domain-Policies', 'none');
        $response->assertHeader('Permissions-Policy');
        $response->assertHeader('Content-Security-Policy');

        // Pastikan header pengenal teknologi server dihilangkan
        $this->assertFalse($response->headers->has('X-Powered-By'));
    }

    /**
     * 2. Uji AuditSuspiciousRequests menolak path traversal / null byte dan mendeteksi probe scanner.
     */
    public function test_audit_suspicious_requests_blocks_traversal_and_probes(): void
    {
        $middleware = new AuditSuspiciousRequests;

        // Path Traversal
        $requestTraversal = Request::create('/../../etc/passwd', 'GET');
        $responseTraversal = $middleware->handle($requestTraversal, fn () => response('OK'));
        $this->assertEquals(400, $responseTraversal->getStatusCode());

        // Null Byte
        $requestNullByte = Request::create('/test%00evil', 'GET');
        $responseNullByte = $middleware->handle($requestNullByte, fn () => response('OK'));
        $this->assertEquals(400, $responseNullByte->getStatusCode());

        // Probe Scanner URI (.env)
        $this->expectException(NotFoundHttpException::class);
        $requestProbe = Request::create('/.env', 'GET');
        $middleware->handle($requestProbe, fn () => response('OK'));
    }

    /**
     * 3. Uji request normal dengan formula KaTeX / kimia tidak terblokir (Anti-False-Positive).
     */
    public function test_legitimate_requests_with_math_and_chemistry_formulas_pass(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);

        // Simulasi input Livewire atau form yang memuat karakter formula matematika / kimia
        $middleware = new AuditSuspiciousRequests;
        $normalReq = Request::create('/login?search=f(x)=ax^2+bx+c&q=\\ce{2H2+O2->2H2O}', 'GET');
        $res = $middleware->handle($normalReq, fn () => response('OK', 200));

        $this->assertEquals(200, $res->getStatusCode());
    }

    /**
     * 4. Uji otentikasi: Pengguna tanpa login ditolak mengakses endpoint privat (Admin, Guru, Siswa).
     */
    public function test_unauthenticated_users_cannot_access_protected_endpoints(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/guru/dashboard')->assertRedirect('/login');
        $this->get('/siswa/dashboard')->assertRedirect('/login');
        $this->get('/admin/users')->assertRedirect('/login');
        $this->get('/guru/soal')->assertRedirect('/login');
    }

    /**
     * 5. Uji IDOR & Otorisasi: Siswa tidak dapat mengakses sesi ujian (attempt) siswa lain.
     */
    public function test_idor_protection_siswa_cannot_access_another_students_attempt(): void
    {
        $kelas = Kelas::create(['nama' => 'X MIPA 1', 'tingkat' => 10, 'jurusan' => 'MIPA']);

        $guru = User::create([
            'name' => 'Guru Penilai',
            'email' => 'guru@cbt.com',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);

        $siswaA = User::create([
            'name' => 'Siswa A',
            'email' => 'siswaA@cbt.com',
            'nomor_induk' => '001',
            'kelas_id' => $kelas->id,
            'role' => 'siswa',
            'password' => bcrypt('password'),
        ]);

        $siswaB = User::create([
            'name' => 'Siswa B',
            'email' => 'siswaB@cbt.com',
            'nomor_induk' => '002',
            'kelas_id' => $kelas->id,
            'role' => 'siswa',
            'password' => bcrypt('password'),
        ]);

        $mapel = MataPelajaran::create(['kode' => 'BIO', 'nama' => 'Biologi', 'kkm' => 75]);
        $ujian = Ujian::create([
            'guru_id' => $guru->id,
            'mata_pelajaran_id' => $mapel->id,
            'judul' => 'Ujian Biologi',
            'waktu_mulai' => now(),
            'waktu_selesai' => now()->addHours(2),
            'durasi_menit' => 60,
            'token' => 'BIO123',
            'is_active' => true,
        ]);

        $attemptSiswaA = ExamAttempt::create([
            'ujian_id' => $ujian->id,
            'user_id' => $siswaA->id,
            'status' => 'berlangsung',
            'token_used' => 'BIO123',
            'started_at' => now(),
        ]);

        // Siswa B mencoba membuka ruang ujian attempt milik Siswa A -> Harus 403 Forbidden
        $response = $this->actingAs($siswaB)->get(route('siswa.ujian.kerjakan', $attemptSiswaA->id));
        $response->assertStatus(403);

        // Verifikasi Policy ExamAttempt
        $this->assertFalse(Gate::forUser($siswaB)->allows('view', $attemptSiswaA));
        $this->assertFalse(Gate::forUser($siswaB)->allows('update', $attemptSiswaA));
        $this->assertTrue(Gate::forUser($siswaA)->allows('view', $attemptSiswaA));
    }

    /**
     * 6. Uji IDOR: Guru tidak dapat memodifikasi bank soal milik guru lain.
     */
    public function test_idor_protection_guru_cannot_edit_another_gurus_soal(): void
    {
        $guru1 = User::create([
            'name' => 'Guru 1',
            'email' => 'guru1@cbt.com',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);

        $guru2 = User::create([
            'name' => 'Guru 2',
            'email' => 'guru2@cbt.com',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);

        $mapel = MataPelajaran::create(['kode' => 'FIS', 'nama' => 'Fisika', 'kkm' => 75]);
        $soal = Soal::create([
            'guru_id' => $guru1->id,
            'mata_pelajaran_id' => $mapel->id,
            'tipe' => 'pilihan_ganda',
            'pertanyaan' => 'Pertanyaan milik Guru 1',
            'poin' => 5,
        ]);

        // Guru 2 mencoba mengakses form edit soal Guru 1 -> 403 Forbidden
        $response = $this->actingAs($guru2)->get(route('guru.soal.edit', $soal->id));
        $response->assertStatus(403);
    }

    /**
     * 7. Uji Anti-User-Enumeration: Pesan kesalahan seragam untuk user tidak ada vs password salah.
     */
    public function test_login_does_not_enumerate_users(): void
    {
        User::create([
            'name' => 'User Terdaftar',
            'email' => 'terdaftar@cbt.com',
            'role' => 'siswa',
            'password' => bcrypt('password_benar'),
            'is_active' => true,
        ]);

        // Percobaan 1: Email tidak terdaftar
        Livewire::test(Login::class)
            ->set('login', 'tidak_ada@cbt.com')
            ->set('password', 'bebas')
            ->call('authenticate')
            ->assertHasErrors(['login' => 'Email/Nomor Induk atau kata sandi tidak sesuai.']);

        // Percobaan 2: Email terdaftar tapi password salah
        Livewire::test(Login::class)
            ->set('login', 'terdaftar@cbt.com')
            ->set('password', 'password_salah')
            ->call('authenticate')
            ->assertHasErrors(['login' => 'Email/Nomor Induk atau kata sandi tidak sesuai.']);
    }

    /**
     * 8. Uji File Upload Security: Format file tidak diizinkan (.php, .exe, .sh) ditolak.
     */
    public function test_file_upload_rejects_disallowed_file_types(): void
    {
        Storage::fake('public');

        $guru = User::create([
            'name' => 'Guru Fisika',
            'email' => 'fisika@cbt.com',
            'role' => 'guru',
            'password' => bcrypt('password'),
        ]);

        $mapel = MataPelajaran::create(['kode' => 'KIM', 'nama' => 'Kimia', 'kkm' => 75]);

        $disallowedFile = UploadedFile::fake()->create('malicious_script.php', 100, 'application/x-php');

        Livewire::actingAs($guru)
            ->test(Editor::class)
            ->set('mata_pelajaran_id', $mapel->id)
            ->set('pertanyaan', 'Berapa valensi unsur C?')
            ->set('mediaFile', $disallowedFile)
            ->call('save')
            ->assertHasErrors(['mediaFile']);
    }

    /**
     * 9. Uji SSRF Protection: SafeUrlService memblokir IP privat, loopback, dan AWS metadata.
     */
    public function test_safe_url_service_blocks_ssrf_attacks(): void
    {
        // 1. Loopback 127.0.0.1
        [$validLoopback] = SafeUrlService::validateUrl('http://127.0.0.1:8000/internal-api');
        $this->assertFalse($validLoopback);

        // 2. AWS / Cloud metadata 169.254.169.254
        [$validMetadata] = SafeUrlService::validateUrl('http://169.254.169.254/latest/meta-data/');
        $this->assertFalse($validMetadata);

        // 3. Private IP 192.168.1.1
        [$validPrivate] = SafeUrlService::validateUrl('http://192.168.1.1/admin');
        $this->assertFalse($validPrivate);

        // 4. Protokol terlarang (file://)
        [$validProtocol] = SafeUrlService::validateUrl('file:///etc/passwd');
        $this->assertFalse($validProtocol);
    }

    /**
     * 10. Uji Rate Limiting: Endpoint export file memicu HTTP 429 ketika batas terlampaui.
     */
    public function test_export_endpoint_triggers_rate_limiting(): void
    {
        $admin = User::create([
            'name' => 'Admin Utama',
            'email' => 'admin@cbt.com',
            'role' => 'admin',
            'password' => bcrypt('password'),
        ]);

        RateLimiter::clear($admin->id);
        RateLimiter::clear('127.0.0.1');

        // Batas 15 per menit
        for ($i = 0; $i < 15; $i++) {
            $this->actingAs($admin)->get('/admin/rekap/export/excel');
        }

        // Panggilan ke-16 harus 429 Too Many Requests
        $response = $this->actingAs($admin)->get('/admin/rekap/export/excel');
        $response->assertStatus(429);
    }
}
