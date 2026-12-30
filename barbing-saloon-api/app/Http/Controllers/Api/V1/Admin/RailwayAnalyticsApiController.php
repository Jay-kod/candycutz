<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Domain\System\Services\RailwayAnalyticsService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Throwable;

class RailwayAnalyticsApiController
{
    public function overview(Request $request, RailwayAnalyticsService $service): JsonResponse
    {
        return ApiResponse::success(
            $service->getOverview(forceRefresh: $request->boolean('force')),
            'Railway analytics overview retrieved.'
        );
    }

    public function metrics(Request $request, RailwayAnalyticsService $service): JsonResponse
    {
        $validated = $request->validate([
            'range' => 'nullable|string|in:1h,6h,24h,7d',
            'service_id' => 'nullable|string|max:80',
            'force' => 'nullable|boolean',
        ]);

        try {
            $metrics = $service->getMetrics(
                range: (string) ($validated['range'] ?? '24h'),
                serviceId: isset($validated['service_id']) ? (string) $validated['service_id'] : null,
                forceRefresh: (bool) ($validated['force'] ?? false),
            );

            return ApiResponse::success($metrics, 'Railway time-series metrics retrieved.');
        } catch (InvalidArgumentException $e) {
            return ApiResponse::error($e->getMessage(), [], 422, 'VALIDATION_FAILED');
        } catch (Throwable $e) {
            return ApiResponse::error($e->getMessage(), [], 502, 'RAILWAY_METRICS_UNAVAILABLE');
        }
    }

    public function probe(RailwayAnalyticsService $service): JsonResponse
    {
        return ApiResponse::success(
            $service->probePublicServices(),
            'Railway public service probes completed.'
        );
    }

    public function restartDeployment(string $deploymentId, RailwayAnalyticsService $service): JsonResponse
    {
        try {
            return ApiResponse::success(
                $service->restartDeployment($deploymentId),
                'Railway deployment restart requested.'
            );
        } catch (InvalidArgumentException $e) {
            return ApiResponse::error($e->getMessage(), [], 422, 'VALIDATION_FAILED');
        } catch (Throwable $e) {
            return ApiResponse::error($e->getMessage(), [], 502, 'RAILWAY_ACTION_FAILED');
        }
    }

    public function redeployService(string $serviceId, RailwayAnalyticsService $service): JsonResponse
    {
        try {
            return ApiResponse::success(
                $service->redeployService($serviceId),
                'Railway service redeploy triggered.'
            );
        } catch (InvalidArgumentException $e) {
            return ApiResponse::error($e->getMessage(), [], 422, 'VALIDATION_FAILED');
        } catch (Throwable $e) {
            return ApiResponse::error($e->getMessage(), [], 502, 'RAILWAY_ACTION_FAILED');
        }
    }

    public function deploymentLogs(Request $request, string $deploymentId, RailwayAnalyticsService $service): JsonResponse
    {
        $validated = $request->validate([
            'type' => 'nullable|string|in:runtime,build',
            'limit' => 'nullable|integer|min:10|max:300',
        ]);

        try {
            $logs = $service->getDeploymentLogs(
                deploymentId: $deploymentId,
                type: (string) ($validated['type'] ?? 'runtime'),
                limit: (int) ($validated['limit'] ?? 120),
            );

            return ApiResponse::success($logs, 'Deployment logs retrieved.');
        } catch (InvalidArgumentException $e) {
            return ApiResponse::error($e->getMessage(), [], 422, 'VALIDATION_FAILED');
        } catch (Throwable $e) {
            return ApiResponse::error($e->getMessage(), [], 502, 'RAILWAY_LOGS_UNAVAILABLE');
        }
    }

    public function testConnection(RailwayAnalyticsService $service): JsonResponse
    {
        return ApiResponse::success(
            $service->testConnection(),
            'Railway connection check completed.'
        );
    }

    public function updateSettings(Request $request, RailwayAnalyticsService $service): JsonResponse
    {
        $validated = $request->validate([
            'api_token' => 'nullable|string|max:300',
            'project_id' => 'required|string|max:100',
            'environment_id' => 'nullable|string|max:100',
            'monthly_budget_usd' => 'nullable|numeric|min:1|max:100000',
        ]);

        return ApiResponse::success(
            $service->saveConfiguration($validated),
            'Railway monitoring configuration saved.'
        );
    }
}
