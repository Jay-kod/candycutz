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
