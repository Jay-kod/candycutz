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
        $this->assertCount(9, $data['components']);
        $this->assertCount(4, $data['pillars']);
        $this->assertGreaterThanOrEqual(0, $data['overall_effectiveness_score']);
        $this->assertLessThanOrEqual(100, $data['overall_effectiveness_score']);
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
}
