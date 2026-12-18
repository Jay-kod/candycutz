<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Identity\Services\ApiTokenIssuer;
use App\Domain\Notification\Services\BrevoMailConfigurator;
use App\Domain\Shared\Services\AuditLogger;
use App\Http\Resources\Api\V1\AuthUserResource;
use App\Http\Resources\BarberResource;
use App\Http\Responses\ApiResponse;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AdminSecurityApiController
{
    public function __construct(
        private readonly ApiTokenIssuer $tokenIssuer,
    ) {}

    public function requestStepUpOtp(Request $request): JsonResponse
    {
        $user = $request->user();
        $role = $user->role instanceof \BackedEnum ? $user->role->value : (string) $user->role;

        if (! in_array($role, ['admin', 'super_admin'], true)) {
            return ApiResponse::error('Only administrators can request security step-up codes.', [], 403, 'FORBIDDEN');
        }

        $throttleKey = 'step-up-otp:'.$user->id;
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return ApiResponse::error(
                "Please wait {$seconds} seconds before requesting another verification code.",
                ['retry_after' => $seconds],
                429,
                'TOO_MANY_REQUESTS'
            );
        }
        RateLimiter::hit($throttleKey, 60);

        $code = sprintf('%06d', random_int(100000, 999999));
        Cache::put('step_up_otp:'.$user->id, [
            'hash' => hash('sha256', $code),
            'attempts' => 0,
        ], now()->addMinutes(10));

        $mailConfigured = false;
        try {
            BrevoMailConfigurator::hydrate();
            $fromAddress = (string) (config('mail.from.address') ?: '');
            $activeMailer = (string) config('mail.default', 'log');
            $hasTransport = $activeMailer !== 'log' && $fromAddress !== '';

            if ($hasTransport && $user->email) {
                $mailConfigured = true;
                Mail::raw(
                    "Your CandyCutz Admin 2FA security verification code is: {$code}\n\nThis code expires in 10 minutes. If you did not initiate this sensitive action, change your password and revoke active sessions immediately.",
                    function ($message) use ($user, $fromAddress): void {
                        $message->to($user->email)
                            ->from($fromAddress, (string) (config('mail.from.name') ?: 'CandyCutz Security'))
                            ->subject('CandyCutz Security Verification Code');
                    }
                );
            }
        } catch (\Throwable $e) {
            Log::warning('Step-up OTP email dispatch failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
            $mailConfigured = false;
        }

        AuditLogger::log('auth.step_up_otp_requested', 'Security', $user, [], [
            'mail_dispatched' => $mailConfigured,
        ]);

        return ApiResponse::success([
            'masked_email' => self::maskEmail((string) $user->email),
            'expires_in' => 600,
            'mail_configured' => $mailConfigured,
            'password_fallback_allowed' => ! $mailConfigured || filter_var(Setting::getValue('admin_step_up_allow_password', '1'), FILTER_VALIDATE_BOOLEAN),
        ], $mailConfigured ? '6-digit verification code sent to your admin email.' : 'Email transport is offline; enter your admin password or 2FA code to verify.');
    }

    public function verifyStepUp(Request $request): JsonResponse
    {
        $user = $request->user();
        $role = $user->role instanceof \BackedEnum ? $user->role->value : (string) $user->role;
        if (! in_array($role, ['admin', 'super_admin'], true)) {
            return ApiResponse::error('Forbidden.', [], 403, 'FORBIDDEN');
        }

        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:12'],
            'password' => ['nullable', 'string'],
        ]);

        $code = trim((string) ($validated['code'] ?? ''));
        $password = (string) ($validated['password'] ?? '');

        if ($code === '' && $password === '') {
            return ApiResponse::error('Enter your 6-digit verification code or current admin password.', [], 422, 'VALIDATION_FAILED');
        }

        $verifiedBy = null;
        if ($code !== '') {
            $cached = Cache::get('step_up_otp:'.$user->id);
            if (! is_array($cached) || ! isset($cached['hash'])) {
                return ApiResponse::error('Verification code expired or not requested. Request a new code.', [], 422, 'INVALID_STEP_UP_CODE');
            }

            if ((int) ($cached['attempts'] ?? 0) >= 5) {
                Cache::forget('step_up_otp:'.$user->id);

                return ApiResponse::error('Too many invalid code attempts. Request a new code.', [], 429, 'STEP_UP_LOCKED');
            }

            if (! hash_equals((string) $cached['hash'], hash('sha256', $code))) {
                $cached['attempts'] = (int) ($cached['attempts'] ?? 0) + 1;
                Cache::put('step_up_otp:'.$user->id, $cached, now()->addMinutes(10));

                return ApiResponse::error('Incorrect 6-digit verification code.', [], 422, 'INVALID_STEP_UP_CODE');
            }

            Cache::forget('step_up_otp:'.$user->id);
            $verifiedBy = 'email_otp';
        } else {
            $allowPassword = filter_var(Setting::getValue('admin_step_up_allow_password', '1'), FILTER_VALIDATE_BOOLEAN);
            if (! $allowPassword && ! app()->environment('local', 'testing')) {
                return ApiResponse::error('Email OTP 2FA code is required for this sensitive action.', [], 422, 'OTP_REQUIRED');
            }

            if (! Hash::check($password, (string) $user->password)) {
                AuditLogger::log('auth.step_up_failed', 'Security', $user, [], ['method' => 'password']);

                return ApiResponse::error('Incorrect password. Step-up verification denied.', [], 422, 'INVALID_PASSWORD');
            }

            $verifiedBy = 'password';
        }

        $ttl = max(60, (int) config('security.step_up_ttl_seconds', 600));
        $token = Str::random(64);
        Cache::put('step_up_token:'.$user->id.':'.hash('sha256', $token), [
            'ip' => $request->ip(),
            'verified_by' => $verifiedBy,
        ], now()->addSeconds($ttl));

        AuditLogger::log('auth.step_up_verified', 'Security', $user, [], [
            'method' => $verifiedBy,
            'expires_in' => $ttl,
        ]);

        return ApiResponse::success([
            'step_up_token' => $token,
            'expires_in' => $ttl,
            'verified_by' => $verifiedBy,
        ], 'Security verification confirmed.');
    }

    public function verifyLogin2fa(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'challenge_token' => ['required', 'string'],
            'code' => ['required', 'string', 'size:6'],
            'portal' => ['nullable', 'string', 'in:customer,barber,admin,super_admin'],
        ]);

        $challengeKey = 'login_2fa_challenge:'.hash('sha256', $validated['challenge_token']);
        $challenge = Cache::get($challengeKey);
        if (! is_array($challenge) || empty($challenge['user_id'])) {
            return ApiResponse::error('Two-factor login challenge expired. Please sign in again.', [], 422, 'CHALLENGE_EXPIRED');
        }

        if (! hash_equals((string) $challenge['code_hash'], hash('sha256', trim($validated['code'])))) {
            $attempts = (int) ($challenge['attempts'] ?? 0) + 1;
            if ($attempts >= 5) {
                Cache::forget($challengeKey);

                return ApiResponse::error('Too many failed verification attempts. Please sign in again.', [], 429, 'CHALLENGE_LOCKED');
            }
            $challenge['attempts'] = $attempts;
            Cache::put($challengeKey, $challenge, now()->addMinutes(10));

            return ApiResponse::error('Invalid 6-digit authentication code.', [], 422, 'INVALID_2FA_CODE');
        }

        Cache::forget($challengeKey);

        /** @var User $user */
        $user = User::with('barber')->findOrFail((int) $challenge['user_id']);
        $role = $user->role instanceof \BackedEnum ? $user->role->value : (string) $user->role;
        $requestedPortal = strtolower(trim((string) ($validated['portal'] ?? $challenge['portal'] ?? '')));
        if ($requestedPortal !== '' && $role !== $requestedPortal) {
            AuditLogger::log('auth.portal_mismatch', 'Security', $user, [], [
                'portal' => $requestedPortal,
                'actual_role' => $role,
                'method' => '2fa',
            ]);

            return ApiResponse::error(
                'You do not have access to log in here.',
                ['portal' => $requestedPortal],
                403,
                'AUTH_PORTAL_FORBIDDEN'
            );
        }

        $clientType = (string) ($challenge['client_type'] ?? 'web');
        $tokenName = (string) ($challenge['token_name'] ?? 'web:browser');
        $token = $this->tokenIssuer->issue($user, $tokenName, $clientType)->plainTextToken;

        AuditLogger::log('auth.login_2fa_verified', 'Security', $user, [], [
            'device' => $tokenName,
        ]);

        return ApiResponse::success([
            'user' => new AuthUserResource($user),
            'token' => $token,
            'barber' => $user->barber ? new BarberResource($user->barber) : null,
        ], 'Two-factor authentication verified.');
    }

    public function status(Request $request): JsonResponse
    {
        $user = $request->user();
        $stepUpHeader = trim((string) $request->header('X-Step-Up-Token', ''));
        $stepUpActive = $stepUpHeader !== '' && Cache::has('step_up_token:'.$user->id.':'.hash('sha256', $stepUpHeader));

        return ApiResponse::success([
            'audit_chain' => AuditLogger::verifyChain(),
            'active_sessions' => $user->tokens()->where(function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })->count(),
            'step_up_enforced' => (bool) config('security.enforce_step_up', false)
                || filter_var(Setting::getValue('admin_step_up_required', '0'), FILTER_VALIDATE_BOOLEAN),
            'step_up_active' => $stepUpActive,
            'admin_login_2fa_enabled' => filter_var(Setting::getValue('admin_login_2fa_enabled', '0'), FILTER_VALIDATE_BOOLEAN),
            'admin_token_hours' => (int) config('security.admin_token_hours', 4),
        ], 'Security posture status loaded');
    }

    public static function maskEmail(string $email): string
    {
        $parts = explode('@', $email);
        if (count($parts) !== 2) {
            return '***';
        }
        [$local, $domain] = $parts;
        $visible = mb_substr($local, 0, min(2, mb_strlen($local)));

        return $visible.str_repeat('•', max(2, mb_strlen($local) - 2)).'@'.$domain;
    }
}
