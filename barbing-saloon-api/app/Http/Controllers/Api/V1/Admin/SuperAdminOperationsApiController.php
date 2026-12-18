<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Domain\System\Services\OperationsHealthService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class SuperAdminOperationsApiController
{
    public function index(OperationsHealthService $service): JsonResponse
    {
        return ApiResponse::success(
            $service->inspect(),
            'Operations health report retrieved.'
        );
    }

    public function remediate(Request $request, OperationsHealthService $service): JsonResponse
    {
        $validated = $request->validate([
            'action' => 'required|string|in:reset_breaker,run_sweeper,flush_cache,retry_failed_job,retry_all_failed_jobs,dismiss_failed_job,resolve_error_group,replay_fallback_errors,create_backup,encrypt_records,reconcile_paystack,run_diagnostic',
            'target' => 'nullable|string|max:50',
            'job_id' => 'nullable|integer|min:1',
            'error_group_id' => 'nullable|integer|min:1',
            'resolution_note' => 'nullable|string|max:500',
        ]);

        try {
            $result = $service->remediate((string) $validated['action'], $validated, $request->user());
        } catch (InvalidArgumentException $e) {
            return ApiResponse::error($e->getMessage(), [], 422, 'OPERATIONS_REMEDIATION_INVALID');
        }

        return ApiResponse::success($result, $result['message']);
    }
}
