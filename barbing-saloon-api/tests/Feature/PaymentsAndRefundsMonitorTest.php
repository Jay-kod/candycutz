<?php

declare(strict_types=1);

use App\Domain\Payment\Enums\AppointmentPaymentStatus;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Shared\Services\AuditLogger;
use App\Domain\System\Services\SalonCalculationEngine;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Payment;
use App\Models\RefundRequest;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Setting;
use App\Models\User;
use App\Models\WebhookEvent;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;

it('provides live payments monitor overview, filters, gateway probe, and safe pending reverify', function () {
    Config::set('services.paystack.secret_key', 'sk_test_monitor_secret');
    Config::set('services.paystack.public_key', 'pk_test_monitor_public');

    $admin = User::factory()->admin()->create();
    $customer = User::factory()->customer()->create(['name' => 'Amara Okafor']);
    $barber = Barber::factory()->create();
    $cat = ServiceCategory::create(['name' => 'Fade', 'slug' => 'fade-mon', 'display_order' => 1]);
    $service = Service::create([
        'name' => 'Royal Taper',
        'slug' => 'royal-taper',
        'description' => 'Royal fade',
        'price' => 10000,
        'duration_minutes' => 45,
        'category_id' => $cat->id,
        'is_active' => true,
    ]);

    $apptPaid = Appointment::factory()->create([
        'customer_id' => $customer->id,
        'barber_id' => $barber->id,
        'service_id' => $service->id,
        'grand_total' => 10000,
        'total_price' => 10000,
        'status' => 'confirmed',
        'payment_status' => AppointmentPaymentStatus::paid,
        'source' => 'web',
    ]);
    Payment::create([
        'appointment_id' => $apptPaid->id,
        'customer_id' => $customer->id,
        'provider' => 'paystack',
        'reference' => 'PS-PAID-001',
        'amount' => 10254,
        'amount_minor' => 1025400,
        'fees_minor' => 25400,
        'refunded_minor' => 0,
        'currency' => 'NGN',
        'status' => PaymentStatus::successful,
        'paid_at' => now(),
    ]);

    $apptPending = Appointment::factory()->create([
        'customer_id' => $customer->id,
        'barber_id' => $barber->id,
        'service_id' => $service->id,
        'grand_total' => 10000,
        'total_price' => 10000,
        'status' => 'pending',
        'payment_status' => AppointmentPaymentStatus::unpaid,
        'source' => 'web',
    ]);
    $pendingPay = Payment::create([
        'appointment_id' => $apptPending->id,
        'customer_id' => $customer->id,
        'provider' => 'paystack',
        'reference' => 'PS-OPEN-002',
        'amount' => 10254,
        'amount_minor' => 1025400,
        'fees_minor' => 25400,
        'currency' => 'NGN',
        'status' => PaymentStatus::pending,
    ]);

    Http::fake([
        'https://api.paystack.co/balance' => Http::response([
            'status' => true,
            'data' => [['currency' => 'NGN', 'balance' => 5000000]],
        ], 200),
        'https://api.paystack.co/transaction/verify/PS-OPEN-002' => Http::response([
            'status' => true,
            'data' => [
                'reference' => 'PS-OPEN-002',
                'status' => 'ongoing',
                'amount' => 1025400,
                'gateway_response' => 'Awaiting OTP',
            ],
        ], 200),
    ]);

    $overview = $this->actingAs($admin)->getJson('/api/v1/admin/payments/overview?probe=1&force=1');
    $overview->assertOk()
        ->assertJsonPath('data.connections.database.status', 'connected')
        ->assertJsonPath('data.connections.paystack.reachable', true)
        ->assertJsonPath('data.connections.paystack.balance_ngn', 50000)
        ->assertJsonPath('data.kpis.service_principal', 10000)
        ->assertJsonPath('data.kpis.gateway_fees', 254)
        ->assertJsonPath('data.queues.pending_gateway', 1);

    // Search via customer name inside AdminPaymentResource
    $list = $this->actingAs($admin)->getJson('/api/v1/admin/payments?search=Amara');
    $list->assertOk()
        ->assertJsonPath('data.total', 2);

    // Reverify an open Paystack transaction that returns pending/ongoing must NOT mark it failed
    $reverifyRes = $this->actingAs($admin)->postJson("/api/v1/admin/payments/{$pendingPay->id}/reverify");
    $reverifyRes->assertOk()
        ->assertJsonPath('data.status', 'pending');
    expect($pendingPay->fresh()->status)->toBe(PaymentStatus::pending);
});

