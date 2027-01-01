<?php

declare(strict_types=1);

namespace App\Domain\System\Services;

use App\Domain\Notification\Services\BrevoMailConfigurator;
use App\Domain\Shared\Services\AuditLogger;
use App\Domain\Shared\Services\CircuitBreakerService;
use App\Models\ErrorGroup;
use App\Models\User;
use App\Support\Errors\ErrorCode;
use App\Support\Errors\RateLimitForensicsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class IncidentRemediationService
{
    /** @var list<string> */
    public const RATE_LIMIT_CODES = [
        'RATE_LIMITED',
        'AUTH_RATE_LIMITED',
        'RATE_LIMIT_EXCEEDED',
    ];

    /** @var list<string> */
    public const USER_EVENT_CODES = [
        'AUTH_INVALID_CREDENTIALS',
        'AUTH_PORTAL_FORBIDDEN',
        'AUTH_TOKEN_INVALID',
        'AUTH_TOKEN_EXPIRED',
        'AUTH_TOKEN_REVOKED',
        'AUTH_ACCOUNT_SUSPENDED',
        'AUTH_FORBIDDEN_ROLE',
        'AUTH_FORBIDDEN_POLICY',
        'AUTH_SOCIAL_VERIFICATION_FAILED',
        'AUTH_SOCIAL_EMAIL_UNVERIFIED',
        'AUTH_SOCIAL_LINK_FORBIDDEN',
        'VALIDATION_FAILED',
        'BOOKING_SLOT_TAKEN',
        'BOOKING_OUTSIDE_HOURS',
        'BOOKING_HOLIDAY',
        'BOOKING_NOTICE_TOO_SHORT',
        'BOOKING_BARBER_UNAVAILABLE',
        'BOOKING_INVALID_TRANSITION',
        'UPLOAD_INVALID',
        'RESOURCE_NOT_FOUND',
        'ROUTE_NOT_FOUND',
        'METHOD_NOT_ALLOWED',
        'FEATURE_DISABLED',
        'APP_UPDATE_REQUIRED',
    ];

    public function __construct(
        private readonly CircuitBreakerService $circuitBreaker,
        private readonly RateLimitForensicsService $rateLimitForensics
    ) {}

    /**
     * @param  Builder<ErrorGroup>  $query
     */
    public function applyGroupTypeFilter(Builder $query, string $groupType): void
    {
        if ($groupType === 'rate_limit') {
            $query->where(function (Builder $q): void {
                $q->where('category', 'rate_limit')
                    ->orWhereIn('error_code', self::RATE_LIMIT_CODES);
            });

            return;
        }

        if ($groupType === 'user_auth') {
            $query->whereNotIn('error_code', self::RATE_LIMIT_CODES)
                ->where('category', '!=', 'rate_limit')
                ->where(function (Builder $q): void {
                    $q->whereIn('error_code', self::USER_EVENT_CODES)
                        ->orWhereIn('category', ['validation', 'routing']);
                });

            return;
        }

        if ($groupType === 'system') {
            $query->whereNotIn('error_code', array_merge(self::RATE_LIMIT_CODES, self::USER_EVENT_CODES))
                ->whereNotIn('category', ['rate_limit', 'validation', 'routing']);
        }
    }

    /**
     * Describe group classification, actionability, operator guidance, and remediation endpoint capability.
     *
     * @return array{
     *   group_type: string,
     *   actionability: string,
     *   actionability_label: string,
     *   can_remediate: bool,
     *   remediation_action: string|null,
     *   remediation_label: string|null,
     *   operator_hint: string,
     *   honest_note: string
     * }
     */
    public function describe(ErrorGroup $group): array
    {
        $code = strtoupper(trim((string) ($group->error_code ?? '')));
        $category = strtolower(trim((string) ($group->category ?? '')));
        $exception = strtolower(trim((string) ($group->exception_class ?? '')));
        $message = strtolower(trim((string) ($group->sample_message ?? '')));

        $enumCase = ErrorCode::tryFrom($code);
        $baseHint = $enumCase?->operatorHint();

        if ($category === 'rate_limit' || in_array($code, self::RATE_LIMIT_CODES, true)) {
            return [
                'group_type' => 'rate_limit',
                'actionability' => 'auto_fixable',
                'actionability_label' => 'Auto-Fixable',
                'can_remediate' => true,
                'remediation_action' => 'clear_rate_limit',
                'remediation_label' => 'Clear Rate-Limit Cooldown',
                'operator_hint' => $baseHint ?: 'Rate-limit burst recorded. Inspect actor WHO/WHAT/WHY before lifting cooldown.',
                'honest_note' => 'Resets active throttle cooldown buckets in Laravel RateLimiter for affected clients.',
            ];
        }

        if (
            in_array($code, self::USER_EVENT_CODES, true)
            || in_array($category, ['validation', 'routing'], true)
        ) {
            return [
                'group_type' => 'user_auth',
                'actionability' => 'user_action',
                'actionability_label' => 'User / Auth Event',
                'can_remediate' => false,
                'remediation_action' => null,
                'remediation_label' => null,
                'operator_hint' => $baseHint ?: 'Triggered by user input, expired session, or access guard.',
                'honest_note' => 'Triggered by user input or access rules — no server repair required unless spiking from one actor.',
            ];
        }

        if (
            $category === 'payment'
            || str_contains($code, 'PAYMENT')
            || str_contains($exception, 'paystack')
            || str_contains($message, 'paystack')
        ) {
            return [
                'group_type' => 'system',
                'actionability' => 'auto_fixable',
                'actionability_label' => 'Auto-Fixable',
                'can_remediate' => true,
                'remediation_action' => 'fix_payment',
                'remediation_label' => 'Reset Paystack & Reconcile',
                'operator_hint' => $baseHint ?: 'Resets Paystack circuit breaker and reconciles pending transactions.',
                'honest_note' => 'Resets the Paystack circuit breaker and reconciles pending transactions before resolving.',
            ];
        }

        if (
            in_array($category, ['mail', 'notif', 'notification'], true)
            || str_contains($code, 'MAIL')
            || str_contains($exception, 'brevo')
            || str_contains($message, 'brevo')
            || str_contains($message, 'smtp')
        ) {
            return [
                'group_type' => 'system',
                'actionability' => 'auto_fixable',
                'actionability_label' => 'Auto-Fixable',
                'can_remediate' => true,
                'remediation_action' => 'fix_mail',
                'remediation_label' => 'Reset Mail & Retry Queue',
                'operator_hint' => $baseHint ?: 'Resets the mail circuit breaker, verifies Brevo mailer configuration, and retries failed jobs.',
                'honest_note' => 'Resets mail breaker and verifies mailer settings before resolving.',
            ];
        }

        if (
            $code === 'CACHE_UNAVAILABLE'
            || $code === 'JS_RUNTIME_ERROR'
            || str_contains($message, "couldn't resolve component")
            || str_contains($message, 'chunkloaderror')
            || str_contains($message, 'failed to fetch dynamically imported module')
            || str_contains($exception, 'chunkloaderror')
        ) {
            return [
                'group_type' => 'system',
                'actionability' => 'auto_fixable',
                'actionability_label' => 'Auto-Fixable',
                'can_remediate' => true,
                'remediation_action' => 'fix_cache',
                'remediation_label' => 'Flush Caches & Verify',
                'operator_hint' => $code === 'JS_RUNTIME_ERROR'
                    ? 'Often caused by browsers holding stale chunks right after a web deploy. Automatic chunk recovery reloads the client; flushing storefront caches keeps endpoints fresh.'
                    : ($baseHint ?: 'Flushes storefront caches and probes live cache read/write health.'),
                'honest_note' => 'Flushes public storefront caches and runs a live cache roundtrip probe before resolving.',
            ];
        }

        if ($code === 'QUEUE_UNAVAILABLE' || $category === 'queue') {
            return [
                'group_type' => 'system',
                'actionability' => 'auto_fixable',
                'actionability_label' => 'Auto-Fixable',
                'can_remediate' => true,
                'remediation_action' => 'fix_queue',
                'remediation_label' => 'Retry Failed Queue Jobs',
                'operator_hint' => $baseHint ?: 'Re-queues dead-letter failed jobs if present and verifies the queue schema.',
                'honest_note' => 'Re-dispatches failed jobs in failed_jobs before resolving.',
            ];
        }

        if ($code === 'SCHEMA_DRIFT' || str_contains($message, 'sqlstate[42s')) {
            return [
                'group_type' => 'system',
                'actionability' => 'verify_only',
                'actionability_label' => 'Live Verify',
                'can_remediate' => true,
                'remediation_action' => 'check_schema',
                'remediation_label' => 'Verify Pending Migrations',
                'operator_hint' => $baseHint ?: 'Checks live database migrations against repository migration files.',
                'honest_note' => 'Verifies whether any database migrations remain pending. Refuses to close if schema drift persists.',
            ];
        }

        if (in_array($code, ['DB_UNAVAILABLE', 'DB_DEADLOCK', 'EXTERNAL_SERVICE_ERROR', 'NETWORK_TIMEOUT'], true)) {
            return [
                'group_type' => 'system',
                'actionability' => 'verify_only',
                'actionability_label' => 'Live Verify',
                'can_remediate' => true,
                'remediation_action' => 'verify_health',
                'remediation_label' => 'Run Live Health Verify',
                'operator_hint' => $baseHint ?: 'Pings the database, cache, and storage filesystem to confirm recovery.',
                'honest_note' => 'Probes live DB, cache, and storage health; only marks resolved if all checks pass.',
            ];
        }

        return [
            'group_type' => 'system',
            'actionability' => 'code_fix_required',
            'actionability_label' => 'Code Fix Required',
            'can_remediate' => false,
            'remediation_action' => null,
            'remediation_label' => null,
            'operator_hint' => $baseHint ?: 'Unhandled server exception. Inspect event file/line and stack trace below, patch the code, and deploy.',
            'honest_note' => 'Requires a code patch and deploy. Marking Resolved only closes the tracking ticket and will auto-reopen if it recurs.',
        ];
    }

    /**
     * Execute contextual remediation & verification for an ErrorGroup.
     *
     * @return array{ok: bool, resolved: bool, action: string|null, message: string, details: array<string, mixed>, group: ErrorGroup}
     */
    public function remediate(ErrorGroup $group, ?User $actor = null): array
    {
        $descriptor = $this->describe($group);
        $action = $descriptor['remediation_action'];

        if (! $descriptor['can_remediate'] || $action === null) {
            return [
                'ok' => false,
                'resolved' => false,
                'action' => null,
                'message' => $descriptor['honest_note'],
                'details' => [
                    'actionability' => $descriptor['actionability'],
                    'error_code' => $group->error_code,
                ],
                'group' => $group,
            ];
        }

        try {
            [$ok, $message, $details] = match ($action) {
                'fix_payment' => $this->runFixPayment(),
                'fix_mail' => $this->runFixMail(),
                'fix_cache' => $this->runFixCache(),
                'fix_queue' => $this->runFixQueue(),
                'check_schema' => $this->runCheckSchema(),
                'clear_rate_limit' => $this->runClearRateLimit($group),
                'verify_health' => $this->runVerifyHealth(),
                default => [false, "Unsupported remediation action [{$action}].", []],
            };
        } catch (Throwable $e) {
            $ok = false;
            $message = 'Remediation check failed: '.$e->getMessage();
            $details = ['exception' => class_basename($e)];
        }

        $resolved = false;
        if ($ok && $group->status !== 'resolved') {
            $group->status = 'resolved';
            $group->resolved_at = now();
            $group->resolved_by = $actor?->id;
            $group->resolution_note = Str::limit(
                "Verified via {$descriptor['remediation_label']}: {$message}",
                980
            );
            $group->save();
            $resolved = true;
        }

        AuditLogger::log('errors.remediated', 'SystemHealth', $actor, [], [
            'error_group_id' => $group->id,
            'error_code' => $group->error_code,
            'action' => $action,
            'ok' => $ok,
            'resolved' => $resolved,
            'details' => $details,
        ]);

        Cache::forget(OperationsHealthService::REPORT_CACHE_KEY);

        $fresh = $group->fresh() ?? $group;

        return [
            'ok' => $ok,
            'resolved' => $resolved,
            'action' => $action,
            'message' => $message,
            'details' => $details,
            'group' => $fresh,
        ];
    }

    /** @return array{0: bool, 1: string, 2: array<string, mixed>} */
    private function runFixPayment(): array
    {
        $this->circuitBreaker->reset('paystack');
        $exitCode = Artisan::call('payments:reconcile', ['--minutes' => 1, '--limit' => 50]);
        $breakerState = (string) ($this->circuitBreaker->getStatus('paystack')['state'] ?? 'unknown');
        $ok = ($exitCode === 0) && ($breakerState === 'closed');

        return [
            $ok,
            $ok
                ? 'Paystack circuit breaker reset to closed and recent pending payments reconciled.'
                : "Paystack verification returned state [{$breakerState}] (exit {$exitCode}).",
            ['breaker_state' => $breakerState, 'reconcile_exit' => $exitCode],
        ];
    }

    /** @return array{0: bool, 1: string, 2: array<string, mixed>} */
    private function runFixMail(): array
    {
        $this->circuitBreaker->reset('resend');
        BrevoMailConfigurator::hydrate();

        $mailer = (string) config('mail.default', 'log');
        $from = (string) config('mail.from.address', '');
        $retried = 0;

        if (Schema::hasTable('failed_jobs') && DB::table('failed_jobs')->count() > 0) {
            Artisan::call('queue:retry', ['id' => ['all']]);
            $retried = 1;
        }

        $breakerState = (string) ($this->circuitBreaker->getStatus('resend')['state'] ?? 'unknown');
        $ok = ($breakerState === 'closed') && ($from !== '');

        return [
            $ok,
            $ok
                ? "Mail breaker reset and mailer [{$mailer}] verified (from {$from})."
                : 'Mail breaker reset, but sender address or mailer configuration is incomplete.',
            ['mailer' => $mailer, 'from_configured' => $from !== '', 'breaker_state' => $breakerState, 'retried_queue' => $retried === 1],
        ];
    }

    /** @return array{0: bool, 1: string, 2: array<string, mixed>} */
    private function runFixCache(): array
    {
        foreach (OperationsHealthService::PUBLIC_CACHE_KEYS as $key) {
            Cache::forget($key);
        }
        Artisan::call('view:clear');

        $probeKey = 'ops_err_probe_'.Str::random(6);
        $probeVal = Str::random(10);
        Cache::put($probeKey, $probeVal, 15);
        $hit = Cache::get($probeKey) === $probeVal;
        Cache::forget($probeKey);

        return [
            $hit,
            $hit
                ? 'Storefront and view caches cleared; live cache probe succeeded.'
                : 'Storefront caches cleared, but live cache read-back verification failed.',
            ['cache_driver' => (string) config('cache.default'), 'probe_ok' => $hit],
        ];
    }

    /** @return array{0: bool, 1: string, 2: array<string, mixed>} */
    private function runFixQueue(): array
    {
        if (! Schema::hasTable('failed_jobs')) {
            return [false, 'The failed_jobs table is not present in the database.', ['table_present' => false]];
        }

        $beforeCount = DB::table('failed_jobs')->count();
        if ($beforeCount > 0) {
            $exit = Artisan::call('queue:retry', ['id' => ['all']]);
            $ok = $exit === 0;

            return [
                $ok,
                $ok
                    ? "Queued {$beforeCount} failed job(s) for retry."
                    : 'Failed to re-dispatch failed jobs from dead-letter queue.',
                ['before_count' => $beforeCount, 'retry_exit' => $exit],
            ];
        }

        return [true, 'Dead-letter queue is empty and queue schema verified.', ['before_count' => 0]];
    }

    /** @return array{0: bool, 1: string, 2: array<string, mixed>} */
    private function runCheckSchema(): array
    {
        DB::select('SELECT 1');

        if (! Schema::hasTable('migrations')) {
            return [false, 'Migrations table does not exist in active database.', ['pending_migrations' => []]];
        }

        $ran = DB::table('migrations')->pluck('migration')->all();
        $files = glob(database_path('migrations/*.php')) ?: [];
        $disk = array_map(static fn (string $path): string => basename($path, '.php'), $files);
        $pending = array_values(array_diff($disk, $ran));

        if ($pending === []) {
            return [
                true,
                'Schema check passed: zero pending migrations in the live database.',
                ['pending_count' => 0, 'pending_migrations' => []],
            ];
        }

        $sample = implode(', ', array_slice($pending, 0, 5));

        return [
            false,
            count($pending)." pending migration(s) detected: {$sample}. Run php artisan migrate --force before closing.",
            ['pending_count' => count($pending), 'pending_migrations' => array_slice($pending, 0, 10)],
        ];
    }

    /** @return array{0: bool, 1: string, 2: array<string, mixed>} */
    private function runClearRateLimit(ErrorGroup $group): array
    {
        $res = $this->rateLimitForensics->clearRateLimitForGroup($group);

        return [$res['ok'], $res['message'], $res['details']];
    }

    /** @return array{0: bool, 1: string, 2: array<string, mixed>} */
    private function runVerifyHealth(): array
    {
        $start = hrtime(true);
        DB::select('SELECT 1');
        $dbMs = round((hrtime(true) - $start) / 1e6, 2);

        $probeKey = 'ops_health_verify_'.Str::random(6);
        Cache::put($probeKey, 'ok', 10);
        $cacheOk = Cache::get($probeKey) === 'ok';
        Cache::forget($probeKey);

        $storageWritable = is_writable(storage_path('framework'));
        $ok = $cacheOk && $storageWritable;

        return [
            $ok,
            $ok
                ? "Live health verify passed (DB {$dbMs} ms, cache OK, storage writable)."
                : 'Health verify detected an unhealthy dependency.',
            ['db_ms' => $dbMs, 'cache_ok' => $cacheOk, 'storage_writable' => $storageWritable],
        ];
    }
}
