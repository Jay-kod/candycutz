<?php

declare(strict_types=1);

namespace App\Support\Errors;

use App\Models\ErrorEvent;
use App\Models\ErrorGroup;
use App\Support\RequestContext;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class ErrorReporter
{
    private const SENSITIVE_REGEX = '/(password|token|secret|authorization|cookie|card|cvv|id_token|otp|api_key|receipt)/i';

    private const MAX_TRACE_BYTES = 16384;

    private const MAX_BODY_BYTES = 4096;

    private const MAX_EVENTS_PER_HOUR = 20;

    public function report(Throwable $e, ?Request $request = null, ?ErrorCode $errorCode = null): void
    {
        try {
            $this->processReport($e, $request, $errorCode);
        } catch (Throwable $fallbackEx) {
            $this->writeFallbackLog($e, $request, $errorCode, $fallbackEx->getMessage());
        }
    }

    /**
     * Ingest client-reported errors (web or mobile).
     *
     * @param  array<string, mixed>  $payload
     */
    public function reportClientEvent(array $payload, ?Request $request = null): void
    {
        try {
            $this->processClientReport($payload, $request);
        } catch (Throwable $fallbackEx) {
            $date = Carbon::now()->format('Y-m-d');
            $filePath = storage_path("logs/error-fallback-{$date}.log");
            File::ensureDirectoryExists(dirname($filePath));
            File::append($filePath, json_encode([
                'timestamp' => Carbon::now()->toIso8601String(),
                'fallback_reason' => 'client_report_fallback: '.$fallbackEx->getMessage(),
                'error_code' => $payload['error_code'] ?? 'CLIENT_ERROR',
                'exception_class' => $payload['name'] ?? 'ClientError',
                'message' => $payload['message'] ?? 'Client reported error',
                'source' => $payload['source'] ?? 'client_web',
                'request_id' => $payload['request_id'] ?? RequestContext::generateRequestId(),
            ])."\n");
        }
    }

    private function processReport(Throwable $e, ?Request $request, ?ErrorCode $errorCode): void
    {
        if ($e instanceof HttpResponseException) {
            return;
        }

        $request = $request ?? (request() instanceof Request ? request() : null);

        $resolvedCode = $errorCode ?? $this->resolveErrorCode($e);
        $category = $resolvedCode->category();
        $severity = $resolvedCode->severity();

        $context = app()->bound(RequestContext::class) ? app(RequestContext::class) : null;
        $requestId = $context?->requestId() ?? RequestContext::generateRequestId();

        $normFile = $this->normalisePath($e->getFile());
        $line = $e->getLine();
        $exceptionClass = get_class($e);
        $routeUri = $request?->route()?->uri() ?? $request?->path() ?? 'console';

        $fingerprint = sha1($resolvedCode->value.'|'.$exceptionClass.'|'.$normFile.':'.$line.'|'.$routeUri);
        $sampleMessage = $this->normaliseMessage($e->getMessage() ?: $resolvedCode->userMessage());

        $source = app()->runningInConsole() ? 'console' : 'api';
        $now = Carbon::now();

        // 1. Group handling with storm control & regression detection
        $group = ErrorGroup::query()->where('fingerprint', $fingerprint)->first();

        if (! $group) {
            $group = new ErrorGroup([
                'fingerprint' => $fingerprint,
                'error_code' => $resolvedCode->value,
                'category' => $category,
                'severity' => $severity,
                'exception_class' => $exceptionClass,
                'sample_message' => $sampleMessage,
                'source' => $source,
                'status' => 'open',
                'occurrences' => 1,
                'first_seen_at' => $now,
                'last_seen_at' => $now,
                'last_request_id' => $requestId,
                'affected_users_count' => ($context?->userId() ? 1 : 0),
            ]);
            $group->save();
            $shouldStoreEvent = true;
        } else {
            $isRegressed = ($group->status === 'resolved');
            $group->occurrences++;
            $group->last_seen_at = $now;
            $group->last_request_id = $requestId;

            if ($isRegressed) {
                $group->status = 'open';
                $group->regressed_at = $now;
            }

            if ($context?->userId()) {
                // Increment affected user if this user hasn't been seen for this group
                $alreadyCounted = ErrorEvent::query()
                    ->where('group_id', $group->id)
                    ->where('user_id', $context->userId())
                    ->exists();
                if (! $alreadyCounted) {
                    $group->affected_users_count++;
                }
            }

            $group->save();

            // Storm control: at most 20 events per hour
            $recentEventsCount = ErrorEvent::query()
                ->where('group_id', $group->id)
                ->where('occurred_at', '>=', $now->copy()->subHour())
                ->count();

            $shouldStoreEvent = ($recentEventsCount < self::MAX_EVENTS_PER_HOUR);
        }

        if (! $shouldStoreEvent) {
            return;
        }

        // 2. Prepare event data
        $ip = $request?->ip() ?? $context?->ip();
        $ipHash = $ip ? hash_hmac('sha256', $ip, (string) config('app.key', 'candycutz_salt')) : null;

        $sanitisedContext = $this->extractAndSanitiseContext($e, $request);
        $truncatedTrace = $this->formatCollapsedTrace($e);

        $event = new ErrorEvent([
            'group_id' => $group->id,
            'request_id' => $requestId,
            'occurred_at' => $now,
            'http_status' => $resolvedCode->status(),
            'method' => $request?->method() ?? $context?->method(),
            'route_uri' => $routeUri,
            'url_redacted' => $this->redactUrl($request?->fullUrl()),
            'user_id' => $context?->userId() ?? $request?->user()?->id,
            'role' => $context?->role() ?? ($request?->user()?->role instanceof \BackedEnum ? $request->user()->role->value : (string) ($request?->user()->role ?? '')),
            'client' => $context?->client(),
            'app_version' => $context?->appVersion(),
            'device_label' => $context?->deviceId(),
            'ip_hash' => $ipHash,
            'user_agent' => $request?->userAgent(),
            'exception_class' => $exceptionClass,
            'message' => $e->getMessage() ?: $resolvedCode->userMessage(),
            'file' => $normFile,
            'line' => $line,
            'trace' => $truncatedTrace,
            'context' => $sanitisedContext,
            'previous' => $e->getPrevious() ? get_class($e->getPrevious()).': '.$e->getPrevious()->getMessage() : null,
            'duration_ms' => $context?->durationMs(),
            'memory_mb' => round(memory_get_usage(true) / 1024 / 1024, 2),
        ]);

        $event->save();
    }

    /**
     * Process and store a client error event with storm control & idempotency.
     *
     * @param  array<string, mixed>  $payload
     */
    private function processClientReport(array $payload, ?Request $request): void
    {
        $eventId = $payload['event_id'] ?? null;
        if ($eventId) {
            $exists = ErrorEvent::query()
                ->where('context->event_id', $eventId)
                ->exists();
            if ($exists) {
                return; // Idempotent skip
            }
        }

        $source = (string) ($payload['source'] ?? 'client_web');
        $name = (string) ($payload['name'] ?? 'ClientError');
        $rawMessage = (string) ($payload['message'] ?? 'Unknown client error');
        $errorCode = (string) ($payload['error_code'] ?? 'CLIENT_ERROR');
        $severity = (string) ($payload['level'] ?? $payload['severity'] ?? 'error');
        $route = (string) ($payload['route'] ?? ($request?->path() ?? '/'));
        $requestId = (string) ($payload['request_id'] ?? RequestContext::generateRequestId());

        $sampleMessage = $this->normaliseMessage($rawMessage);
        $fingerprint = sha1($source.'|'.$errorCode.'|'.$name.'|'.$route);

        $now = isset($payload['occurred_at']) ? Carbon::parse($payload['occurred_at']) : Carbon::now();

        // 1. Error Group
        $group = ErrorGroup::query()->where('fingerprint', $fingerprint)->first();
        if (! $group) {
            $group = new ErrorGroup([
                'fingerprint' => $fingerprint,
                'error_code' => $errorCode,
                'category' => 'client',
                'severity' => in_array($severity, ['critical', 'error', 'warning', 'info'], true) ? $severity : 'error',
                'exception_class' => $name,
                'sample_message' => $sampleMessage,
                'source' => $source,
                'status' => 'open',
                'occurrences' => 1,
                'first_seen_at' => $now,
                'last_seen_at' => $now,
                'last_request_id' => $requestId,
                'affected_users_count' => ($request?->user()?->id ? 1 : 0),
            ]);
            $group->save();
            $shouldStoreEvent = true;
        } else {
            $group->occurrences++;
            $group->last_seen_at = $now;
            $group->last_request_id = $requestId;
            if ($group->status === 'resolved') {
                $group->status = 'open';
                $group->regressed_at = $now;
            }
            if ($request?->user()?->id) {
                $alreadyCounted = ErrorEvent::query()
                    ->where('group_id', $group->id)
                    ->where('user_id', $request->user()->id)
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

        if (! $shouldStoreEvent) {
            return;
        }

        // 2. Error Event
        $ip = $request?->ip();
        $ipHash = $ip ? hash_hmac('sha256', $ip, (string) config('app.key', 'candycutz_salt')) : null;

        $stack = (string) ($payload['stack'] ?? '');
        if (strlen($stack) > 8192) {
            $stack = substr($stack, 0, 8192)."\n... [stack truncated]";
        }

        $contextData = [
            'event_id' => $eventId,
            'network_state' => $payload['network_state'] ?? null,
            'platform' => $payload['platform'] ?? null,
            'breadcrumbs' => $this->redactData($payload['breadcrumbs'] ?? []),
            'api_request' => $this->sanitiseApiRequest($payload['api_request'] ?? null),
        ];

        $event = new ErrorEvent([
            'group_id' => $group->id,
            'request_id' => $requestId,
            'occurred_at' => $now,
            'http_status' => (int) ($payload['http_status'] ?? 0),
            'method' => (string) ($payload['method'] ?? 'CLIENT'),
            'route_uri' => $route,
            'url_redacted' => $route,
            'user_id' => $request?->user()?->id,
            'role' => $request?->user()?->role instanceof \BackedEnum ? $request->user()->role->value : (string) ($request?->user()->role ?? ''),
            'client' => $source,
            'app_version' => (string) ($payload['app_version'] ?? $request?->header('X-App-Version') ?? ''),
            'device_label' => (string) ($payload['device'] ?? $request?->header('X-Device-Id') ?? ''),
            'ip_hash' => $ipHash,
            'user_agent' => $request?->userAgent(),
            'exception_class' => $name,
            'message' => $rawMessage,
            'file' => null,
            'line' => null,
            'trace' => $stack,
            'context' => $contextData,
            'duration_ms' => null,
            'memory_mb' => null,
        ]);

        $event->save();
    }

    /**
     * @return array{method: string, path: string, timeout_ms: int|null, elapsed_ms: int|null, retry_count: int, error_code: string}|null
     */
    private function sanitiseApiRequest(mixed $request): ?array
    {
        if (! is_array($request) || ! is_string($request['path'] ?? null)) {
            return null;
        }

        $path = parse_url($request['path'], PHP_URL_PATH);
        if (! is_string($path) || ! str_starts_with($path, '/')) {
            return null;
        }

        $method = strtoupper((string) ($request['method'] ?? 'GET'));
        if (! in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'], true)) {
            $method = 'GET';
        }

        $boundedInteger = static function (mixed $value, int $maximum): ?int {
            if (! is_numeric($value)) {
                return null;
            }

            return max(0, min((int) $value, $maximum));
        };

        $errorCode = is_string($request['error_code'] ?? null)
            ? substr($request['error_code'], 0, 64)
            : 'CLIENT_ERROR';

        return [
            'method' => $method,
            'path' => substr($path, 0, 255),
            'timeout_ms' => $boundedInteger($request['timeout_ms'] ?? null, 600000),
            'elapsed_ms' => $boundedInteger($request['elapsed_ms'] ?? null, 600000),
            'retry_count' => $boundedInteger($request['retry_count'] ?? null, 5) ?? 0,
            'error_code' => $errorCode,
        ];
    }

    private function resolveErrorCode(Throwable $e): ErrorCode
    {
        if ($e instanceof AppException) {
            return $e->getErrorCode();
        }

        if ($e instanceof ThrottleRequestsException) {
            return ErrorCode::RATE_LIMITED;
        }

        if ($e instanceof ValidationException) {
            return ErrorCode::VALIDATION_FAILED;
        }

        if ($e instanceof AuthenticationException) {
            return ErrorCode::AUTH_TOKEN_INVALID;
        }

        if ($e instanceof AuthorizationException || $e instanceof AccessDeniedHttpException) {
            return ErrorCode::AUTH_FORBIDDEN_ROLE;
        }

        if ($e instanceof ModelNotFoundException || $e instanceof NotFoundHttpException) {
            return ErrorCode::RESOURCE_NOT_FOUND;
        }

        if ($e instanceof MethodNotAllowedHttpException) {
            return ErrorCode::METHOD_NOT_ALLOWED;
        }

        if ($e instanceof TokenMismatchException) {
            return ErrorCode::AUTH_TOKEN_EXPIRED;
        }

        if ($e instanceof RequestException) {
            return ErrorCode::EXTERNAL_SERVICE_ERROR;
        }

        if ($e instanceof QueryException) {
            $state = $e->getCode();

            return match ($state) {
                '2002', '2006', 'HY000' => ErrorCode::DB_UNAVAILABLE,
                '40001', '1213' => ErrorCode::DB_DEADLOCK,
                '23000', '1062', '1452' => ErrorCode::DB_CONSTRAINT_VIOLATION,
                '42S22', '42S02' => ErrorCode::SCHEMA_DRIFT,
                default => ErrorCode::DB_UNAVAILABLE,
            };
        }

        return ErrorCode::SERVER_ERROR;
    }

    private function normalisePath(string $file): string
    {
        $base = base_path();

        return str_replace([$base.DIRECTORY_SEPARATOR, $base.'/'], '', $file);
    }

    private function normaliseMessage(string $message): string
    {
        // Strip UUIDs
        $msg = preg_replace('/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}/i', '<uuid>', $message) ?? $message;

        // Strip standalone numeric IDs
        return preg_replace('/\b\d+\b/', '<num>', $msg) ?? $msg;
    }

    private function redactUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        return preg_replace_callback('/([?&])([^=]+)=([^&]*)/', function ($matches) {
            if (preg_match(self::SENSITIVE_REGEX, $matches[2])) {
                return $matches[1].$matches[2].'=[REDACTED]';
            }

            return $matches[0];
        }, $url);
    }

    /**
     * @return array<string, mixed>
     */
    public function redactData(mixed $data): mixed
    {
        if (is_array($data)) {
            $redacted = [];
            foreach ($data as $key => $value) {
                if (is_string($key) && preg_match(self::SENSITIVE_REGEX, $key)) {
                    $redacted[$key] = '[REDACTED]';
                } else {
                    $redacted[$key] = $this->redactData($value);
                }
            }

            return $redacted;
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function extractAndSanitiseContext(Throwable $e, ?Request $request): array
    {
        $context = [];

        if ($e instanceof AppException) {
            $context['custom'] = $this->redactData($e->getCustomContext());
            $context['details'] = $this->redactData($e->getDetails());
        }

        if ($e instanceof ValidationException) {
            $context['validation_errors'] = $this->redactData($e->errors());
        }

        if ($request) {
            // Request payload sanitized
            $allInput = $request->all();
            foreach ($request->allFiles() as $key => $file) {
                if ($file instanceof UploadedFile) {
                    $allInput[$key] = [
                        'filename' => $file->getClientOriginalName(),
                        'size' => $file->getSize(),
                        'mime' => $file->getMimeType(),
                    ];
                }
            }

            $sanitisedInput = $this->redactData($allInput);
            $jsonInput = json_encode($sanitisedInput);
            if ($jsonInput && strlen($jsonInput) > self::MAX_BODY_BYTES) {
                $sanitisedInput = ['keys' => array_keys($allInput), 'truncated' => true];
            }
            $context['request_input'] = $sanitisedInput;
            $context['headers'] = $this->redactData($request->headers->all());
        }

        return $context;
    }

    private function formatCollapsedTrace(Throwable $e): string
    {
        $frames = [];
        $base = base_path();

        foreach ($e->getTrace() as $index => $frame) {
            $file = isset($frame['file']) ? str_replace([$base.DIRECTORY_SEPARATOR, $base.'/'], '', $frame['file']) : '[internal]';
            $line = $frame['line'] ?? '?';
            $call = ($frame['class'] ?? '').($frame['type'] ?? '').($frame['function'] ?? '');

            // Collapse vendor frames into brief summaries
            if (str_starts_with($file, 'vendor/')) {
                $frames[] = "#{$index} [vendor] {$call}";
            } else {
                $frames[] = "#{$index} {$file}:{$line} {$call}";
            }
        }

        $fullTrace = implode("\n", $frames);
        if (strlen($fullTrace) > self::MAX_TRACE_BYTES) {
            return substr($fullTrace, 0, self::MAX_TRACE_BYTES)."\n... [trace truncated]";
        }

        return $fullTrace;
    }

    private function writeFallbackLog(Throwable $e, ?Request $request, ?ErrorCode $errorCode, string $cause): void
    {
        $date = Carbon::now()->format('Y-m-d');
        $filePath = storage_path("logs/error-fallback-{$date}.log");
        $jsonIndexPath = storage_path('logs/db-disconnects.json');

        $sql = null;
        $sqlState = null;
        if ($e instanceof QueryException) {
            $sql = $e->getSql();
            $sqlState = (string) $e->getCode();
        }

        $isConnectionFailure = str_contains($cause, 'server has gone away')
            || str_contains($cause, 'Lost connection')
            || str_contains($cause, 'Connection refused')
            || str_contains($cause, 'access a socket in a way forbidden')
            || in_array($sqlState, ['2002', '2006', 'HY000'], true);

        $payload = [
            'timestamp' => Carbon::now()->toIso8601String(),
            'fallback_reason' => $cause,
            'error_code' => $errorCode->value ?? ($e instanceof AppException ? $e->getErrorCode()->value : ($isConnectionFailure ? 'DB_UNAVAILABLE' : 'SERVER_ERROR')),
            'exception_class' => get_class($e),
            'message' => $e->getMessage(),
            'sql' => $sql,
            'sql_state' => $sqlState,
            'is_connection_failure' => $isConnectionFailure,
            'file' => $this->normalisePath($e->getFile()),
            'line' => $e->getLine(),
            'request_id' => app()->bound(RequestContext::class) ? app(RequestContext::class)->requestId() : RequestContext::generateRequestId(),
            'route_uri' => $request?->route()?->uri() ?? $request?->path() ?? 'console',
        ];

        File::ensureDirectoryExists(dirname($filePath));
        File::append($filePath, json_encode($payload)."\n");

        // Maintain atomic rotating in-memory index for quick admin retrieval
        try {
            $existing = [];
            if (File::exists($jsonIndexPath)) {
                $raw = @file_get_contents($jsonIndexPath);
                $existing = $raw ? (json_decode($raw, true) ?: []) : [];
            }
            array_unshift($existing, $payload);
            $trimmed = array_slice($existing, 0, 50);
            File::put($jsonIndexPath, json_encode($trimmed, JSON_PRETTY_PRINT));
        } catch (Throwable) {
            // Fail-safe: disk log already persisted
        }
    }

    /**
     * Retrieve recent fallback & database disconnect incidents for health diagnostics.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getRecentFallbackIncidents(int $limit = 20): array
    {
        $jsonIndexPath = storage_path('logs/db-disconnects.json');
        if (File::exists($jsonIndexPath)) {
            $raw = @file_get_contents($jsonIndexPath);
            $data = $raw ? (json_decode($raw, true) ?: []) : [];
            if (! empty($data)) {
                return array_slice($data, 0, $limit);
            }
        }

        // Fallback: read today's error fallback log file
        $date = Carbon::now()->format('Y-m-d');
        $filePath = storage_path("logs/error-fallback-{$date}.log");
        if (! File::exists($filePath)) {
            return [];
        }

        $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        $results = [];
        foreach (array_reverse($lines) as $line) {
            $decoded = json_decode($line, true);
            if ($decoded) {
                $results[] = $decoded;
            }
            if (count($results) >= $limit) {
                break;
            }
        }

        return $results;
    }
}
