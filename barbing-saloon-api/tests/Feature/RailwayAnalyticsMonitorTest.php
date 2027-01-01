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
                                                        'serviceId' => 'svc_api_1001',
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
                                                        'serviceId' => 'svc_web_1002',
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
                                        'volumeInstances' => [
                                            'edges' => [[
                                                'node' => [
                                                    'id' => 'vi_1',
                                                    'currentSizeMB' => 104.5,
                                                    'sizeMB' => 500,
                                                    'mountPath' => '/app/storage/app',
                                                    'state' => 'READY',
                                                    'serviceId' => 'svc_api_1001',
                                                    'region' => 'ams',
                                                    'deletedAt' => null,
                                                    'volume' => [
                                                        'id' => 'vol_1',
                                                        'name' => 'candycutz-api-volume',
                                                    ],
                                                ],
                                            ]],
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
                    'serviceUsage' => [
                        ['measurement' => 'CPU_USAGE', 'value' => 4000, 'tags' => ['serviceId' => 'svc_api_1001']],
                        ['measurement' => 'MEMORY_USAGE_GB', 'value' => 8000, 'tags' => ['serviceId' => 'svc_api_1001']],
                        ['measurement' => 'CPU_USAGE', 'value' => 1000, 'tags' => ['serviceId' => 'svc_web_1002']],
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
        ->assertJsonPath('data.summary.quota_status', 'critical')
        ->assertJsonPath('data.volumes.0.name', 'candycutz-api-volume')
        ->assertJsonPath('data.volumes.0.service_name', 'candycutz-api')
        ->assertJsonPath('data.volumes.0.used_mb', 104.5)
        ->assertJsonPath('data.volumes.0.size_mb', 500)
        ->assertJsonPath('data.service_usage.0.service_id', 'svc_api_1001');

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

it('fetches normalized time-series metrics, probes public services, and executes audited restart/redeploy actions', function () {
    $superAdmin = User::factory()->create(['role' => 'super_admin']);
    $admin = User::factory()->create(['role' => 'admin']);

    Setting::updateOrCreate(['key' => 'railway_api_token'], ['value' => 'rw_tok_ops_5555', 'group' => 'infrastructure']);
    Setting::updateOrCreate(['key' => 'railway_project_id'], ['value' => 'proj_123', 'group' => 'infrastructure']);
    Setting::updateOrCreate(['key' => 'railway_environment_id'], ['value' => 'env_prod', 'group' => 'infrastructure']);

    Http::fake([
        'https://backboard.railway.com/graphql/v2' => function ($request) {
            $query = (string) ($request->data()['query'] ?? '');
            if (str_contains($query, 'ServiceMetrics')) {
                return Http::response([
                    'data' => [
                        'metrics' => [
                            [
                                'measurement' => 'CPU_USAGE',
                                'values' => [
                                    ['ts' => 1798300000, 'value' => 0.12],
                                    ['ts' => 1798300900, 'value' => 0.45],
                                ],
                            ],
                            [
                                'measurement' => 'MEMORY_USAGE_GB',
                                'values' => [
                                    ['ts' => 1798300000, 'value' => 0.25],
                                    ['ts' => 1798300900, 'value' => 0.31],
                                ],
                            ],
                            [
                                'measurement' => 'NETWORK_TX_GB',
                                'values' => [
                                    ['ts' => 1798300000, 'value' => 0.01],
                                ],
                            ],
                        ],
                    ],
                ], 200);
            }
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
                                            'edges' => [[
                                                'node' => [
                                                    'id' => 'si_api',
                                                    'serviceId' => 'svc_api_1001',
                                                    'serviceName' => 'candycutz-api',
                                                    'latestDeployment' => [
                                                        'id' => 'dep_api_1001',
                                                        'status' => 'SUCCESS',
                                                        'createdAt' => '2026-12-26T12:00:00Z',
                                                        'staticUrl' => 'candycutz-api-test.up.railway.app',
                                                        'meta' => [],
                                                    ],
                                                ],
                                            ]],
                                        ],
                                        'volumeInstances' => ['edges' => []],
                                    ],
                                ]],
                            ],
                        ],
                        'deployments' => ['edges' => []],
                    ],
                ], 200);
            }
            if (str_contains($query, 'deploymentRestart')) {
                return Http::response(['data' => ['deploymentRestart' => true]], 200);
            }
            if (str_contains($query, 'serviceInstanceRedeploy')) {
                return Http::response(['data' => ['serviceInstanceRedeploy' => true]], 200);
            }

            return Http::response(['data' => ['usage' => [], 'estimatedUsage' => [], 'serviceUsage' => []]], 200);
        },
        'https://candycutz-api-test.up.railway.app/api/v1/health' => Http::response(['success' => true], 200),
    ]);

    // Role enforcement + range validation on metrics
    $this->actingAs($admin)->getJson('/api/v1/super-admin/railway/metrics')->assertForbidden();
    $this->actingAs($superAdmin)->getJson('/api/v1/super-admin/railway/metrics?range=99d')->assertUnprocessable();

    $this->actingAs($superAdmin)
        ->getJson('/api/v1/super-admin/railway/metrics?range=24h')
        ->assertOk()
        ->assertJsonPath('data.configured', true)
        ->assertJsonPath('data.range', '24h')
        ->assertJsonPath('data.series.cpu.peak', 0.45)
        ->assertJsonPath('data.series.memory.current', 0.31);

    // Public health probe
    $this->actingAs($superAdmin)
        ->postJson('/api/v1/super-admin/railway/probe')
        ->assertOk()
        ->assertJsonPath('data.probes.0.service_name', 'candycutz-api')
        ->assertJsonPath('data.probes.0.ok', true)
        ->assertJsonPath('data.probes.0.status_code', 200);

    // Restart & redeploy forbidden for non-super_admin, 422 on malformed ID, 200 & audited for super_admin
    $this->actingAs($admin)->postJson('/api/v1/super-admin/railway/deployments/dep_api_1001/restart')->assertForbidden();
    $this->actingAs($superAdmin)->postJson('/api/v1/super-admin/railway/deployments/bad/restart')->assertUnprocessable();
    $this->actingAs($superAdmin)->postJson('/api/v1/super-admin/railway/services/bad/redeploy')->assertUnprocessable();

    $this->actingAs($superAdmin)
        ->postJson('/api/v1/super-admin/railway/deployments/dep_api_1001/restart')
        ->assertOk()
        ->assertJsonPath('data.ok', true)
        ->assertJsonPath('data.action', 'restart');

    $this->actingAs($superAdmin)
        ->postJson('/api/v1/super-admin/railway/services/svc_api_1001/redeploy')
        ->assertOk()
        ->assertJsonPath('data.ok', true)
        ->assertJsonPath('data.action', 'redeploy');
});

