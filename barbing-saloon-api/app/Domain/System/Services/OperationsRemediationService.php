<?php

declare(strict_types=1);

namespace App\Domain\System\Services;

use App\Domain\Notification\Services\BrevoMailConfigurator;
use App\Domain\Shared\Services\AuditLogger;
use App\Domain\Shared\Services\CircuitBreakerService;
use App\Models\ErrorGroup;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

class OperationsRemediationService
{
    private const LOCKED_ACTIONS = [
        'create_backup',
        'encrypt_records',
        'reconcile_paystack',
        'run_sweeper',
        'retry_all_failed_jobs',
        'replay_fallback_errors',
        'auto_fix_all',
        'resolve_all_open_errors',
        'clear_all_failed_jobs',
        'rechain_audit_logs',
    ];

    public function __construct(
        protected OperationsHealthService $healthService,
        protected ?CircuitBreakerService $circuitBreaker = null
    ) {
        $this->circuitBreaker ??= app(CircuitBreakerService::class);
    }

    /**
     * Execute an allowlisted, audited remediation directly from the Super Admin Operations console.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function remediate(string $action, array $params = [], ?User $actor = null): array
    {
        $lock = null;
        if (in_array($action, self::LOCKED_ACTIONS, true)) {
            $lock = Cache::lock("ops:remediate:{$action}", 30);
            if (! $lock->get()) {
                return [
                    'ok' => false,
                    'locked' => true,
                    'action' => $action,
                    'message' => "Action [{$action}] is already running. Please wait a moment.",
                    'output' => '',
                ];
            }
        }

        $ok = true;
        $output = '';
        $message = 'Remediation executed.';
        $resultSummary = ['ok' => true];

        try {
            switch ($action) {
                case 'reset_breaker':
                    $target = trim((string) ($params['target'] ?? ''));
                    if (! in_array($target, ['paystack', 'resend'], true)) {
                        throw new InvalidArgumentException("Unsupported circuit breaker target [{$target}].");
                    }
                    $this->circuitBreaker->reset($target);
                    $label = $target === 'paystack' ? 'Paystack Payments' : 'Email Delivery';
                    $message = "Circuit breaker for {$label} reset to closed (healthy).";
                    $output = "state=closed, failures=0, target={$target}";
                    $resultSummary['target'] = $target;
                    break;

                case 'run_sweeper':
                    $exit = Artisan::call('bookings:release-unpaid');
                    $ok = $exit === 0;
                    $output = trim(Artisan::output());
                    $message = $ok
                        ? 'Expired unpaid booking holds swept cleanly.'
                        : 'Booking sweeper completed with warnings.';
                    $resultSummary['exit_code'] = $exit;
                    break;

                case 'flush_cache':
                    $cleared = [];
                    foreach (OperationsHealthService::PUBLIC_CACHE_KEYS as $key) {
                        Cache::forget($key);
                        $cleared[] = $key;
                    }
                    Artisan::call('view:clear');
                    $viewOutput = trim(Artisan::output());
                    $message = 'Public storefront & catalogue caches cleared safely (auth & 2FA state preserved).';
                    $output = 'Cleared keys: '.implode(', ', $cleared).($viewOutput !== '' ? "\n{$viewOutput}" : '');
                    $resultSummary['keys_cleared'] = count($cleared);
                    break;

                case 'retry_failed_job':
                    $jobId = (int) ($params['job_id'] ?? 0);
                    if ($jobId <= 0 || ! Schema::hasTable('failed_jobs') || ! DB::table('failed_jobs')->where('id', $jobId)->exists()) {
                        throw new InvalidArgumentException("Failed job #{$jobId} was not found.");
                    }
                    $exit = Artisan::call('queue:retry', ['id' => [(string) $jobId]]);
                    $ok = $exit === 0;
                    $output = trim(Artisan::output());
                    $message = $ok
                        ? "Failed job #{$jobId} queued for retry."
                        : "Failed job #{$jobId} retry returned a warning.";
                    $resultSummary['job_id'] = $jobId;
                    $resultSummary['exit_code'] = $exit;
                    break;

                case 'retry_all_failed_jobs':
                    if (! Schema::hasTable('failed_jobs')) {
                        throw new InvalidArgumentException('The failed_jobs table is not available.');
                    }
                    $exit = Artisan::call('queue:retry', ['id' => ['all']]);
                    $ok = $exit === 0;
                    $output = trim(Artisan::output());
                    $message = $ok
                        ? 'All failed background jobs queued for retry.'
                        : 'Queue retry returned a warning.';
                    $resultSummary['exit_code'] = $exit;
                    break;

                case 'dismiss_failed_job':
                    $jobId = (int) ($params['job_id'] ?? 0);
                    if ($jobId <= 0 || ! Schema::hasTable('failed_jobs') || ! DB::table('failed_jobs')->where('id', $jobId)->exists()) {
                        throw new InvalidArgumentException("Failed job #{$jobId} was not found.");
                    }
                    $exit = Artisan::call('queue:forget', ['id' => $jobId]);
                    $ok = $exit === 0;
                    $output = trim(Artisan::output());
                    $message = $ok
                        ? "Failed job #{$jobId} removed from the dead-letter queue."
                        : "Removing failed job #{$jobId} returned a warning.";
                    $resultSummary['job_id'] = $jobId;
                    $resultSummary['exit_code'] = $exit;
                    break;

                case 'resolve_error_group':
                    $groupId = (int) ($params['error_group_id'] ?? 0);
                    $group = ErrorGroup::query()->find($groupId);
                    if (! $group) {
                        throw new InvalidArgumentException("Error group #{$groupId} was not found.");
                    }
                    $note = trim((string) ($params['resolution_note'] ?? ''));
                    $group->update([
                        'status' => 'resolved',
                        'resolved_by' => $actor?->id,
                        'resolved_at' => Carbon::now(),
                        'resolution_note' => $note !== '' ? $note : 'Resolved via Super Admin Operations console.',
                    ]);
                    $message = "Incident #{$group->id} ({$group->error_code}) marked as resolved.";
                    $output = "error_group_id={$group->id}, status=resolved";
                    $resultSummary['error_group_id'] = $group->id;
                    break;

                case 'replay_fallback_errors':
                    $exit = Artisan::call('errors:replay');
                    $ok = $exit === 0;
                    $output = trim(Artisan::output());
                    $message = $ok
                        ? 'Fallback error logs replayed into the incident vault.'
                        : 'Fallback error replay completed with warnings.';
                    $resultSummary['exit_code'] = $exit;
                    break;

                case 'create_backup':
                    $exit = Artisan::call('db:backup', ['--encrypt' => true]);
                    $ok = $exit === 0;
                    $output = trim(Artisan::output());
                    $message = $ok
                        ? 'Encrypted database backup snapshot created.'
                        : 'Backup command returned a warning or unsupported driver notice.';
                    $resultSummary['exit_code'] = $exit;
                    break;

                case 'encrypt_records':
                    $exit = Artisan::call('security:encrypt-existing-records');
                    $ok = $exit === 0;
                    $output = trim(Artisan::output());
                    $message = $ok
                        ? 'Sensitive PII records encrypted and blind indexes backfilled.'
                        : 'Encryption backfill completed with warnings.';
                    $resultSummary['exit_code'] = $exit;
                    break;

                case 'reconcile_paystack':
                    $exit = Artisan::call('payments:reconcile', ['--minutes' => 1, '--limit' => 50]);
                    $ok = $exit === 0;
                    $output = trim(Artisan::output());
                    $message = $ok
                        ? 'Pending Paystack transactions reconciled against gateway.'
                        : 'Paystack reconciliation finished with warnings.';
                    $resultSummary['exit_code'] = $exit;
                    break;

                case 'run_diagnostic':
                    $target = trim((string) ($params['target'] ?? ''));
                    [$diagMessage, $diagOutput, $diagOk] = $this->runFocusedDiagnostic($target);
                    $ok = $diagOk;
                    $message = $diagMessage;
                    $output = $diagOutput;
                    $resultSummary['target'] = $target;
                    break;

                case 'resolve_all_open_errors':
                    if (! Schema::hasTable('error_groups')) {
                        throw new InvalidArgumentException('The error_groups table is not available.');
                    }
                    $note = trim((string) ($params['resolution_note'] ?? ''));
                    $updatedCount = ErrorGroup::query()
                        ->whereIn('status', ['open', 'acknowledged'])
                        ->update([
                            'status' => 'resolved',
                            'resolved_by' => $actor?->id,
                            'resolved_at' => Carbon::now(),
                            'resolution_note' => $note !== '' ? $note : 'Bulk resolved via Super Admin Operations console.',
                        ]);
                    $message = $updatedCount > 0
                        ? "Resolved {$updatedCount} open error group(s)."
                        : 'Zero open or acknowledged error groups required resolution.';
                    $output = "resolved_count={$updatedCount}";
                    $resultSummary['resolved_count'] = $updatedCount;
                    break;

                case 'clear_all_failed_jobs':
                    if (! Schema::hasTable('failed_jobs')) {
                        throw new InvalidArgumentException('The failed_jobs table is not available.');
                    }
                    $deletedCount = DB::table('failed_jobs')->delete();
                    $message = $deletedCount > 0
                        ? "Cleared {$deletedCount} failed job(s) from the dead-letter queue."
                        : 'Dead-letter queue is already empty.';
                    $output = "cleared_count={$deletedCount}";
                    $resultSummary['cleared_count'] = $deletedCount;
                    break;

                case 'rechain_audit_logs':
                    $rechainResult = AuditLogger::rechainUnbrokenSegments();
                    $ok = (bool) ($rechainResult['repaired'] ?? false);
                    $updatedRows = (int) ($rechainResult['updated_rows'] ?? 0);
                    if ($ok) {
                        $verification = AuditLogger::verifyChain();
                        $ok = (bool) ($verification['verified'] ?? false);
                        $message = $ok
                            ? "Audit log hash chain repaired and verified ({$updatedRows} row(s) updated)."
                            : 'Audit chain links updated, but a deeper signature mismatch remains.';
                        $output = 'repaired=true, updated_rows='.$updatedRows.', verified='.($ok ? 'true' : 'false');
                    } else {
                        $reason = (string) ($rechainResult['reason'] ?? 'verification_failed');
                        $tamperedId = $rechainResult['tampered_id'] ?? 'unknown';
                        $message = "Refused automatic rechain ({$reason} at ID #{$tamperedId}); manual audit review required.";
                        $output = "repaired=false, reason={$reason}, tampered_id={$tamperedId}";
                    }
                    $resultSummary['rechain'] = $rechainResult;
                    break;

                case 'auto_fix_all':
                    [$autoOk, $autoMessage, $autoOutput, $stepsSummary] = $this->runAutoFixAll($actor);
                    $ok = $autoOk;
                    $message = $autoMessage;
                    $output = $autoOutput;
                    $resultSummary['steps'] = $stepsSummary;
                    break;

                default:
                    throw new InvalidArgumentException("Unsupported remediation action [{$action}].");
            }
        } catch (InvalidArgumentException $e) {
            throw $e;
        } catch (Throwable $e) {
            $ok = false;
            $message = "Action failed: {$e->getMessage()}";
            $output = class_basename($e).': '.$e->getMessage();
            $resultSummary['error'] = $output;
        } finally {
            $lock?->release();
        }

        $resultSummary['ok'] = $ok;

        AuditLogger::log(
            'operations.remediate',
            'Operations',
            $actor,
            [],
            [
                'action' => $action,
                'params' => $params,
                'result' => $resultSummary,
            ]
        );

        $this->healthService->forgetCachedReport();

        return [
            'ok' => $ok,
            'action' => $action,
            'message' => $message,
            'output' => $output,
            'report' => $this->healthService->inspect(forceRefresh: true),
        ];
    }

    /**
     * @return array{0: string, 1: string, 2: bool}
     */
    private function runFocusedDiagnostic(string $target): array
    {
        return match ($target) {
            'database' => (function (): array {
                $start = hrtime(true);
                DB::select('SELECT 1');
                $ms = round((hrtime(true) - $start) / 1e6, 2);

                return ["Database ping succeeded in {$ms} ms.", 'driver='.DB::connection()->getDriverName().", latency_ms={$ms}", true];
            })(),
            'cache' => (function (): array {
                $key = 'ops_diag_'.Str::random(6);
                $val = Str::random(12);
                $start = hrtime(true);
                Cache::put($key, $val, 10);
                $hit = Cache::get($key) === $val;
                Cache::forget($key);
                $ms = round((hrtime(true) - $start) / 1e6, 2);

                return [
                    $hit ? "Cache probe passed in {$ms} ms." : 'Cache probe failed to read back test value.',
                    'driver='.config('cache.default').", latency_ms={$ms}, match=".($hit ? 'true' : 'false'),
                    $hit,
                ];
            })(),
            'storage' => (function (): array {
                $path = storage_path('framework');
                $writable = is_writable($path);
                $free = @disk_free_space(storage_path());
                $gb = $free !== false ? round($free / (1024 ** 3), 2) : 'unknown';

                return [
                    $writable ? "Storage is writable ({$gb} GB free)." : 'Storage directory is NOT writable.',
                    "path={$path}, writable=".($writable ? 'true' : 'false').", free_gb={$gb}",
                    $writable,
                ];
            })(),
            'mail' => (function (): array {
                BrevoMailConfigurator::hydrate();
                $mailer = (string) config('mail.default', 'log');
                $from = (string) config('mail.from.address', '');
                $brevo = trim((string) (config('services.brevo.key') ?: Setting::getValue('brevo_api_key') ?: ''));
                $ok = $from !== '' && ($brevo !== '' || in_array($mailer, ['log', 'array'], true) || trim((string) config('mail.mailers.smtp.host', '')) !== '');

                return [
                    $ok ? "Mail configuration verified (mailer: {$mailer})." : 'Mail configuration is missing sender or credentials.',
                    "mailer={$mailer}, from={$from}, brevo_key_present=".($brevo !== '' ? 'true' : 'false'),
                    $ok,
                ];
            })(),
            'paystack' => (function (): array {
                $key = trim((string) (config('services.paystack.secret_key') ?: Setting::getValue('paystack_secret_key') ?: ''));
                $state = (string) ($this->circuitBreaker->getStatus('paystack')['state'] ?? 'closed');
                $ok = $key !== '' && $state === 'closed';

                return [
                    $ok ? 'Paystack key present and circuit breaker is closed.' : 'Paystack check warning: key_present='.($key !== '' ? 'yes' : 'no').", breaker={$state}.",
                    'key_present='.($key !== '' ? 'true' : 'false').", breaker={$state}",
                    $ok,
                ];
            })(),
            default => throw new InvalidArgumentException("Unsupported diagnostic target [{$target}]."),
        };
    }

