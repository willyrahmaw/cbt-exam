<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SecurityHeadersAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Rute uji khusus RBAC
        Route::middleware(['web', 'auth', 'rbac:admin'])->get('/test-rbac-admin-only', function () {
            return response('Admin area OK');
        });

        Route::middleware(['web', 'auth', 'rbac:admin,guru'])->get('/test-rbac-admin-or-guru', function () {
            return response('Staff area OK');
        });

        Route::middleware(['web', 'auth', 'rbac:permission:users.manage'])->get('/test-rbac-perm-users', function () {
            return response('Manage Users OK');
        });

        Route::middleware(['web', 'auth', 'rbac:permission:exams.manage'])->get('/test-rbac-perm-exams', function () {
            return response('Manage Exams OK');
        });

        Route::middleware(['web', 'auth', 'rbac:permission:exams.take'])->get('/test-rbac-perm-student', function () {
            return response('Take Exam OK');
        });
    }

    public function test_grade_a_security_headers_are_present_on_web_responses(): void
    {
        $response = $this->get('/login');
        $response->assertOk();

        // Verifikasi Header Keamanan Grade A
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-XSS-Protection', '1; mode=block');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $this->assertTrue($response->headers->has('Permissions-Policy'));
        $this->assertStringContainsString('camera=()', $response->headers->get('Permissions-Policy'));
        $this->assertStringContainsString('microphone=()', $response->headers->get('Permissions-Policy'));

        $this->assertTrue($response->headers->has('Content-Security-Policy'));
        $this->assertStringContainsString("default-src 'self'", $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("frame-ancestors 'self'", $response->headers->get('Content-Security-Policy'));

        // Header sensitif tidak boleh ada
        $this->assertFalse($response->headers->has('X-Powered-By'));
    }

    public function test_rbac_role_guard_allows_authorized_and_denies_unauthorized_users(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $guru = User::factory()->create(['role' => 'guru', 'is_active' => true]);
        $siswa = User::factory()->create(['role' => 'siswa', 'is_active' => true]);

        // Admin-only route
        $this->actingAs($admin)->get('/test-rbac-admin-only')->assertOk()->assertSee('Admin area OK');
        $this->actingAs($guru)->get('/test-rbac-admin-only')->assertForbidden();
        $this->actingAs($siswa)->get('/test-rbac-admin-only')->assertForbidden();

        // Multi-role route (admin,guru)
        $this->actingAs($admin)->get('/test-rbac-admin-or-guru')->assertOk();
        $this->actingAs($guru)->get('/test-rbac-admin-or-guru')->assertOk();
        $this->actingAs($siswa)->get('/test-rbac-admin-or-guru')->assertForbidden();
    }

    public function test_rbac_permission_guard_validates_granular_permissions(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $guru = User::factory()->create(['role' => 'guru', 'is_active' => true]);
        $siswa = User::factory()->create(['role' => 'siswa', 'is_active' => true]);

        // Permission: users.manage
        $this->actingAs($admin)->get('/test-rbac-perm-users')->assertOk();
        $this->actingAs($guru)->get('/test-rbac-perm-users')->assertForbidden();
        $this->actingAs($siswa)->get('/test-rbac-perm-users')->assertForbidden();

        // Permission: exams.manage
        $this->actingAs($guru)->get('/test-rbac-perm-exams')->assertOk();
        $this->actingAs($siswa)->get('/test-rbac-perm-exams')->assertForbidden();

        // Permission: exams.take
        $this->actingAs($siswa)->get('/test-rbac-perm-student')->assertOk();
        $this->actingAs($guru)->get('/test-rbac-perm-student')->assertForbidden();
    }

    public function test_inactive_users_are_logged_out_and_denied_access(): void
    {
        $inactiveAdmin = User::factory()->create(['role' => 'admin', 'is_active' => false]);

        $response = $this->actingAs($inactiveAdmin)->get('/test-rbac-admin-only');
        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
