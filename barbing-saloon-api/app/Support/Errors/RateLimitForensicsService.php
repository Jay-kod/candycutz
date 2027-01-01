<?php

declare(strict_types=1);

namespace App\Support\Errors;

use App\Domain\Notification\NotificationDispatcher;
use App\Models\ErrorEvent;
use App\Models\ErrorGroup;
use App\Models\User;
use App\Support\RequestContext;
use Carbon\Carbon;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class RateLimitForensicsService
{
    private const MAX_EVENTS_PER_HOUR = 20;

    private const MAX_SPOOL_BYTES = 2_097_152; // 2 MB cap prevents disk fill during traffic floods

    private const ALERT_COOLDOWN_SECONDS = 900;

    public function spoolPath(): string
    {
        return storage_path('logs/rate-limit-forensics.jsonl');
    }

    public function clearSpool(): void
    {
        $path = $this->spoolPath();
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * Record a throttled HTTP 429 response into a local JSONL spool with ZERO SQL or cache queries
     * so blocked traffic never amplifies database load.
     */
    public function recordThrottledRequest(Request $request, Response $response): void
    {
        try {
            if ($request->is('api/v1/client-errors*')) {
                return;
            }

            $now = Carbon::now();
            $context = app()->bound(RequestContext::class) ? app(RequestContext::class) : null;
            $requestId = $context?->requestId()
                ?: ($response->headers->get('X-Request-Id') ?: RequestContext::generateRequestId());

            $user = $request->user();
            $ip = $request->ip() ?? $context?->ip();
            $maskedIp = $this->maskIp($ip);
            $ipHash = $ip ? hash_hmac('sha256', $ip, (string) config('app.key', 'candycutz_salt')) : null;

            $method = strtoupper($request->method());
            $routeUri = $request->route()?->uri() ?? ltrim($request->path(), '/');
            $isAuthRoute = $this->isAuthRoute($routeUri);

            $attemptedIdentity = $this->extractAttemptedIdentity($request);
            $roleValue = $user?->role instanceof \BackedEnum
                ? (string) $user->role->value
                : (string) ($user?->role ?? '');

            $actorType = $user ? 'authenticated_user' : 'guest';
            $actorLabel = $user
                ? trim((string) ($user->name ?: 'User')).' ('.trim((string) ($user->email ?: "User #{$user->id}")).')'
                : ($attemptedIdentity !== null ? "{$attemptedIdentity} @ {$maskedIp}" : "Guest {$maskedIp}");

            $maxAttempts = $this->parseIntHeader($response->headers->get('X-RateLimit-Limit'));
            $retryAfter = $this->parseIntHeader($response->headers->get('Retry-After'));
            $limiter = $this->resolveLimiterName($request, $isAuthRoute);

            $entry = [
                'request_id' => $requestId,
                'occurred_at' => $now->toIso8601String(),
                'method' => $method,
                'route_uri' => $routeUri,
                'url_redacted' => $this->redactUrl($request->fullUrl()),
                'is_auth_route' => $isAuthRoute,
                'limiter' => $limiter,
                'limit' => $maxAttempts,
                'retry_after_seconds' => $retryAfter,
                'actor_type' => $actorType,
                'actor_label' => $actorLabel,
                'user_id' => $user?->id,
                'user_name' => $user?->name,
                'user_email' => $user?->email,
                'user_role' => $roleValue !== '' ? $roleValue : null,
                'attempted_identity' => $attemptedIdentity,
                'masked_ip' => $maskedIp,
                'ip_hash' => $ipHash,
                'client' => $context?->client(),
                'app_version' => $context?->appVersion(),
                'device_label' => $context?->deviceId(),
                'user_agent' => $request->userAgent(),
                'duration_ms' => $context?->durationMs(),
                'memory_mb' => round(memory_get_usage(true) / 1024 / 1024, 2),
                'throttle_cache_keys' => $this->computeThrottleCacheKeys($request, $limiter, $user, $ip, $attemptedIdentity),
            ];

            $path = $this->spoolPath();
            File::ensureDirectoryExists(dirname($path));
            if (is_file($path) && (@filesize($path) ?: 0) >= self::MAX_SPOOL_BYTES) {
                return;
            }

            $encoded = json_encode($entry);
            if ($encoded !== false) {
                @file_put_contents($path, $encoded."\n", FILE_APPEND | LOCK_EX);
            }
        } catch (Throwable) {
            // Telemetry must never disrupt an API response
        }
    }

    /**
     * Atomically drain the JSONL spool into ErrorGroup / ErrorEvent records and dispatch throttled
     * Super Admin spike alerts. Safe for concurrent execution.
     */
    public function syncPendingSpool(): int
    {
        $path = $this->spoolPath();
        if (! is_file($path) || (@filesize($path) ?: 0) === 0) {
            return 0;
        }

        $processingPath = $path.'.processing.'.Str::random(8);
        if (! @rename($path, $processingPath)) {
            return 0;
        }

        $processed = 0;

        try {
            $handle = @fopen($processingPath, 'r');
            if ($handle === false) {
                return 0;
            }

            try {
                while (($line = fgets($handle)) !== false) {
                    $trimmed = trim($line);
                    if ($trimmed === '') {
                        continue;
                    }
                    $entry = json_decode($trimmed, true);
                    if (! is_array($entry)) {
                        continue;
                    }
                    $this->ingestSpoolEntry($entry);
                    $processed++;
                }
            } finally {
                fclose($handle);
            }
        } catch (Throwable) {
            // Fail gracefully without leaking errors into admin telemetry views
        } finally {
            if (is_file($processingPath)) {
                @unlink($processingPath);
            }
        }

        return $processed;
    }

    /**
     * @param  array<string, mixed>  $entry
     */
    private function ingestSpoolEntry(array $entry): void
    {
        $now = isset($entry['occurred_at']) && is_string($entry['occurred_at'])
            ? Carbon::parse($entry['occurred_at'])
            : Carbon::now();

        $method = strtoupper((string) ($entry['method'] ?? 'GET'));
        $routeUri = (string) ($entry['route_uri'] ?? '/');
        $isAuthRoute = (bool) ($entry['is_auth_route'] ?? $this->isAuthRoute($routeUri));
        $errorCode = $isAuthRoute ? ErrorCode::AUTH_RATE_LIMITED : ErrorCode::RATE_LIMITED;

        $userId = isset($entry['user_id']) && is_numeric($entry['user_id']) ? (int) $entry['user_id'] : null;
        $ipHash = is_string($entry['ip_hash'] ?? null) ? $entry['ip_hash'] : null;
        $actorType = (string) ($entry['actor_type'] ?? ($userId ? 'authenticated_user' : 'guest'));
        $maskedIp = (string) ($entry['masked_ip'] ?? 'unknown');
        $actorLabel = (string) ($entry['actor_label'] ?? "Guest {$maskedIp}");
        $maxAttempts = isset($entry['limit']) && is_numeric($entry['limit']) ? (int) $entry['limit'] : null;
        $retryAfter = isset($entry['retry_after_seconds']) && is_numeric($entry['retry_after_seconds']) ? (int) $entry['retry_after_seconds'] : null;
        $requestId = (string) ($entry['request_id'] ?? RequestContext::generateRequestId());
        $roleValue = (string) ($entry['user_role'] ?? '');

        $recentBaseQuery = ErrorEvent::query()
            ->where('http_status', 429)
            ->where(function ($q) use ($userId, $ipHash): void {
                if ($userId !== null) {
                    $q->where('user_id', $userId);
                } elseif ($ipHash !== null) {
                    $q->where('ip_hash', $ipHash);
                } else {
                    $q->whereRaw('1 = 0');
                }
            });

        $recent429Count5m = (clone $recentBaseQuery)
            ->where('occurred_at', '>=', $now->copy()->subMinutes(5))
            ->count() + 1;

        $recentRoutes15m = (clone $recentBaseQuery)
            ->where('occurred_at', '>=', $now->copy()->subMinutes(15))
            ->distinct()
            ->pluck('route_uri')
            ->filter()
            ->push($routeUri)
            ->unique()
            ->take(10)
            ->values()
            ->all();

        $diagnosis = $this->diagnoseCause(
            actorType: $actorType,
            actorLabel: $actorLabel,
            maskedIp: $maskedIp,
            method: $method,
            routeUri: $routeUri,
            isAuthRoute: $isAuthRoute,
            maxAttempts: $maxAttempts,
            recent429Count5m: $recent429Count5m,
            recentRoutes15m: $recentRoutes15m,
        );

        $fingerprint = sha1($errorCode->value.'|RateLimit|'.$method.'|'.$routeUri);
        $targetSeverity = $recent429Count5m >= 5 ? 'error' : $errorCode->severity();

        $group = ErrorGroup::query()->where('fingerprint', $fingerprint)->first();

        if (! $group) {
            $group = new ErrorGroup([
                'fingerprint' => $fingerprint,
                'error_code' => $errorCode->value,
                'category' => $errorCode->category(),
                'severity' => $targetSeverity,
                'exception_class' => ThrottleRequestsException::class,
                'sample_message' => Str::limit("{$actorLabel}: {$diagnosis['why_it_happened']}", 250),
                'source' => 'api',
                'status' => 'open',
                'occurrences' => 1,
                'first_seen_at' => $now,
                'last_seen_at' => $now,
                'last_request_id' => $requestId,
                'affected_users_count' => $userId ? 1 : 0,
            ]);
            $group->save();
            $shouldStoreEvent = true;
        } else {
            $isRegressed = ($group->status === 'resolved');
            $group->occurrences++;
            $group->last_seen_at = $now;
            $group->last_request_id = $requestId;
            $group->sample_message = Str::limit("{$actorLabel}: {$diagnosis['why_it_happened']}", 250);

            if ($targetSeverity === 'error' && $group->severity !== 'critical') {
                $group->severity = 'error';
            }

            if ($isRegressed) {
                $group->status = 'open';
                $group->regressed_at = $now;
            }

            if ($userId !== null) {
                $alreadyCounted = ErrorEvent::query()
                    ->where('group_id', $group->id)
                    ->where('user_id', $userId)
                    ->exists();
                if (! $alreadyCounted) {
                    $group->affected_users_count++;
                }
            }

            $group->save();

            $recentEventsCount = ErrorEvent::query()
                ->where('group_id', $group->id)
                ->where('occurred_at', '>=', $now->copy()->subHour())
                ->count();
            $shouldStoreEvent = ($recentEventsCount < self::MAX_EVENTS_PER_HOUR);
        }

        if ($shouldStoreEvent) {
            $event = new ErrorEvent([
                'group_id' => $group->id,
                'request_id' => $requestId,
                'occurred_at' => $now,
                'http_status' => 429,
                'method' => $method,
                'route_uri' => $routeUri,
                'url_redacted' => $entry['url_redacted'] ?? null,
                'user_id' => $userId,
                'role' => $roleValue,
                'client' => $entry['client'] ?? null,
                'app_version' => $entry['app_version'] ?? null,
                'device_label' => $entry['device_label'] ?? null,
                'ip_hash' => $ipHash,
                'user_agent' => $entry['user_agent'] ?? null,
                'exception_class' => ThrottleRequestsException::class,
                'message' => $diagnosis['why_it_happened'],
                'file' => null,
                'line' => null,
                'trace' => null,
                'context' => [
                    'rate_limit' => [
                        'actor_type' => $actorType,
                        'actor_label' => $actorLabel,
                        'user_id' => $userId,
                        'user_name' => $entry['user_name'] ?? null,
                        'user_email' => $entry['user_email'] ?? null,
                        'user_role' => $roleValue !== '' ? $roleValue : null,
                        'attempted_identity' => $entry['attempted_identity'] ?? null,
                        'masked_ip' => $maskedIp,
                        'limiter' => $entry['limiter'] ?? 'api',
                        'limit' => $maxAttempts,
                        'retry_after_seconds' => $retryAfter,
                        'burst_count_5m' => $recent429Count5m,
                        'distinct_routes_15m' => $recentRoutes15m,
                        'probable_cause' => $diagnosis['probable_cause'],
                        'why_it_happened' => $diagnosis['why_it_happened'],
                        'recommended_action' => $diagnosis['recommended_action'],
                        'throttle_cache_keys' => (array) ($entry['throttle_cache_keys'] ?? []),
                    ],
                ],
                'duration_ms' => $entry['duration_ms'] ?? null,
                'memory_mb' => $entry['memory_mb'] ?? null,
            ]);
            $event->save();
        }

        if ($recent429Count5m >= 3) {
            $actorAlertKey = $userId !== null ? "u:{$userId}" : 'ip:'.($ipHash ?: 'unknown');
            $cooldownKey = 'rate_limit_alert:'.$actorAlertKey.':'.md5($routeUri);
            if (Cache::add($cooldownKey, 1, self::ALERT_COOLDOWN_SECONDS)) {
                $this->notifySuperAdmins($group, $actorLabel, $routeUri, $recent429Count5m, $diagnosis);
            }
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function recentSpikes(int $hours = 24, int $limit = 10): array
    {
        $cutoff = Carbon::now()->subHours(max(1, $hours));

        $events = ErrorEvent::query()
            ->where('http_status', 429)
            ->where('occurred_at', '>=', $cutoff)
            ->with([
                'user:id,name,email,role',
                'group:id,error_code,status,severity',
            ])
            ->orderByDesc('occurred_at')
            ->limit(250)
            ->get();

        $grouped = [];

        foreach ($events as $event) {
            $rl = is_array($event->context['rate_limit'] ?? null) ? $event->context['rate_limit'] : [];
            $actorKey = $event->user_id
                ? 'user:'.$event->user_id
                : 'ip:'.($event->ip_hash ?: ($rl['attempted_identity'] ?? 'unknown'));
            $bucketKey = $actorKey.'|'.($event->route_uri ?? 'unknown');

            if (! isset($grouped[$bucketKey])) {
                $userRole = $event->user?->role instanceof \BackedEnum
                    ? (string) $event->user->role->value
                    : ($event->user?->role ?? ($rl['user_role'] ?? null));

                $actorLabel = $event->user
                    ? trim((string) ($event->user->name ?: 'User')).' ('.trim((string) ($event->user->email ?: "User #{$event->user_id}")).')'
                    : (string) ($rl['actor_label'] ?? ('Guest '.($rl['masked_ip'] ?? 'unknown')));

                $grouped[$bucketKey] = [
                    'group_id' => $event->group_id,
                    'error_code' => $event->group?->error_code ?? ErrorCode::RATE_LIMITED->value,
                    'group_status' => $event->group?->status ?? 'open',
                    'group_severity' => $event->group?->severity ?? 'warning',
                    'actor_type' => (string) ($rl['actor_type'] ?? ($event->user_id ? 'authenticated_user' : 'guest')),
                    'actor_label' => $actorLabel,
                    'user_id' => $event->user_id,
                    'user_name' => $event->user?->name ?? ($rl['user_name'] ?? null),
                    'user_email' => $event->user?->email ?? ($rl['user_email'] ?? null),
                    'user_role' => $userRole,
                    'masked_ip' => $rl['masked_ip'] ?? null,
                    'method' => $event->method ?: 'GET',
                    'route_uri' => $event->route_uri ?: '/',
                    'limiter' => $rl['limiter'] ?? 'api',
                    'limit' => $rl['limit'] ?? null,
                    'hits_window' => 0,
                    'probable_cause' => $rl['probable_cause'] ?? 'general_rate_limit_exceeded',
                    'why_it_happened' => $rl['why_it_happened'] ?? ($event->message ?: 'Rate limit exceeded.'),
                    'recommended_action' => $rl['recommended_action'] ?? 'Inspect event details or clear cooldown if legitimate.',
                    'last_seen_at' => $event->occurred_at?->toIso8601String(),
                    'last_request_id' => $event->request_id,
                ];
            }

            $grouped[$bucketKey]['hits_window']++;
        }

        $items = array_values($grouped);
        usort($items, static function (array $a, array $b): int {
            $cmp = $b['hits_window'] <=> $a['hits_window'];

            return $cmp !== 0 ? $cmp : strcmp((string) $b['last_seen_at'], (string) $a['last_seen_at']);
        });

        return array_slice($items, 0, max(1, $limit));
    }

    /**
     * Clear active Laravel RateLimiter cooldown buckets associated with the latest 429 event on this group.
     *
     * @return array{ok: bool, cleared_keys: int, message: string, details: array<string, mixed>}
     */
    public function clearRateLimitForGroup(ErrorGroup $group): array
    {
        $events = ErrorEvent::query()
            ->where('group_id', $group->id)
            ->where('http_status', 429)
            ->orderByDesc('occurred_at')
            ->limit(10)
            ->get();

        if ($events->isEmpty()) {
            return [
                'ok' => false,
                'cleared_keys' => 0,
                'message' => 'No recorded 429 throttle events found to clear for this group.',
                'details' => ['cleared_keys' => 0],
            ];
        }

        $keys = [];
        $actorLabels = [];
        foreach ($events as $event) {
            $rl = is_array($event->context['rate_limit'] ?? null) ? $event->context['rate_limit'] : [];
            if (! empty($rl['actor_label'])) {
                $actorLabels[] = (string) $rl['actor_label'];
            }
            foreach ((array) ($rl['throttle_cache_keys'] ?? []) as $key) {
                if (is_string($key) && $key !== '') {
                    $keys[$key] = true;
                }
            }
            if ($event->user_id) {
                $limiter = (string) ($rl['limiter'] ?? 'api');
                $keys[md5($limiter.(string) $event->user_id)] = true;
                $keys[md5('api'.(string) $event->user_id)] = true;
                $keys[sha1((string) $event->user_id)] = true;
            }
        }

        $clearedCount = 0;
        foreach (array_keys($keys) as $cacheKey) {
            RateLimiter::clear($cacheKey);
            $clearedCount++;
        }

        $actorsText = $actorLabels !== [] ? implode(', ', array_values(array_unique(array_slice($actorLabels, 0, 3)))) : 'affected client';

        return [
            'ok' => $clearedCount > 0,
            'cleared_keys' => $clearedCount,
            'message' => $clearedCount > 0
                ? "Cleared {$clearedCount} active rate-limit cooldown key(s) for {$actorsText}."
                : 'No active rate-limit keys could be resolved.',
            'details' => [
                'cleared_keys' => $clearedCount,
                'actors' => array_values(array_unique(array_slice($actorLabels, 0, 3))),
            ],
        ];
    }

    /**
     * @param  list<string>  $recentRoutes15m
     * @return array{probable_cause: string, why_it_happened: string, recommended_action: string}
     */
    private function diagnoseCause(
        string $actorType,
        string $actorLabel,
        string $maskedIp,
        string $method,
        string $routeUri,
        bool $isAuthRoute,
        ?int $maxAttempts,
        int $recent429Count5m,
        array $recentRoutes15m
    ): array {
        $limitText = $maxAttempts ? "{$maxAttempts} req/min" : 'the configured request limit';

        if ($isAuthRoute && $recent429Count5m >= 5) {
            return [
                'probable_cause' => 'credential_stuffing_or_brute_force',
                'why_it_happened' => "Repeated authentication/OTP burst ({$recent429Count5m} blocks in 5m) from {$actorLabel} on {$routeUri}. Likely brute-force probing, credential stuffing, or a stuck retry loop.",
                'recommended_action' => 'Keep cooldown active for suspicious traffic. If a legitimate user is locked out, verify their identity and clear the cooldown.',
            ];
        }

        if ($isAuthRoute) {
            return [
                'probable_cause' => 'auth_retry_burst',
                'why_it_happened' => "Rapid login/OTP/password requests from {$actorLabel} on {$routeUri} exceeded {$limitText}.",
                'recommended_action' => 'Wait for the cooldown window or clear cooldown if a legitimate user mistyped credentials repeatedly.',
            ];
        }

        if ($actorType === 'guest' && count($recentRoutes15m) >= 3) {
            $routeList = implode(', ', array_slice($recentRoutes15m, 0, 4));

            return [
                'probable_cause' => 'automated_scanner_or_bot',
                'why_it_happened' => "Unauthenticated IP {$maskedIp} tripped limits across multiple routes ({$routeList}), consistent with automated scanning or scraping.",
                'recommended_action' => 'Do not lift cooldown unless confirmed as an authorized webhook or integration.',
            ];
        }

        if ($method === 'GET') {
            return [
                'probable_cause' => 'polling_or_refresh_loop',
                'why_it_happened' => "Rapid GET requests from {$actorLabel} to {$routeUri} exceeded {$limitText} — usually multiple open browser tabs, aggressive page refreshes, or a polling loop.",
                'recommended_action' => 'Check whether dashboard polling or multiple open tabs caused the burst; safe to clear cooldown once verified.',
            ];
        }

        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return [
                'probable_cause' => 'rapid_write_or_double_submit',
                'why_it_happened' => "Rapid {$method} submissions from {$actorLabel} to {$routeUri} exceeded {$limitText} — typically rapid double-clicks on a slow connection or automated client retries.",
                'recommended_action' => 'Verify duplicate records were not created, then clear cooldown if the customer is blocked.',
            ];
        }

        return [
            'probable_cause' => 'general_rate_limit_exceeded',
            'why_it_happened' => "{$actorLabel} exceeded {$limitText} on {$method} {$routeUri}.",
            'recommended_action' => 'Inspect request cadence and clear cooldown only if legitimate.',
        ];
    }

    /**
     * @param  array{probable_cause: string, why_it_happened: string, recommended_action: string}  $diagnosis
     */
    private function notifySuperAdmins(
        ErrorGroup $group,
        string $actorLabel,
        string $routeUri,
        int $recent429Count5m,
        array $diagnosis
    ): void {
        $superAdmins = User::query()
            ->where('role', 'super_admin')
            ->where('is_active', true)
            ->get(['id']);

        foreach ($superAdmins as $admin) {
            NotificationDispatcher::dispatchNotification(
                recipientId: $admin->id,
                type: 'superadmin_rate_limit_spike',
                title: "Request Spike Blocked · {$routeUri}",
                message: "{$actorLabel} hit {$recent429Count5m} rate-limit blocks in 5m on {$routeUri}. Cause: {$diagnosis['probable_cause']}.",
                relatedEntityId: $group->id,
                recipientType: 'super_admin',
                category: 'security',
                data: [
                    'error_group_id' => $group->id,
                    'actor_label' => $actorLabel,
                    'route_uri' => $routeUri,
                    'hits_5m' => $recent429Count5m,
                    'probable_cause' => $diagnosis['probable_cause'],
                ],
                actionUrl: '/superadmin/system-errors?error_id='.$group->id,
                priority: 'high',
                idempotencyKey: hash('sha256', "superadmin_rate_limit_spike:{$admin->id}:{$group->id}:".Str::uuid()),
                channels: ['in_app'],
            );
        }
    }

    /**
     * @return list<string>
     */
    private function computeThrottleCacheKeys(
        Request $request,
        string $limiter,
        ?User $user,
        ?string $ip,
        ?string $attemptedIdentity
    ): array {
        $keys = [];
        if ($user) {
            $keys[] = md5($limiter.(string) $user->id);
            $keys[] = md5('api'.(string) $user->id);
            $keys[] = sha1((string) $user->id);
        }
        if ($ip !== null && $ip !== '') {
            $keys[] = md5($limiter.$ip);
            $keys[] = md5('api'.$ip);
            $keys[] = md5('auth-sensitiveauth-ip:'.$ip);
            if ($attemptedIdentity !== null) {
                $keys[] = md5('auth-sensitive'.$attemptedIdentity.'|'.$ip);
            }
            $domain = $request->route()?->getDomain();
            $keys[] = sha1(($domain ?? '').'|'.$ip);
        }

        return array_values(array_unique($keys));
    }

    private function resolveLimiterName(Request $request, bool $isAuthRoute): string
    {
        if ($isAuthRoute) {
            return 'auth-sensitive';
        }
        $middleware = $request->route()?->gatherMiddleware() ?? [];
        foreach ($middleware as $item) {
            if (is_string($item) && str_starts_with($item, 'throttle:')) {
                $arg = trim(substr($item, strlen('throttle:')));
                if ($arg !== '' && ! str_contains($arg, ',')) {
                    return $arg;
                }

                return 'route_throttle:'.$arg;
            }
        }

        return 'api';
    }

    private function isAuthRoute(string $routeUri): bool
    {
        return (bool) preg_match(
            '#(auth/|login|register|forgot-password|reset-password|verify-2fa|step-up|otp|resend-verification)#i',
            $routeUri
        );
    }

    private function extractAttemptedIdentity(Request $request): ?string
    {
        foreach (['identity', 'email', 'username'] as $field) {
            $val = $request->input($field);
            if (is_string($val) && trim($val) !== '') {
                return Str::limit(trim($val), 80, '');
            }
        }

        return null;
    }

    private function maskIp(?string $ip): string
    {
        if (! $ip) {
            return 'unknown';
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $parts = explode('.', $ip);
            $parts[3] = '*';

            return implode('.', $parts);
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $parts = explode(':', $ip);

            return implode(':', array_slice($parts, 0, 3)).':*';
        }

        return 'unknown';
    }

    private function parseIntHeader(?string $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }

    private function redactUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        return preg_replace_callback('/([?&])([^=]+)=([^&]*)/', function ($matches) {
            if (preg_match('/(password|token|secret|authorization|cookie|card|cvv|id_token|otp|api_key|receipt)/i', $matches[2])) {
                return $matches[1].$matches[2].'=[REDACTED]';
            }

            return $matches[0];
        }, $url);
    }
}
