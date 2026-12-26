<?php

declare(strict_types=1);

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

it('restricts railway analytics endpoints strictly to super_admin', function () {
    $customer = User::factory()->create(['role' => 'customer']);
    $barber = User::factory()->create(['role' => 'barber']);
    $admin = User::factory()->create(['role' => 'admin']);
    $superAdmin = User::factory()->create(['role' => 'super_admin']);

    $this->getJson('/api/v1/super-admin/railway/overview')->assertUnauthorized();
    $this->actingAs($customer)->getJson('/api/v1/super-admin/railway/overview')->assertForbidden();
    $this->actingAs($barber)->getJson('/api/v1/super-admin/railway/overview')->assertForbidden();
    $this->actingAs($admin)->getJson('/api/v1/super-admin/railway/overview')->assertForbidden();

    $this->actingAs($superAdmin)
        ->getJson('/api/v1/super-admin/railway/overview')
        ->assertOk()
        ->assertJsonPath('data.configured', false);
});

it('stores railway_api_token encrypted at rest and never returns plaintext in responses or logs', function () {
    $superAdmin = User::factory()->create(['role' => 'super_admin']);
    $secretToken = 'rw_tok_super_secret_987654';

    $response = $this->actingAs($superAdmin)->postJson('/api/v1/super-admin/railway/settings', [
        'api_token' => $secretToken,
        'project_id' => '8a9e0ab0-ab7d-46ee-9e3f-0e341ba4bc80',
        'environment_id' => 'env_prod_001',
        'monthly_budget_usd' => 10,
    ]);

    $response->assertOk()
        ->assertJsonPath('data.token_configured', true)
        ->assertJsonPath('data.token_hint', '****7654')
        ->assertJsonPath('data.project_id', '8a9e0ab0-ab7d-46ee-9e3f-0e341ba4bc80')
        ->assertJsonPath('data.monthly_budget_usd', 10);

    expect(json_encode($response->json()))->not->toContain($secretToken);

    $rawDbValue = DB::table('settings')->where('key', 'railway_api_token')->value('value');
    expect($rawDbValue)->not->toBeNull();
    expect($rawDbValue)->not->toBe($secretToken);
    expect(Setting::getValue('railway_api_token'))->toBe($secretToken);
});

