<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Identity\Services\ApiTokenIssuer;
use App\Domain\Notification\Services\BrevoMailConfigurator;
use App\Domain\Shared\Services\AuditLogger;
use App\Domain\Shared\Traits\HasAuditLog;
use App\Http\Controllers\Api\V1\AdminSecurityApiController;
use App\Models\Setting;
use App\Models\User;
use App\Support\Crypto\BlindIndex;
use App\Support\Errors\AuthException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AuthenticateUser
{
    use HasAuditLog;

    public function __construct(
        protected ApiTokenIssuer $tokenIssuer
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{user: User, token: string}
     */
    public function execute(array $data): array
    {
        $identifier = trim((string) ($data['identity'] ?? $data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        $cleanUsername = ltrim(strtolower($identifier), '@');

        $phoneAlternatives = [$identifier];
        if (str_starts_with($identifier, '+234')) {
            $phoneAlternatives[] = '0'.substr($identifier, 4);
        } elseif (str_starts_with($identifier, '0') && strlen($identifier) === 11) {
            $phoneAlternatives[] = '+234'.substr($identifier, 1);
        }

        $phoneHashes = BlindIndex::phoneHashes($identifier);

        $user = User::query()
            ->where(function (Builder $query) use ($identifier, $cleanUsername, $phoneAlternatives, $phoneHashes): void {
                $query->whereRaw('LOWER(email) = ?', [strtolower($identifier)]);

                if ($cleanUsername !== '') {
                    $query->orWhereRaw('LOWER(username) IN (?, ?)', [$cleanUsername, '@'.$cleanUsername]);
                }

                if ($phoneHashes !== []) {
                    $query->orWhereIn('phone_bidx', $phoneHashes);
                }

                $query->orWhereIn('phone', $phoneAlternatives);
            })
            ->first();

        if (! $user) {
            $this->logFailure($identifier);
            $accountMessage = $this->missingAccountMessage($identifier);

            throw AuthException::invalidCredentials($accountMessage, [
                'email' => [$accountMessage],
                'identity' => [$accountMessage],
            ]);
        }

        $role = $user->role instanceof \BackedEnum ? $user->role->value : (string) $user->role;
        $isAdmin = in_array($role, ['admin', 'super_admin'], true);

        if ($isAdmin) {
            $lockoutKey = "admin_login_lockout:{$user->id}";
            if (Cache::has($lockoutKey)) {
                throw AuthException::invalidCredentials(
                    'Too many failed login attempts for this administrative account. Please wait 15 minutes before trying again.',
                    ['email' => ['Account temporarily locked due to repeated failed attempts.']]
                );
            }
        }

        if (! Hash::check($password, $user->password)) {
            $this->logFailure($identifier);

            if ($isAdmin) {
                $failKey = "admin_login_failures:{$user->id}";
                $attempts = (int) Cache::get($failKey, 0) + 1;
                $maxAttempts = max(3, (int) config('security.admin_lockout_attempts', 5));
                $lockoutMinutes = max(5, (int) config('security.admin_lockout_minutes', 15));

                if ($attempts >= $maxAttempts) {
                    Cache::put("admin_login_lockout:{$user->id}", true, now()->addMinutes($lockoutMinutes));
                    Cache::forget($failKey);
                    AuditLogger::log('auth.admin_lockout', 'Security', $user, [], [
                        'attempts' => $attempts,
                        'lockout_minutes' => $lockoutMinutes,
                    ]);
                } else {
                    Cache::put($failKey, $attempts, now()->addMinutes($lockoutMinutes));
                }
            }

            $passwordMessage = 'Wrong password. Please check your password and try again.';

            throw AuthException::invalidCredentials($passwordMessage, [
                'password' => [$passwordMessage],
            ]);
        }

        if ($isAdmin) {
            Cache::forget("admin_login_failures:{$user->id}");
        }

        if (! $user->is_active || in_array($user->status, ['deactivated', 'suspended'], true)) {
            throw AuthException::accountSuspended(
                'Your account is currently inactive or suspended. Please contact support.'
            );
        }

        $requestedPortal = strtolower(trim((string) ($data['portal'] ?? '')));
        if ($requestedPortal !== '' && $role !== $requestedPortal) {
            AuditLogger::log('auth.portal_mismatch', 'Security', $user, [], [
                'portal' => $requestedPortal,
                'actual_role' => $role,
                'method' => 'password',
            ]);

            throw AuthException::forbiddenPortal(
                'You do not have access to log in here.',
                ['portal' => $requestedPortal]
            );
        }

        $client = request()->header('X-Client')
            ?? (request()->header('X-Client-Type') === 'mobile' || request()->hasHeader('X-App-Version') ? 'mobile' : 'web');
        $deviceLabel = $data['device_name'] ?? ($data['device_id'] ?? ($client === 'mobile' ? 'mobile-device' : 'browser'));
        $tokenName = "{$client}:{$deviceLabel}";
        $clientType = str_contains((string) $client, 'mobile') ? 'mobile' : 'web';

        $login2faActive = $isAdmin && empty($data['skip_2fa']) && (
            (bool) $user->two_factor_enabled
            || filter_var(Setting::getValue('admin_login_2fa_enabled', '0'), FILTER_VALIDATE_BOOLEAN)
        );

        if ($login2faActive) {
            $code = sprintf('%06d', random_int(100000, 999999));
            $challengeToken = Str::random(64);
            Cache::put('login_2fa_challenge:'.hash('sha256', $challengeToken), [
                'user_id' => $user->id,
                'code_hash' => hash('sha256', $code),
                'client_type' => $clientType,
                'token_name' => $tokenName,
                'portal' => $requestedPortal !== '' ? $requestedPortal : null,
                'attempts' => 0,
            ], now()->addMinutes(10));

            try {
                BrevoMailConfigurator::hydrate();
                $fromAddress = (string) (config('mail.from.address') ?: '');
                if ($fromAddress !== '' && config('mail.default') !== 'log') {
                    Mail::raw(
                        "Your CandyCutz Admin Login 2FA code is: {$code}\n\nThis code expires in 10 minutes.",
                        function ($message) use ($user, $fromAddress): void {
                            $message->to($user->email)
                                ->from($fromAddress, (string) (config('mail.from.name') ?: 'CandyCutz Security'))
                                ->subject('CandyCutz Admin Login Verification Code');
                        }
                    );
                }
            } catch (\Throwable $e) {
                Log::warning('Admin login 2FA email failed', ['user_id' => $user->id, 'error' => $e->getMessage()]);
            }

            return [
                'requires_2fa' => true,
                'challenge_token' => $challengeToken,
                'masked_email' => AdminSecurityApiController::maskEmail((string) $user->email),
                'user' => $user->loadMissing('barber'),
                'token' => '',
            ];
        }

        $token = $this->tokenIssuer->issue($user, $tokenName, $clientType)->plainTextToken;
        $this->logAction('auth.login', $user, [], [
            'email' => $user->email,
            'username' => $user->username,
            'device' => $tokenName,
        ]);

        return [
            'user' => $user->loadMissing('barber'),
            'token' => $token,
        ];
    }

    protected function missingAccountMessage(string $identifier): string
    {
        if (str_starts_with($identifier, '@') && ! str_contains(substr($identifier, 1), '@')) {
            return 'Wrong username. No account was found with that username.';
        }

        if (str_contains($identifier, '@')) {
            return 'Wrong email address. No account was found with that email.';
        }

        if (preg_match('/^\+?[0-9\s\-\(\)]{7,20}$/', $identifier) === 1) {
            return 'Wrong phone number. No account was found with that phone number.';
        }

        return 'Wrong username. No account was found with that username.';
    }

    protected function logFailure(string $identifier): void
    {
        $ghost = new User(['email' => $identifier, 'name' => 'Guest']);
        $this->logAction('auth.login_failed', $ghost, [], ['identifier' => $identifier]);
    }
}
