<?php

declare(strict_types=1);

namespace App\Domain\System\Services;

use App\Domain\Shared\Services\AuditLogger;
use App\Domain\Shared\Services\CircuitBreakerService;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class RailwayAnalyticsService
{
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
                'recent_deployments' => [],
                'circuit_breaker' => $circuit,
                'checked_at' => now()->toIso8601String(),
            ];
        }

        $cacheKey = 'railway:overview:'.md5($config['project_id'].'|'.$config['environment_id']);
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
                'recent_deployments' => [],
                'circuit_breaker' => $this->circuitBreaker->getStatus('railway'),
                'checked_at' => now()->toIso8601String(),
            ];
        }
    }

    /** @return array<string, mixed> */
    public function getDeploymentLogs(string $deploymentId, string $type = 'runtime', int $limit = 120): array
    {
        if (! preg_match('/^[a-zA-Z0-9_-]{8,80}$/', $deploymentId)) {
            throw new \InvalidArgumentException('Invalid Railway deployment ID.');
        }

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
  }
}
GQL;

        $data = $this->graphql($config, $projectQuery, [
            'projectId' => $config['project_id'],
            'deploymentsLimit' => 12,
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

        $deployments = [];
        $depEdges = is_array($data['deployments']['edges'] ?? null) ? $data['deployments']['edges'] : [];
        foreach ($depEdges as $edge) {
            $node = is_array($edge['node'] ?? null) ? $edge['node'] : [];
            $svc = is_array($node['service'] ?? null) ? $node['service'] : [];
            $deployments[] = [
                'id' => (string) ($node['id'] ?? ''),
                'service_name' => (string) ($svc['name'] ?? 'Service'),
                'status' => strtoupper((string) ($node['status'] ?? 'UNKNOWN')),
                'created_at' => $node['createdAt'] ?? null,
                'static_url' => $node['staticUrl'] ?? null,
            ];
        }

        $usage = $this->emptyUsage();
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
}
GQL;
            $usageData = $this->graphql($config, $usageQuery, ['projectId' => $config['project_id']]);
            $usage = $this->normalizeUsage($usageData);
        } catch (Throwable $e) {
            $usageNotice = 'Usage/billing breakdown is unavailable for this token scope ('.$this->sanitizeError($e->getMessage()).').';
        }

        $healthy = count(array_filter($services, fn (array $s): bool => $s['status'] === 'SUCCESS'));
        $deploying = count(array_filter($services, fn (array $s): bool => in_array($s['status'], ['BUILDING', 'DEPLOYING', 'INITIALIZING', 'WAITING', 'QUEUED'], true)));
        $failed = count(array_filter($services, fn (array $s): bool => in_array($s['status'], ['FAILED', 'CRASHED', 'REMOVED'], true)));

        $budget = max(0.01, $config['monthly_budget_usd']);
        $spendBasis = max($usage['current_spend_usd'], $usage['estimated_monthly_usd']);
        $budgetPercent = round(($spendBasis / $budget) * 100, 1);
        $quotaStatus = $budgetPercent >= 90 ? 'critical' : ($budgetPercent >= 75 ? 'warning' : 'healthy');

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
            ],
            'usage' => $usage,
            'services' => $services,
            'recent_deployments' => $deployments,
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
        $computedCurrent = ($out['cpu_vcpu_min'] * 0.000463)
            + ($out['memory_gb_min'] * 0.000231)
            + ($out['network_tx_gb'] * 0.05)
            + ($out['disk_gb_min'] * 0.00000347);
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

        $computedEst = ($estCpu * 0.000463) + ($estMem * 0.000231) + ($estNet * 0.05) + ($estDisk * 0.00000347);
        $out['estimated_monthly_usd'] = round(max($computedCurrent, $computedEst), 2);

        return $out;
    }

    /** @return array{api_token: string, project_id: string, environment_id: string, monthly_budget_usd: float, endpoint: string} */
    protected function resolveCredentials(): array
    {
        $token = trim((string) (Setting::getValue('railway_api_token') ?: config('services.railway.api_token', '')));
        $projectId = trim((string) (Setting::getValue('railway_project_id') ?: config('services.railway.project_id', '')));
        $envId = trim((string) (Setting::getValue('railway_environment_id') ?: config('services.railway.environment_id', '')));
        $budget = (float) (Setting::getValue('railway_monthly_budget_usd') ?: config('services.railway.monthly_budget_usd', 5.0));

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
