<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Payment\Enums\AppointmentPaymentStatus;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Shared\Enums\AppointmentStatus;
use App\Domain\Shared\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Branch;
use App\Models\Payment;
use App\Models\RefundRequest;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RefundPaystackEfficiencyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Cache::forget('paystack_gateway_credentials');
        Cache::forget('paystack_gateway_probe');
        Cache::forget('policies.refund');
        Setting::updateOrCreate(['key' => 'paystack_secret_key'], ['value' => 'sk_test_refund_secret', 'group' => 'secrets']);
        Setting::updateOrCreate(['key' => 'paystack_public_key'], ['value' => 'pk_test_refund_public', 'group' => 'payment']);
    }

    /**
     * @return array{admin: User, superAdmin: User, customer: User, barber: Barber, appointment: Appointment, payment: Payment}
     */
    private function seedPaidPaystackBooking(): array
    {
        $admin = User::factory()->create(['role' => UserRole::admin, 'is_active' => true, 'email_verified_at' => now()]);
        $superAdmin = User::factory()->create(['role' => UserRole::super_admin, 'is_active' => true, 'email_verified_at' => now()]);
        $customer = User::factory()->create(['role' => UserRole::customer, 'is_active' => true, 'email_verified_at' => now()]);
        $barberUser = User::factory()->create(['role' => UserRole::barber, 'is_active' => true, 'email_verified_at' => now()]);
        $barber = Barber::factory()->create(['user_id' => $barberUser->id]);
        $branch = Branch::factory()->create();
        $service = Service::factory()->create(['price' => 5000, 'duration_minutes' => 30]);

        $appointment = Appointment::factory()->create([
            'customer_id' => $customer->id,
            'barber_id' => $barber->id,
            'branch_id' => $branch->id,
            'service_id' => $service->id,
            'appointment_date' => now()->addDays(2)->toDateString(),
            'appointment_time' => '11:00',
            'end_time' => '11:30',
            'status' => AppointmentStatus::cancelled->value,
            'payment_status' => AppointmentPaymentStatus::refund_pending->value,
            'deposit_paid' => true,
            'total_price' => 5000,
            'grand_total' => 5000,
        ]);

        $payment = Payment::factory()->create([
            'appointment_id' => $appointment->id,
            'customer_id' => $customer->id,
            'provider' => 'paystack',
            'payment_method' => 'paystack',
            'reference' => 'CC-PS-TEST-01',
            'transaction_ref' => 'CC-PS-TEST-01',
            'amount' => 5175,
            'amount_minor' => 517500,
            'fees_minor' => 17500,
            'status' => PaymentStatus::successful->value,
            'paid_at' => now()->subDay(),
        ]);

        return compact('admin', 'superAdmin', 'customer', 'barber', 'appointment', 'payment');
    }

    public function test_policy_update_persists_new_fields_and_invalidates_cache_immediately(): void
    {
        $ctx = $this->seedPaidPaystackBooking();
        Sanctum::actingAs($ctx['admin']);

        // Prime cache with default values
        $initial = $this->getJson('/api/v1/admin/refunds/policy')->assertStatus(200)->json('data');
        $this->assertTrue($initial['refund_auto_execute_paystack']);
        $this->assertSame('customer_bears_fee', $initial['refund_paystack_fee_policy']);
        $this->assertSame(30, $initial['refund_window_days_after_payment']);

        $this->postJson('/api/v1/admin/refunds/policy', [
            'refund_full_hours' => 48,
            'refund_partial_hours' => 12,
            'refund_partial_percent' => 40,
            'refund_compassionate_enabled' => true,
            'refund_sla_hours' => 24,
            'refund_require_evidence_for_compassionate' => true,
            'refund_auto_execute_paystack' => false,
            'refund_paystack_fee_policy' => 'salon_absorbs_fee',
            'refund_window_days_after_payment' => 14,
        ])->assertStatus(200)
            ->assertJsonPath('data.refund_full_hours', 48)
            ->assertJsonPath('data.refund_auto_execute_paystack', false)
            ->assertJsonPath('data.refund_paystack_fee_policy', 'salon_absorbs_fee')
            ->assertJsonPath('data.refund_window_days_after_payment', 14);

        // Public policy endpoint must immediately reflect updated values (no stale cache)
        $this->getJson('/api/v1/refund-policy')
            ->assertStatus(200)
            ->assertJsonPath('data.refund_full_hours', 48)
            ->assertJsonPath('data.refund_paystack_fee_policy', 'salon_absorbs_fee')
            ->assertJsonPath('data.refund_window_days_after_payment', 14);
    }

    public function test_paystack_refund_sends_customer_and_merchant_notes_and_respects_auto_execute_flag(): void
    {
        $ctx = $this->seedPaidPaystackBooking();
        Sanctum::actingAs($ctx['admin']);

        Setting::updateOrCreate(['key' => 'refund_auto_execute_paystack'], ['value' => '1', 'group' => 'booking']);
        Cache::forget('policies.refund');

        $refund = RefundRequest::query()->create([
            'appointment_id' => $ctx['appointment']->id,
            'payment_id' => $ctx['payment']->id,
            'customer_id' => $ctx['customer']->id,
            'barber_id' => $ctx['barber']->id,
            'type' => 'standard',
            'reason_category' => 'changed_mind',
            'reason_text' => 'Travel conflict',
            'original_amount_minor' => 517500,
            'refund_amount_minor' => 500000,
            'gateway_fee_minor' => 17500,
            'refund_percentage' => 100,
            'status' => 'pending',
        ]);

        Http::fake([
            'https://api.paystack.co/refund' => Http::response([
                'status' => true,
                'message' => 'Refund processed',
                'data' => [
                    'id' => 'RF-998811',
                    'status' => 'processed',
                    'amount' => 500000,
                ],
            ], 200),
        ]);

        $this->postJson("/api/v1/admin/refunds/{$refund->id}/decide", [
            'decision' => 'approve',
            'note' => 'Approved by admin',
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.gateway_refund_ref', 'RF-998811');

        Http::assertSent(function ($request): bool {
            return str_contains($request->url(), '/refund')
                && $request->method() === 'POST'
                && ($request['transaction'] ?? '') === 'CC-PS-TEST-01'
                && ($request['amount'] ?? 0) === 500000
                && str_contains((string) ($request['customer_note'] ?? ''), 'Travel conflict')
                && str_contains((string) ($request['merchant_note'] ?? ''), 'CC-PS-TEST-01');
        });
    }

    public function test_index_supports_search_channel_overdue_and_expanded_stats(): void
    {
        $ctx = $this->seedPaidPaystackBooking();
        Sanctum::actingAs($ctx['superAdmin']);

        $paystackRefund = RefundRequest::query()->create([
            'appointment_id' => $ctx['appointment']->id,
            'payment_id' => $ctx['payment']->id,
            'customer_id' => $ctx['customer']->id,
            'barber_id' => $ctx['barber']->id,
            'type' => 'standard',
            'reason_category' => 'changed_mind',
            'original_amount_minor' => 517500,
            'refund_amount_minor' => 500000,
            'refund_percentage' => 100,
            'status' => 'processing',
            'gateway_status' => 'paystack_pending',
            'gateway_refund_ref' => 'RF-SEARCH-777',
            'created_at' => now()->subHours(72),
            'updated_at' => now()->subHours(72),
        ]);
        $paystackRefund->timestamps = false;
        $paystackRefund->created_at = now()->subHours(72);
        $paystackRefund->save();

        $res = $this->getJson('/api/v1/admin/refunds?channel=paystack&status=overdue&search=RF-SEARCH-777')
            ->assertStatus(200);

        $this->assertCount(1, $res->json('data.items'));
        $this->assertSame(1, $res->json('data.stats.paystack_processing'));
        $this->assertSame(1, $res->json('data.stats.overdue_sla'));
        $this->assertSame(500000, $res->json('data.stats.pending_amount_minor'));
    }

    public function test_paystack_status_sync_single_bulk_and_retry_endpoints(): void
    {
        $ctx = $this->seedPaidPaystackBooking();
        Sanctum::actingAs($ctx['superAdmin']);

        Http::fake([
            'https://api.paystack.co/balance' => Http::response([
                'status' => true,
                'data' => [['currency' => 'NGN', 'balance' => 2500000]],
            ], 200),
            'https://api.paystack.co/refund/RF-SYNC-1' => Http::response([
                'status' => true,
                'data' => [
                    'id' => 'RF-SYNC-1',
                    'transaction_reference' => 'CC-PS-TEST-01',
                    'status' => 'processed',
                    'amount' => 500000,
                ],
            ], 200),
            'https://api.paystack.co/refund' => Http::response([
                'status' => true,
                'data' => [
                    'id' => 'RF-RETRY-2',
                    'status' => 'processed',
                    'amount' => 500000,
                ],
            ], 200),
        ]);

        $processing = RefundRequest::query()->create([
            'appointment_id' => $ctx['appointment']->id,
            'payment_id' => $ctx['payment']->id,
            'customer_id' => $ctx['customer']->id,
            'barber_id' => $ctx['barber']->id,
            'type' => 'standard',
            'reason_category' => 'changed_mind',
            'original_amount_minor' => 517500,
            'refund_amount_minor' => 500000,
            'refund_percentage' => 100,
            'status' => 'processing',
            'gateway_status' => 'paystack_pending',
            'gateway_refund_ref' => 'RF-SYNC-1',
        ]);

        $this->getJson('/api/v1/admin/refunds/paystack-status?force=1')
            ->assertStatus(200)
            ->assertJsonPath('data.mode', 'test')
            ->assertJsonPath('data.balance_ngn', 25000)
            ->assertJsonPath('data.processing_paystack_count', 1);

        $this->postJson("/api/v1/admin/refunds/{$processing->id}/sync-paystack")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'completed');
        $this->assertSame('completed', $processing->fresh()->status);

        $failed = RefundRequest::query()->create([
            'appointment_id' => $ctx['appointment']->id,
            'payment_id' => $ctx['payment']->id,
            'customer_id' => $ctx['customer']->id,
            'barber_id' => $ctx['barber']->id,
            'type' => 'standard',
            'reason_category' => 'changed_mind',
            'original_amount_minor' => 517500,
            'refund_amount_minor' => 500000,
            'refund_percentage' => 100,
            'status' => 'failed',
            'gateway_status' => 'failed',
        ]);

        $this->postJson("/api/v1/admin/refunds/{$failed->id}/retry-paystack")
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.gateway_refund_ref', 'RF-RETRY-2');

        // Unauthorized roles strictly blocked
        Sanctum::actingAs($ctx['customer']);
        $this->getJson('/api/v1/admin/refunds/paystack-status')->assertStatus(403);
        $this->postJson('/api/v1/admin/refunds/sync-paystack')->assertStatus(403);
        $this->postJson("/api/v1/admin/refunds/{$failed->id}/retry-paystack")->assertStatus(403);
    }
}
