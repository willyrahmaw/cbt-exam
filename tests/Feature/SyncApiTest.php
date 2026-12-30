<?php

namespace Tests\Feature;

use App\Models\CbtSetting;
use App\Services\ExamRekapSyncService;
use App\Services\GradebookPackageSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SyncApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_api_endpoints_are_disabled_when_token_is_empty(): void
    {
        CbtSetting::set('sync_api_token', '');
        config(['cbt.sync_api_token' => '']);

        $this->getJson(route('api.sync.ping'))->assertForbidden();
        $this->getJson(route('api.sync.rekap'))->assertForbidden();
        $this->getJson(route('api.sync.gradebooks'))->assertForbidden();
    }

    public function test_sync_api_endpoints_reject_invalid_token_and_allow_valid_token(): void
    {
        $token = 'rahasia-sinkron-cbtv3-1234567890';
        CbtSetting::set('sync_api_token', $token);

        $this->getJson(route('api.sync.ping'), ['X-Sync-Token' => 'salah'])
            ->assertUnauthorized();

        $this->getJson(route('api.sync.ping'), ['X-Sync-Token' => $token])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('version', 1);

        $this->getJson(route('api.sync.rekap'), ['Authorization' => 'Bearer '.$token])
            ->assertOk()
            ->assertJsonPath('schema', ExamRekapSyncService::SCHEMA);

        $this->getJson(route('api.sync.gradebooks'), ['X-Sync-Token' => $token])
            ->assertOk()
            ->assertJsonPath('schema', GradebookPackageSyncService::SCHEMA);
    }
}
