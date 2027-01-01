<?php

declare(strict_types=1);

namespace App\Domain\System\Services;

use App\Domain\Shared\Services\AuditLogger;
use App\Domain\Shared\Services\CircuitBreakerService;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class RailwayAnalyticsService
{
    /** @var array<string, array{sample_rate: int, hours: int}> */
    private const METRIC_RANGES = [
        '1h' => ['sample_rate' => 60, 'hours' => 1],
        '6h' => ['sample_rate' => 300, 'hours' => 6],
        '24h' => ['sample_rate' => 900, 'hours' => 24],
        '7d' => ['sample_rate' => 3600, 'hours' => 168],
    ];

    private const DEPLOYMENT_PAGE_SIZE = 100;

    private const MAX_DEPLOYMENT_HISTORY_PAGES = 5;

    private const RECENT_DEPLOYMENTS_LIMIT = 12;

    public function __construct(
        protected CircuitBreakerService $circuitBreaker
    ) {}

    /** @return array<string, mixed> */
    public function getOverview(bool $forceRefresh = false): array
    {
        $config = $this->resolveCredentials();
        $publicConfig = $this->publicConfig($config);
        $circuit = $this->circuitBreaker->getStatus('railway');

        if ($config['api_token'] === '' || $config['project_id'] === '') {
            return [
                'configured' => false,
                'connected' => false,
                'error' => null,
                'usage_notice' => null,
                'config' => $publicConfig,
                'project' => null,
                'environment' => null,
                'summary' => $this->emptySummary($config['monthly_budget_usd']),
                'usage' => $this->emptyUsage(),
                'services' => [],
                'volumes' => [],
                'service_usage' => [],
                'recent_deployments' => [],
                'shipping_stats' => $this->emptyShippingStats(),
                'circuit_breaker' => $circuit,
                'checked_at' => now()->toIso8601String(),
            ];
        }

        $cacheKey = $this->overviewCacheKey($config);
        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            $cached['circuit_breaker'] = $circuit;

            return $cached;
        }

        try {
            $payload = $this->circuitBreaker->attempt('railway', fn (): array => $this->fetchRemoteOverview($config));
            Cache::put($cacheKey, $payload, 45);

            return $payload;
        } catch (Throwable $e) {
            return [
                'configured' => true,
                'connected' => false,
                'error' => $this->sanitizeError($e->getMessage()),
                'usage_notice' => null,
                'config' => $publicConfig,
                'project' => null,
                'environment' => null,
                'summary' => $this->emptySummary($config['monthly_budget_usd']),
                'usage' => $this->emptyUsage(),
                'services' => [],
                'volumes' => [],
                'service_usage' => [],
                'recent_deployments' => [],
                'shipping_stats' => $this->emptyShippingStats(),
                'circuit_breaker' => $this->circuitBreaker->getStatus('railway'),
                'checked_at' => now()->toIso8601String(),
            ];
        }
    }

    /** @return array<string, mixed> */
    public function getMetrics(string $range = '24h', ?string $serviceId = null, bool $forceRefresh = false): array
    {
        if (! array_key_exists($range, self::METRIC_RANGES)) {
            throw new InvalidArgumentException('Unsupported metrics range.');
        }

        $cleanServiceId = $serviceId !== null ? trim($serviceId) : '';
        if ($cleanServiceId !== '') {
            $this->assertValidIdentifier($cleanServiceId, 'service ID');
        }

        $config = $this->resolveCredentials();
        if ($config['api_token'] === '' || $config['project_id'] === '') {
            return [
                'configured' => false,
                'range' => $range,
                'service_id' => $cleanServiceId !== '' ? $cleanServiceId : null,
                'series' => $this->emptyMetricSeries(),
                'checked_at' => now()->toIso8601String(),
            ];
        }

        $cacheKey = 'railway:metrics:'.md5($config['project_id'].'|'.$config['environment_id'].'|'.$range.'|'.$cleanServiceId);
        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $window = self::METRIC_RANGES[$range];
        $startDate = now()->subHours($window['hours'])->toIso8601String();
        $variables = [
            'projectId' => $config['project_id'],
            'startDate' => $startDate,
            'sampleRateSeconds' => $window['sample_rate'],
        ];
        if ($config['environment_id'] !== '') {
            $variables['environmentId'] = $config['environment_id'];
        }
        if ($cleanServiceId !== '') {
            $variables['serviceId'] = $cleanServiceId;
        }

        $query = <<<'GQL'
query ServiceMetrics(
  $projectId: String!
  $environmentId: String
  $serviceId: String
  $startDate: DateTime!
  $sampleRateSeconds: Int
) {
  metrics(
    projectId: $projectId
    environmentId: $environmentId
    serviceId: $serviceId
    startDate: $startDate
    sampleRateSeconds: $sampleRateSeconds
    measurements: [CPU_USAGE, MEMORY_USAGE_GB, NETWORK_TX_GB]
  ) {
    measurement
    values {
      ts
      value
    }
  }
}
GQL;

        $data = $this->circuitBreaker->attempt('railway', fn (): array => $this->graphql($config, $query, $variables));
        $payload = [
            'configured' => true,
            'range' => $range,
            'service_id' => $cleanServiceId !== '' ? $cleanServiceId : null,
            'series' => $this->normalizeMetricSeries((array) ($data['metrics'] ?? [])),
            'checked_at' => now()->toIso8601String(),
        ];

        Cache::put($cacheKey, $payload, 60);

        return $payload;
    }

    /** @return array<string, mixed> */
    public function getDeploymentLogs(string $deploymentId, string $type = 'runtime', int $limit = 120): array
    {
        $this->assertValidIdentifier($deploymentId, 'deployment ID');

        $config = $this->resolveCredentials();
        if ($config['api_token'] === '') {
            throw new RuntimeException('Railway API token is not configured.');
        }

        $cleanType = $type === 'build' ? 'build' : 'runtime';
        $clampedLimit = max(10, min(300, $limit));
        $field = $cleanType === 'build' ? 'buildLogs' : 'deploymentLogs';

        $query = "query GetLogs(\$deploymentId: String!, \$limit: Int) { {$field}(deploymentId: \$deploymentId, limit: \$limit) { timestamp severity message } }";
        $data = $this->circuitBreaker->attempt('railway', fn (): array => $this->graphql($config, $query, [
            'deploymentId' => $deploymentId,
            'limit' => $clampedLimit,
        ]));

        $rawLogs = is_array($data[$field] ?? null) ? $data[$field] : [];
        $logs = [];
        foreach ($rawLogs as $row) {
            if (is_array($row)) {
                $logs[] = [
                    'timestamp' => (string) ($row['timestamp'] ?? ''),
                    'severity' => strtolower((string) ($row['severity'] ?? 'info')),
                    'message' => (string) ($row['message'] ?? ''),
                ];
            } elseif (is_string($row)) {
                $logs[] = ['timestamp' => '', 'severity' => 'info', 'message' => $row];
            }
        }

        return [
            'deployment_id' => $deploymentId,
            'type' => $cleanType,
            'count' => count($logs),
            'logs' => $logs,
        ];
    }

    /** @return array<string, mixed> */
    public function restartDeployment(string $deploymentId): array
    {
        $this->assertValidIdentifier($deploymentId, 'deployment ID');

        $config = $this->resolveCredentials();
        if ($config['api_token'] === '') {
            throw new RuntimeException('Railway API token is not configured.');
        }

        $mutation = 'mutation RestartDeployment($id: String!) { deploymentRestart(id: $id) }';
        $data = $this->circuitBreaker->attempt('railway', fn (): array => $this->graphql($config, $mutation, [
            'id' => $deploymentId,
        ]));

        Cache::forget($this->overviewCacheKey($config));
        AuditLogger::log('super_admin.railway_deployment_restarted', 'Infrastructure', null, [], [
            'deployment_id' => $deploymentId,
        ]);

        return [
            'ok' => (bool) ($data['deploymentRestart'] ?? false),
            'deployment_id' => $deploymentId,
            'action' => 'restart',
        ];
    }

    /** @return array<string, mixed> */
    public function redeployService(string $serviceId): array
    {
        $this->assertValidIdentifier($serviceId, 'service ID');

        $config = $this->resolveCredentials();
        if ($config['api_token'] === '' || $config['project_id'] === '') {
            throw new RuntimeException('Railway API credentials are not configured.');
        }

        $environmentId = $config['environment_id'];
        if ($environmentId === '') {
            $overview = $this->getOverview(false);
            $environmentId = trim((string) ($overview['environment']['id'] ?? ''));
        }
        if ($environmentId === '') {
            throw new RuntimeException('Unable to resolve target Railway environment ID.');
        }

        $mutation = 'mutation RedeployService($environmentId: String!, $serviceId: String!) { serviceInstanceRedeploy(environmentId: $environmentId, serviceId: $serviceId) }';
        $data = $this->circuitBreaker->attempt('railway', fn (): array => $this->graphql($config, $mutation, [
            'environmentId' => $environmentId,
            'serviceId' => $serviceId,
        ]));

        Cache::forget($this->overviewCacheKey($config));
        AuditLogger::log('super_admin.railway_service_redeployed', 'Infrastructure', null, [], [
            'service_id' => $serviceId,
            'environment_id' => $environmentId,
        ]);

        return [
            'ok' => (bool) ($data['serviceInstanceRedeploy'] ?? false),
            'service_id' => $serviceId,
            'environment_id' => $environmentId,
            'action' => 'redeploy',
        ];
    }

    /** @return array<string, mixed> */
    public function probePublicServices(): array
    {
        $config = $this->resolveCredentials();
        $cacheKey = 'railway:probe:'.md5($config['project_id'].'|'.$config['environment_id']);
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $overview = $this->getOverview(false);
        $targets = [];

        foreach ((array) ($overview['services'] ?? []) as $svc) {
            if (! is_array($svc)) {
                continue;
            }
            $rawUrl = trim((string) ($svc['url'] ?? ''));
            if ($rawUrl === '') {
                continue;
            }

            $normalized = preg_match('#^https?://#i', $rawUrl) ? $rawUrl : 'https://'.$rawUrl;
            $host = strtolower((string) parse_url($normalized, PHP_URL_HOST));
            if ($host === '' || ! $this->isSafePublicHost($host)) {
                continue;
            }

            $svcName = (string) ($svc['name'] ?? 'Service');
            $suffix = str_contains(strtolower($svcName), 'api') ? '/api/v1/health' : '/';
            $targets[] = [
                'service_id' => (string) ($svc['id'] ?? ''),
                'service_name' => $svcName,
                'url' => 'https://'.$host.$suffix,
            ];
        }

        $probes = [];
        if ($targets !== []) {
            $poolStart = microtime(true);
            $responses = Http::pool(function (Pool $pool) use ($targets): void {
                foreach ($targets as $idx => $target) {
                    $pool->as((string) $idx)->timeout(4)->acceptJson()->get($target['url']);
                }
            });
            $fallbackMs = round((microtime(true) - $poolStart) * 1000, 1);

            foreach ($targets as $idx => $target) {
                $res = $responses[(string) $idx] ?? null;
                if ($res instanceof Response) {
                    $stats = $res->handlerStats();
                    $statSec = (float) ($stats['total_time'] ?? 0);
                    $latencyMs = $statSec > 0 ? round($statSec * 1000, 1) : $fallbackMs;
                    $probes[] = [
                        'service_id' => $target['service_id'],
                        'service_name' => $target['service_name'],
                        'url' => $target['url'],
                        'ok' => $res->successful(),
                        'status_code' => $res->status(),
                        'latency_ms' => $latencyMs,
                        'error' => $res->successful() ? null : ('HTTP '.$res->status()),
                    ];
                } elseif ($res instanceof Throwable) {
                    $probes[] = [
                        'service_id' => $target['service_id'],
                        'service_name' => $target['service_name'],
                        'url' => $target['url'],
                        'ok' => false,
                        'status_code' => null,
                        'latency_ms' => $fallbackMs,
                        'error' => $this->sanitizeError($res->getMessage()),
                    ];
                }
            }
        }

        $payload = [
            'probes' => $probes,
            'checked_at' => now()->toIso8601String(),
        ];

        Cache::put($cacheKey, $payload, 15);

        return $payload;
    }

    /** @return array<string, mixed> */
    public function testConnection(): array
    {
        $config = $this->resolveCredentials();
        if ($config['api_token'] === '' || $config['project_id'] === '') {
            return [
                'ok' => false,
                'latency_ms' => 0.0,
                'account' => null,
                'project' => null,
                'message' => 'Set both a Railway API token and Project ID first.',
            ];
        }

        $start = microtime(true);
        $account = null;
        $project = null;

        try {
            $projectData = $this->graphql($config, 'query TestProject($id: String!) { project(id: $id) { id name } }', [
                'id' => $config['project_id'],
            ]);
            if (is_array($projectData['project'] ?? null)) {
                $project = [
                    'id' => (string) ($projectData['project']['id'] ?? ''),
                    'name' => (string) ($projectData['project']['name'] ?? 'Railway Project'),
                ];
            }

            try {
                $meData = $this->graphql($config, 'query { me { id name email } }');
                if (is_array($meData['me'] ?? null)) {
                    $account = [
                        'id' => (string) ($meData['me']['id'] ?? ''),
                        'name' => (string) ($meData['me']['name'] ?? ''),
                        'email' => (string) ($meData['me']['email'] ?? ''),
                    ];
                }
            } catch (Throwable) {
                // Project-scoped tokens may not authorize `me`; project verification still succeeds.
            }

            return [
                'ok' => $project !== null,
                'latency_ms' => round((microtime(true) - $start) * 1000, 1),
                'account' => $account,
                'project' => $project,
                'message' => $project !== null
                    ? 'Connected to Railway project '.($project['name'] ?: $project['id']).'.'
                    : 'Project not found or not accessible with this token.',
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'latency_ms' => round((microtime(true) - $start) * 1000, 1),
                'account' => null,
                'project' => null,
                'message' => $this->sanitizeError($e->getMessage()),
            ];
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function saveConfiguration(array $data): array
    {
        $prev = $this->resolveCredentials();
        $oldCacheKey = 'railway:overview:'.md5($prev['project_id'].'|'.$prev['environment_id']);

        if (isset($data['api_token']) && trim((string) $data['api_token']) !== '') {
            Setting::updateOrCreate(
                ['key' => 'railway_api_token'],
                ['value' => trim((string) $data['api_token']), 'group' => 'infrastructure']
            );
        }

        Setting::updateOrCreate(
            ['key' => 'railway_project_id'],
            ['value' => trim((string) $data['project_id']), 'group' => 'infrastructure']
        );

        Setting::updateOrCreate(
            ['key' => 'railway_environment_id'],
            ['value' => trim((string) ($data['environment_id'] ?? '')), 'group' => 'infrastructure']
        );

        if (array_key_exists('monthly_budget_usd', $data) && $data['monthly_budget_usd'] !== null && $data['monthly_budget_usd'] !== '') {
            Setting::updateOrCreate(
                ['key' => 'railway_monthly_budget_usd'],
                ['value' => (string) ((float) $data['monthly_budget_usd']), 'group' => 'infrastructure']
            );
        }

        Cache::forget($oldCacheKey);
        $next = $this->resolveCredentials();
        Cache::forget('railway:overview:'.md5($next['project_id'].'|'.$next['environment_id']));

        AuditLogger::log('super_admin.railway_config_updated', 'Infrastructure', null, [], [
            'project_id' => $next['project_id'],
            'environment_id' => $next['environment_id'] ?: null,
            'monthly_budget_usd' => $next['monthly_budget_usd'],
            'token_updated' => isset($data['api_token']) && trim((string) $data['api_token']) !== '',
        ]);

        return $this->publicConfig($next);
    }

    /**
     * @param  array{api_token: string, project_id: string, environment_id: string, monthly_budget_usd: float, endpoint: string}  $config
     * @return array<string, mixed>
     */
    protected function fetchRemoteOverview(array $config): array
    {
        $projectQuery = <<<'GQL'
query ProjectOverview($projectId: String!, $deploymentsLimit: Int) {
  project(id: $projectId) {
    id
    name
    createdAt
    environments {
      edges {
        node {
          id
          name
          serviceInstances {
            edges {
              node {
                id
                serviceId
                serviceName
                latestDeployment {
                  id
                  status
                  createdAt
                  staticUrl
                  meta
                }
              }
            }
          }
          volumeInstances {
            edges {
              node {
                id
                currentSizeMB
                sizeMB
                mountPath
                state
                serviceId
                region
                deletedAt
                volume {
                  id
                  name
                }
              }
            }
          }
        }
      }
    }
  }
  deployments(input: { projectId: $projectId }, first: $deploymentsLimit) {
    edges {
      node {
        id
        status
        createdAt
        staticUrl
        service {
          id
          name
        }
      }
    }
    pageInfo {
      hasNextPage
      endCursor
    }
  }
}
GQL;

        $data = $this->graphql($config, $projectQuery, [
            'projectId' => $config['project_id'],
            'deploymentsLimit' => self::DEPLOYMENT_PAGE_SIZE,
        ]);

        $project = is_array($data['project'] ?? null) ? $data['project'] : [];
        $envEdges = is_array($project['environments']['edges'] ?? null) ? $project['environments']['edges'] : [];
        $targetEnv = $this->pickEnvironment($envEdges, $config['environment_id']);

        $services = [];
        $instanceEdges = is_array($targetEnv['serviceInstances']['edges'] ?? null) ? $targetEnv['serviceInstances']['edges'] : [];
        foreach ($instanceEdges as $edge) {
            $node = is_array($edge['node'] ?? null) ? $edge['node'] : [];
            $latest = is_array($node['latestDeployment'] ?? null) ? $node['latestDeployment'] : [];
            $meta = is_array($latest['meta'] ?? null) ? $latest['meta'] : [];

            $services[] = [
                'id' => (string) ($node['serviceId'] ?? $node['id'] ?? ''),
                'name' => (string) ($node['serviceName'] ?? 'Service'),
                'status' => strtoupper((string) ($latest['status'] ?? 'UNKNOWN')),
                'latest_deployment_id' => $latest['id'] ?? null,
                'deployed_at' => $latest['createdAt'] ?? null,
                'url' => $latest['staticUrl'] ?? null,
                'commit_message' => isset($meta['commitMessage']) ? (string) $meta['commitMessage'] : null,
                'commit_hash' => isset($meta['commitHash']) ? substr((string) $meta['commitHash'], 0, 7) : null,
            ];
        }

        $serviceNamesById = [];
        foreach ($services as $svc) {
            if ($svc['id'] !== '') {
                $serviceNamesById[$svc['id']] = $svc['name'];
            }
        }

        $volumes = $this->normalizeVolumes($targetEnv, $serviceNamesById);

        $allDeployments = [];
        $seenDeploymentIds = [];
        $appendDeployments = static function (array $edges) use (&$allDeployments, &$seenDeploymentIds): void {
            foreach ($edges as $edge) {
                $node = is_array($edge['node'] ?? null) ? $edge['node'] : [];
                $depId = (string) ($node['id'] ?? '');
                if ($depId !== '' && isset($seenDeploymentIds[$depId])) {
                    continue;
                }
                if ($depId !== '') {
                    $seenDeploymentIds[$depId] = true;
                }
                $svc = is_array($node['service'] ?? null) ? $node['service'] : [];
                $allDeployments[] = [
                    'id' => $depId,
                    'service_id' => isset($svc['id']) ? (string) $svc['id'] : null,
                    'service_name' => (string) ($svc['name'] ?? 'Service'),
                    'status' => strtoupper((string) ($node['status'] ?? 'UNKNOWN')),
                    'created_at' => $node['createdAt'] ?? null,
                    'static_url' => $node['staticUrl'] ?? null,
                ];
            }
        };

        $depConnection = is_array($data['deployments'] ?? null) ? $data['deployments'] : [];
        $appendDeployments(is_array($depConnection['edges'] ?? null) ? $depConnection['edges'] : []);

        $pageInfo = is_array($depConnection['pageInfo'] ?? null) ? $depConnection['pageInfo'] : [];
        $hasNextPage = (bool) ($pageInfo['hasNextPage'] ?? false);
        $cursor = isset($pageInfo['endCursor']) ? (string) $pageInfo['endCursor'] : '';

        if ($hasNextPage && $cursor !== '') {
            $historyPageQuery = <<<'GQL'
query DeploymentHistoryPage($projectId: String!, $first: Int!, $after: String!) {
  deployments(input: { projectId: $projectId }, first: $first, after: $after) {
    edges {
      node {
        id
        status
        createdAt
        service {
          id
          name
        }
      }
    }
    pageInfo {
      hasNextPage
      endCursor
    }
  }
}
GQL;
            for ($page = 2; $page <= self::MAX_DEPLOYMENT_HISTORY_PAGES && $hasNextPage && $cursor !== ''; $page++) {
                try {
                    $nextData = $this->graphql($config, $historyPageQuery, [
                        'projectId' => $config['project_id'],
                        'first' => self::DEPLOYMENT_PAGE_SIZE,
                        'after' => $cursor,
                    ]);
                    $nextConn = is_array($nextData['deployments'] ?? null) ? $nextData['deployments'] : [];
                    $appendDeployments(is_array($nextConn['edges'] ?? null) ? $nextConn['edges'] : []);
                    $nextPageInfo = is_array($nextConn['pageInfo'] ?? null) ? $nextConn['pageInfo'] : [];
                    $hasNextPage = (bool) ($nextPageInfo['hasNextPage'] ?? false);
                    $cursor = isset($nextPageInfo['endCursor']) ? (string) $nextPageInfo['endCursor'] : '';
                } catch (Throwable) {
                    $hasNextPage = true;
                    break;
                }
            }
        }

        $deployments = array_slice($allDeployments, 0, self::RECENT_DEPLOYMENTS_LIMIT);
        $shippingStats = $this->buildShippingStats($allDeployments, $services, $hasNextPage);

        $usage = $this->emptyUsage();
        $serviceUsage = [];
        $usageNotice = null;
        try {
            $usageQuery = <<<'GQL'
query ProjectUsage($projectId: String!) {
  usage(projectId: $projectId, measurements: [CPU_USAGE, MEMORY_USAGE_GB, NETWORK_TX_GB, DISK_USAGE_GB]) {
    measurement
    value
  }
  estimatedUsage(projectId: $projectId, measurements: [CPU_USAGE, MEMORY_USAGE_GB, NETWORK_TX_GB, DISK_USAGE_GB]) {
    measurement
    estimatedValue
  }
  serviceUsage: usage(
    projectId: $projectId,
    measurements: [CPU_USAGE, MEMORY_USAGE_GB, NETWORK_TX_GB, DISK_USAGE_GB],
    groupBy: [SERVICE_ID]
  ) {
    measurement
    value
    tags {
      serviceId
    }
  }
}
GQL;
            $usageData = $this->graphql($config, $usageQuery, ['projectId' => $config['project_id']]);
            $usage = $this->normalizeUsage($usageData);
            $serviceUsage = $this->normalizeServiceUsage(
                (array) ($usageData['serviceUsage'] ?? []),
                $services
            );
        } catch (Throwable $e) {
            $usageNotice = 'Usage/billing breakdown is unavailable for this token scope ('.$this->sanitizeError($e->getMessage()).').';
        }

        $serviceShipsById = [];
        $serviceShipsByName = [];
        foreach ($shippingStats['by_service'] as $shipEntry) {
            if (! empty($shipEntry['service_id'])) {
                $serviceShipsById[(string) $shipEntry['service_id']] = (int) $shipEntry['total_ships'];
            }
            $nameKey = strtolower(trim((string) ($shipEntry['service_name'] ?? '')));
            if ($nameKey !== '') {
                $serviceShipsByName[$nameKey] = (int) $shipEntry['total_ships'];
            }
        }

        $serviceUsageById = [];
        foreach ($serviceUsage as $entry) {
            if ($entry['service_id'] !== '') {
                $serviceUsageById[$entry['service_id']] = $entry;
            }
        }
        foreach ($services as &$svc) {
            $svc['usage'] = $serviceUsageById[$svc['id']] ?? null;
            $svcNameKey = strtolower(trim((string) ($svc['name'] ?? '')));
            $svc['ships_count'] = $serviceShipsById[$svc['id']] ?? ($serviceShipsByName[$svcNameKey] ?? 0);
        }
        unset($svc);

        $healthy = count(array_filter($services, fn (array $s): bool => $s['status'] === 'SUCCESS'));
        $deploying = count(array_filter($services, fn (array $s): bool => in_array($s['status'], ['BUILDING', 'DEPLOYING', 'INITIALIZING', 'WAITING', 'QUEUED'], true)));
        $failed = count(array_filter($services, fn (array $s): bool => in_array($s['status'], ['FAILED', 'CRASHED', 'REMOVED'], true)));

        $budget = max(0.01, $config['monthly_budget_usd']);
        $spendBasis = max($usage['current_spend_usd'], $usage['estimated_monthly_usd']);
        $budgetPercent = round(($spendBasis / $budget) * 100, 1);
        $quotaStatus = $budgetPercent >= 90 ? 'critical' : ($budgetPercent >= 75 ? 'warning' : 'healthy');

        $daysUntilCap = null;
        if ($usage['current_spend_usd'] >= $budget) {
            $daysUntilCap = 0;
        } elseif ($usage['estimated_monthly_usd'] > $budget) {
            $dailyBurn = $usage['estimated_monthly_usd'] / 30.0;
            $daysUntilCap = $dailyBurn > 0 ? (int) max(0, floor(($budget - $usage['current_spend_usd']) / $dailyBurn)) : null;
        }

        return [
            'configured' => true,
            'connected' => true,
            'error' => null,
            'usage_notice' => $usageNotice,
            'config' => $this->publicConfig($config),
            'project' => [
                'id' => (string) ($project['id'] ?? $config['project_id']),
                'name' => (string) ($project['name'] ?? 'CandyCutz Project'),
                'created_at' => $project['createdAt'] ?? null,
            ],
            'environment' => $targetEnv ? [
                'id' => (string) ($targetEnv['id'] ?? ''),
                'name' => (string) ($targetEnv['name'] ?? 'production'),
            ] : null,
            'summary' => [
                'total_services' => count($services),
                'healthy_services' => $healthy,
                'deploying_services' => $deploying,
                'failed_services' => $failed,
                'current_spend_usd' => $usage['current_spend_usd'],
                'estimated_monthly_usd' => $usage['estimated_monthly_usd'],
                'monthly_budget_usd' => $config['monthly_budget_usd'],
                'budget_used_percent' => $budgetPercent,
                'quota_status' => $quotaStatus,
                'days_until_budget_cap' => $daysUntilCap,
                'total_ships' => $shippingStats['total_ships'],
                'ships_has_more' => $shippingStats['has_more'],
                'ships_today' => $shippingStats['today_ships'],
                'ships_7d' => $shippingStats['last_7d_ships'],
                'ships_30d' => $shippingStats['last_30d_ships'],
            ],
            'usage' => $usage,
            'services' => $services,
            'volumes' => $volumes,
            'service_usage' => $serviceUsage,
            'recent_deployments' => $deployments,
            'shipping_stats' => $shippingStats,
            'circuit_breaker' => $this->circuitBreaker->getStatus('railway'),
            'checked_at' => now()->toIso8601String(),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $envEdges
     * @return array<string, mixed>|null
     */
    protected function pickEnvironment(array $envEdges, string $preferredId): ?array
    {
        $nodes = array_values(array_filter(array_map(
            fn (mixed $edge): ?array => is_array($edge) && is_array($edge['node'] ?? null) ? $edge['node'] : null,
            $envEdges
        )));

        if ($preferredId !== '') {
            foreach ($nodes as $node) {
                if (($node['id'] ?? '') === $preferredId) {
                    return $node;
                }
            }
        }

        foreach ($nodes as $node) {
            if (strtolower((string) ($node['name'] ?? '')) === 'production') {
                return $node;
            }
        }

        return $nodes[0] ?? null;
    }

    /**
     * @param  array{api_token: string, project_id: string, environment_id: string, monthly_budget_usd: float, endpoint: string}  $config
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>
     */
    protected function graphql(array $config, string $query, array $variables = []): array
    {
        $response = Http::timeout(10)
            ->withToken($config['api_token'])
            ->acceptJson()
            ->post($config['endpoint'], [
                'query' => $query,
                'variables' => $variables,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Railway API returned HTTP '.$response->status().'.');
        }

        $json = $response->json();
        if (! is_array($json)) {
            throw new RuntimeException('Invalid Railway GraphQL response.');
        }

        if (! empty($json['errors']) && is_array($json['errors'])) {
            $firstError = is_array($json['errors'][0] ?? null) ? ($json['errors'][0]['message'] ?? 'GraphQL query failed.') : 'GraphQL query failed.';
            throw new RuntimeException((string) $firstError);
        }

        return is_array($json['data'] ?? null) ? $json['data'] : [];
    }

    /**
     * @param  array<string, mixed>  $usageData
     * @return array{cpu_vcpu_min: float, memory_gb_min: float, network_tx_gb: float, disk_gb_min: float, current_spend_usd: float, estimated_monthly_usd: float}
     */
    protected function normalizeUsage(array $usageData): array
    {
        $out = $this->emptyUsage();

        foreach ((array) ($usageData['usage'] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $metric = strtoupper((string) ($row['measurement'] ?? ''));
            $val = (float) ($row['value'] ?? 0);
            match ($metric) {
                'CPU_USAGE' => $out['cpu_vcpu_min'] = round($val, 2),
                'MEMORY_USAGE_GB' => $out['memory_gb_min'] = round($val, 2),
                'NETWORK_TX_GB' => $out['network_tx_gb'] = round($val, 3),
                'DISK_USAGE_GB' => $out['disk_gb_min'] = round($val, 2),
                default => null,
            };
        }

        // Convert raw Railway metered units using standard published Railway rates when direct USD totals are absent
        $computedCurrent = $this->computeSpendUsd(
            $out['cpu_vcpu_min'],
            $out['memory_gb_min'],
            $out['network_tx_gb'],
            $out['disk_gb_min']
        );
        $out['current_spend_usd'] = round($computedCurrent, 2);

        $estCpu = 0.0;
        $estMem = 0.0;
        $estNet = 0.0;
        $estDisk = 0.0;
        foreach ((array) ($usageData['estimatedUsage'] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $metric = strtoupper((string) ($row['measurement'] ?? ''));
            $val = (float) ($row['estimatedValue'] ?? 0);
            match ($metric) {
                'CPU_USAGE' => $estCpu = $val,
                'MEMORY_USAGE_GB' => $estMem = $val,
                'NETWORK_TX_GB' => $estNet = $val,
                'DISK_USAGE_GB' => $estDisk = $val,
                default => null,
            };
        }

        $computedEst = $this->computeSpendUsd($estCpu, $estMem, $estNet, $estDisk);
        $out['estimated_monthly_usd'] = round(max($computedCurrent, $computedEst), 2);

        return $out;
    }

    /**
     * @param  array<string, mixed>|null  $targetEnv
     * @param  array<string, string>  $serviceNamesById
     * @return array<int, array<string, mixed>>
     */
    protected function normalizeVolumes(?array $targetEnv, array $serviceNamesById): array
    {
        $volumes = [];
        $edges = is_array($targetEnv['volumeInstances']['edges'] ?? null) ? $targetEnv['volumeInstances']['edges'] : [];

        foreach ($edges as $edge) {
            $node = is_array($edge['node'] ?? null) ? $edge['node'] : [];
            if (! empty($node['deletedAt'])) {
                continue;
            }
            $vol = is_array($node['volume'] ?? null) ? $node['volume'] : [];
            $serviceId = isset($node['serviceId']) ? (string) $node['serviceId'] : '';
            $usedMb = round((float) ($node['currentSizeMB'] ?? 0), 2);
            $sizeMb = max(0, (int) ($node['sizeMB'] ?? 0));
            $pct = $sizeMb > 0 ? round(($usedMb / $sizeMb) * 100, 1) : 0.0;

            $volumes[] = [
                'id' => (string) ($node['id'] ?? ($vol['id'] ?? '')),
                'name' => (string) ($vol['name'] ?? 'Volume'),
                'mount_path' => (string) ($node['mountPath'] ?? '/'),
                'service_id' => $serviceId !== '' ? $serviceId : null,
                'service_name' => $serviceId !== '' ? ($serviceNamesById[$serviceId] ?? 'Service') : null,
                'used_mb' => $usedMb,
                'size_mb' => $sizeMb,
                'used_percent' => $pct,
                'status' => $pct >= 90 ? 'critical' : ($pct >= 75 ? 'warning' : 'healthy'),
                'state' => strtoupper((string) ($node['state'] ?? 'UNKNOWN')),
                'region' => isset($node['region']) ? (string) $node['region'] : null,
            ];
        }

        return $volumes;
    }

    /**
     * @param  array<int, mixed>  $rows
     * @param  array<int, array<string, mixed>>  $services
     * @return array<int, array<string, mixed>>
     */
    protected function normalizeServiceUsage(array $rows, array $services): array
    {
        $buckets = [];
        foreach ($services as $svc) {
            $sid = (string) ($svc['id'] ?? '');
            if ($sid === '') {
                continue;
            }
            $buckets[$sid] = [
                'service_id' => $sid,
                'service_name' => (string) ($svc['name'] ?? 'Service'),
                'cpu_vcpu_min' => 0.0,
                'memory_gb_min' => 0.0,
                'network_tx_gb' => 0.0,
                'disk_gb_min' => 0.0,
                'current_spend_usd' => 0.0,
                'share_percent' => 0.0,
            ];
        }

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $tags = is_array($row['tags'] ?? null) ? $row['tags'] : [];
            $sid = trim((string) ($tags['serviceId'] ?? ''));
            if ($sid === '') {
                continue;
            }
            if (! isset($buckets[$sid])) {
                $buckets[$sid] = [
                    'service_id' => $sid,
                    'service_name' => 'Service',
                    'cpu_vcpu_min' => 0.0,
                    'memory_gb_min' => 0.0,
                    'network_tx_gb' => 0.0,
                    'disk_gb_min' => 0.0,
                    'current_spend_usd' => 0.0,
                    'share_percent' => 0.0,
                ];
            }

            $metric = strtoupper((string) ($row['measurement'] ?? ''));
            $val = (float) ($row['value'] ?? 0);
            match ($metric) {
                'CPU_USAGE' => $buckets[$sid]['cpu_vcpu_min'] += $val,
                'MEMORY_USAGE_GB' => $buckets[$sid]['memory_gb_min'] += $val,
                'NETWORK_TX_GB' => $buckets[$sid]['network_tx_gb'] += $val,
                'DISK_USAGE_GB' => $buckets[$sid]['disk_gb_min'] += $val,
                default => null,
            };
        }

        $totalSpend = 0.0;
        foreach ($buckets as &$item) {
            $item['cpu_vcpu_min'] = round($item['cpu_vcpu_min'], 2);
            $item['memory_gb_min'] = round($item['memory_gb_min'], 2);
            $item['network_tx_gb'] = round($item['network_tx_gb'], 3);
            $item['disk_gb_min'] = round($item['disk_gb_min'], 2);
            $spend = $this->computeSpendUsd(
                $item['cpu_vcpu_min'],
                $item['memory_gb_min'],
                $item['network_tx_gb'],
                $item['disk_gb_min']
            );
            $item['current_spend_usd'] = round($spend, 2);
            $totalSpend += $spend;
        }
        unset($item);

        $list = array_values($buckets);
        foreach ($list as &$item) {
            $item['share_percent'] = $totalSpend > 0
                ? round(($item['current_spend_usd'] / $totalSpend) * 100, 1)
                : 0.0;
        }
        unset($item);

        usort($list, fn (array $a, array $b): int => $b['current_spend_usd'] <=> $a['current_spend_usd']);

        return $list;
    }

    /**
     * @param  array<int, mixed>  $results
     * @return array<string, array<string, mixed>>
     */
    protected function normalizeMetricSeries(array $results): array
    {
        $series = $this->emptyMetricSeries();
        $keyMap = [
            'CPU_USAGE' => 'cpu',
            'MEMORY_USAGE_GB' => 'memory',
            'NETWORK_TX_GB' => 'network_tx',
        ];
        $aggregated = ['cpu' => [], 'memory' => [], 'network_tx' => []];

        foreach ($results as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $measurement = strtoupper((string) ($entry['measurement'] ?? ''));
            $key = $keyMap[$measurement] ?? null;
            if ($key === null) {
                continue;
            }
            foreach ((array) ($entry['values'] ?? []) as $sample) {
                if (! is_array($sample)) {
                    continue;
                }
                $ts = (int) ($sample['ts'] ?? 0);
                $val = (float) ($sample['value'] ?? 0);
                if ($ts <= 0) {
                    continue;
                }
                $aggregated[$key][$ts] = ($aggregated[$key][$ts] ?? 0.0) + $val;
            }
        }

        foreach ($aggregated as $key => $byTs) {
            ksort($byTs);
            $points = [];
            foreach ($byTs as $ts => $val) {
                $points[] = ['ts' => $ts, 'value' => round($val, 4)];
            }
            if (count($points) > 120) {
                $points = array_slice($points, -120);
            }
            if ($points !== []) {
                $vals = array_column($points, 'value');
                $series[$key]['current'] = round((float) end($vals), 4);
                $series[$key]['peak'] = round((float) max($vals), 4);
                $series[$key]['avg'] = round(array_sum($vals) / count($vals), 4);
                $series[$key]['points'] = $points;
            }
        }

        return $series;
    }

    /** @return array<string, array<string, mixed>> */
    protected function emptyMetricSeries(): array
    {
        return [
            'cpu' => ['unit' => 'vCPU', 'current' => 0.0, 'peak' => 0.0, 'avg' => 0.0, 'points' => []],
            'memory' => ['unit' => 'GB', 'current' => 0.0, 'peak' => 0.0, 'avg' => 0.0, 'points' => []],
            'network_tx' => ['unit' => 'GB', 'current' => 0.0, 'peak' => 0.0, 'avg' => 0.0, 'points' => []],
        ];
    }

    protected function computeSpendUsd(float $cpu, float $mem, float $net, float $disk): float
    {
        return ($cpu * 0.000463) + ($mem * 0.000231) + ($net * 0.05) + ($disk * 0.00000347);
    }

    protected function assertValidIdentifier(string $id, string $label): void
    {
        if (! preg_match('/^[a-zA-Z0-9_-]{8,80}$/', $id)) {
            throw new InvalidArgumentException("Invalid Railway {$label}.");
        }
    }

    /** @param array{project_id: string, environment_id: string} $config */
    protected function overviewCacheKey(array $config): string
    {
        return 'railway:overview:'.md5($config['project_id'].'|'.$config['environment_id']);
    }

    protected function isSafePublicHost(string $host): bool
    {
        if (! preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/i', $host)) {
            return false;
        }
        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true) || str_ends_with($host, '.internal')) {
            return false;
        }
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return false;
        }

        return true;
    }

    /** @return array{api_token: string, project_id: string, environment_id: string, monthly_budget_usd: float, endpoint: string} */
    protected function resolveCredentials(): array
    {
        $rows = Setting::query()
            ->whereIn('key', [
                'railway_api_token',
                'railway_project_id',
                'railway_environment_id',
                'railway_monthly_budget_usd',
            ])
            ->get()
            ->keyBy('key');

        $token = trim((string) (($rows->get('railway_api_token')?->value) ?: config('services.railway.api_token', '')));
        $projectId = trim((string) (($rows->get('railway_project_id')?->value) ?: config('services.railway.project_id', '')));
        $envId = trim((string) (($rows->get('railway_environment_id')?->value) ?: config('services.railway.environment_id', '')));
        $budget = (float) (($rows->get('railway_monthly_budget_usd')?->value) ?: config('services.railway.monthly_budget_usd', 5.0));

        return [
            'api_token' => $token,
            'project_id' => $projectId,
            'environment_id' => $envId,
            'monthly_budget_usd' => $budget > 0 ? $budget : 5.0,
            'endpoint' => (string) config('services.railway.endpoint', 'https://backboard.railway.com/graphql/v2'),
        ];
    }

    /**
     * @param  array{api_token: string, project_id: string, environment_id: string, monthly_budget_usd: float, endpoint: string}  $config
     * @return array<string, mixed>
     */
    protected function publicConfig(array $config): array
    {
        $token = $config['api_token'];

        return [
            'token_configured' => $token !== '',
            'token_hint' => $token !== '' ? '****'.substr($token, -4) : null,
            'project_id' => $config['project_id'],
            'environment_id' => $config['environment_id'],
            'monthly_budget_usd' => $config['monthly_budget_usd'],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $deployments
     * @param  array<int, array<string, mixed>>  $services
     * @return array<string, mixed>
     */
    protected function buildShippingStats(array $deployments, array $services, bool $hasMore): array
    {
        $now = now();
        $todayStart = $now->copy()->startOfDay();
        $sevenDaysAgo = $now->copy()->subDays(7);
        $thirtyDaysAgo = $now->copy()->subDays(30);
        $monthStart = $now->copy()->startOfMonth();

        // Build 14 consecutive daily buckets ending today
        $trendBuckets = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = $now->copy()->subDays($i)->startOfDay();
            $key = $day->format('Y-m-d');
            $trendBuckets[$key] = [
                'date' => $key,
                'label' => $day->format('M j'),
                'total' => 0,
                'failed' => 0,
            ];
        }

        // Seed per-service buckets from active environment services so 0-ship services still appear
        $byService = [];
        $serviceIndexByName = [];
        foreach ($services as $svc) {
            $sid = trim((string) ($svc['id'] ?? ''));
            $sname = trim((string) ($svc['name'] ?? 'Service'));
            $bucketKey = $sid !== '' ? $sid : 'name:'.strtolower($sname);
            $byService[$bucketKey] = [
                'service_id' => $sid !== '' ? $sid : null,
                'service_name' => $sname,
                'total_ships' => 0,
                'completed_ships' => 0,
                'failed_ships' => 0,
                'last_7d_ships' => 0,
                'last_30d_ships' => 0,
                'share_percent' => 0.0,
                'last_shipped_at' => null,
            ];
            if ($sname !== '') {
                $serviceIndexByName[strtolower($sname)] = $bucketKey;
            }
        }

        $totalShips = count($deployments);
        $todayShips = 0;
        $last7dShips = 0;
        $last30dShips = 0;
        $thisMonthShips = 0;
        $liveShips = 0;
        $supersededShips = 0;
        $failedShips = 0;
        $inProgressShips = 0;
        $lastShippedAt = null;
        $lastShippedService = null;
        $firstShippedAt = null;

        foreach ($deployments as $idx => $dep) {
            $status = strtoupper((string) ($dep['status'] ?? 'UNKNOWN'));
            $createdAt = $dep['created_at'] ?? null;
            $svcName = trim((string) ($dep['service_name'] ?? 'Service'));
            $svcId = trim((string) ($dep['service_id'] ?? ''));

            if ($idx === 0) {
                $lastShippedAt = is_string($createdAt) && $createdAt !== '' ? $createdAt : null;
                $lastShippedService = $svcName !== '' ? $svcName : null;
            }
            if ($idx === $totalShips - 1) {
                $firstShippedAt = is_string($createdAt) && $createdAt !== '' ? $createdAt : null;
            }

            $isLive = $status === 'SUCCESS';
            $isSuperseded = in_array($status, ['REMOVED', 'SLEEPING'], true);
            $isFailed = in_array($status, ['FAILED', 'CRASHED'], true);
            $isInProgress = in_array($status, ['BUILDING', 'DEPLOYING', 'INITIALIZING', 'WAITING', 'QUEUED'], true);

            if ($isLive) {
                $liveShips++;
            } elseif ($isSuperseded) {
                $supersededShips++;
            } elseif ($isFailed) {
                $failedShips++;
            } elseif ($isInProgress) {
                $inProgressShips++;
            }

            $isToday = false;
            $is7d = false;
            $is30d = false;
            if (is_string($createdAt) && $createdAt !== '') {
                try {
                    $dt = Carbon::parse($createdAt)->setTimezone($now->timezone);
                    if ($dt->greaterThanOrEqualTo($todayStart)) {
                        $todayShips++;
                        $isToday = true;
                    }
                    if ($dt->greaterThanOrEqualTo($sevenDaysAgo)) {
                        $last7dShips++;
                        $is7d = true;
                    }
                    if ($dt->greaterThanOrEqualTo($thirtyDaysAgo)) {
                        $last30dShips++;
                        $is30d = true;
                    }
                    if ($dt->greaterThanOrEqualTo($monthStart)) {
                        $thisMonthShips++;
                    }
                    $dayKey = $dt->format('Y-m-d');
                    if (isset($trendBuckets[$dayKey])) {
                        $trendBuckets[$dayKey]['total']++;
                        if ($isFailed) {
                            $trendBuckets[$dayKey]['failed']++;
                        }
                    }
                } catch (Throwable) {
                    // Ignore unparseable timestamp
                }
            }
            unset($isToday);

            // Resolve service bucket (prefer service_id, fall back to service_name match)
            $nameKey = strtolower($svcName);
            $bucketKey = null;
            if ($svcId !== '' && isset($byService[$svcId])) {
                $bucketKey = $svcId;
            } elseif ($nameKey !== '' && isset($serviceIndexByName[$nameKey])) {
                $bucketKey = $serviceIndexByName[$nameKey];
            } else {
                $bucketKey = $svcId !== '' ? $svcId : 'name:'.($nameKey !== '' ? $nameKey : 'service');
                if (! isset($byService[$bucketKey])) {
                    $byService[$bucketKey] = [
                        'service_id' => $svcId !== '' ? $svcId : null,
                        'service_name' => $svcName !== '' ? $svcName : 'Service',
                        'total_ships' => 0,
                        'completed_ships' => 0,
                        'failed_ships' => 0,
                        'last_7d_ships' => 0,
                        'last_30d_ships' => 0,
                        'share_percent' => 0.0,
                        'last_shipped_at' => null,
                    ];
                }
                if ($nameKey !== '' && ! isset($serviceIndexByName[$nameKey])) {
                    $serviceIndexByName[$nameKey] = $bucketKey;
                }
            }

            $byService[$bucketKey]['total_ships']++;
            if ($isLive || $isSuperseded) {
                $byService[$bucketKey]['completed_ships']++;
            }
            if ($isFailed) {
                $byService[$bucketKey]['failed_ships']++;
            }
            if ($is7d) {
                $byService[$bucketKey]['last_7d_ships']++;
            }
            if ($is30d) {
                $byService[$bucketKey]['last_30d_ships']++;
            }
            if ($byService[$bucketKey]['last_shipped_at'] === null && is_string($createdAt) && $createdAt !== '') {
                $byService[$bucketKey]['last_shipped_at'] = $createdAt;
            }
        }

        $completedShips = $liveShips + $supersededShips;
        $terminalCount = $completedShips + $failedShips;
        $successRate = $terminalCount > 0 ? round(($completedShips / $terminalCount) * 100, 1) : null;

        $serviceList = array_values($byService);
        foreach ($serviceList as &$svcRow) {
            $svcRow['share_percent'] = $totalShips > 0
                ? round(($svcRow['total_ships'] / $totalShips) * 100, 1)
                : 0.0;
        }
        unset($svcRow);

        usort($serviceList, static function (array $a, array $b): int {
            $cmp = $b['total_ships'] <=> $a['total_ships'];

            return $cmp !== 0 ? $cmp : strcmp((string) $a['service_name'], (string) $b['service_name']);
        });

        return [
            'total_ships' => $totalShips,
            'has_more' => $hasMore,
            'history_limit' => self::DEPLOYMENT_PAGE_SIZE * self::MAX_DEPLOYMENT_HISTORY_PAGES,
            'today_ships' => $todayShips,
            'last_7d_ships' => $last7dShips,
            'last_30d_ships' => $last30dShips,
            'this_month_ships' => $thisMonthShips,
            'live_ships' => $liveShips,
            'superseded_ships' => $supersededShips,
            'completed_ships' => $completedShips,
            'failed_ships' => $failedShips,
            'in_progress_ships' => $inProgressShips,
            'success_rate_percent' => $successRate,
            'last_shipped_at' => $lastShippedAt,
            'last_shipped_service' => $lastShippedService,
            'first_shipped_at' => $firstShippedAt,
            'by_service' => $serviceList,
            'daily_trend' => array_values($trendBuckets),
        ];
    }

    /** @return array<string, mixed> */
    protected function emptyShippingStats(): array
    {
        return [
            'total_ships' => 0,
            'has_more' => false,
            'history_limit' => self::DEPLOYMENT_PAGE_SIZE * self::MAX_DEPLOYMENT_HISTORY_PAGES,
            'today_ships' => 0,
            'last_7d_ships' => 0,
            'last_30d_ships' => 0,
            'this_month_ships' => 0,
            'live_ships' => 0,
            'superseded_ships' => 0,
            'completed_ships' => 0,
            'failed_ships' => 0,
            'in_progress_ships' => 0,
            'success_rate_percent' => null,
            'last_shipped_at' => null,
            'last_shipped_service' => null,
            'first_shipped_at' => null,
            'by_service' => [],
            'daily_trend' => [],
        ];
    }

    /** @return array<string, mixed> */
    protected function emptySummary(float $budgetUsd): array
    {
        return [
            'total_services' => 0,
            'healthy_services' => 0,
            'deploying_services' => 0,
            'failed_services' => 0,
            'current_spend_usd' => 0.0,
            'estimated_monthly_usd' => 0.0,
            'monthly_budget_usd' => $budgetUsd,
            'budget_used_percent' => 0.0,
            'quota_status' => 'healthy',
            'days_until_budget_cap' => null,
            'total_ships' => 0,
            'ships_has_more' => false,
            'ships_today' => 0,
            'ships_7d' => 0,
            'ships_30d' => 0,
        ];
    }

    /** @return array{cpu_vcpu_min: float, memory_gb_min: float, network_tx_gb: float, disk_gb_min: float, current_spend_usd: float, estimated_monthly_usd: float} */
    protected function emptyUsage(): array
    {
        return [
            'cpu_vcpu_min' => 0.0,
            'memory_gb_min' => 0.0,
            'network_tx_gb' => 0.0,
            'disk_gb_min' => 0.0,
            'current_spend_usd' => 0.0,
            'estimated_monthly_usd' => 0.0,
        ];
    }

    protected function sanitizeError(string $message): string
    {
        $clean = preg_replace('/Bearer\s+[A-Za-z0-9._\-]+/i', 'Bearer [REDACTED]', $message) ?? $message;

        return substr(trim($clean), 0, 260);
    }
}