it('reconciles batch pending payments/refunds, unifies admin refund with RefundRequest, and preserves AuditLogger chain', function () {
    Config::set('services.paystack.secret_key', 'sk_test_reconcile_key');
    Setting::updateOrCreate(['key' => 'admin_step_up_required'], ['value' => '1', 'group' => 'security']);
    Setting::updateOrCreate(['key' => 'admin_step_up_allow_password'], ['value' => '1', 'group' => 'security']);

    $admin = User::factory()->admin()->create(['password' => Hash::make('AdminPass123!')]);
    $customer = User::factory()->customer()->create();
    $barber = Barber::factory()->create();
    $cat = ServiceCategory::create(['name' => 'Groom', 'slug' => 'groom-mon', 'display_order' => 1]);
    $service = Service::create([
        'name' => 'Luxury Trim',
        'slug' => 'luxury-trim',
        'description' => 'Luxury trim',
        'price' => 8000,
        'duration_minutes' => 45,
        'category_id' => $cat->id,
        'is_active' => true,
    ]);

    $appt = Appointment::factory()->create([
        'customer_id' => $customer->id,
        'barber_id' => $barber->id,
        'service_id' => $service->id,
        'grand_total' => 8000,
        'total_price' => 8000,
        'status' => 'confirmed',
        'payment_status' => AppointmentPaymentStatus::paid,
    ]);
    $payment = Payment::create([
        'appointment_id' => $appt->id,
        'customer_id' => $customer->id,
        'provider' => 'paystack',
        'reference' => 'PS-BATCH-100',
        'amount' => 8000,
        'amount_minor' => 800000,
        'fees_minor' => 0,
        'refunded_minor' => 0,
        'currency' => 'NGN',
        'status' => PaymentStatus::pending,
    ]);

    Http::fake([
        'https://api.paystack.co/transaction/verify/PS-BATCH-100' => Http::response([
            'status' => true,
            'data' => [
                'id' => 987654,
                'reference' => 'PS-BATCH-100',
                'status' => 'success',
                'amount' => 800000,
                'channel' => 'card',
            ],
        ], 200),
        'https://api.paystack.co/refund' => Http::response([
            'status' => true,
            'data' => [
                'id' => 554433,
                'status' => 'processed',
                'amount' => 800000,
                'currency' => 'NGN',
            ],
        ], 200),
    ]);

    // Batch reconcile confirms PS-BATCH-100
    $batchRes = $this->actingAs($admin)->postJson('/api/v1/admin/payments/reconcile-gateway');
    $batchRes->assertOk()
        ->assertJsonPath('data.checked_payments', 1)
        ->assertJsonPath('data.confirmed_payments', 1);

    expect($payment->fresh()->status)->toBe(PaymentStatus::successful);

    // Step-Up verify for refund
    $stepRes = $this->actingAs($admin)->postJson('/api/v1/auth/step-up/verify', ['password' => 'AdminPass123!']);
    $stepToken = $stepRes->json('data.step_up_token');

    $refundRes = $this->actingAs($admin)
        ->withHeader('X-Step-Up-Token', $stepToken)
        ->postJson("/api/v1/admin/payments/{$payment->id}/refund", [
            'amount_minor' => 800000,
            'reason' => 'Service rescheduled at salon request',
        ]);
    $refundRes->assertOk()
        ->assertJsonPath('data.status', 'refunded')
        ->assertJsonPath('data.refunded_amount', 8000);

    // Linked RefundRequest created & completed, AuditLogger HMAC chain unbroken
    expect(RefundRequest::where('appointment_id', $appt->id)->where('status', 'completed')->exists())->toBeTrue();
    expect($appt->fresh()->payment_status)->toBe(AppointmentPaymentStatus::refunded);
    expect(AuditLogger::verifyChain()['verified'])->toBeTrue();

    // Downstream SalonCalculationEngine reflects refund deduction (0 net revenue)
    $summary = app(SalonCalculationEngine::class)->computeSummaryMetrics(Carbon::today());
    expect((float) $summary['revenue']['total_revenue'])->toBe(0.0);
    expect((float) $summary['revenue']['refunded_revenue'])->toBe(8000.0);
});

