<?php

declare(strict_types=1);

namespace App\Domain\System\Services;

use App\Domain\Notification\Services\BrevoMailConfigurator;
use App\Domain\Payment\Enums\AppointmentPaymentStatus;
use App\Domain\Shared\Enums\AppointmentStatus;
use App\Domain\Shared\Services\AuditLogger;
use App\Domain\Shared\Services\CircuitBreakerService;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\ErrorEvent;
use App\Models\ErrorGroup;
use App\Models\NotificationDelivery;
use App\Models\Payment;
use App\Models\RefundRequest;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Models\WebhookEvent;
use App\Models\WorkingHour;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

class OperationsHealthService
{
    public const PUBLIC_CACHE_KEYS = [
        'public_settings',
        'public_services',
        'public_barbers',
        'public_categories',
        'public_gallery',
        'public_testimonials',
        'settings.all',
        'public_cms_home',
        'public_cms_about',
        'public_cms_contact',
        'public_cms_heroes',
        'public_cms_features',
        'mail:runtime_config',
    ];

    public const CRITICAL_TABLES = [
        'users',
        'appointments',
        'payments',
        'services',
        'barbers',
        'refund_requests',
        'audit_logs',
        'webhook_events',
    ];

    /**
     * @var array<string, array{name: string, description: string, dependencies: list<string>}>
     */
    private const PILLARS = [
        'booking_flow' => [
            'name' => 'Customer Booking Flow',
            'description' => 'Service discovery, barber availability, slot holds, and confirmations.',
            'dependencies' => ['database', 'booking_engine', 'payments', 'email_delivery', 'cache_performance', 'background_queue', 'incident_monitor'],
        ],
        'revenue_payments' => [
            'name' => 'Revenue, Payments & Refunds',
            'description' => 'Paystack checkout, bank transfer review, webhooks, and refund execution.',
            'dependencies' => ['database', 'payments', 'security_auth', 'background_queue', 'incident_monitor'],
        ],
        'security_access' => [
            'name' => 'Security, Encryption & Audit',
            'description' => 'Authentication, encrypted customer PII, OAuth, and tamper-evident logs.',
            'dependencies' => ['database', 'security_auth', 'email_delivery', 'storage_backups', 'incident_monitor'],
        ],
        'storefront_cms' => [
            'name' => 'Public Storefront & Media',
            'description' => 'Landing page load speed, live CMS updates, media uploads, and catalogues.',
            'dependencies' => ['database', 'booking_engine', 'cache_performance', 'storage_backups', 'incident_monitor'],
        ],
    ];

    public function __construct(
        protected ?CircuitBreakerService $circuitBreaker = null
    ) {
        $this->circuitBreaker ??= app(CircuitBreakerService::class);
    }

    /**
     * Inspect all 9 core system components and compute overall effectiveness and pillar dependencies.
     *
     * @return array<string, mixed>
     */
    public function inspect(): array
    {
        $openErrors = $this->fetchOpenErrors();
        $failedJobs = $this->fetchFailedJobs();

        $components = [
            $this->safeCheck('database', 'Core Database Engine', 20, fn () => $this->checkDatabase()),
            $this->safeCheck('booking_engine', 'Booking & Slot Engine', 14, fn () => $this->checkBookingEngine()),
            $this->safeCheck('payments', 'Payments, Paystack & Refunds', 14, fn () => $this->checkPayments()),
            $this->safeCheck('email_delivery', 'Email & Customer Notifications', 10, fn () => $this->checkEmailDelivery()),
            $this->safeCheck('security_auth', 'Security, Encryption & OAuth', 12, fn () => $this->checkSecurityAuth()),
            $this->safeCheck('cache_performance', 'Cache & Storefront Speed', 8, fn () => $this->checkCachePerformance()),
            $this->safeCheck('background_queue', 'Background Jobs & Dead-Letter Queue', 8, fn () => $this->checkBackgroundQueue($failedJobs)),
            $this->safeCheck('storage_backups', 'Storage & Disaster Recovery Backups', 7, fn () => $this->checkStorageBackups()),
            $this->safeCheck('incident_monitor', 'Live Application Errors & Incidents', 7, fn () => $this->checkIncidentMonitor($openErrors)),
        ];

        $overallScore = $this->computeOverallScore($components);
        $healthyCount = count(array_filter($components, fn ($c) => $c['status'] === 'healthy'));
        $warningCount = count(array_filter($components, fn ($c) => $c['status'] === 'warning'));
        $criticalCount = count(array_filter($components, fn ($c) => $c['status'] === 'critical'));

        $overallStatus = ($criticalCount > 0 || $overallScore < 70)
            ? 'degraded'
            : (($warningCount > 0 || $overallScore < 90) ? 'attention' : 'optimal');

        $pillars = $this->buildPillars($components);
        $actionableIssues = $this->collectActionableIssues($components);

        return [
            'checked_at' => Carbon::now()->toIso8601String(),
            'overall_effectiveness_score' => $overallScore,
            'overall_status' => $overallStatus,
            'summary' => [
                'total_components' => count($components),
                'healthy_count' => $healthyCount,
                'warning_count' => $warningCount,
                'critical_count' => $criticalCount,
                'open_issues_count' => count($actionableIssues),
                'open_errors_count' => count($openErrors),
                'failed_jobs_count' => count($failedJobs),
            ],
            'components' => $components,
            'pillars' => $pillars,
            'actionable_issues' => $actionableIssues,
            'open_errors' => $openErrors,
            'failed_jobs' => $failedJobs,
        ];
    }

