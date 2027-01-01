<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Shared\Enums\UserRole;
use App\Domain\Shared\Services\CircuitBreakerService;
use App\Models\AuditLog;
use App\Models\ErrorGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SuperAdminOperationsTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(UserRole $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_unauthenticated_requests_are_rejected(): void
    {
        $this->getJson('/api/v1/super-admin/operations')->assertStatus(401);
        $this->postJson('/api/v1/super-admin/operations/remediate', ['action' => 'flush_cache'])->assertStatus(401);
    }

    public function test_non_super_admin_roles_receive_403(): void
    {
        foreach ([UserRole::admin, UserRole::barber, UserRole::customer] as $role) {
            $user = $this->makeUser($role);
            Sanctum::actingAs($user);

            $this->getJson('/api/v1/super-admin/operations')->assertStatus(403);
            $this->getJson('/api/v1/superadmin/operations')->assertStatus(403);
            $this->postJson('/api/v1/super-admin/operations/remediate', ['action' => 'flush_cache'])->assertStatus(403);
            $this->postJson('/api/v1/superadmin/operations/remediate', ['action' => 'flush_cache'])->assertStatus(403);
        }
    }

    public function test_super_admin_receives_full_operations_report(): void
    {
        $superAdmin = $this->makeUser(UserRole::super_admin);
        Sanctum::actingAs($superAdmin);

        $response = $this->getJson('/api/v1/super-admin/operations');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'checked_at',
                    'overall_effectiveness_score',
                    'overall_status',
                    'summary' => [
                        'total_components',
                        'healthy_count',
                        'warning_count',
                        'critical_count',
                        'open_issues_count',
                        'open_errors_count',
                        'failed_jobs_count',
                    ],
                    'components',
                    'pillars',
                    'actionable_issues',
                    'open_errors',
                    'failed_jobs',
                ],
            ]);

        $data = $response->json('data');
        $this->assertCount(15, $data['components']);
        $this->assertSame(15, $data['summary']['total_components']);
        $this->assertCount(4, $data['pillars']);
        $this->assertGreaterThanOrEqual(0, $data['overall_effectiveness_score']);
        $this->assertLessThanOrEqual(100, $data['overall_effectiveness_score']);

        $expectedIds = [
            'database',
            'booking_engine',
            'payments',
            'security_auth',
            'email_delivery',
            'cache_performance',
            'background_queue',
            'incident_monitor',
            'api_gate_traffic',
            'cloud_infrastructure',
            'storage_backups',
            'media_pipeline',
            'catalogue_barbers',
            'storefront_cms',
            'governance_docs',
        ];
        $componentsById = collect($data['components'])->keyBy('id');
        foreach ($expectedIds as $expectedId) {
            $this->assertTrue($componentsById->has($expectedId), "Missing component [{$expectedId}]");
            $comp = $componentsById->get($expectedId);
            $this->assertArrayHasKey('performance', $comp);
            $this->assertArrayHasKey('effectiveness_band', $comp['performance']);
            $this->assertArrayHasKey('weighted_contribution', $comp['performance']);
            $this->assertArrayHasKey('check_duration_ms', $comp['performance']);
            $this->assertArrayHasKey('efficiency_summary', $comp['performance']);
            $this->assertArrayHasKey('breakdown', $comp['performance']);
        }

        $totalWeight = collect($data['components'])->sum('weight');
        $this->assertSame(100, $totalWeight);
    }

    public function test_open_error_group_and_tripped_breaker_appear_with_exact_fix_redirects(): void
    {
        $superAdmin = $this->makeUser(UserRole::super_admin);
        Sanctum::actingAs($superAdmin);

        $breaker = app(CircuitBreakerService::class);
        for ($i = 0; $i < 5; $i++) {
            $breaker->recordFailure('paystack', 'Paystack timeout 504');
        }

        $group = ErrorGroup::query()->create([
            'fingerprint' => 'ops-test-fp-'.uniqid(),
            'error_code' => 'ERR_PAYMENT_GATEWAY',
            'category' => 'payment',
            'severity' => 'critical',
            'exception_class' => 'RuntimeException',
            'sample_message' => 'Paystack verify endpoint timed out',
            'source' => 'api',
            'status' => 'open',
            'occurrences' => 4,
            'first_seen_at' => now()->subMinutes(10),
            'last_seen_at' => now(),
        ]);

        $response = $this->getJson('/api/v1/super-admin/operations')->assertStatus(200);
        $data = $response->json('data');

        $this->assertSame('degraded', $data['overall_status']);
        $this->assertLessThan(90, $data['overall_effectiveness_score']);

        $issues = collect($data['actionable_issues']);
        $breakerIssue = $issues->firstWhere('id', 'payments:breaker_open');
        $this->assertNotNull($breakerIssue);
        $this->assertSame('/superadmin/payments', $breakerIssue['redirect_to']);
        $this->assertStringContainsString('Paystack timeout 504', $breakerIssue['specific_error']);
        $this->assertNotEmpty($breakerIssue['how_to_fix']);

        $incidentIssue = $issues->firstWhere('id', 'incidents:critical_open');
        $this->assertNotNull($incidentIssue);
        $this->assertSame("/superadmin/system-errors?error_id={$group->id}", $incidentIssue['redirect_to']);
        $this->assertStringContainsString('ERR_PAYMENT_GATEWAY', $incidentIssue['specific_error']);
    }

    public function test_remediations_execute_safely_and_write_audit_logs(): void
    {
        $superAdmin = $this->makeUser(UserRole::super_admin);
        Sanctum::actingAs($superAdmin);

        $breaker = app(CircuitBreakerService::class);
        for ($i = 0; $i < 5; $i++) {
            $breaker->recordFailure('paystack', 'Simulated failure');
        }

        $group = ErrorGroup::query()->create([
            'fingerprint' => 'ops-resolve-fp-'.uniqid(),
            'error_code' => 'ERR_TEST_RESOLVE',
            'category' => 'system',
            'severity' => 'error',
            'exception_class' => 'RuntimeException',
            'sample_message' => 'Test error to resolve',
            'source' => 'api',
            'status' => 'open',
            'occurrences' => 2,
            'first_seen_at' => now()->subMinutes(5),
            'last_seen_at' => now(),
        ]);

        // Ensure flush_cache preserves auth/2FA step-up cache keys
        Cache::put('step_up_token:test', 'keep-me-alive', 600);
        Cache::put('public_services', ['cached'], 600);

        $this->postJson('/api/v1/super-admin/operations/remediate', [
            'action' => 'reset_breaker',
            'target' => 'paystack',
        ])->assertStatus(200)->assertJsonPath('success', true);
        $this->assertSame('closed', $breaker->getStatus('paystack')['state']);

        $this->postJson('/api/v1/super-admin/operations/remediate', [
            'action' => 'flush_cache',
        ])->assertStatus(200)->assertJsonPath('success', true);
        $this->assertNull(Cache::get('public_services'));
        $this->assertSame('keep-me-alive', Cache::get('step_up_token:test'));

        $this->postJson('/api/v1/super-admin/operations/remediate', [
            'action' => 'run_sweeper',
        ])->assertStatus(200)->assertJsonPath('success', true);

        $this->postJson('/api/v1/super-admin/operations/remediate', [
            'action' => 'resolve_error_group',
            'error_group_id' => $group->id,
        ])->assertStatus(200)->assertJsonPath('success', true);
        $this->assertSame('resolved', $group->fresh()->status);

        $this->postJson('/api/v1/super-admin/operations/remediate', [
            'action' => 'encrypt_records',
        ])->assertStatus(200)->assertJsonPath('success', true);

        $this->postJson('/api/v1/super-admin/operations/remediate', [
            'action' => 'run_diagnostic',
            'target' => 'database',
        ])->assertStatus(200)->assertJsonPath('success', true);

        $this->assertGreaterThanOrEqual(
            6,
            AuditLog::query()->where('action', 'operations.remediate')->count()
        );
    }

    public function test_invalid_remediation_action_is_rejected(): void
    {
        $superAdmin = $this->makeUser(UserRole::super_admin);
        Sanctum::actingAs($superAdmin);

        $this->postJson('/api/v1/super-admin/operations/remediate', [
            'action' => 'drop_database',
        ])->assertStatus(422);

        $this->postJson('/api/v1/super-admin/operations/remediate', [
            'action' => 'reset_breaker',
            'target' => 'unknown_service',
        ])->assertStatus(422);
    }

    public function test_report_reports_true_uncapped_counts_and_caps_detail_lists_at_ten(): void
    {
        $superAdmin = $this->makeUser(UserRole::super_admin);
        Sanctum::actingAs($superAdmin);

        for ($i = 1; $i <= 12; $i++) {
            ErrorGroup::query()->create([
                'fingerprint' => "ops-cap-fp-{$i}",
                'error_code' => "ERR_CAP_{$i}",
                'category' => 'system',
                'severity' => 'error',
                'exception_class' => 'RuntimeException',
                'sample_message' => "Error #{$i}",
                'source' => 'api',
                'status' => 'open',
                'occurrences' => 1,
                'first_seen_at' => now()->subMinutes($i),
                'last_seen_at' => now()->subMinutes($i),
            ]);

            DB::table('failed_jobs')->insert([
                'uuid' => (string) Str::uuid(),
                'connection' => 'database',
                'queue' => 'default',
                'payload' => json_encode(['displayName' => "App\\Jobs\\Job{$i}"]),
                'exception' => "RuntimeException: Boom {$i}",
                'failed_at' => now()->subMinutes($i),
            ]);
        }

        $data = $this->getJson('/api/v1/super-admin/operations?force=1')
            ->assertStatus(200)
            ->json('data');

        $this->assertSame(12, $data['summary']['open_errors_count']);
        $this->assertSame(12, $data['summary']['failed_jobs_count']);
        $this->assertCount(10, $data['open_errors']);
        $this->assertCount(10, $data['failed_jobs']);
    }

    public function test_report_caching_and_force_refresh(): void
    {
        $superAdmin = $this->makeUser(UserRole::super_admin);
        Sanctum::actingAs($superAdmin);

        Cache::forget('ops:health_report:v1');

        $first = $this->getJson('/api/v1/super-admin/operations')->assertStatus(200)->json('data');
        $this->assertFalse($first['cached']);

        $second = $this->getJson('/api/v1/super-admin/operations')->assertStatus(200)->json('data');
        $this->assertTrue($second['cached']);

        $forced = $this->getJson('/api/v1/super-admin/operations?force=1')->assertStatus(200)->json('data');
        $this->assertFalse($forced['cached']);
    }

    public function test_remediation_returns_409_when_locked_and_honest_ok_flag_on_failed_diagnostic(): void
    {
        $superAdmin = $this->makeUser(UserRole::super_admin);
        Sanctum::actingAs($superAdmin);

        $lock = Cache::lock('ops:remediate:create_backup', 30);
        $this->assertTrue($lock->get());
        try {
            $this->postJson('/api/v1/super-admin/operations/remediate', [
                'action' => 'create_backup',
            ])->assertStatus(409)
                ->assertJsonPath('error.code', 'OPERATIONS_REMEDIATION_IN_PROGRESS');
        } finally {
            $lock->release();
        }

        $breaker = app(CircuitBreakerService::class);
        for ($i = 0; $i < 5; $i++) {
            $breaker->recordFailure('paystack', 'Gateway offline');
        }

        $diag = $this->postJson('/api/v1/super-admin/operations/remediate', [
            'action' => 'run_diagnostic',
            'target' => 'paystack',
        ])->assertStatus(200)->json('data');

        $this->assertFalse($diag['ok']);
    }

    public function test_auto_fix_all_and_bulk_error_and_failed_job_triage(): void
    {
        $superAdmin = $this->makeUser(UserRole::super_admin);
        Sanctum::actingAs($superAdmin);

        $breaker = app(CircuitBreakerService::class);
        for ($i = 0; $i < 5; $i++) {
            $breaker->recordFailure('paystack', 'Paystack down');
        }

        $groupA = ErrorGroup::query()->create([
            'fingerprint' => 'bulk-fp-a-'.uniqid(),
            'error_code' => 'ERR_BULK_A',
            'category' => 'payment',
            'severity' => 'critical',
            'exception_class' => 'RuntimeException',
            'sample_message' => 'Payment webhook check',
            'source' => 'api',
            'status' => 'open',
            'occurrences' => 2,
            'first_seen_at' => now()->subMinutes(4),
            'last_seen_at' => now(),
        ]);

        $groupB = ErrorGroup::query()->create([
            'fingerprint' => 'bulk-fp-b-'.uniqid(),
            'error_code' => 'ERR_BULK_B',
            'category' => 'mail',
            'severity' => 'warning',
            'exception_class' => 'RuntimeException',
            'sample_message' => 'Mail delay',
            'source' => 'api',
            'status' => 'open',
            'occurrences' => 1,
            'first_seen_at' => now()->subMinutes(3),
            'last_seen_at' => now(),
        ]);

        DB::table('failed_jobs')->insert([
            'uuid' => (string) Str::uuid(),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode(['displayName' => 'App\\Jobs\\SendBookingEmail']),
            'exception' => 'RuntimeException: Temporary failure',
            'failed_at' => now(),
        ]);

        // System errors list returns real paginated array + DB-wide summary + failed_jobs in meta
        $errorsRes = $this->getJson('/api/v1/admin/system/errors')->assertOk();
        expect($errorsRes->json('data'))->toBeArray()->toHaveCount(2);
        $errorsRes->assertJsonPath('meta.summary.open', 2)
            ->assertJsonPath('meta.summary.critical', 1)
            ->assertJsonPath('meta.summary.failed_jobs_count', 1);
        expect($errorsRes->json('meta.failed_jobs'))->toHaveCount(1);

        // Auto-fix all clears breaker + auto-fixable issues cleanly
        $autoRes = $this->postJson('/api/v1/super-admin/operations/remediate', [
            'action' => 'auto_fix_all',
        ])->assertOk();
        $this->assertTrue((bool) $autoRes->json('data.ok'));
        $this->assertSame('closed', $breaker->getStatus('paystack')['state']);

        // Bulk resolve via System Errors endpoint
        $this->postJson('/api/v1/admin/system/errors/bulk-update', [
            'ids' => [$groupA->id, $groupB->id],
            'status' => 'resolved',
            'resolution_note' => 'Fixed in batch',
        ])->assertOk()->assertJsonPath('data.updated_count', 2);

        $this->assertSame('resolved', $groupA->fresh()->status);
        $this->assertSame('resolved', $groupB->fresh()->status);

        // Clear all failed jobs via Operations and System Health endpoint
        $this->postJson('/api/v1/super-admin/operations/remediate', [
            'action' => 'clear_all_failed_jobs',
        ])->assertOk()->assertJsonPath('data.ok', true);
        $this->assertSame(0, DB::table('failed_jobs')->count());

        // Also test DELETE /admin/system/failed-jobs
        DB::table('failed_jobs')->insert([
            'uuid' => (string) Str::uuid(),
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode(['displayName' => 'App\\Jobs\\DummyJob']),
            'exception' => 'RuntimeException: Test',
            'failed_at' => now(),
        ]);
        $this->deleteJson('/api/v1/admin/system/failed-jobs')
            ->assertOk()
            ->assertJsonPath('data.cleared_count', 1);
    }
}
