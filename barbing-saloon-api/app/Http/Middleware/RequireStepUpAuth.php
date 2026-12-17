<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Responses\ApiResponse;
use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class RequireStepUpAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return ApiResponse::error('Unauthenticated.', [], 401, 'UNAUTHENTICATED');
        }

        if (! $this->isEnforcementEnabled()) {
            return $next($request);
        }

        $token = trim((string) $request->header('X-Step-Up-Token', ''));
        if ($token === '') {
            return $this->challengeResponse('Two-factor step-up verification is required before executing this sensitive action.');
        }

        $cacheKey = 'step_up_token:'.$user->id.':'.hash('sha256', $token);
        $record = Cache::get($cacheKey);
        if (! is_array($record)) {
            return $this->challengeResponse('Your step-up verification has expired. Please verify again to continue.');
        }

        return $next($request);
    }

    private function isEnforcementEnabled(): bool
    {
        if ((bool) config('security.enforce_step_up', false)) {
            return true;
        }

        try {
            $setting = Setting::getValue('admin_step_up_required', '0');

            return filter_var($setting, FILTER_VALIDATE_BOOLEAN);
        } catch (\Throwable) {
            return false;
        }
    }

    private function challengeResponse(string $message): Response
    {
        return ApiResponse::error(
            $message,
            ['requires_step_up' => true],
            428,
            'STEP_UP_AUTH_REQUIRED'
        );
    }
}
