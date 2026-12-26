<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthApiController
{
    public function health(): JsonResponse
    {
        $dbStatus = 'disconnected';
        try {
            DB::selectOne('SELECT 1');
            $dbStatus = 'connected';
        } catch (Throwable) {
            $dbStatus = 'disconnected';
        }

        $storageStatus = is_writable(storage_path('framework')) ? 'writable' : 'readonly';

        $isHealthy = $dbStatus === 'connected';

        $data = [
            'status' => $isHealthy ? 'healthy' : 'degraded',
            'timestamp' => now()->toIso8601String(),
            'services' => [
                'database' => $dbStatus,
                'storage' => $storageStatus,
                'api_version' => 'v1',
                'flagship' => 'Keffi, Nasarawa State, Nigeria',
            ],
        ];

        return ApiResponse::success($data, $isHealthy ? 'System healthy' : 'System degraded', $isHealthy ? 200 : 503);
    }

    public function ready(): JsonResponse
    {
        $dbOk = false;
        try {
            DB::selectOne('SELECT 1');
            $dbOk = true;
        } catch (Throwable) {
            $dbOk = false;
        }

        $cacheOk = false;
        try {
            $probeKey = 'health_ready_'.bin2hex(random_bytes(4));
            Cache::put($probeKey, '1', 5);
            $cacheOk = Cache::get($probeKey) === '1';
            Cache::forget($probeKey);
        } catch (Throwable) {
            $cacheOk = false;
        }

        $isReady = $dbOk && $cacheOk;

        return ApiResponse::success([
            'status' => $isReady ? 'ready' : 'degraded',
            'checks' => [
                'database' => $dbOk ? 'ok' : 'unavailable',
                'cache' => $cacheOk ? 'ok' : 'unavailable',
            ],
            'timestamp' => now()->toIso8601String(),
        ], $isReady ? 'System ready' : 'System degraded', $isReady ? 200 : 503);
    }
}
