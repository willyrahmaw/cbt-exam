<?php

namespace Tests\Feature;

use App\Models\CbtSetting;
use App\Services\ExamRekapSyncService;
use App\Services\GradebookPackageSyncService;
use App\Services\SyncJwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SyncApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_api_endpoints_are_disabled_when_secret_is_empty(): void
    {
        CbtSetting::set('sync_api_token', '');
        CbtSetting::set('sync_allowed_ips', '');
        config(['cbt.sync_api_token' => '', 'cbt.sync_allowed_ips' => '']);

        $this->postJson(route('api.sync.token'))->assertForbidden();
        $this->getJson(route('api.sync.ping'))->assertForbidden();
        $this->getJson(route('api.sync.rekap'))->assertForbidden();
        $this->getJson(route('api.sync.gradebooks'))->assertForbidden();
    }

    public function test_sync_api_requires_valid_hs256_jwt_and_rejects_raw_secret_or_tampered_jwt(): void
    {
        $secret = 'rahasia-sinkron-cbtv3-1234567890';
        CbtSetting::set('sync_api_token', $secret);
        CbtSetting::set('sync_allowed_ips', '');

        // Secret salah ditolak saat minta JWT
        $this->postJson(route('api.sync.token'), [], ['X-Sync-Key' => 'salah'])
            ->assertUnauthorized();

        // Raw secret tidak boleh dipakai langsung sebagai Bearer token
        $this->getJson(route('api.sync.rekap'), ['Authorization' => 'Bearer '.$secret])
            ->assertUnauthorized();

        // Tukar secret valid menjadi JWT HS256 (15 menit)
        $tokenResp = $this->postJson(route('api.sync.token'), [], ['X-Sync-Key' => $secret])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('scope', SyncJwtService::SCOPE_READ)
            ->assertJsonPath('expires_in', SyncJwtService::DEFAULT_TTL_SECONDS);

        $jwt = (string) $tokenResp->json('access_token');
        $this->assertCount(3, explode('.', $jwt));

        // JWT valid bisa mengakses endpoint read-only
        $this->getJson(route('api.sync.ping'), ['Authorization' => 'Bearer '.$jwt])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('auth', 'JWT-HS256');

        $this->getJson(route('api.sync.rekap'), ['Authorization' => 'Bearer '.$jwt])
            ->assertOk()
            ->assertJsonPath('schema', ExamRekapSyncService::SCHEMA);

        $this->getJson(route('api.sync.gradebooks'), ['Authorization' => 'Bearer '.$jwt])
            ->assertOk()
            ->assertJsonPath('schema', GradebookPackageSyncService::SCHEMA);

        // JWT yang dimodifikasi harus ditolak
        $this->getJson(route('api.sync.ping'), ['Authorization' => 'Bearer '.$jwt.'x'])
            ->assertUnauthorized();

        // JWT kedaluwarsa harus ditolak
        $expiredJwt = app(SyncJwtService::class)->issueToken($secret, 'test', -10)['access_token'];
        $this->getJson(route('api.sync.ping'), ['Authorization' => 'Bearer '.$expiredJwt])
            ->assertUnauthorized();

        // IP Allowlist memblokir IP di luar daftar
        CbtSetting::set('sync_allowed_ips', '103.10.20.30');
        $this->postJson(route('api.sync.token'), [], ['X-Sync-Key' => $secret])
            ->assertForbidden();
        $this->getJson(route('api.sync.ping'), ['Authorization' => 'Bearer '.$jwt])
            ->assertForbidden();
    }
}