it('defaults manual transfers to awaiting_verification with inline receipt, fixes barber verify alias, invalidates bank cache, and replays refund webhook', function () {
    $admin = User::factory()->admin()->create();
    $barberUser = User::factory()->create(['role' => 'barber']);
    $barber = Barber::factory()->create(['user_id' => $barberUser->id]);
    $customer = User::factory()->customer()->create();
    $cat = ServiceCategory::create(['name' => 'Style', 'slug' => 'style-mon', 'display_order' => 1]);
    $service = Service::create([
        'name' => 'Taper',
        'slug' => 'taper-mon',
        'description' => 'Taper',
        'price' => 4500,
        'duration_minutes' => 30,
        'category_id' => $cat->id,
        'is_active' => true,
    ]);

    $appt = Appointment::factory()->create([
        'customer_id' => $customer->id,
        'barber_id' => $barber->id,
        'service_id' => $service->id,
        'grand_total' => 4500,
        'total_price' => 4500,
        'status' => 'pending',
        'payment_status' => AppointmentPaymentStatus::unpaid,
    ]);

    // Default payment_auto_confirm is now false -> transfer awaits verification with inline receipt
    $file = UploadedFile::fake()->image('proof.png', 200, 200);
    $transferRes = $this->actingAs($customer)->post('/api/v1/payments/confirm-transfer', [
        'appointment_id' => $appt->id,
        'barber_id' => $barber->id,
        'payment_method' => 'bank_transfer',
        'amount' => 4500,
        'reference' => 'MT-PROOF-9',
        'receipt' => $file,
    ]);
    $transferRes->assertOk()
        ->assertJsonPath('data.payment_status', 'awaiting_verification');

    // Barber can verify using previously 404 /barber/payments/{id}/verify alias
    $verifyRes = $this->actingAs($barberUser)->postJson("/api/v1/barber/payments/{$appt->id}/verify", [
        'action' => 'approve',
    ]);
    $verifyRes->assertOk();
    expect($appt->fresh()->payment_status)->toBe(AppointmentPaymentStatus::paid);

    // Updating bank details invalidates appointment_resource:bank_settings cache immediately
    Cache::put('appointment_resource:bank_settings', ['bank_name' => 'Stale Bank'], 300);
    Setting::updateOrCreate(['key' => 'admin_step_up_required'], ['value' => '0', 'group' => 'security']);
    $this->actingAs($admin)->postJson('/api/v1/admin/bank-details', [
        'bank_name' => 'Fresh Bank',
        'account_name' => 'CandyCutz Ltd',
        'account_number' => '1122334455',
    ])->assertOk();
    expect(Cache::has('appointment_resource:bank_settings'))->toBeFalse();

    // Webhook replay supports refund.processed events
    $psAppt = Appointment::factory()->create([
        'customer_id' => $customer->id,
        'barber_id' => $barber->id,
        'service_id' => $service->id,
        'grand_total' => 4500,
        'status' => 'cancelled',
        'payment_status' => AppointmentPaymentStatus::refund_pending,
    ]);
    $psPay = Payment::create([
        'appointment_id' => $psAppt->id,
        'customer_id' => $customer->id,
        'provider' => 'paystack',
        'reference' => 'PS-HOOK-REF-1',
        'amount' => 4500,
        'amount_minor' => 450000,
        'status' => PaymentStatus::successful,
    ]);
    $rfReq = RefundRequest::create([
        'appointment_id' => $psAppt->id,
        'payment_id' => $psPay->id,
        'customer_id' => $customer->id,
        'barber_id' => $barber->id,
        'type' => 'standard',
        'reason_category' => 'changed_mind',
        'refund_amount_minor' => 450000,
        'original_amount_minor' => 450000,
        'refund_percentage' => 100,
        'status' => 'processing',
        'gateway_refund_ref' => 'RF-998877',
        'gateway_status' => 'paystack_pending',
    ]);
    $ev = WebhookEvent::create([
        'provider' => 'paystack',
        'event' => 'refund.processed',
        'provider_event_key' => 'paystack:refund.processed:RF-998877',
        'signature_valid' => true,
        'payload' => [
            'event' => 'refund.processed',
            'data' => [
                'id' => 'RF-998877',
                'transaction_reference' => 'PS-HOOK-REF-1',
                'amount' => 450000,
                'status' => 'processed',
            ],
        ],
        'status' => 'failed',
    ]);

    $this->actingAs($admin)->postJson("/api/v1/admin/webhook-events/{$ev->id}/replay")->assertOk();
    expect($rfReq->fresh()->status)->toBe('completed');
    expect($ev->fresh()->status)->toBe('processed');
});