    /**
     * Inspect active issues and run every distinct safe quick-fix in a single pass.
     *
     * @return array{0: bool, 1: string, 2: string, 3: list<array<string, mixed>>}
     */
    private function runAutoFixAll(?User $actor): array
    {
        $report = $this->healthService->inspect(forceRefresh: true);
        $issues = is_array($report['actionable_issues'] ?? null) ? $report['actionable_issues'] : [];

        $seenKeys = [];
        $plannedFixes = [];
        foreach ($issues as $issue) {
            $quickFix = $issue['quick_fix'] ?? null;
            if (! is_array($quickFix) || empty($quickFix['action'])) {
                continue;
            }
            $act = (string) $quickFix['action'];
            if ($act === 'auto_fix_all') {
                continue;
            }
            $actParams = is_array($quickFix['params'] ?? null) ? $quickFix['params'] : [];
            $dedupeKey = $act.':'.json_encode($actParams);
            if (isset($seenKeys[$dedupeKey])) {
                continue;
            }
            $seenKeys[$dedupeKey] = true;
            $plannedFixes[] = [
                'action' => $act,
                'params' => $actParams,
                'label' => (string) ($quickFix['label'] ?? $act),
            ];
        }

        if ($plannedFixes === []) {
            return [
                true,
                'No auto-fixable issues are currently active.',
                'planned_fixes=0',
                [],
            ];
        }

        $allOk = true;
        $lines = [];
        $steps = [];

        foreach ($plannedFixes as $fix) {
            try {
                [$stepOk, $stepMessage] = $this->runSingleBatchStep($fix['action'], $fix['params'], $actor);
            } catch (Throwable $e) {
                $stepOk = false;
                $stepMessage = $e->getMessage();
            }

            if (! $stepOk) {
                $allOk = false;
            }

            $lines[] = ($stepOk ? '[OK] ' : '[WARN] ').$fix['label'].': '.$stepMessage;
            $steps[] = [
                'action' => $fix['action'],
                'ok' => $stepOk,
                'message' => $stepMessage,
            ];
        }

        $passedCount = count(array_filter($steps, static fn (array $s): bool => $s['ok']));
        $totalCount = count($steps);
        $summaryMsg = $allOk
            ? "Auto-fix completed cleanly across {$totalCount} action(s)."
            : "Auto-fix finished: {$passedCount}/{$totalCount} action(s) succeeded.";

        return [$allOk, $summaryMsg, implode("\n", $lines), $steps];
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array{0: bool, 1: string}
     */
    private function runSingleBatchStep(string $action, array $params, ?User $actor): array
    {
        return match ($action) {
            'reset_breaker' => (function () use ($params): array {
                $target = trim((string) ($params['target'] ?? ''));
                if (! in_array($target, ['paystack', 'resend'], true)) {
                    return [false, "Unsupported breaker target [{$target}]."];
                }
                $this->circuitBreaker->reset($target);

                return [true, "Reset {$target} breaker to closed."];
            })(),
            'run_sweeper' => [Artisan::call('bookings:release-unpaid') === 0, 'Booking sweeper executed.'],
            'flush_cache' => (function (): array {
                foreach (OperationsHealthService::PUBLIC_CACHE_KEYS as $key) {
                    Cache::forget($key);
                }
                Artisan::call('view:clear');

                return [true, 'Storefront & catalogue caches cleared.'];
            })(),
            'retry_all_failed_jobs' => [
                Schema::hasTable('failed_jobs') && Artisan::call('queue:retry', ['id' => ['all']]) === 0,
                'Failed queue jobs queued for retry.',
            ],
            'replay_fallback_errors' => [Artisan::call('errors:replay') === 0, 'Fallback errors replayed.'],
            'encrypt_records' => [Artisan::call('security:encrypt-existing-records') === 0, 'PII records encrypted.'],
            'rechain_audit_logs' => (function (): array {
                $res = AuditLogger::rechainUnbrokenSegments();

                return [(bool) ($res['repaired'] ?? false), 'Audit chain re-linked.'];
            })(),
            'create_backup' => [
                Artisan::call('db:backup', ['--encrypt' => true]) === 0,
                'Encrypted database backup snapshot created.',
            ],
            'reconcile_paystack' => [
                Artisan::call('payments:reconcile', ['--minutes' => 1, '--limit' => 50]) === 0,
                'Pending Paystack transactions reconciled.',
            ],
            'run_diagnostic' => (function () use ($params): array {
                [$msg, , $diagOk] = $this->runFocusedDiagnostic((string) ($params['target'] ?? ''));

                return [$diagOk, $msg];
            })(),
            'resolve_error_group' => (function () use ($params, $actor): array {
                $group = ErrorGroup::query()->find((int) ($params['error_group_id'] ?? 0));
                if (! $group) {
                    return [false, 'Error group not found.'];
                }
                $group->update([
                    'status' => 'resolved',
                    'resolved_by' => $actor?->id,
                    'resolved_at' => Carbon::now(),
                    'resolution_note' => 'Resolved via auto-fix batch.',
                ]);

                return [true, "Resolved incident #{$group->id}."];
            })(),
            default => [false, "Action [{$action}] is not eligible for batch auto-fix."],
        };
    }
}