    /**
     * Execute an allowlisted, audited remediation directly from the Super Admin Operations console.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function remediate(string $action, array $params = [], ?User $actor = null): array
    {
        $output = '';
        $message = 'Remediation executed.';
        $resultSummary = ['ok' => true];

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
                $output = trim(Artisan::output());
                $message = $exit === 0
                    ? 'Expired unpaid booking holds swept cleanly.'
                    : 'Booking sweeper completed with warnings.';
                $resultSummary['exit_code'] = $exit;
                break;

            case 'flush_cache':
                $cleared = [];
                foreach (self::PUBLIC_CACHE_KEYS as $key) {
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
                $output = trim(Artisan::output());
                $message = "Failed job #{$jobId} queued for retry.";
                $resultSummary['job_id'] = $jobId;
                $resultSummary['exit_code'] = $exit;
                break;

            case 'retry_all_failed_jobs':
                if (! Schema::hasTable('failed_jobs')) {
                    throw new InvalidArgumentException('The failed_jobs table is not available.');
                }
                $exit = Artisan::call('queue:retry', ['id' => ['all']]);
                $output = trim(Artisan::output());
                $message = 'All failed background jobs queued for retry.';
                $resultSummary['exit_code'] = $exit;
                break;

            case 'dismiss_failed_job':
                $jobId = (int) ($params['job_id'] ?? 0);
                if ($jobId <= 0 || ! Schema::hasTable('failed_jobs') || ! DB::table('failed_jobs')->where('id', $jobId)->exists()) {
                    throw new InvalidArgumentException("Failed job #{$jobId} was not found.");
                }
                $exit = Artisan::call('queue:forget', ['id' => $jobId]);
                $output = trim(Artisan::output());
                $message = "Failed job #{$jobId} removed from the dead-letter queue.";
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
                $output = trim(Artisan::output());
                $message = 'Fallback error logs replayed into the incident vault.';
                $resultSummary['exit_code'] = $exit;
                break;

            case 'create_backup':
                $exit = Artisan::call('db:backup', ['--encrypt' => true]);
                $output = trim(Artisan::output());
                $message = $exit === 0
                    ? 'Encrypted database backup snapshot created.'
                    : 'Backup command returned a warning or unsupported driver notice.';
                $resultSummary['exit_code'] = $exit;
                $resultSummary['ok'] = $exit === 0;
                break;

            case 'encrypt_records':
                $exit = Artisan::call('security:encrypt-existing-records');
                $output = trim(Artisan::output());
                $message = $exit === 0
                    ? 'Sensitive PII records encrypted and blind indexes backfilled.'
                    : 'Encryption backfill completed with warnings.';
                $resultSummary['exit_code'] = $exit;
                break;

            case 'reconcile_paystack':
                $exit = Artisan::call('payments:reconcile', ['--minutes' => 1, '--limit' => 50]);
                $output = trim(Artisan::output());
                $message = $exit === 0
                    ? 'Pending Paystack transactions reconciled against gateway.'
                    : 'Paystack reconciliation finished with warnings.';
                $resultSummary['exit_code'] = $exit;
                break;

            case 'run_diagnostic':
                $target = trim((string) ($params['target'] ?? ''));
                [$diagMessage, $diagOutput, $diagOk] = $this->runFocusedDiagnostic($target);
                $message = $diagMessage;
                $output = $diagOutput;
                $resultSummary['target'] = $target;
                $resultSummary['ok'] = $diagOk;
                break;

            default:
                throw new InvalidArgumentException("Unsupported remediation action [{$action}].");
        }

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

        return [
            'action' => $action,
            'message' => $message,
            'output' => $output,
            'report' => $this->inspect(),
        ];
    }

    /**
     * @param  callable(): array<string, mixed>  $callback
     * @return array<string, mixed>
     */
    private function safeCheck(string $id, string $name, int $weight, callable $callback): array
    {
        try {
            $result = $callback();
            $result['id'] = $id;
            $result['name'] = $name;
            $result['weight'] = $weight;
            $result['effectiveness_score'] = max(0, min(100, (int) ($result['effectiveness_score'] ?? 0)));

            return $result;
        } catch (Throwable $e) {
            return [
                'id' => $id,
                'name' => $name,
                'weight' => $weight,
                'status' => 'critical',
                'effectiveness_score' => 0,
                'impact_summary' => "Check failed unexpectedly: {$e->getMessage()}",
                'affects_pillars' => ['booking_flow', 'revenue_payments', 'security_access', 'storefront_cms'],
                'metrics' => ['diagnostic_error' => $e->getMessage()],
                'issues' => [
                    [
                        'id' => "{$id}:check_exception",
                        'severity' => 'critical',
                        'title' => "{$name} diagnostic crashed",
                        'specific_error' => class_basename($e).': '.$e->getMessage(),
                        'effectiveness_impact' => "Removes up to {$weight}% from overall system effectiveness.",
                        'how_to_fix' => [
                            'Open System Errors to inspect the full stack trace.',
                            'Confirm database migrations and environment variables are up to date.',
                        ],
                        'redirect_to' => '/superadmin/system-errors',
                        'redirect_label' => 'Inspect System Errors',
                        'quick_fix' => null,
                    ],
                ],
                'fix_route' => '/superadmin/system-errors',
                'fix_label' => 'Open System Errors',
                'remediation_actions' => [],
            ];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function checkDatabase(): array
    {
        $start = hrtime(true);
        DB::select('SELECT 1');
        $latencyMs = round((hrtime(true) - $start) / 1e6, 2);
        $driver = DB::connection()->getDriverName();

        $missingTables = [];
        foreach (self::CRITICAL_TABLES as $table) {
            if (! Schema::hasTable($table)) {
                $missingTables[] = $table;
            }
        }

        $issues = [];
        $score = 100;
        $status = 'healthy';

        if (! empty($missingTables)) {
            $status = 'critical';
            $score = 30;
            $issues[] = [
                'id' => 'database:missing_tables',
                'severity' => 'critical',
                'title' => 'Critical database tables missing',
                'specific_error' => 'Missing tables: '.implode(', ', $missingTables),
                'effectiveness_impact' => 'Bookings, payments, or audits will fail immediately until schema is synced.',
                'how_to_fix' => [
                    'Run database migrations on the API server (`php artisan migrate --force`).',
                    'Verify the database connection points to the active CandyCutz schema.',
                    'Restore from a verified backup snapshot if tables were dropped accidentally.',
                ],
                'redirect_to' => '/superadmin/backups',
                'redirect_label' => 'Open Backup & Restore',
                'quick_fix' => ['action' => 'run_diagnostic', 'label' => 'Re-test Database', 'params' => ['target' => 'database']],
            ];
        } elseif ($latencyMs > 800) {
            $status = 'critical';
            $score = 45;
            $issues[] = [
                'id' => 'database:high_latency',
                'severity' => 'critical',
                'title' => 'Severe database query latency',
                'specific_error' => "SELECT 1 took {$latencyMs} ms (threshold: 800 ms).",
                'effectiveness_impact' => 'All portals and customer checkout requests will feel slow or time out.',
                'how_to_fix' => [
                    'Check database CPU/memory utilization and active locks in your host console.',
                    'Clear stale storefront caches to reduce read load.',
                    'Take a snapshot before running any maintenance tasks.',
                ],
                'redirect_to' => '/superadmin/health',
                'redirect_label' => 'Open Health Checker',
                'quick_fix' => ['action' => 'flush_cache', 'label' => 'Clear Storefront Cache', 'params' => []],
            ];
        } elseif ($latencyMs > 250) {
            $status = 'warning';
            $score = 75;
            $issues[] = [
                'id' => 'database:elevated_latency',
                'severity' => 'warning',
                'title' => 'Elevated database latency',
                'specific_error' => "SELECT 1 took {$latencyMs} ms (target: < 250 ms).",
                'effectiveness_impact' => 'Noticeable slowdown on booking calendar and payment tables.',
                'how_to_fix' => [
                    'Re-run the database ping to check if latency was a transient spike.',
                    'Review slow endpoints in System Logs.',
                ],
                'redirect_to' => '/superadmin/health',
                'redirect_label' => 'Open Health Checker',
                'quick_fix' => ['action' => 'run_diagnostic', 'label' => 'Re-test Database', 'params' => ['target' => 'database']],
            ];
        }

        return [
            'status' => $status,
            'effectiveness_score' => $score,
            'impact_summary' => 'Backbone for every booking, customer profile, payment ledger, and audit record.',
            'affects_pillars' => ['booking_flow', 'revenue_payments', 'security_access', 'storefront_cms'],
            'metrics' => [
                'driver' => $driver,
                'latency_ms' => $latencyMs,
                'tables_checked' => count(self::CRITICAL_TABLES),
                'tables_missing' => count($missingTables),
            ],
            'issues' => $issues,
            'fix_route' => $status === 'critical' ? '/superadmin/backups' : '/superadmin/health',
            'fix_label' => $status === 'critical' ? 'Open Backup & Restore' : 'Open Health Checker',
            'remediation_actions' => [
                ['action' => 'run_diagnostic', 'label' => 'Ping Database', 'params' => ['target' => 'database']],
                ['action' => 'create_backup', 'label' => 'Create Backup', 'params' => []],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function checkBookingEngine(): array
    {
        $activeServices = Schema::hasTable('services') ? Service::query()->where('is_active', true)->count() : 0;
        $activeBarbers = Schema::hasTable('barbers') ? Barber::query()->where('status', 'active')->count() : 0;
        $workingHoursCount = Schema::hasTable('working_hours') ? WorkingHour::query()->count() : 0;

        $expiredHolds = 0;
        if (Schema::hasTable('appointments')) {
            $expiredHolds = Appointment::query()
                ->where('status', AppointmentStatus::pending->value)
                ->where('payment_status', AppointmentPaymentStatus::unpaid->value)
                ->whereNotNull('payment_due_at')
                ->where('payment_due_at', '<', now())
                ->count();
        }

        $sweeperLastRunRaw = Cache::get('telemetry:sweeper:last_run');
        $sweeperLastRun = is_array($sweeperLastRunRaw)
            ? ($sweeperLastRunRaw['timestamp'] ?? null)
            : (is_string($sweeperLastRunRaw) ? $sweeperLastRunRaw : null);

        $issues = [];
        $score = 100;
        $fixRoute = '/superadmin/appointments';
        $fixLabel = 'Open Appointments';

        if ($activeServices === 0) {
            $score -= 50;
            $fixRoute = '/superadmin/services';
            $fixLabel = 'Open Services';
            $issues[] = [
                'id' => 'booking_engine:no_services',
                'severity' => 'critical',
                'title' => 'No active services published',
                'specific_error' => 'Active services count is 0. Customers cannot select any service to book.',
                'effectiveness_impact' => 'Halts the entire customer booking funnel and storefront pricing.',
                'how_to_fix' => [
                    'Open the Services page in Super Admin.',
                    'Add a service or import the services catalogue PDF/CSV.',
                    'Set at least one service to Active so customers can book.',
                ],
                'redirect_to' => '/superadmin/services',
                'redirect_label' => 'Go to Services',
                'quick_fix' => null,
            ];
        }

        if ($activeBarbers === 0) {
            $score -= 50;
            $fixRoute = '/superadmin/barbers';
            $fixLabel = 'Open Barbers';
            $issues[] = [
                'id' => 'booking_engine:no_barbers',
                'severity' => 'critical',
                'title' => 'No active barbers available',
                'specific_error' => 'Active barbers count is 0. No time slots can be assigned.',
                'effectiveness_impact' => 'Prevents all online and walk-in chair assignments.',
                'how_to_fix' => [
                    'Open the Barbers management page.',
                    'Approve or create at least one barber account with status Active.',
                    'Assign working hours so time slots open on the calendar.',
                ],
                'redirect_to' => '/superadmin/barbers',
                'redirect_label' => 'Go to Barbers',
                'quick_fix' => null,
            ];
        }

        if ($workingHoursCount === 0) {
            $score -= 20;
            if ($fixRoute === '/superadmin/appointments') {
                $fixRoute = '/superadmin/working-hours';
                $fixLabel = 'Open Working Hours';
            }
            $issues[] = [
                'id' => 'booking_engine:no_hours',
                'severity' => 'warning',
                'title' => 'Working hours not configured',
                'specific_error' => 'The working_hours table has 0 rows.',
                'effectiveness_impact' => 'Customers may see empty availability windows when selecting dates.',
                'how_to_fix' => [
                    'Open Working Hours.',
                    'Configure opening and closing times for each day of the week.',
                ],
                'redirect_to' => '/superadmin/working-hours',
                'redirect_label' => 'Configure Working Hours',
                'quick_fix' => null,
            ];
        }

        if ($expiredHolds > 0) {
            $score -= min(25, 10 + $expiredHolds * 2);
            $issues[] = [
                'id' => 'booking_engine:expired_holds',
                'severity' => 'warning',
                'title' => "{$expiredHolds} expired unpaid slot hold(s) blocking chairs",
                'specific_error' => "{$expiredHolds} pending unpaid appointment(s) are past their payment_due_at deadline.",
                'effectiveness_impact' => 'Reduces visible booking availability for paying customers.',
                'how_to_fix' => [
                    'Click "Release Expired Holds" to run the sweeper immediately.',
                    'Review remaining pending bookings on the Appointments page.',
                ],
                'redirect_to' => '/superadmin/appointments',
                'redirect_label' => 'Open Appointments',
                'quick_fix' => ['action' => 'run_sweeper', 'label' => 'Release Expired Holds', 'params' => []],
            ];
        }

        $score = max(0, $score);
        $hasCritical = collect($issues)->contains('severity', 'critical');
        $status = $hasCritical ? 'critical' : (! empty($issues) ? 'warning' : 'healthy');

        return [
            'status' => $status,
            'effectiveness_score' => $score,
            'impact_summary' => 'Powers live slot generation, active barbers, service catalogue, and hold cleanup.',
            'affects_pillars' => ['booking_flow', 'storefront_cms'],
            'metrics' => [
                'active_services' => $activeServices,
                'active_barbers' => $activeBarbers,
                'working_hours_rows' => $workingHoursCount,
                'expired_unpaid_holds' => $expiredHolds,
                'sweeper_last_run' => $sweeperLastRun ?? 'Not recorded yet',
            ],
            'issues' => $issues,
            'fix_route' => $fixRoute,
            'fix_label' => $fixLabel,
            'remediation_actions' => [
                ['action' => 'run_sweeper', 'label' => 'Release Expired Holds', 'params' => []],
                ['action' => 'flush_cache', 'label' => 'Refresh Catalogue Cache', 'params' => []],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function checkPayments(): array
    {
        $paystackKey = trim((string) (config('services.paystack.secret_key') ?: Setting::getValue('paystack_secret_key') ?: ''));
        $bankAccount = trim((string) (Setting::getValue('account_number') ?: Setting::getValue('bank_account_number') ?: ''));
        $breaker = $this->circuitBreaker->getStatus('paystack');

        $failedWebhooks = Schema::hasTable('webhook_events')
            ? WebhookEvent::query()->where('status', 'failed')->count()
            : 0;

        $pendingVerifications = Schema::hasTable('payments')
            ? Payment::query()->whereIn('status', ['awaiting_verification', 'receipt_uploaded', 'under_review'])->count()
            : 0;

        $stalePaystack = Schema::hasTable('payments')
            ? Payment::query()
                ->where('provider', 'paystack')
                ->whereIn('status', ['initiated', 'pending'])
                ->where('created_at', '<=', now()->subMinutes(15))
                ->count()
            : 0;

        $pendingRefunds = Schema::hasTable('refund_requests')
            ? RefundRequest::query()->where('status', 'pending')->count()
            : 0;

        $issues = [];
        $score = 100;
        $fixRoute = '/superadmin/payments';
        $fixLabel = 'Open Live Payments';

        if (($breaker['state'] ?? 'closed') !== 'closed') {
            $score -= 55;
            $lastReason = is_array($breaker['last_failure'] ?? null)
                ? ($breaker['last_failure']['reason'] ?? 'Repeated gateway failures')
                : 'Circuit breaker tripped';
            $issues[] = [
                'id' => 'payments:breaker_open',
                'severity' => 'critical',
                'title' => 'Paystack circuit breaker is '.strtoupper((string) $breaker['state']),
                'specific_error' => "State: {$breaker['state']} ({$breaker['failures_count']} failures). Last error: {$lastReason}",
                'effectiveness_impact' => 'Online card/transfer checkouts are paused to prevent cascading errors.',
                'how_to_fix' => [
                    'Test Paystack API connectivity using the "Test Paystack" action below.',
                    'Verify the Paystack secret key in Bank & Payments if authentication failed.',
                    'Reset the circuit breaker once Paystack is reachable.',
                ],
                'redirect_to' => '/superadmin/payments',
                'redirect_label' => 'Open Live Payments',
                'quick_fix' => ['action' => 'reset_breaker', 'label' => 'Reset Paystack Breaker', 'params' => ['target' => 'paystack']],
            ];
        }

        if ($paystackKey === '' && $bankAccount === '') {
            $score -= 60;
            $fixRoute = '/superadmin/bank-details';
            $fixLabel = 'Configure Bank & Paystack';
            $issues[] = [
                'id' => 'payments:no_methods',
                'severity' => 'critical',
                'title' => 'No payment method configured',
                'specific_error' => 'Both paystack_secret_key and bank account_number are empty.',
                'effectiveness_impact' => 'Customers cannot pay online or via manual bank transfer.',
                'how_to_fix' => [
                    'Open Bank & Payments.',
                    'Add your live/test Paystack secret key and public key.',
                    'Enter your salon bank account details for manual transfer fallback.',
                ],
                'redirect_to' => '/superadmin/bank-details',
                'redirect_label' => 'Open Bank & Payments',
                'quick_fix' => null,
            ];
        }

        if ($failedWebhooks > 0) {
            $score -= min(25, 10 + $failedWebhooks * 3);
            $issues[] = [
                'id' => 'payments:failed_webhooks',
                'severity' => 'warning',
                'title' => "{$failedWebhooks} failed payment webhook event(s)",
                'specific_error' => "{$failedWebhooks} webhook_events row(s) are stuck in status=failed.",
                'effectiveness_impact' => 'Paid orders may stay unconfirmed until replayed or reconciled.',
                'how_to_fix' => [
                    'Run "Reconcile Paystack" to sync pending transactions directly from Paystack.',
                    'Open Live Payments → Gateway Webhooks tab to inspect and replay failed events.',
                ],
                'redirect_to' => '/superadmin/payments',
                'redirect_label' => 'Inspect Failed Webhooks',
                'quick_fix' => ['action' => 'reconcile_paystack', 'label' => 'Reconcile Paystack', 'params' => []],
            ];
        }

        if ($stalePaystack > 0) {
            $score -= min(20, 8 + $stalePaystack * 2);
            $issues[] = [
                'id' => 'payments:stale_checkouts',
                'severity' => 'warning',
                'title' => "{$stalePaystack} stale pending Paystack checkout(s)",
                'specific_error' => "{$stalePaystack} Paystack payment(s) initiated over 15 minutes ago remain pending.",
                'effectiveness_impact' => 'May leave customer receipts delayed or slots unconfirmed.',
                'how_to_fix' => [
                    'Click "Reconcile Paystack" to pull final payment statuses from Paystack.',
                    'Verify abandoned checkouts in the Live Payments ledger.',
                ],
                'redirect_to' => '/superadmin/payments',
                'redirect_label' => 'Open Live Payments',
                'quick_fix' => ['action' => 'reconcile_paystack', 'label' => 'Reconcile Paystack', 'params' => []],
            ];
        }

        if ($pendingVerifications > 0) {
            $score -= 5;
            $issues[] = [
                'id' => 'payments:pending_transfers',
                'severity' => 'warning',
                'title' => "{$pendingVerifications} bank transfer(s) awaiting review",
                'specific_error' => "{$pendingVerifications} manual transfer payment(s) are waiting in the verification queue.",
                'effectiveness_impact' => 'Customers are waiting for booking confirmation after paying by transfer.',
                'how_to_fix' => [
                    'Open Live Payments → Transfer Queue.',
                    'Verify received funds against your bank statement and approve or reject.',
                ],
                'redirect_to' => '/superadmin/payments',
                'redirect_label' => 'Review Transfer Queue',
                'quick_fix' => null,
            ];
        }

        if ($pendingRefunds > 0) {
            $score -= 5;
            $issues[] = [
                'id' => 'payments:pending_refunds',
                'severity' => 'warning',
                'title' => "{$pendingRefunds} pending refund request(s)",
                'specific_error' => "{$pendingRefunds} customer refund request(s) await admin decision.",
                'effectiveness_impact' => 'Delayed refund decisions affect customer trust and dispute rates.',
                'how_to_fix' => [
                    'Open Refunds & Policy to review eligible cases.',
                    'Approve or reject with step-up 2FA confirmation.',
                ],
                'redirect_to' => '/superadmin/refunds',
                'redirect_label' => 'Open Refunds & Policy',
                'quick_fix' => null,
            ];
        }

        $score = max(0, $score);
        $hasCritical = collect($issues)->contains('severity', 'critical');
        $status = $hasCritical ? 'critical' : (! empty($issues) ? 'warning' : 'healthy');

        $actions = [
            ['action' => 'reconcile_paystack', 'label' => 'Reconcile Paystack', 'params' => []],
            ['action' => 'run_diagnostic', 'label' => 'Test Paystack', 'params' => ['target' => 'paystack']],
        ];
        if (($breaker['state'] ?? 'closed') !== 'closed') {
            array_unshift($actions, ['action' => 'reset_breaker', 'label' => 'Reset Breaker', 'params' => ['target' => 'paystack']]);
        }

        return [
            'status' => $status,
            'effectiveness_score' => $score,
            'impact_summary' => 'Directly governs salon revenue collection, webhook sync, and refund payouts.',
            'affects_pillars' => ['revenue_payments', 'booking_flow'],
            'metrics' => [
                'paystack_configured' => $paystackKey !== '' ? 'Yes' : 'No',
                'bank_transfer_ready' => $bankAccount !== '' ? 'Yes' : 'No',
                'circuit_breaker' => (string) ($breaker['state'] ?? 'closed'),
                'failed_webhooks' => $failedWebhooks,
                'stale_checkouts' => $stalePaystack,
                'pending_transfers' => $pendingVerifications,
                'pending_refunds' => $pendingRefunds,
            ],
            'issues' => $issues,
            'fix_route' => $fixRoute,
            'fix_label' => $fixLabel,
            'remediation_actions' => $actions,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function checkEmailDelivery(): array
    {
        BrevoMailConfigurator::hydrate();

        $defaultMailer = (string) config('mail.default', 'log');
        $brevoKey = trim((string) (config('services.brevo.key') ?: Setting::getValue('brevo_api_key') ?: ''));
        $smtpHost = trim((string) (config('mail.mailers.smtp.host') ?: Setting::getValue('mail_host') ?: ''));
        $smtpUser = trim((string) (config('mail.mailers.smtp.username') ?: Setting::getValue('mail_username') ?: ''));
        $fromAddress = trim((string) config('mail.from.address', ''));
        $breaker = $this->circuitBreaker->getStatus('resend');

        $failedDeliveries24h = 0;
        if (Schema::hasTable('notification_deliveries')) {
            $failedDeliveries24h = NotificationDelivery::query()
                ->where('channel', 'email')
                ->where('status', 'failed')
                ->where('created_at', '>=', now()->subDay())
                ->count();
        }

        $hasSmtp = $smtpHost !== '' && $smtpHost !== '127.0.0.1' && $smtpUser !== '';
        $isNonSendingDriver = in_array($defaultMailer, ['log', 'array'], true);

        $issues = [];
        $score = 100;

        if (($breaker['state'] ?? 'closed') !== 'closed') {
            $score -= 55;
            $lastReason = is_array($breaker['last_failure'] ?? null)
                ? ($breaker['last_failure']['reason'] ?? 'Repeated mail transport failures')
                : 'Mail breaker tripped';
            $issues[] = [
                'id' => 'email:breaker_open',
                'severity' => 'critical',
                'title' => 'Email delivery circuit breaker is '.strtoupper((string) $breaker['state']),
                'specific_error' => "State: {$breaker['state']}. Last error: {$lastReason}",
                'effectiveness_impact' => 'OTPs, booking confirmations, welcome emails, and receipts are blocked.',
                'how_to_fix' => [
                    'Open Brevo Email Setup and test API connectivity.',
                    'Confirm your sender email is verified in Brevo.',
                    'Click "Reset Mail Breaker" once credentials pass.',
                ],
                'redirect_to' => '/superadmin/brevo',
                'redirect_label' => 'Open Brevo Email Setup',
                'quick_fix' => ['action' => 'reset_breaker', 'label' => 'Reset Mail Breaker', 'params' => ['target' => 'resend']],
            ];
        }

        if (! $isNonSendingDriver && ($fromAddress === '' || ($brevoKey === '' && ! $hasSmtp))) {
            $score -= 30;
            $missingParts = [];
            if ($fromAddress === '') {
                $missingParts[] = 'mail.from.address';
            }
            if ($brevoKey === '' && ! $hasSmtp) {
                $missingParts[] = 'Brevo API key or SMTP credentials';
            }
            $issues[] = [
                'id' => 'email:missing_config',
                'severity' => 'warning',
                'title' => 'Email provider configuration incomplete',
                'specific_error' => 'Missing: '.implode(', ', $missingParts),
                'effectiveness_impact' => 'Verification codes, reminders, and receipts may fail to deliver.',
                'how_to_fix' => [
                    'Open Brevo Email Setup.',
                    'Paste your Brevo API key (or complete SMTP host/username/password fallback).',
                    'Save settings and send a test email to confirm delivery.',
                ],
                'redirect_to' => '/superadmin/brevo',
                'redirect_label' => 'Configure Brevo Email',
                'quick_fix' => null,
            ];
        }

        if ($failedDeliveries24h > 0) {
            $score -= min(25, 10 + $failedDeliveries24h * 3);
            $issues[] = [
                'id' => 'email:recent_failures',
                'severity' => 'warning',
                'title' => "{$failedDeliveries24h} failed email delivery attempt(s) in 24h",
                'specific_error' => "{$failedDeliveries24h} email notification_deliveries failed over the last 24 hours.",
                'effectiveness_impact' => 'Customers may miss booking confirmations or OTP verification codes.',
                'how_to_fix' => [
                    'Open Brevo Email Setup to verify API key status and sender domain.',
                    'Check Notifications delivery logs for exact bounce/rejection codes.',
                ],
                'redirect_to' => '/superadmin/brevo',
                'redirect_label' => 'Open Brevo Email Setup',
                'quick_fix' => ['action' => 'run_diagnostic', 'label' => 'Check Mail Config', 'params' => ['target' => 'mail']],
            ];
        }

        $score = max(0, $score);
        $hasCritical = collect($issues)->contains('severity', 'critical');
        $status = $hasCritical ? 'critical' : (! empty($issues) ? 'warning' : 'healthy');

        $actions = [
            ['action' => 'run_diagnostic', 'label' => 'Check Mail Config', 'params' => ['target' => 'mail']],
        ];
        if (($breaker['state'] ?? 'closed') !== 'closed') {
            array_unshift($actions, ['action' => 'reset_breaker', 'label' => 'Reset Mail Breaker', 'params' => ['target' => 'resend']]);
        }

        return [
            'status' => $status,
            'effectiveness_score' => $score,
            'impact_summary' => 'Delivers verification OTPs, welcome messages, booking receipts, and 2FA codes.',
            'affects_pillars' => ['booking_flow', 'security_access'],
            'metrics' => [
                'default_mailer' => $defaultMailer,
                'brevo_api_ready' => $brevoKey !== '' ? 'Yes' : 'No',
                'smtp_fallback_ready' => $hasSmtp ? 'Yes' : 'No',
                'from_address' => $fromAddress !== '' ? $fromAddress : 'Not set',
                'circuit_breaker' => (string) ($breaker['state'] ?? 'closed'),
                'failed_24h' => $failedDeliveries24h,
            ],
            'issues' => $issues,
            'fix_route' => '/superadmin/brevo',
            'fix_label' => 'Open Brevo Email Setup',
            'remediation_actions' => $actions,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function checkSecurityAuth(): array
    {
        $chain = Schema::hasTable('audit_logs')
            ? AuditLogger::verifyChain()
            : ['verified' => true, 'checked_entries' => 0, 'broken_id' => null];

        $debugInProd = app()->environment('production') && (bool) config('app.debug');

        $googleEnabled = filter_var(
            Setting::query()->where('key', 'google_auth_enabled')->value('value') ?? false,
            FILTER_VALIDATE_BOOLEAN
        );
        $googleClientId = trim((string) (Setting::query()->where('key', 'google_client_id')->value('value') ?: config('services.google.client_id') ?: ''));

        $unencryptedPhones = 0;
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'phone') && Schema::hasColumn('users', 'phone_bidx')) {
            $unencryptedPhones = User::query()
                ->whereNotNull('phone')
                ->where('phone', '!=', '')
                ->whereNull('phone_bidx')
                ->count();
        }

        $issues = [];
        $score = 100;
        $fixRoute = '/superadmin/audit-logs';
        $fixLabel = 'Open Audit Trail';

        if (! ($chain['verified'] ?? true)) {
            $score -= 60;
            $brokenId = $chain['broken_id'] ?? 'unknown';
            $issues[] = [
                'id' => 'security:audit_chain_broken',
                'severity' => 'critical',
                'title' => 'Audit log hash chain integrity alert',
                'specific_error' => "HMAC chain mismatch detected at audit_logs ID #{$brokenId}.",
                'effectiveness_impact' => 'Compromises tamper-evidence for privileged administrative actions.',
                'how_to_fix' => [
                    'Open the Audit Trail immediately and inspect entry #'.$brokenId.'.',
                    'Verify database access logs for unauthorized direct table edits.',
                    'Rotate APP_KEY only under a planned re-encryption procedure.',
                ],
                'redirect_to' => '/superadmin/audit-logs',
                'redirect_label' => 'Inspect Audit Trail',
                'quick_fix' => null,
            ];
        }

        if ($debugInProd) {
            $score -= 50;
            $fixRoute = '/superadmin/settings';
            $fixLabel = 'Open Global Settings';
            $issues[] = [
                'id' => 'security:debug_in_production',
                'severity' => 'critical',
                'title' => 'Debug mode is enabled in production',
                'specific_error' => 'APP_DEBUG=true while APP_ENV=production.',
                'effectiveness_impact' => 'Risks exposing stack traces and environment metadata on unexpected errors.',
                'how_to_fix' => [
                    'Set APP_DEBUG=false in your Railway API environment variables.',
                    'Redeploy the API service immediately.',
                ],
                'redirect_to' => '/superadmin/settings',
                'redirect_label' => 'Open Global Settings',
                'quick_fix' => null,
            ];
        }

        if ($unencryptedPhones > 0) {
            $score -= 20;
            $issues[] = [
                'id' => 'security:unencrypted_pii',
                'severity' => 'warning',
                'title' => "{$unencryptedPhones} user record(s) missing blind index encryption",
                'specific_error' => "{$unencryptedPhones} user row(s) have a phone number with phone_bidx=NULL.",
                'effectiveness_impact' => 'Reduces encryption-at-rest coverage and blind-index lookup accuracy.',
                'how_to_fix' => [
                    'Click "Encrypt Records" to backfill encrypted PII and blind indexes safely.',
                ],
                'redirect_to' => '/superadmin/settings',
                'redirect_label' => 'Open Security Settings',
                'quick_fix' => ['action' => 'encrypt_records', 'label' => 'Encrypt Records Now', 'params' => []],
            ];
        }

        if ($googleEnabled && $googleClientId === '') {
            $score -= 15;
            if ($fixRoute === '/superadmin/audit-logs') {
                $fixRoute = '/superadmin/google-auth';
                $fixLabel = 'Open Google Auth';
            }
            $issues[] = [
                'id' => 'security:google_oauth_missing',
                'severity' => 'warning',
                'title' => 'Google Sign-In enabled without Client ID',
                'specific_error' => 'google_auth_enabled=true but google_client_id is empty.',
                'effectiveness_impact' => 'Customers clicking Continue with Google will receive an OAuth error.',
                'how_to_fix' => [
                    'Open Google Authentication settings.',
                    'Paste your Google OAuth Web Client ID and confirm authorized origins.',
                    'Or disable Google Sign-In until credentials are ready.',
                ],
                'redirect_to' => '/superadmin/google-auth',
                'redirect_label' => 'Fix Google Auth Setup',
                'quick_fix' => null,
            ];
        }

        $score = max(0, $score);
        $hasCritical = collect($issues)->contains('severity', 'critical');
        $status = $hasCritical ? 'critical' : (! empty($issues) ? 'warning' : 'healthy');

        return [
            'status' => $status,
            'effectiveness_score' => $score,
            'impact_summary' => 'Protects admin governance, encrypted PII, OAuth login, and hash-chained audits.',
            'affects_pillars' => ['security_access', 'revenue_payments'],
            'metrics' => [
                'audit_chain_valid' => ($chain['verified'] ?? true) ? 'Valid' : 'Alert',
                'audit_entries_checked' => (int) ($chain['checked_entries'] ?? 0),
                'production_debug' => $debugInProd ? 'ENABLED (Risk)' : 'Off',
                'google_oauth' => $googleEnabled ? ($googleClientId !== '' ? 'Configured' : 'Missing ID') : 'Disabled',
                'unencrypted_phones' => $unencryptedPhones,
            ],
            'issues' => $issues,
            'fix_route' => $fixRoute,
            'fix_label' => $fixLabel,
            'remediation_actions' => [
                ['action' => 'encrypt_records', 'label' => 'Encrypt PII Records', 'params' => []],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function checkCachePerformance(): array
    {
        $driver = (string) config('cache.default', 'file');
        $probeKey = 'ops_health_probe_'.Str::random(8);
        $probeValue = Str::random(16);

        $start = hrtime(true);
        Cache::put($probeKey, $probeValue, 10);
        $retrieved = Cache::get($probeKey);
        Cache::forget($probeKey);
        $latencyMs = round((hrtime(true) - $start) / 1e6, 2);

        $ok = $retrieved === $probeValue;
        $issues = [];
        $score = $ok ? ($latencyMs > 150 ? 75 : 100) : 20;
        $status = $ok ? ($latencyMs > 150 ? 'warning' : 'healthy') : 'critical';

        if (! $ok) {
            $issues[] = [
                'id' => 'cache:probe_failed',
                'severity' => 'critical',
                'title' => 'Cache read/write probe failed',
                'specific_error' => "Driver [{$driver}] did not return expected probe value.",
                'effectiveness_impact' => 'Slows storefront loads and can disrupt 2FA/step-up token storage.',
                'how_to_fix' => [
                    'Verify cache store permissions or Redis connectivity.',
                    'Run "Re-test Cache" after confirming the cache driver is reachable.',
                ],
                'redirect_to' => '/superadmin/health',
                'redirect_label' => 'Open Health Checker',
                'quick_fix' => ['action' => 'run_diagnostic', 'label' => 'Re-test Cache', 'params' => ['target' => 'cache']],
            ];
        } elseif ($latencyMs > 150) {
            $issues[] = [
                'id' => 'cache:slow',
                'severity' => 'warning',
                'title' => 'Cache probe latency is elevated',
                'specific_error' => "Atomic put/get/forget took {$latencyMs} ms on driver [{$driver}].",
                'effectiveness_impact' => 'Increases time-to-first-byte on public CMS and catalogue endpoints.',
                'how_to_fix' => [
                    'Clear storefront cache keys to trim bloated entries.',
                    'Consider Redis if currently running on file or database cache.',
                ],
                'redirect_to' => '/superadmin/health',
                'redirect_label' => 'Open Health Checker',
                'quick_fix' => ['action' => 'flush_cache', 'label' => 'Clear Storefront Cache', 'params' => []],
            ];
        }

        return [
            'status' => $status,
            'effectiveness_score' => $score,
            'impact_summary' => 'Accelerates storefront CMS pages, service listings, and rate limiting.',
            'affects_pillars' => ['storefront_cms', 'booking_flow'],
            'metrics' => [
                'driver' => $driver,
                'latency_ms' => $latencyMs,
                'probe_result' => $ok ? 'Pass' : 'Fail',
            ],
            'issues' => $issues,
            'fix_route' => '/superadmin/health',
            'fix_label' => 'Open Health Checker',
            'remediation_actions' => [
                ['action' => 'flush_cache', 'label' => 'Clear Storefront Cache', 'params' => []],
                ['action' => 'run_diagnostic', 'label' => 'Test Cache', 'params' => ['target' => 'cache']],
            ],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $failedJobs
     * @return array<string, mixed>
     */
    private function checkBackgroundQueue(array $failedJobs): array
    {
        $failedCount = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;
        $pendingCount = Schema::hasTable('jobs') ? DB::table('jobs')->count() : 0;

        $issues = [];
        $score = 100;
        $status = 'healthy';

        if ($failedCount > 5) {
            $status = 'critical';
            $score = 35;
            $firstJobError = $failedJobs[0]['error_summary'] ?? 'Multiple background jobs failed';
            $issues[] = [
                'id' => 'queue:failed_critical',
                'severity' => 'critical',
                'title' => "{$failedCount} failed background jobs in dead-letter queue",
                'specific_error' => "Top failure: {$firstJobError}",
                'effectiveness_impact' => 'Emails, push alerts, and async payment/booking jobs are stalling.',
                'how_to_fix' => [
                    'Inspect individual job errors in the Failed Jobs panel below.',
                    'Fix any underlying external outage (Brevo, Paystack, or DB).',
                    'Click "Retry All Failed Jobs" once resolved.',
                ],
                'redirect_to' => '/superadmin/system-errors',
                'redirect_label' => 'Open System Errors',
                'quick_fix' => ['action' => 'retry_all_failed_jobs', 'label' => 'Retry All Jobs', 'params' => []],
            ];
        } elseif ($failedCount > 0) {
            $status = 'warning';
            $score = max(55, 95 - ($failedCount * 8));
            $firstJobError = $failedJobs[0]['error_summary'] ?? 'Background job exception';
            $issues[] = [
                'id' => 'queue:failed_warning',
                'severity' => 'warning',
                'title' => "{$failedCount} failed background job(s) require review",
                'specific_error' => "Latest: {$firstJobError}",
                'effectiveness_impact' => 'One or more queued emails or notifications did not finish.',
                'how_to_fix' => [
                    'Review the job error summary in the Dead-Letter Queue panel below.',
                    'Retry transient failures or dismiss obsolete jobs.',
                ],
                'redirect_to' => '/superadmin/system-errors',
                'redirect_label' => 'Open System Errors',
                'quick_fix' => ['action' => 'retry_all_failed_jobs', 'label' => 'Retry All Jobs', 'params' => []],
            ];
        }

        return [
            'status' => $status,
            'effectiveness_score' => $score,
            'impact_summary' => 'Processes queued emails, reminders, webhooks, and background maintenance.',
            'affects_pillars' => ['booking_flow', 'revenue_payments', 'security_access'],
            'metrics' => [
                'queue_connection' => (string) config('queue.default', 'sync'),
                'pending_jobs' => $pendingCount,
                'failed_jobs' => $failedCount,
            ],
            'issues' => $issues,
            'fix_route' => '/superadmin/system-errors',
            'fix_label' => 'Open System Errors',
            'remediation_actions' => $failedCount > 0
                ? [['action' => 'retry_all_failed_jobs', 'label' => 'Retry All Failed Jobs', 'params' => []]]
                : [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function checkStorageBackups(): array
    {
        $paths = [
            'storage/framework' => storage_path('framework'),
            'storage/app/public' => storage_path('app/public'),
            'storage/app/backups' => storage_path('app/backups'),
        ];

        $unwritable = [];
        foreach ($paths as $label => $path) {
            if (! File::isDirectory($path)) {
                @File::makeDirectory($path, 0755, true);
            }
            if (! is_writable($path)) {
                $unwritable[] = $label;
            }
        }

        $freeBytes = @disk_free_space(storage_path());
        $freeGb = $freeBytes !== false ? round($freeBytes / (1024 ** 3), 2) : null;

        $backupDir = storage_path('app/backups');
        $validBackups = [];
        $latestMtime = 0;
        if (File::isDirectory($backupDir)) {
            foreach (File::files($backupDir) as $file) {
                $ext = strtolower($file->getExtension());
                if (in_array($ext, ['sql', 'sqlite', 'gz', 'enc'], true)) {
                    $validBackups[] = $file;
                    $mtime = $file->getMTime();
                    if ($mtime > $latestMtime) {
                        $latestMtime = $mtime;
                    }
                }
            }
        }

        $backupCount = count($validBackups);
        $latestAgeHours = $latestMtime > 0
            ? round((time() - $latestMtime) / 3600, 1)
            : null;

        $issues = [];
        $score = 100;

        if (! empty($unwritable)) {
            $score -= 60;
            $issues[] = [
                'id' => 'storage:unwritable',
                'severity' => 'critical',
                'title' => 'Critical storage directory not writable',
                'specific_error' => 'Cannot write to: '.implode(', ', $unwritable),
                'effectiveness_impact' => 'Media uploads, PDF receipts, logs, and backups will fail.',
                'how_to_fix' => [
                    'Verify filesystem permissions on the API container volume.',
                    'Re-test storage after restoring write access.',
                ],
                'redirect_to' => '/superadmin/backups',
                'redirect_label' => 'Open Backup & Restore',
                'quick_fix' => ['action' => 'run_diagnostic', 'label' => 'Re-test Storage', 'params' => ['target' => 'storage']],
            ];
        }

        if ($freeGb !== null && $freeGb < 1.0) {
            $score -= 50;
            $issues[] = [
                'id' => 'storage:disk_critical',
                'severity' => 'critical',
                'title' => "Disk space critically low ({$freeGb} GB free)",
                'specific_error' => "Only {$freeGb} GB remaining on storage volume.",
                'effectiveness_impact' => 'Uploads, database writes, and backup snapshots risk failing.',
                'how_to_fix' => [
                    'Open Backup & Restore and remove obsolete old snapshots.',
                    'Expand the persistent disk volume in Railway.',
                ],
                'redirect_to' => '/superadmin/backups',
                'redirect_label' => 'Manage Disk & Backups',
                'quick_fix' => null,
            ];
        } elseif ($freeGb !== null && $freeGb < 2.0) {
            $score -= 20;
            $issues[] = [
                'id' => 'storage:disk_low',
                'severity' => 'warning',
                'title' => "Disk space running low ({$freeGb} GB free)",
                'specific_error' => "Only {$freeGb} GB remaining (recommended: > 2 GB).",
                'effectiveness_impact' => 'Future large media uploads or backups could run out of space.',
                'how_to_fix' => [
                    'Prune old database backups you have already downloaded off-site.',
                ],
                'redirect_to' => '/superadmin/backups',
                'redirect_label' => 'Open Backup & Restore',
                'quick_fix' => null,
            ];
        }

        if ($backupCount === 0 || ($latestAgeHours !== null && $latestAgeHours > 168)) {
            $score -= 25;
            $specific = $backupCount === 0
                ? '0 encrypted recovery snapshots exist in storage/app/backups.'
                : "Latest backup is {$latestAgeHours} hours old (> 7 days).";
            $issues[] = [
                'id' => 'storage:backup_stale',
                'severity' => 'warning',
                'title' => $backupCount === 0 ? 'No database backup snapshots found' : 'Latest database backup is over 7 days old',
                'specific_error' => $specific,
                'effectiveness_impact' => 'Weakens disaster recovery readiness if data needs restoring.',
                'how_to_fix' => [
                    'Click "Create Encrypted Backup" right now.',
                    'Download a copy to off-site secure storage periodically.',
                ],
                'redirect_to' => '/superadmin/backups',
                'redirect_label' => 'Open Backup & Restore',
                'quick_fix' => ['action' => 'create_backup', 'label' => 'Create Encrypted Backup', 'params' => []],
            ];
        }

        $score = max(0, $score);
        $hasCritical = collect($issues)->contains('severity', 'critical');
        $status = $hasCritical ? 'critical' : (! empty($issues) ? 'warning' : 'healthy');

        return [
            'status' => $status,
            'effectiveness_score' => $score,
            'impact_summary' => 'Secures uploaded images, private payment receipts, and encrypted DB backups.',
            'affects_pillars' => ['storefront_cms', 'security_access'],
            'metrics' => [
                'writable_dirs' => (count($paths) - count($unwritable)).'/'.count($paths),
                'free_disk_gb' => $freeGb !== null ? "{$freeGb} GB" : 'Unknown',
                'backup_count' => $backupCount,
                'latest_backup_age' => $latestAgeHours !== null ? "{$latestAgeHours}h ago" : 'None',
            ],
            'issues' => $issues,
            'fix_route' => '/superadmin/backups',
            'fix_label' => 'Open Backup & Restore',
            'remediation_actions' => [
                ['action' => 'create_backup', 'label' => 'Create Encrypted Backup', 'params' => []],
                ['action' => 'run_diagnostic', 'label' => 'Test Storage', 'params' => ['target' => 'storage']],
            ],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $openErrors
     * @return array<string, mixed>
     */
    private function checkIncidentMonitor(array $openErrors): array
    {
        $openCount = count($openErrors);
        $criticalCount = count(array_filter($openErrors, fn ($e) => ($e['severity'] ?? '') === 'critical'));
        $events24h = 0;
        if (Schema::hasTable('error_events')) {
            $events24h = ErrorEvent::query()->where('occurred_at', '>=', now()->subDay())->count();
        }

        $fallbackLogs = File::glob(storage_path('logs/error-fallback-*.log')) ?: [];
        $fallbackCount = count($fallbackLogs);

        $issues = [];
        $score = 100;

        if ($criticalCount > 0) {
            $top = collect($openErrors)->firstWhere('severity', 'critical') ?? $openErrors[0];
            $score -= min(65, 35 + ($criticalCount * 10));
            $issues[] = [
                'id' => 'incidents:critical_open',
                'severity' => 'critical',
                'title' => "{$criticalCount} critical open application error(s)",
                'specific_error' => "[{$top['error_code']}] {$top['sample_message']}",
                'effectiveness_impact' => 'Users or admins are hitting active runtime failures right now.',
                'how_to_fix' => $top['how_to_fix'],
                'redirect_to' => $top['redirect_to'],
                'redirect_label' => "Inspect Error #{$top['id']}",
                'quick_fix' => [
                    'action' => 'resolve_error_group',
                    'label' => "Resolve Error #{$top['id']}",
                    'params' => ['error_group_id' => $top['id']],
                ],
            ];
        } elseif ($openCount > 0) {
            $top = $openErrors[0];
            $score -= min(35, 10 + ($openCount * 4));
            $issues[] = [
                'id' => 'incidents:open_errors',
                'severity' => 'warning',
                'title' => "{$openCount} unresolved application incident(s)",
                'specific_error' => "[{$top['error_code']}] {$top['sample_message']}",
                'effectiveness_impact' => 'Recurring exceptions degrade user experience until addressed.',
                'how_to_fix' => $top['how_to_fix'],
                'redirect_to' => $top['redirect_to'],
                'redirect_label' => "Inspect Error #{$top['id']}",
                'quick_fix' => [
                    'action' => 'resolve_error_group',
                    'label' => "Resolve Error #{$top['id']}",
                    'params' => ['error_group_id' => $top['id']],
                ],
            ];
        }

        if ($fallbackCount > 0) {
            $score -= 10;
            $issues[] = [
                'id' => 'incidents:fallback_logs',
                'severity' => 'warning',
                'title' => "{$fallbackCount} fallback error log file(s) pending replay",
                'specific_error' => "{$fallbackCount} file(s) match storage/logs/error-fallback-*.log.",
                'effectiveness_impact' => 'Recent errors written during a DB blip are not yet indexed in System Errors.',
                'how_to_fix' => [
                    'Click "Replay Fallback Logs" to import them into the incident vault.',
                ],
                'redirect_to' => '/superadmin/system-errors',
                'redirect_label' => 'Open System Errors',
                'quick_fix' => ['action' => 'replay_fallback_errors', 'label' => 'Replay Fallback Logs', 'params' => []],
            ];
        }

        $score = max(0, $score);
        $status = $criticalCount > 0 ? 'critical' : (! empty($issues) ? 'warning' : 'healthy');
        $topId = $openErrors[0]['id'] ?? null;

        return [
            'status' => $status,
            'effectiveness_score' => $score,
            'impact_summary' => 'Tracks live runtime exceptions, 5xx spikes, and fallback error replay logs.',
            'affects_pillars' => ['booking_flow', 'revenue_payments', 'security_access', 'storefront_cms'],
            'metrics' => [
                'open_incidents' => $openCount,
                'critical_incidents' => $criticalCount,
                'events_24h' => $events24h,
                'fallback_log_files' => $fallbackCount,
            ],
            'issues' => $issues,
            'fix_route' => $topId ? "/superadmin/system-errors?error_id={$topId}" : '/superadmin/system-errors',
            'fix_label' => $topId ? "Inspect Error #{$topId}" : 'Open System Errors',
            'remediation_actions' => $fallbackCount > 0
                ? [['action' => 'replay_fallback_errors', 'label' => 'Replay Fallback Logs', 'params' => []]]
                : [],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $components
     */
    private function computeOverallScore(array $components): int
    {
        $totalWeight = 0;
        $weightedSum = 0.0;
        foreach ($components as $component) {
            $weight = (int) ($component['weight'] ?? 0);
            $score = (int) ($component['effectiveness_score'] ?? 0);
            $totalWeight += $weight;
            $weightedSum += ($score * $weight);
        }

        if ($totalWeight <= 0) {
            return 0;
        }

        return (int) max(0, min(100, round($weightedSum / $totalWeight)));
    }

    /**
     * @param  list<array<string, mixed>>  $components
     * @return list<array<string, mixed>>
     */
    private function buildPillars(array $components): array
    {
        $byId = [];
        foreach ($components as $component) {
            $byId[$component['id']] = $component;
        }

        $pillars = [];
        foreach (self::PILLARS as $id => $meta) {
            $deps = [];
            $sum = 0;
            $hasCritical = false;
            $lowest = null;

            foreach ($meta['dependencies'] as $depId) {
                if (! isset($byId[$depId])) {
                    continue;
                }
                $c = $byId[$depId];
                $sum += (int) $c['effectiveness_score'];
                if ($c['status'] === 'critical') {
                    $hasCritical = true;
                }
                if ($lowest === null || $c['effectiveness_score'] < $lowest['effectiveness_score']) {
                    $lowest = $c;
                }
                $deps[] = [
                    'id' => $c['id'],
                    'name' => $c['name'],
                    'status' => $c['status'],
                    'score' => $c['effectiveness_score'],
                ];
            }

            $avg = count($deps) > 0 ? (int) round($sum / count($deps)) : 0;
            $score = $hasCritical ? min($avg, 60) : $avg;
            $status = $hasCritical || $score < 70
                ? 'degraded'
                : ($score < 90 ? 'attention' : 'optimal');

            $bottleneck = null;
            if ($lowest !== null && $lowest['status'] !== 'healthy') {
                $firstIssue = $lowest['issues'][0]['title'] ?? $lowest['impact_summary'];
                $bottleneck = "{$lowest['name']} ({$lowest['effectiveness_score']}%) — {$firstIssue}";
            }

            $pillars[] = [
                'id' => $id,
                'name' => $meta['name'],
                'description' => $meta['description'],
                'score' => $score,
                'status' => $status,
                'components' => $deps,
                'bottleneck' => $bottleneck,
            ];
        }

        return $pillars;
    }

    /**
     * @param  list<array<string, mixed>>  $components
     * @return list<array<string, mixed>>
     */
    private function collectActionableIssues(array $components): array
    {
        $issues = [];
        foreach ($components as $component) {
            foreach ($component['issues'] ?? [] as $issue) {
                $issues[] = array_merge($issue, [
                    'component_id' => $component['id'],
                    'component_name' => $component['name'],
                ]);
            }
        }

        usort($issues, function (array $a, array $b): int {
            $rank = ['critical' => 0, 'warning' => 1];

            return ($rank[$a['severity']] ?? 2) <=> ($rank[$b['severity']] ?? 2);
        });

        return $issues;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchOpenErrors(): array
    {
        if (! Schema::hasTable('error_groups')) {
            return [];
        }

        return ErrorGroup::query()
            ->where('status', 'open')
            ->orderByRaw("CASE severity WHEN 'critical' THEN 1 WHEN 'error' THEN 2 WHEN 'warning' THEN 3 ELSE 4 END")
            ->orderByDesc('last_seen_at')
            ->limit(10)
            ->get()
            ->map(function (ErrorGroup $group): array {
                return [
                    'id' => $group->id,
                    'error_code' => $group->error_code,
                    'category' => $group->category,
                    'severity' => $group->severity,
                    'exception_class' => $group->exception_class,
                    'sample_message' => $group->sample_message,
                    'occurrences' => (int) $group->occurrences,
                    'last_request_id' => $group->last_request_id,
                    'last_seen_at' => $group->last_seen_at?->toIso8601String(),
                    'redirect_to' => "/superadmin/system-errors?error_id={$group->id}",
                    'how_to_fix' => $this->suggestErrorFix($group),
                ];
            })
            ->all();
    }

    /**
     * @return list<string>
     */
    private function suggestErrorFix(ErrorGroup $group): array
    {
        $category = strtolower((string) $group->category);
        $exception = strtolower((string) $group->exception_class);

        if (str_contains($category, 'payment') || str_contains($exception, 'paystack')) {
            return [
                'Click "Inspect Error" to view the request trace and affected payment reference.',
                'Check Paystack API credentials and circuit breaker status in Live Payments.',
                'Reconcile pending transactions after fixing the root cause, then mark resolved.',
            ];
        }

        if (str_contains($category, 'mail') || str_contains($category, 'notif') || str_contains($exception, 'brevo')) {
            return [
                'Open Brevo Email Setup and verify API key and sender verification status.',
                'Reset the mail circuit breaker if it tripped.',
                'Inspect the exact error event trace and mark resolved once delivery succeeds.',
            ];
        }

        if (str_contains($category, 'auth') || str_contains($category, 'security')) {
            return [
                'Inspect the error trace for invalid credentials, expired tokens, or blocked portal access.',
                'Verify Google OAuth settings or step-up 2FA configuration if related.',
            ];
        }

        return [
            "Open System Errors to inspect the stack trace and request ID for Error #{$group->id}.",
            'Apply the targeted fix or configuration update, then resolve this incident.',
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchFailedJobs(): array
    {
        if (! Schema::hasTable('failed_jobs')) {
            return [];
        }

        return DB::table('failed_jobs')
            ->orderByDesc('failed_at')
            ->limit(10)
            ->get()
            ->map(function (object $job): array {
                $payload = json_decode((string) ($job->payload ?? '{}'), true);
                $commandName = is_array($payload)
                    ? (string) ($payload['displayName'] ?? $payload['job'] ?? 'QueuedJob')
                    : 'QueuedJob';
                $firstLine = trim(strtok((string) ($job->exception ?? 'Unknown error'), "\r\n") ?: 'Unknown error');

                return [
                    'id' => (int) $job->id,
                    'uuid' => (string) ($job->uuid ?? ''),
                    'queue' => (string) ($job->queue ?? 'default'),
                    'command_name' => $commandName,
                    'error_summary' => Str::limit($firstLine, 180),
                    'failed_at' => (string) ($job->failed_at ?? ''),
                ];
            })
            ->all();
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

                return ["Database ping succeeded in {$ms} ms.", "driver=".DB::connection()->getDriverName().", latency_ms={$ms}", true];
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
                    $ok ? 'Paystack key present and circuit breaker is closed.' : "Paystack check warning: key_present=".($key !== '' ? 'yes' : 'no').", breaker={$state}.",
                    "key_present=".($key !== '' ? 'true' : 'false').", breaker={$state}",
                    $ok,
                ];
            })(),
            default => throw new InvalidArgumentException("Unsupported diagnostic target [{$target}]."),
        };
    }
}