it('fetches, normalizes, and caches railway overview metrics and quota warnings', function () {
    $superAdmin = User::factory()->create(['role' => 'super_admin']);

    Setting::updateOrCreate(['key' => 'railway_api_token'], ['value' => 'rw_tok_test_1234', 'group' => 'infrastructure']);
    Setting::updateOrCreate(['key' => 'railway_project_id'], ['value' => 'proj_123', 'group' => 'infrastructure']);
    Setting::updateOrCreate(['key' => 'railway_monthly_budget_usd'], ['value' => '5', 'group' => 'infrastructure']);

    Http::fake([
        'https://backboard.railway.com/graphql/v2' => function ($request) {
            $query = (string) ($request->data()['query'] ?? '');
            if (str_contains($query, 'ProjectOverview')) {
                return Http::response([
                    'data' => [
                        'project' => [
                            'id' => 'proj_123',
                            'name' => 'candycutz',
                            'createdAt' => '2026-12-01T00:00:00Z',
                            'environments' => [
                                'edges' => [[
                                    'node' => [
                                        'id' => 'env_prod',
                                        'name' => 'production',
                                        'serviceInstances' => [
                                            'edges' => [
                                                [
                                                    'node' => [
                                                        'id' => 'si_1',
                                                        'serviceId' => 'svc_api',
                                                        'serviceName' => 'candycutz-api',
                                                        'latestDeployment' => [
                                                            'id' => 'dep_api_0001',
                                                            'status' => 'SUCCESS',
                                                            'createdAt' => '2026-12-26T12:00:00Z',
                                                            'staticUrl' => 'candycutz-api.up.railway.app',
                                                            'meta' => ['commitMessage' => 'security hardening', 'commitHash' => 'ce6a7af51234'],
                                                        ],
                                                    ],
                                                ],
                                                [
                                                    'node' => [
                                                        'id' => 'si_2',
                                                        'serviceId' => 'svc_web',
                                                        'serviceName' => 'candycutz-web',
                                                        'latestDeployment' => [
                                                            'id' => 'dep_web_0002',
                                                            'status' => 'FAILED',
                                                            'createdAt' => '2026-12-26T12:15:00Z',
                                                            'staticUrl' => 'candycutz-web.up.railway.app',
                                                            'meta' => [],
                                                        ],
                                                    ],
                                                ],
                                            ],
                                        ],
                                    ],
                                ]],
                            ],
                        ],
                        'deployments' => [
                            'edges' => [[
                                'node' => [
                                    'id' => 'dep_web_0002',
                                    'status' => 'FAILED',
                                    'createdAt' => '2026-12-26T12:15:00Z',
                                    'staticUrl' => 'candycutz-web.up.railway.app',
                                    'service' => ['id' => 'svc_web', 'name' => 'candycutz-web'],
                                ],
                            ]],
                        ],
                    ],
                ], 200);
            }

            return Http::response([
                'data' => [
                    'usage' => [
                        ['measurement' => 'CPU_USAGE', 'value' => 5000],
                        ['measurement' => 'MEMORY_USAGE_GB', 'value' => 10000],
                        ['measurement' => 'NETWORK_TX_GB', 'value' => 2.5],
                        ['measurement' => 'DISK_USAGE_GB', 'value' => 100],
                    ],
                    'estimatedUsage' => [
                        ['measurement' => 'CPU_USAGE', 'estimatedValue' => 6000],
                        ['measurement' => 'MEMORY_USAGE_GB', 'estimatedValue' => 10000],
                        ['measurement' => 'NETWORK_TX_GB', 'estimatedValue' => 4.0],
                        ['measurement' => 'DISK_USAGE_GB', 'estimatedValue' => 100],
                    ],
                ],
            ], 200);
        },
    ]);

    $res = $this->actingAs($superAdmin)->getJson('/api/v1/super-admin/railway/overview');
    $res->assertOk()
        ->assertJsonPath('data.configured', true)
        ->assertJsonPath('data.connected', true)
        ->assertJsonPath('data.project.name', 'candycutz')
        ->assertJsonPath('data.summary.total_services', 2)
        ->assertJsonPath('data.summary.healthy_services', 1)
        ->assertJsonPath('data.summary.failed_services', 1)
        ->assertJsonPath('data.summary.quota_status', 'critical');

    // Second request uses 45s cache
    $this->actingAs($superAdmin)->getJson('/api/v1/super-admin/railway/overview')->assertOk();
    Http::assertSentCount(2);

    // force=1 bypasses cache
    $this->actingAs($superAdmin)->getJson('/api/v1/super-admin/railway/overview?force=1')->assertOk();
    Http::assertSentCount(4);
});

it('fetches runtime/build logs and tests railway connection cleanly', function () {
    $superAdmin = User::factory()->create(['role' => 'super_admin']);

    Setting::updateOrCreate(['key' => 'railway_api_token'], ['value' => 'rw_tok_logs_9999', 'group' => 'infrastructure']);
    Setting::updateOrCreate(['key' => 'railway_project_id'], ['value' => 'proj_123', 'group' => 'infrastructure']);

    Http::fake([
        'https://backboard.railway.com/graphql/v2' => function ($request) {
            $query = (string) ($request->data()['query'] ?? '');
            if (str_contains($query, 'buildLogs')) {
                return Http::response([
                    'data' => [
                        'buildLogs' => [
                            ['timestamp' => '2026-12-26T12:15:01Z', 'severity' => 'info', 'message' => 'Installing dependencies...'],
                            ['timestamp' => '2026-12-26T12:15:10Z', 'severity' => 'error', 'message' => 'Quota limit exceeded'],
                        ],
                    ],
                ], 200);
            }
            if (str_contains($query, 'TestProject')) {
                return Http::response([
                    'data' => ['project' => ['id' => 'proj_123', 'name' => 'candycutz']],
                ], 200);
            }

            return Http::response([
                'data' => ['me' => ['id' => 'usr_1', 'name' => 'Owner', 'email' => 'owner@candycutz.com']],
            ], 200);
        },
    ]);

    $this->actingAs($superAdmin)
        ->getJson('/api/v1/super-admin/railway/deployments/invalid/logs')
        ->assertUnprocessable();

    $this->actingAs($superAdmin)
        ->getJson('/api/v1/super-admin/railway/deployments/dep_web_0002/logs?type=build')
        ->assertOk()
        ->assertJsonPath('data.type', 'build')
        ->assertJsonPath('data.count', 2)
        ->assertJsonPath('data.logs.1.severity', 'error');

    $this->actingAs($superAdmin)
        ->postJson('/api/v1/super-admin/railway/test-connection')
        ->assertOk()
        ->assertJsonPath('data.ok', true)
        ->assertJsonPath('data.project.name', 'candycutz');
});
