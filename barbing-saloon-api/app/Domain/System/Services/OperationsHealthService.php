<?php

declare(strict_types=1);

namespace App\Domain\System\Services;

use App\Domain\Notification\Services\BrevoMailConfigurator;
use App\Domain\Payment\Enums\AppointmentPaymentStatus;
use App\Domain\Shared\Enums\AppointmentStatus;
use App\Domain\Shared\Enums\BlogStatus;
use App\Domain\Shared\Services\AuditLogger;
use App\Domain\Shared\Services\CircuitBreakerService;
use App\Models\ApiGateLog;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Barber;
use App\Models\BlogPost;
use App\Models\ErrorEvent;
use App\Models\ErrorGroup;
use App\Models\FeatureFlag;
use App\Models\Gallery;
use App\Models\NotificationDelivery;
use App\Models\Payment;
use App\Models\RefundRequest;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\WebhookEvent;
use App\Models\WorkingHour;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class OperationsHealthService
{
    public const REPORT_CACHE_KEY = 'ops:health_report:v1';

    public const REPORT_CACHE_TTL_SECONDS = 15;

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

    private const SETTING_KEYS = [
        'paystack_secret_key',
        'account_number',
        'bank_account_number',
        'brevo_api_key',
        'mail_host',
        'mail_username',
        'google_auth_enabled',
        'google_client_id',
        'railway_api_token',
        'railway_project_id',
        'railway_environment_id',
        'railway_monthly_budget_usd',
        'demo_login_enabled',
        'hero_title',
    ];

    /**
     * @var array<string, array{name: string, description: string, dependencies: list<string>}>
     */
    private const PILLARS = [
        'booking_flow' => [
            'name' => 'Customer Booking Flow',
            'description' => 'Service discovery, barber availability, slot holds, and confirmations.',
            'dependencies' => ['database', 'booking_engine', 'catalogue_barbers', 'payments', 'email_delivery', 'api_gate_traffic', 'cache_performance', 'background_queue', 'incident_monitor'],
        ],
        'revenue_payments' => [
            'name' => 'Revenue, Payments & Refunds',
            'description' => 'Paystack checkout, bank transfer review, webhooks, and refund execution.',
            'dependencies' => ['database', 'payments', 'security_auth', 'api_gate_traffic', 'background_queue', 'cloud_infrastructure', 'incident_monitor'],
        ],
        'security_access' => [
            'name' => 'Security, Encryption & Audit',
            'description' => 'Authentication, encrypted customer PII, OAuth, traffic shield, and tamper-evident logs.',
            'dependencies' => ['database', 'security_auth', 'api_gate_traffic', 'governance_docs', 'email_delivery', 'storage_backups', 'cloud_infrastructure', 'incident_monitor'],
        ],
        'storefront_cms' => [
            'name' => 'Public Storefront & Media',
            'description' => 'Landing page load speed, live CMS updates, media pipelines, and catalogues.',
            'dependencies' => ['database', 'booking_engine', 'catalogue_barbers', 'media_pipeline', 'storefront_cms', 'governance_docs', 'cache_performance', 'storage_backups', 'cloud_infrastructure', 'incident_monitor'],
        ],
    ];

    /**
     * @var array<string, true>|null
     */
    private ?array $tableSet = null;

    public function __construct(
        protected ?CircuitBreakerService $circuitBreaker = null
    ) {
        $this->circuitBreaker ??= app(CircuitBreakerService::class);
    }

    public function forgetCachedReport(): void
    {
        Cache::forget(self::REPORT_CACHE_KEY);
    }

    /**
     * Inspect all 15 core system components and compute overall effectiveness and pillar dependencies.
     *
     * @return array<string, mixed>
     */
    public function inspect(bool $forceRefresh = false): array
    {
        if (! $forceRefresh) {
            $cached = Cache::get(self::REPORT_CACHE_KEY);
            if (is_array($cached) && isset($cached['components'], $cached['summary'])) {
                $cached['cached'] = true;

                return $cached;
            }
        }

        // Refresh per-inspect caches to avoid stale schema metadata or repeated queries
        $this->tableSet = $this->loadTableSet();
        $settingsMap = $this->loadSettingsMap();

        $totalOpenErrors = $this->tableExists('error_groups')
            ? ErrorGroup::query()->where('status', 'open')->count()
            : 0;
        $totalCriticalErrors = $this->tableExists('error_groups')
            ? ErrorGroup::query()->where('status', 'open')->where('severity', 'critical')->count()
            : 0;
        $totalFailedJobs = $this->tableExists('failed_jobs')
            ? DB::table('failed_jobs')->count()
            : 0;

        $openErrors = $this->fetchOpenErrors();
        $failedJobs = $this->fetchFailedJobs();

        $components = [
            $this->safeCheck('database', 'Core Database Engine', 12, fn () => $this->checkDatabase()),
            $this->safeCheck('booking_engine', 'Booking & Slot Engine', 10, fn () => $this->checkBookingEngine()),
            $this->safeCheck('payments', 'Payments, Paystack & Refunds', 10, fn () => $this->checkPayments($settingsMap)),
            $this->safeCheck('security_auth', 'Security, Encryption & OAuth', 9, fn () => $this->checkSecurityAuth($settingsMap)),
            $this->safeCheck('email_delivery', 'Email & Customer Notifications', 8, fn () => $this->checkEmailDelivery($settingsMap)),
            $this->safeCheck('cache_performance', 'Cache & Storefront Speed', 6, fn () => $this->checkCachePerformance()),
            $this->safeCheck('background_queue', 'Background Jobs & Dead-Letter Queue', 6, fn () => $this->checkBackgroundQueue($failedJobs, $totalFailedJobs)),
            $this->safeCheck('incident_monitor', 'Live Application Errors & Incidents', 6, fn () => $this->checkIncidentMonitor($openErrors, $totalOpenErrors, $totalCriticalErrors)),
            $this->safeCheck('api_gate_traffic', 'API Gate, Rate Limiting & Traffic Shield', 6, fn () => $this->checkApiGateTraffic()),
            $this->safeCheck('cloud_infrastructure', 'Cloud Hosting & Railway Infrastructure', 6, fn () => $this->checkCloudInfrastructure($settingsMap)),
            $this->safeCheck('storage_backups', 'Storage & Disaster Recovery Backups', 5, fn () => $this->checkStorageBackups()),
            $this->safeCheck('media_pipeline', 'Media & Image Processing Pipeline', 4, fn () => $this->checkMediaPipeline()),
            $this->safeCheck('catalogue_barbers', 'Catalogue, Barbers & Chair Operations', 4, fn () => $this->checkCatalogueAndBarbers()),
            $this->safeCheck('storefront_cms', 'Website CMS, Gallery, Blog & Reviews', 4, fn () => $this->checkStorefrontCms($settingsMap)),
            $this->safeCheck('governance_docs', 'Governance, Feature Flags, Consent & Docs Vault', 4, fn () => $this->checkGovernanceAndDocs($settingsMap)),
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

        $report = [
            'checked_at' => Carbon::now()->toIso8601String(),
            'cached' => false,
            'overall_effectiveness_score' => $overallScore,
            'overall_status' => $overallStatus,
            'summary' => [
                'total_components' => count($components),
                'healthy_count' => $healthyCount,
                'warning_count' => $warningCount,
                'critical_count' => $criticalCount,
                'open_issues_count' => count($actionableIssues),
                'open_errors_count' => $totalOpenErrors,
                'failed_jobs_count' => $totalFailedJobs,
            ],
            'components' => $components,
            'pillars' => $pillars,
            'actionable_issues' => $actionableIssues,
            'open_errors' => $openErrors,
            'failed_jobs' => $failedJobs,
        ];

        Cache::put(self::REPORT_CACHE_KEY, $report, self::REPORT_CACHE_TTL_SECONDS);

        return $report;
    }

    /**
     * @return array<string, true>|null
     */
    private function loadTableSet(): ?array
    {
        try {
            $tables = Schema::getTableListing();
            $set = [];
            foreach ($tables as $table) {
                $name = (string) $table;
                if (str_contains($name, '.')) {
                    $name = substr($name, strrpos($name, '.') + 1);
                }
                $set[strtolower($name)] = true;
            }

            return $set;
        } catch (Throwable) {
            return null;
        }
    }

    private function tableExists(string $table): bool
    {
        if ($this->tableSet !== null) {
            return isset($this->tableSet[strtolower($table)]);
        }

        return Schema::hasTable($table);
    }

    /**
     * @return array<string, mixed>
     */
    private function loadSettingsMap(): array
    {
        if (! $this->tableExists('settings')) {
            return [];
        }

        try {
            return Setting::query()
                ->whereIn('key', self::SETTING_KEYS)
                ->get()
                ->pluck('value', 'key')
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @param  callable(): array<string, mixed>  $callback
     * @return array<string, mixed>
     */
    private function safeCheck(string $id, string $name, int $weight, callable $callback): array
    {
        $start = hrtime(true);

        try {
            $result = $callback();
            $checkDurationMs = round((hrtime(true) - $start) / 1e6, 2);
            $score = max(0, min(100, (int) ($result['effectiveness_score'] ?? 0)));
            $status = (string) ($result['status'] ?? 'healthy');

            $result['id'] = $id;
            $result['name'] = $name;
            $result['weight'] = $weight;
            $result['effectiveness_score'] = $score;
            $result['performance'] = $this->buildPerformanceEnvelope(
                status: $status,
                score: $score,
                weight: $weight,
                checkDurationMs: $checkDurationMs,
                result: $result,
            );

            return $result;
        } catch (Throwable $e) {
            $checkDurationMs = round((hrtime(true) - $start) / 1e6, 2);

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
                'performance' => [
                    'effectiveness_band' => 'Critical',
                    'weighted_contribution' => 0.0,
                    'max_contribution' => (float) $weight,
                    'points_lost' => (float) $weight,
                    'check_duration_ms' => $checkDurationMs,
                    'efficiency_summary' => "Diagnostic crashed with {$e->getMessage()}. Contributing 0 / {$weight} weighted pts.",
                    'breakdown' => [
                        ['label' => 'Diagnostic execution', 'value' => 'Crashed', 'status' => 'fail', 'note' => class_basename($e)],
                    ],
                    'affected_pillars' => array_map(fn (array $p): string => $p['name'], array_values(self::PILLARS)),
                ],
                'fix_route' => '/superadmin/system-errors',
                'fix_label' => 'Open System Errors',
                'remediation_actions' => [],
            ];
        }
    }

    /**
     * @param  array<string, mixed>  $result
     * @return array<string, mixed>
     */
    private function buildPerformanceEnvelope(
        string $status,
        int $score,
        int $weight,
        float $checkDurationMs,
        array $result
    ): array {
        $band = match (true) {
            $score >= 90 => 'Optimal',
            $score >= 75 => 'Good',
            $score >= 50 => 'Degraded',
            default => 'Critical',
        };

        $weighted = round(($score * $weight) / 100, 1);
        $lost = round(((100 - $score) * $weight) / 100, 1);
        $issues = is_array($result['issues'] ?? null) ? $result['issues'] : [];
        $custom = is_array($result['performance'] ?? null) ? $result['performance'] : [];

        $efficiencySummary = is_string($custom['efficiency_summary'] ?? null)
            ? $custom['efficiency_summary']
            : ($issues === []
                ? "Operating at {$score}% effectiveness ({$weighted} / {$weight} weighted pts, checked in {$checkDurationMs} ms) with zero active bottlenecks."
                : "Running at {$score}% effectiveness (-{$lost} weighted pts) due to ".count($issues).' active issue(s): '.($issues[0]['title'] ?? 'Review details').'.');

        $breakdown = is_array($custom['breakdown'] ?? null) ? $custom['breakdown'] : null;
        if ($breakdown === null) {
            $breakdown = [];
            foreach ($issues as $issue) {
                $breakdown[] = [
                    'label' => (string) ($issue['title'] ?? 'Issue'),
                    'value' => strtoupper((string) ($issue['severity'] ?? 'warning')),
                    'status' => ($issue['severity'] ?? '') === 'critical' ? 'fail' : 'warn',
                    'note' => (string) ($issue['effectiveness_impact'] ?? ''),
                ];
            }
            $metrics = is_array($result['metrics'] ?? null) ? $result['metrics'] : [];
            foreach ($metrics as $key => $val) {
                if (count($breakdown) >= 6) {
                    break;
                }
                $breakdown[] = [
                    'label' => ucwords(str_replace('_', ' ', (string) $key)),
                    'value' => is_bool($val) ? ($val ? 'Yes' : 'No') : (string) $val,
                    'status' => $status === 'healthy' ? 'ok' : ($status === 'critical' ? 'warn' : 'ok'),
                    'note' => '',
                ];
            }
        }

        $pillarNames = [];
        foreach ((array) ($result['affects_pillars'] ?? []) as $pillarKey) {
            if (isset(self::PILLARS[$pillarKey]['name'])) {
                $pillarNames[] = self::PILLARS[$pillarKey]['name'];
            }
        }

        return [
            'effectiveness_band' => $band,
            'weighted_contribution' => $weighted,
            'max_contribution' => (float) $weight,
            'points_lost' => $lost,
            'check_duration_ms' => $checkDurationMs,
            'efficiency_summary' => $efficiencySummary,
            'breakdown' => $breakdown,
            'affected_pillars' => $pillarNames,
        ];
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
            if (! $this->tableExists($table)) {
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
        $activeServices = $this->tableExists('services') ? Service::query()->where('is_active', true)->count() : 0;
        $activeBarbers = $this->tableExists('barbers') ? Barber::query()->where('status', 'active')->count() : 0;
        $workingHoursCount = $this->tableExists('working_hours') ? WorkingHour::query()->count() : 0;

        $expiredHolds = 0;
        if ($this->tableExists('appointments')) {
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
     * @param  array<string, mixed>  $settingsMap
     * @return array<string, mixed>
     */
    private function checkPayments(array $settingsMap): array
    {
        $paystackKey = trim((string) (config('services.paystack.secret_key') ?: ($settingsMap['paystack_secret_key'] ?? '')));
        $bankAccount = trim((string) (($settingsMap['account_number'] ?? '') ?: ($settingsMap['bank_account_number'] ?? '')));
        $breaker = $this->circuitBreaker->getStatus('paystack');

        $failedWebhooks = $this->tableExists('webhook_events')
            ? WebhookEvent::query()->where('status', 'failed')->count()
            : 0;

        $pendingVerifications = $this->tableExists('payments')
            ? Payment::query()->whereIn('status', ['awaiting_verification', 'receipt_uploaded', 'under_review'])->count()
            : 0;

        $stalePaystack = $this->tableExists('payments')
            ? Payment::query()
                ->where('provider', 'paystack')
                ->whereIn('status', ['initiated', 'pending'])
                ->where('created_at', '<=', now()->subMinutes(15))
                ->count()
            : 0;

        $pendingRefunds = $this->tableExists('refund_requests')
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
                'redirect_to' => '/superadmin/payments?tab=webhooks&status=failed',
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
                'redirect_to' => '/superadmin/payments?tab=transfers',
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
                'redirect_to' => '/superadmin/payments?tab=refunds',
                'redirect_label' => 'Review Pending Refunds',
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
     * @param  array<string, mixed>  $settingsMap
     * @return array<string, mixed>
     */
    private function checkEmailDelivery(array $settingsMap): array
    {
        BrevoMailConfigurator::hydrate();

        $defaultMailer = (string) config('mail.default', 'log');
        $brevoKey = trim((string) (config('services.brevo.key') ?: ($settingsMap['brevo_api_key'] ?? '')));
        $smtpHost = trim((string) (config('mail.mailers.smtp.host') ?: ($settingsMap['mail_host'] ?? '')));
        $smtpUser = trim((string) (config('mail.mailers.smtp.username') ?: ($settingsMap['mail_username'] ?? '')));
        $fromAddress = trim((string) config('mail.from.address', ''));
        $breaker = $this->circuitBreaker->getStatus('resend');

        $failedDeliveries24h = 0;
        if ($this->tableExists('notification_deliveries')) {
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
     * @param  array<string, mixed>  $settingsMap
     * @return array<string, mixed>
     */
    private function checkSecurityAuth(array $settingsMap): array
    {
        $chain = $this->tableExists('audit_logs')
            ? AuditLogger::verifyChain()
            : ['verified' => true, 'checked_entries' => 0, 'broken_id' => null];

        $debugInProd = app()->environment('production') && (bool) config('app.debug');

        $googleEnabled = filter_var(
            $settingsMap['google_auth_enabled'] ?? false,
            FILTER_VALIDATE_BOOLEAN
        );
        $googleClientId = trim((string) (($settingsMap['google_client_id'] ?? '') ?: config('services.google.client_id') ?: ''));

        $unencryptedPhones = 0;
        if ($this->tableExists('users') && Schema::hasColumn('users', 'phone') && Schema::hasColumn('users', 'phone_bidx')) {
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
                'quick_fix' => ['action' => 'rechain_audit_logs', 'label' => 'Repair Audit Chain Links', 'params' => []],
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
    private function checkBackgroundQueue(array $failedJobs, int $failedCount): array
    {
        $pendingCount = $this->tableExists('jobs') ? DB::table('jobs')->count() : 0;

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
    private function checkIncidentMonitor(array $openErrors, int $openCount, int $criticalCount): array
    {
        $events24h = 0;
        if ($this->tableExists('error_events')) {
            $events24h = ErrorEvent::query()->where('occurred_at', '>=', now()->subDay())->count();
        }

        $fallbackLogs = File::glob(storage_path('logs/error-fallback-*.log')) ?: [];
        $fallbackCount = count($fallbackLogs);

        $issues = [];
        $score = 100;

        if ($criticalCount > 0 && ! empty($openErrors)) {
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
        } elseif ($openCount > 0 && ! empty($openErrors)) {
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
     * Component 9: API Gate, Rate Limiting & Traffic Shield.
     *
     * @return array<string, mixed>
     */
    private function checkApiGateTraffic(): array
    {
        $cutoff = Carbon::now()->subHours(24);
        $total24h = 0;
        $avgLatencyMs = 0.0;
        $slowCount = 0;
        $budgetBreaches = 0;
        $server5xx = 0;
        $rateLimited429 = 0;

        if ($this->tableExists('api_gate_logs')) {
            $row = ApiGateLog::query()
                ->where('created_at', '>=', $cutoff)
                ->selectRaw(
                    'COUNT(*) as total,
                     AVG(duration_ms) as avg_latency,
                     SUM(CASE WHEN is_slow = 1 THEN 1 ELSE 0 END) as slow_count,
                     SUM(CASE WHEN budget_exceeded = 1 THEN 1 ELSE 0 END) as budget_count,
                     SUM(CASE WHEN status_code >= 500 THEN 1 ELSE 0 END) as count_5xx,
                     SUM(CASE WHEN status_code = 429 THEN 1 ELSE 0 END) as count_429'
                )
                ->first();

            $total24h = (int) ($row->total ?? 0);
            $avgLatencyMs = round((float) ($row->avg_latency ?? 0), 1);
            $slowCount = (int) ($row->slow_count ?? 0);
            $budgetBreaches = (int) ($row->budget_count ?? 0);
            $server5xx = (int) ($row->count_5xx ?? 0);
            $rateLimited429 = (int) ($row->count_429 ?? 0);
        }

        $probesBlocked = (int) Cache::get('security_probes_blocked_total', 0);
        $slowPct = $total24h > 0 ? round(($slowCount / $total24h) * 100, 1) : 0.0;
        $err5xxPct = $total24h > 0 ? round(($server5xx / $total24h) * 100, 1) : 0.0;

        $score = 100;
        $issues = [];

        if ($total24h >= 10 && $err5xxPct > 2.0) {
            $score -= 35;
            $issues[] = [
                'id' => 'api_gate:high_5xx_rate',
                'severity' => 'critical',
                'title' => "Elevated 5xx error rate ({$err5xxPct}% of requests)",
                'specific_error' => "{$server5xx} of {$total24h} API requests returned 5xx in the last 24h.",
                'effectiveness_impact' => 'Users are encountering unhandled API failures.',
                'how_to_fix' => [
                    'Open System Errors to inspect recent 5xx stack traces.',
                    'Resolve or patch the failing endpoint immediately.',
                ],
                'redirect_to' => '/superadmin/system-errors?group_type=system',
                'redirect_label' => 'Inspect System Errors',
                'quick_fix' => null,
            ];
        }

        if ($total24h >= 10 && $slowPct > 15.0) {
            $score -= 20;
            $issues[] = [
                'id' => 'api_gate:slow_latency',
                'severity' => 'warning',
                'title' => "Slow API latency detected ({$slowPct}% over 500ms)",
                'specific_error' => "{$slowCount} slow requests and {$budgetBreaches} query-budget breaches in 24h (avg {$avgLatencyMs}ms).",
                'effectiveness_impact' => 'Slow responses degrade mobile and web responsiveness.',
                'how_to_fix' => [
                    'Flush storefront caches to restore fast reads.',
                    'Inspect N+1 query budget warnings if latency remains high.',
                ],
                'redirect_to' => '/superadmin/system-logs',
                'redirect_label' => 'Inspect System Logs',
                'quick_fix' => ['action' => 'flush_cache', 'label' => 'Flush Caches', 'params' => []],
            ];
        }

        if ($rateLimited429 >= 20) {
            $score -= 15;
            $issues[] = [
                'id' => 'api_gate:rate_limit_spikes',
                'severity' => 'warning',
                'title' => "{$rateLimited429} rate-limited (429) bursts in 24h",
                'specific_error' => 'Repeated client or IP requests hit API throttle limits.',
                'effectiveness_impact' => 'Legitimate users or integrations may be hitting cooldown blocks.',
                'how_to_fix' => [
                    'Open Rate Limits & Spikes in System Errors to see WHO triggered them and WHY.',
                    'Clear cooldown only for verified legitimate users.',
                ],
                'redirect_to' => '/superadmin/system-errors?group_type=rate_limit',
                'redirect_label' => 'Inspect Rate Limits',
                'quick_fix' => null,
            ];
        }

        $score = max(0, $score);
        $hasCritical = collect($issues)->contains('severity', 'critical');
        $status = $hasCritical ? 'critical' : (! empty($issues) ? 'warning' : 'healthy');

        return [
            'status' => $status,
            'effectiveness_score' => $score,
            'impact_summary' => 'Monitors API throughput, latency SLAs, query budgets, 429 bursts, and ingress shields.',
            'affects_pillars' => ['booking_flow', 'revenue_payments', 'security_access'],
            'metrics' => [
                'requests_24h' => $total24h,
                'avg_latency_ms' => "{$avgLatencyMs}ms",
                'slow_requests_24h' => $slowCount,
                'budget_breaches_24h' => $budgetBreaches,
                'rate_limited_429_24h' => $rateLimited429,
                'probes_blocked' => $probesBlocked,
            ],
            'performance' => [
                'efficiency_summary' => $total24h > 0
                    ? "Handled {$total24h} API requests in 24h averaging {$avgLatencyMs}ms ({$slowPct}% slow, {$err5xxPct}% 5xx)."
                    : 'No API gate traffic recorded in the last 24h; ingress shields are active.',
                'breakdown' => [
                    ['label' => 'Average response latency', 'value' => "{$avgLatencyMs}ms", 'status' => $slowPct > 15.0 ? 'warn' : 'ok', 'note' => "{$slowCount} slow (>500ms)"],
                    ['label' => 'Query-budget discipline', 'value' => (string) $budgetBreaches, 'status' => $budgetBreaches > 10 ? 'warn' : 'ok', 'note' => 'Requests exceeding 25 SQL queries'],
                    ['label' => 'Throttle / 429 shield', 'value' => "{$rateLimited429} blocked", 'status' => $rateLimited429 >= 20 ? 'warn' : 'ok', 'note' => "{$probesBlocked} ingress probes blocked"],
                    ['label' => '5xx fault rate', 'value' => "{$err5xxPct}%", 'status' => $err5xxPct > 2.0 ? 'fail' : 'ok', 'note' => "{$server5xx} server errors in 24h"],
                ],
            ],
            'issues' => $issues,
            'fix_route' => '/superadmin/system-errors?group_type=rate_limit',
            'fix_label' => 'Inspect Traffic & Spikes',
            'remediation_actions' => $slowPct > 15.0
                ? [['action' => 'flush_cache', 'label' => 'Flush Caches', 'params' => []]]
                : [],
        ];
    }

    /**
     * Component 10: Cloud Hosting & Railway Infrastructure (local telemetry + warm cache, zero HTTP blocking).
     *
     * @param  array<string, mixed>  $settingsMap
     * @return array<string, mixed>
     */
    private function checkCloudInfrastructure(array $settingsMap): array
    {
        $token = trim((string) (($settingsMap['railway_api_token'] ?? null) ?: config('services.railway.api_token', '')));
        $projectId = trim((string) (($settingsMap['railway_project_id'] ?? null) ?: config('services.railway.project_id', '')));
        $envId = trim((string) (($settingsMap['railway_environment_id'] ?? null) ?: config('services.railway.environment_id', '')));

        $configured = $token !== '' && $projectId !== '';
        $breaker = $this->circuitBreaker->getStatus('railway');
        $memoryMb = round(memory_get_usage(true) / 1024 / 1024, 1);
        $debugInProd = app()->environment('production') && (bool) config('app.debug');

        $cachedOverview = $configured
            ? Cache::get('railway:overview:'.md5($projectId.'|'.$envId))
            : null;
        $summary = is_array($cachedOverview['summary'] ?? null) ? $cachedOverview['summary'] : null;

        $score = 100;
        $issues = [];

        if ($debugInProd) {
            $score -= 30;
            $issues[] = [
                'id' => 'cloud_infra:debug_in_production',
                'severity' => 'critical',
                'title' => 'APP_DEBUG is enabled in production',
                'specific_error' => 'Production runtime is running with debug=true.',
                'effectiveness_impact' => 'Exposes verbose framework traces and slows request execution.',
                'how_to_fix' => [
                    'Set APP_DEBUG=false in Railway environment variables for candycutz-api.',
                ],
                'redirect_to' => '/superadmin/railway',
                'redirect_label' => 'Open Railway Monitor',
                'quick_fix' => null,
            ];
        }

        if (($breaker['state'] ?? 'closed') === 'open') {
            $score -= 20;
            $issues[] = [
                'id' => 'cloud_infra:railway_breaker_open',
                'severity' => 'warning',
                'title' => 'Railway telemetry circuit breaker is OPEN',
                'specific_error' => 'Recent Railway GraphQL calls timed out or failed.',
                'effectiveness_impact' => 'Live cloud deployment & resource telemetry temporarily paused.',
                'how_to_fix' => [
                    'Open Railway Monitor and click Test Connection.',
                ],
                'redirect_to' => '/superadmin/railway',
                'redirect_label' => 'Open Railway Monitor',
                'quick_fix' => null,
            ];
        }

        if (is_array($summary) && ($summary['failed_services'] ?? 0) > 0) {
            $score -= 35;
            $issues[] = [
                'id' => 'cloud_infra:unhealthy_services',
                'severity' => 'critical',
                'title' => "{$summary['failed_services']} Railway service(s) unhealthy",
                'specific_error' => 'One or more hosted containers reported FAILED/CRASHED/REMOVED.',
                'effectiveness_impact' => 'Public web, API, or database availability may be degraded.',
                'how_to_fix' => [
                    'Open Railway Monitor to inspect container build/runtime logs.',
                ],
                'redirect_to' => '/superadmin/railway',
                'redirect_label' => 'Open Railway Monitor',
                'quick_fix' => null,
            ];
        }

        $score = max(0, $score);
        $hasCritical = collect($issues)->contains('severity', 'critical');
        $status = $hasCritical ? 'critical' : (! empty($issues) ? 'warning' : 'healthy');

        $servicesLabel = is_array($summary)
            ? (($summary['healthy_services'] ?? 0).' / '.($summary['total_services'] ?? 0))
            : ($configured ? 'Configured' : 'Local Runtime');

        return [
            'status' => $status,
            'effectiveness_score' => $score,
            'impact_summary' => 'Tracks hosted Railway services, runtime memory, debug safety, and shipment counts.',
            'affects_pillars' => ['revenue_payments', 'security_access', 'storefront_cms'],
            'metrics' => [
                'environment' => app()->environment(),
                'php_version' => PHP_VERSION,
                'memory_mb' => "{$memoryMb} MB",
                'railway_monitor' => $configured ? 'Connected' : 'Optional',
                'services_online' => $servicesLabel,
                'total_ships' => is_array($summary) ? (string) ($summary['total_ships'] ?? '—') : 'Cached on visit',
            ],
            'performance' => [
                'efficiency_summary' => 'Runtime operating on PHP '.PHP_VERSION." ({$memoryMb} MB active memory) in ".app()->environment().' mode.',
                'breakdown' => [
                    ['label' => 'Runtime environment & PHP', 'value' => app()->environment().' / PHP '.PHP_VERSION, 'status' => $debugInProd ? 'fail' : 'ok', 'note' => $debugInProd ? 'APP_DEBUG=true in prod!' : 'Production flags clean'],
                    ['label' => 'Worker memory footprint', 'value' => "{$memoryMb} MB", 'status' => 'ok', 'note' => 'Current request heap'],
                    ['label' => 'Railway telemetry sync', 'value' => $servicesLabel, 'status' => ($breaker['state'] ?? 'closed') === 'open' ? 'warn' : 'ok', 'note' => $configured ? "Breaker: {$breaker['state']}" : 'Token optional locally'],
                ],
            ],
            'issues' => $issues,
            'fix_route' => '/superadmin/railway',
            'fix_label' => 'Open Railway Monitor',
            'remediation_actions' => [],
        ];
    }

    /**
     * Component 12: Media & Image Processing Pipeline.
     *
     * @return array<string, mixed>
     */
    private function checkMediaPipeline(): array
    {
        $webpSupported = function_exists('imagewebp');
        $publicDiskWritable = is_dir(storage_path('app/public')) && is_writable(storage_path('app/public'));
        $uploadsDir = public_path('uploads');
        $uploadsWritable = ! is_dir($uploadsDir) || is_writable($uploadsDir);

        $uploads7d = 0;
        if ($this->tableExists('audit_logs')) {
            $uploads7d = AuditLog::query()
                ->where('action', 'like', 'media.%')
                ->where('created_at', '>=', Carbon::now()->subDays(7))
                ->count();
        }

        $uploadErrorsOpen = $this->tableExists('error_groups')
            ? ErrorGroup::query()->where('category', 'upload')->where('status', 'open')->count()
            : 0;

        $score = 100;
        $issues = [];

        if (! $webpSupported) {
            $score -= 35;
            $issues[] = [
                'id' => 'media:webp_missing',
                'severity' => 'critical',
                'title' => 'GD WebP image encoder unavailable',
                'specific_error' => 'PHP imagewebp() function is missing.',
                'effectiveness_impact' => 'Avatar, gallery, and receipt image uploads cannot optimize to WebP.',
                'how_to_fix' => [
                    'Ensure PHP GD extension with WebP support is enabled in container.',
                ],
                'redirect_to' => '/superadmin/health',
                'redirect_label' => 'Open Health Checker',
                'quick_fix' => null,
            ];
        }

        if (! $publicDiskWritable || ! $uploadsWritable) {
            $score -= 35;
            $issues[] = [
                'id' => 'media:disk_not_writable',
                'severity' => 'critical',
                'title' => 'Media upload directory is not writable',
                'specific_error' => 'storage/app/public or public/uploads lacks write permission.',
                'effectiveness_impact' => 'Profile photos, cover banners, and gallery uploads will fail.',
                'how_to_fix' => [
                    'Verify volume mount permissions on /app/storage/app/public.',
                ],
                'redirect_to' => '/superadmin/health',
                'redirect_label' => 'Open Health Checker',
                'quick_fix' => null,
            ];
        }

        if ($uploadErrorsOpen > 0) {
            $score -= min(25, $uploadErrorsOpen * 8);
            $issues[] = [
                'id' => 'media:upload_errors',
                'severity' => 'warning',
                'title' => "{$uploadErrorsOpen} open upload incident(s)",
                'specific_error' => 'Recent user upload attempts failed validation or conversion.',
                'effectiveness_impact' => 'Some uploads may have been rejected.',
                'how_to_fix' => [
                    'Inspect Upload incidents in System Errors.',
                ],
                'redirect_to' => '/superadmin/system-errors?category=upload',
                'redirect_label' => 'Inspect Upload Errors',
                'quick_fix' => null,
            ];
        }

        $score = max(0, $score);
        $hasCritical = collect($issues)->contains('severity', 'critical');
        $status = $hasCritical ? 'critical' : (! empty($issues) ? 'warning' : 'healthy');

        return [
            'status' => $status,
            'effectiveness_score' => $score,
            'impact_summary' => 'Verifies WebP image optimization, EXIF stripping, volume disks, and 7d upload logs.',
            'affects_pillars' => ['storefront_cms'],
            'metrics' => [
                'webp_encoder' => $webpSupported ? 'Ready' : 'Missing',
                'public_disk' => $publicDiskWritable ? 'Writable' : 'Blocked',
                'uploads_dir' => $uploadsWritable ? 'Writable' : 'Blocked',
                'media_events_7d' => $uploads7d,
                'upload_errors_open' => $uploadErrorsOpen,
            ],
            'performance' => [
                'efficiency_summary' => $webpSupported && $publicDiskWritable
                    ? "WebP optimizer and media disks ready ({$uploads7d} media activity event(s) logged in 7d)."
                    : 'Media optimization or disk storage needs attention.',
                'breakdown' => [
                    ['label' => 'WebP converter (GD)', 'value' => $webpSupported ? 'Enabled' : 'Missing', 'status' => $webpSupported ? 'ok' : 'fail', 'note' => 'Auto-converts uploads & strips EXIF'],
                    ['label' => 'Public media disk', 'value' => $publicDiskWritable ? 'Writable' : 'Read-only', 'status' => $publicDiskWritable ? 'ok' : 'fail', 'note' => 'storage/app/public'],
                    ['label' => '7d upload throughput', 'value' => (string) $uploads7d, 'status' => 'ok', 'note' => "{$uploadErrorsOpen} open upload errors"],
                ],
            ],
            'issues' => $issues,
            'fix_route' => '/superadmin/gallery',
            'fix_label' => 'Open Media & Gallery',
            'remediation_actions' => [],
        ];
    }

    /**
     * Component 13: Catalogue, Barbers & Chair Operations.
     *
     * @return array<string, mixed>
     */
    private function checkCatalogueAndBarbers(): array
    {
        $totalServices = $this->tableExists('services') ? Service::query()->count() : 0;
        $activeServices = $this->tableExists('services') ? Service::query()->where('is_active', true)->count() : 0;
        $totalBarbers = $this->tableExists('barbers') ? Barber::query()->count() : 0;
        $activeBarbers = $this->tableExists('barbers') ? Barber::query()->where('status', 'active')->count() : 0;
        $availableChairs = $this->tableExists('barbers')
            ? Barber::query()->where('status', 'active')->where('chair_status', 'available')->count()
            : 0;
        $openDays = $this->tableExists('working_hours') ? WorkingHour::query()->where('is_closed', false)->count() : 0;

        $score = 100;
        $issues = [];

        if ($activeServices === 0 || $activeBarbers === 0) {
            $score -= 40;
            $issues[] = [
                'id' => 'catalogue:incomplete_supply',
                'severity' => 'warning',
                'title' => 'Catalogue or barber roster is empty',
                'specific_error' => "Active services: {$activeServices}, active barbers: {$activeBarbers}.",
                'effectiveness_impact' => 'Storefront catalogue cannot offer complete booking choices.',
                'how_to_fix' => [
                    'Ensure at least one active service and one active barber exist.',
                ],
                'redirect_to' => $activeServices === 0 ? '/superadmin/services' : '/superadmin/barbers',
                'redirect_label' => $activeServices === 0 ? 'Manage Services' : 'Manage Barbers',
                'quick_fix' => null,
            ];
        }

        if ($activeBarbers > 0 && $availableChairs === 0) {
            $score -= 15;
            $issues[] = [
                'id' => 'catalogue:no_open_chairs',
                'severity' => 'warning',
                'title' => 'All active barber chairs are currently paused/offline',
                'specific_error' => "{$activeBarbers} active barber(s) exist, 0 have chair_status=available.",
                'effectiveness_impact' => 'Walk-in / instant availability indicators show barbers away.',
                'how_to_fix' => [
                    'Verify barber chair statuses on the Barbers page.',
                ],
                'redirect_to' => '/superadmin/barbers',
                'redirect_label' => 'Manage Barbers',
                'quick_fix' => null,
            ];
        }

        $score = max(0, $score);
        $status = ! empty($issues) ? 'warning' : 'healthy';

        return [
            'status' => $status,
            'effectiveness_score' => $score,
            'impact_summary' => 'Tracks active service menu, master barber roster, chair availability, and open days.',
            'affects_pillars' => ['booking_flow', 'storefront_cms'],
            'metrics' => [
                'active_services' => "{$activeServices} / {$totalServices}",
                'active_barbers' => "{$activeBarbers} / {$totalBarbers}",
                'chairs_available' => $availableChairs,
                'open_week_days' => "{$openDays} / 7",
            ],
            'performance' => [
                'efficiency_summary' => "{$activeServices} published service(s) and {$activeBarbers} active barber(s) ({$availableChairs} chairs available) across {$openDays} open day(s).",
                'breakdown' => [
                    ['label' => 'Service menu coverage', 'value' => "{$activeServices} / {$totalServices} active", 'status' => $activeServices > 0 ? 'ok' : 'warn', 'note' => 'Published booking services'],
                    ['label' => 'Barber chair readiness', 'value' => "{$availableChairs} available / {$activeBarbers} active", 'status' => $activeBarbers > 0 ? 'ok' : 'warn', 'note' => 'Real-time chair availability'],
                    ['label' => 'Weekly shop schedule', 'value' => "{$openDays} open day(s)", 'status' => $openDays > 0 ? 'ok' : 'warn', 'note' => 'Configured working hours'],
                ],
            ],
            'issues' => $issues,
            'fix_route' => '/superadmin/barbers',
            'fix_label' => 'Manage Barbers & Chairs',
            'remediation_actions' => [],
        ];
    }

    /**
     * Component 14: Website CMS, Gallery, Blog & Reviews.
     *
     * @param  array<string, mixed>  $settingsMap
     * @return array<string, mixed>
     */
    private function checkStorefrontCms(array $settingsMap): array
    {
        $blogPublished = $this->tableExists('blog_posts')
            ? BlogPost::query()->where('status', BlogStatus::published->value)->count()
            : 0;
        $galleryCount = $this->tableExists('gallery') ? Gallery::query()->count() : 0;
        $testimonialsApproved = $this->tableExists('testimonials')
            ? Testimonial::query()->where('is_approved', true)->count()
            : 0;
        $testimonialsPending = $this->tableExists('testimonials')
            ? Testimonial::query()->where('is_approved', false)->count()
            : 0;
        $feedbackPending = $this->tableExists('feedback_submissions')
            ? DB::table('feedback_submissions')->where('status', 'new')->count()
            : 0;

        $score = 100;
        $issues = [];

        if ($testimonialsPending > 0) {
            $score -= 10;
            $issues[] = [
                'id' => 'cms:pending_testimonials',
                'severity' => 'warning',
                'title' => "{$testimonialsPending} testimonial(s) awaiting moderation",
                'specific_error' => 'Customer reviews submitted on bookings are queued for approval.',
                'effectiveness_impact' => 'Fresh client reviews stay hidden until approved.',
                'how_to_fix' => [
                    'Open Testimonials to approve or feature pending reviews.',
                ],
                'redirect_to' => '/superadmin/testimonials',
                'redirect_label' => 'Review Testimonials',
                'quick_fix' => null,
            ];
        }

        if ($galleryCount === 0 && $blogPublished === 0 && empty($settingsMap['hero_title'])) {
            $score -= 15;
            $issues[] = [
                'id' => 'cms:sparse_content',
                'severity' => 'warning',
                'title' => 'Public storefront CMS content is minimal',
                'specific_error' => 'No published blog posts, gallery photos, or custom hero title set yet.',
                'effectiveness_impact' => 'Public showcase relies on default fallback copy.',
                'how_to_fix' => [
                    'Upload lookbook images or customize storefront sections in Website CMS.',
                ],
                'redirect_to' => '/superadmin/websites/home',
                'redirect_label' => 'Open Website CMS',
                'quick_fix' => null,
            ];
        }

        $score = max(0, $score);
        $status = ! empty($issues) ? 'warning' : 'healthy';

        return [
            'status' => $status,
            'effectiveness_score' => $score,
            'impact_summary' => 'Tracks storefront CMS pages, lookbook gallery, published articles, and review moderation.',
            'affects_pillars' => ['storefront_cms'],
            'metrics' => [
                'gallery_items' => $galleryCount,
                'published_articles' => $blogPublished,
                'approved_reviews' => $testimonialsApproved,
                'pending_reviews' => $testimonialsPending,
                'new_feedback' => $feedbackPending,
            ],
            'performance' => [
                'efficiency_summary' => "{$galleryCount} lookbook item(s), {$blogPublished} published post(s), and {$testimonialsApproved} approved review(s) serving the public storefront.",
                'breakdown' => [
                    ['label' => 'Lookbook gallery', 'value' => "{$galleryCount} item(s)", 'status' => 'ok', 'note' => 'Synced gallery assets'],
                    ['label' => 'Blog & editorial', 'value' => "{$blogPublished} published", 'status' => 'ok', 'note' => 'Storefront articles'],
                    ['label' => 'Review moderation queue', 'value' => "{$testimonialsPending} pending", 'status' => $testimonialsPending > 0 ? 'warn' : 'ok', 'note' => "{$testimonialsApproved} approved"],
                ],
            ],
            'issues' => $issues,
            'fix_route' => $testimonialsPending > 0 ? '/superadmin/testimonials' : '/superadmin/websites/home',
            'fix_label' => $testimonialsPending > 0 ? 'Moderate Reviews' : 'Open Website CMS',
            'remediation_actions' => [],
        ];
    }

    /**
     * Component 15: Governance, Feature Flags, Consent & Documentation Vault.
     *
     * @param  array<string, mixed>  $settingsMap
     * @return array<string, mixed>
     */
    private function checkGovernanceAndDocs(array $settingsMap): array
    {
        $totalFlags = $this->tableExists('feature_flags') ? FeatureFlag::query()->count() : 0;
        $activeFlags = $this->tableExists('feature_flags') ? FeatureFlag::query()->where('is_active', true)->count() : 0;
        $consentsCount = $this->tableExists('user_consents') ? DB::table('user_consents')->count() : 0;
        $superAdminCount = $this->tableExists('users')
            ? User::query()->where('role', 'super_admin')->where('is_active', true)->count()
            : 0;

        $docsSynced = is_file(resource_path('docs/SYSTEM-DOCUMENTATION.md'))
            && is_file(resource_path('docs/openapi.json'));
        $demoEnabledInProd = app()->environment('production')
            && filter_var($settingsMap['demo_login_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $score = 100;
        $issues = [];

        if ($demoEnabledInProd) {
            $score -= 35;
            $issues[] = [
                'id' => 'governance:demo_login_in_prod',
                'severity' => 'critical',
                'title' => 'Demo login is enabled in production',
                'specific_error' => 'demo_login_enabled is active while APP_ENV=production.',
                'effectiveness_impact' => 'Allows one-click demo access if demo credentials exist.',
                'how_to_fix' => [
                    'Open Demo Login settings and disable production demo sign-ins.',
                ],
                'redirect_to' => '/superadmin/demo-login',
                'redirect_label' => 'Manage Demo Login',
                'quick_fix' => null,
            ];
        }

        if (! $docsSynced) {
            $score -= 15;
            $issues[] = [
                'id' => 'governance:docs_unsynced',
                'severity' => 'warning',
                'title' => 'Documentation Vault bundle incomplete',
                'specific_error' => 'resources/docs/SYSTEM-DOCUMENTATION.md or openapi.json missing.',
                'effectiveness_impact' => 'Super Admin Docs Vault lacks latest synchronized references.',
                'how_to_fix' => [
                    'Run php artisan docs:sync and redeploy API.',
                ],
                'redirect_to' => '/superadmin/docs',
                'redirect_label' => 'Open Docs Vault',
                'quick_fix' => null,
            ];
        }

        $score = max(0, $score);
        $hasCritical = collect($issues)->contains('severity', 'critical');
        $status = $hasCritical ? 'critical' : (! empty($issues) ? 'warning' : 'healthy');

        return [
            'status' => $status,
            'effectiveness_score' => $score,
            'impact_summary' => 'Governs feature rollouts, user consent ledger, RBAC operators, and the Docs Vault.',
            'affects_pillars' => ['security_access', 'storefront_cms'],
            'metrics' => [
                'feature_flags' => "{$activeFlags} / {$totalFlags} active",
                'consent_records' => $consentsCount,
                'active_super_admins' => $superAdminCount,
                'docs_vault' => $docsSynced ? 'Synced' : 'Missing',
                'demo_login' => $demoEnabledInProd ? 'Active (Prod!)' : 'Guarded',
            ],
            'performance' => [
                'efficiency_summary' => "{$activeFlags}/{$totalFlags} feature flags active, {$superAdminCount} active Super Admin(s), and Docs Vault ".($docsSynced ? 'synchronized.' : 'needs docs:sync.'),
                'breakdown' => [
                    ['label' => 'Feature flags registry', 'value' => "{$activeFlags} / {$totalFlags} active", 'status' => 'ok', 'note' => 'Runtime module gating'],
                    ['label' => 'Consent ledger & RBAC', 'value' => "{$consentsCount} consents", 'status' => 'ok', 'note' => "{$superAdminCount} active Super Admin(s)"],
                    ['label' => 'Online Docs Vault', 'value' => $docsSynced ? 'Synced' : 'Missing', 'status' => $docsSynced ? 'ok' : 'warn', 'note' => 'Protected by super_admin RBAC'],
                ],
            ],
            'issues' => $issues,
            'fix_route' => $demoEnabledInProd ? '/superadmin/demo-login' : '/superadmin/feature-flags',
            'fix_label' => $demoEnabledInProd ? 'Manage Demo Login' : 'Manage Feature Flags',
            'remediation_actions' => [],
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
        if (! $this->tableExists('error_groups')) {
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
        if (! $this->tableExists('failed_jobs')) {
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
}