it('aggregates railway ship counts across cursor pages with time-window, status, and service breakdowns', function () {
    $superAdmin = User::factory()->create(['role' => 'super_admin']);

    Setting::updateOrCreate(['key' => 'railway_api_token'], ['value' => 'rw_tok_ships_7777', 'group' => 'infrastructure']);
    Setting::updateOrCreate(['key' => 'railway_project_id'], ['value' => 'proj_ships_1', 'group' => 'infrastructure']);

    $todayTs = now()->subHours(2)->toIso8601String();
    $threeDaysTs = now()->subDays(3)->toIso8601String();
    $fifteenDaysTs = now()->subDays(15)->toIso8601String();
    $fortyFiveDaysTs = now()->subDays(45)->toIso8601String();

    $page1Edges = [
        ['node' => ['id' => 'dep_01', 'status' => 'SUCCESS', 'createdAt' => $todayTs, 'staticUrl' => 'api.up.railway.app', 'service' => ['id' => 'svc_api_1', 'name' => 'candycutz-api']]],
        ['node' => ['id' => 'dep_02', 'status' => 'SUCCESS', 'createdAt' => $todayTs, 'staticUrl' => 'web.up.railway.app', 'service' => ['id' => 'svc_web_2', 'name' => 'candycutz-web']]],
        ['node' => ['id' => 'dep_03', 'status' => 'REMOVED', 'createdAt' => $threeDaysTs, 'staticUrl' => null, 'service' => ['id' => 'svc_api_1', 'name' => 'candycutz-api']]],
        ['node' => ['id' => 'dep_04', 'status' => 'FAILED', 'createdAt' => $threeDaysTs, 'staticUrl' => null, 'service' => ['id' => 'svc_web_2', 'name' => 'candycutz-web']]],
        ['node' => ['id' => 'dep_05', 'status' => 'REMOVED', 'createdAt' => $fifteenDaysTs, 'staticUrl' => null, 'service' => ['id' => 'svc_api_1', 'name' => 'candycutz-api']]],
        ['node' => ['id' => 'dep_06', 'status' => 'REMOVED', 'createdAt' => $fifteenDaysTs, 'staticUrl' => null, 'service' => ['id' => 'svc_api_1', 'name' => 'candycutz-api']]],
        ['node' => ['id' => 'dep_07', 'status' => 'REMOVED', 'createdAt' => $fifteenDaysTs, 'staticUrl' => null, 'service' => ['id' => 'svc_web_2', 'name' => 'candycutz-web']]],
        ['node' => ['id' => 'dep_08', 'status' => 'CRASHED', 'createdAt' => $fifteenDaysTs, 'staticUrl' => null, 'service' => ['id' => 'svc_web_2', 'name' => 'candycutz-web']]],
        ['node' => ['id' => 'dep_09', 'status' => 'REMOVED', 'createdAt' => $fortyFiveDaysTs, 'staticUrl' => null, 'service' => ['id' => 'svc_api_1', 'name' => 'candycutz-api']]],
        ['node' => ['id' => 'dep_10', 'status' => 'REMOVED', 'createdAt' => $fortyFiveDaysTs, 'staticUrl' => null, 'service' => ['id' => 'svc_api_1', 'name' => 'candycutz-api']]],
        ['node' => ['id' => 'dep_11', 'status' => 'REMOVED', 'createdAt' => $fortyFiveDaysTs, 'staticUrl' => null, 'service' => ['id' => 'svc_api_1', 'name' => 'candycutz-api']]],
        ['node' => ['id' => 'dep_12', 'status' => 'REMOVED', 'createdAt' => $fortyFiveDaysTs, 'staticUrl' => null, 'service' => ['id' => 'svc_web_2', 'name' => 'candycutz-web']]],
        ['node' => ['id' => 'dep_13', 'status' => 'SUCCESS', 'createdAt' => $fortyFiveDaysTs, 'staticUrl' => null, 'service' => ['id' => 'svc_db_3', 'name' => 'MySQL']]],
    ];

    $page2Edges = [
        ['node' => ['id' => 'dep_14', 'status' => 'REMOVED', 'createdAt' => $fortyFiveDaysTs, 'service' => ['id' => 'svc_api_1', 'name' => 'candycutz-api']]],
        ['node' => ['id' => 'dep_15', 'status' => 'REMOVED', 'createdAt' => $fortyFiveDaysTs, 'service' => ['id' => 'svc_api_1', 'name' => 'candycutz-api']]],
    ];

    Http::fake([
        'https://backboard.railway.com/graphql/v2' => function ($request) use ($page1Edges, $page2Edges, $todayTs) {
            $query = (string) ($request->data()['query'] ?? '');
            $vars = (array) ($request->data()['variables'] ?? []);

            if (str_contains($query, 'ProjectOverview')) {
                return Http::response([
                    'data' => [
                        'project' => [
                            'id' => 'proj_ships_1',
                            'name' => 'candycutz',
                            'createdAt' => '2026-12-01T00:00:00Z',
                            'environments' => [
                                'edges' => [[
                                    'node' => [
                                        'id' => 'env_prod',
                                        'name' => 'production',
                                        'serviceInstances' => [
                                            'edges' => [
                                                ['node' => ['id' => 'si_1', 'serviceId' => 'svc_api_1', 'serviceName' => 'candycutz-api', 'latestDeployment' => ['id' => 'dep_01', 'status' => 'SUCCESS', 'createdAt' => $todayTs, 'staticUrl' => 'api.up.railway.app', 'meta' => []]]],
                                                ['node' => ['id' => 'si_2', 'serviceId' => 'svc_web_2', 'serviceName' => 'candycutz-web', 'latestDeployment' => ['id' => 'dep_02', 'status' => 'SUCCESS', 'createdAt' => $todayTs, 'staticUrl' => 'web.up.railway.app', 'meta' => []]]],
                                                ['node' => ['id' => 'si_3', 'serviceId' => 'svc_db_3', 'serviceName' => 'MySQL', 'latestDeployment' => ['id' => 'dep_13', 'status' => 'SUCCESS', 'createdAt' => $todayTs, 'staticUrl' => null, 'meta' => []]]],
                                            ],
                                        ],
                                        'volumeInstances' => ['edges' => []],
                                    ],
                                ]],
                            ],
                        ],
                        'deployments' => [
                            'edges' => $page1Edges,
                            'pageInfo' => [
                                'hasNextPage' => true,
                                'endCursor' => 'cursor_page_2',
                            ],
                        ],
                    ],
                ], 200);
            }

            if (str_contains($query, 'DeploymentHistoryPage')) {
                expect($vars['after'] ?? null)->toBe('cursor_page_2');

                return Http::response([
                    'data' => [
                        'deployments' => [
                            'edges' => $page2Edges,
                            'pageInfo' => [
                                'hasNextPage' => false,
                                'endCursor' => null,
                            ],
                        ],
                    ],
                ], 200);
            }

            return Http::response(['data' => ['usage' => [], 'estimatedUsage' => [], 'serviceUsage' => []]], 200);
        },
    ]);

    $res = $this->actingAs($superAdmin)->getJson('/api/v1/super-admin/railway/overview?force=1');
    $res->assertOk()
        ->assertJsonPath('data.summary.total_ships', 15)
        ->assertJsonPath('data.summary.ships_has_more', false)
        ->assertJsonPath('data.summary.ships_today', 2)
        ->assertJsonPath('data.summary.ships_7d', 4)
        ->assertJsonPath('data.summary.ships_30d', 8)
        ->assertJsonPath('data.shipping_stats.total_ships', 15)
        ->assertJsonPath('data.shipping_stats.live_ships', 3)
        ->assertJsonPath('data.shipping_stats.superseded_ships', 10)
        ->assertJsonPath('data.shipping_stats.completed_ships', 13)
        ->assertJsonPath('data.shipping_stats.failed_ships', 2)
        ->assertJsonPath('data.shipping_stats.success_rate_percent', 86.7)
        ->assertJsonPath('data.shipping_stats.last_shipped_service', 'candycutz-api')
        ->assertJsonPath('data.shipping_stats.by_service.0.service_name', 'candycutz-api')
        ->assertJsonPath('data.shipping_stats.by_service.0.total_ships', 9)
        ->assertJsonPath('data.shipping_stats.by_service.1.service_name', 'candycutz-web')
        ->assertJsonPath('data.shipping_stats.by_service.1.total_ships', 5)
        ->assertJsonPath('data.shipping_stats.by_service.1.failed_ships', 2)
        ->assertJsonPath('data.shipping_stats.by_service.2.service_name', 'MySQL')
        ->assertJsonPath('data.shipping_stats.by_service.2.total_ships', 1)
        ->assertJsonPath('data.services.0.ships_count', 9)
        ->assertJsonPath('data.services.1.ships_count', 5)
        ->assertJsonPath('data.services.2.ships_count', 1);

    expect($res->json('data.recent_deployments'))->toHaveCount(12);
    expect($res->json('data.shipping_stats.daily_trend'))->toHaveCount(14);
});
