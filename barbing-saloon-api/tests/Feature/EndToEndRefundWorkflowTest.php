<?php

declare(strict_types=1);

use App\Domain\Payment\Enums\AppointmentPaymentStatus;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Shared\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Branch;
use App\Models\Payment;
use App\Models\RefundRequest;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Mail::fake();
});

function createE2eRefundParticipants(): array
{
    $customer = User::factory()->customer()->create();
    $barberUser = User::factory()->barber()->create();
    $otherBarberUser = User::factory()->barber()->create();
    $admin = User::factory()->admin()->create();

    $barber = Barber::factory()->create(['user_id' => $barberUser->id]);
    $otherBarber = Barber::factory()->create(['user_id' => $otherBarberUser->id]);
    $branch = Branch::factory()->create();

    $service = Service::factory()->create([
        'name' => 'Executive Cut',
        'price' => 10000,
        'duration_minutes' => 45,
    ]);

    return compact('customer', 'barberUser', 'otherBarberUser', 'admin', 'barber', 'otherBarber', 'branch', 'service');
}

test('passes Paystack fee to customer at checkout and refunds only service principal on customer cancellation', function () {
    $ctx = createE2eRefundParticipants();
    Setting::updateOrCreate(['key' => 'paystack_secret_key'], ['value' => 'sk_test_mock_secret', 'group' => 'secrets']);

    $slot = now()->addDays(2);
    $appt = Appointment::factory()->create([
        'customer_id' => $ctx['customer']->id,
        'barber_id' => $ctx['barber']->id,
        'branch_id' => $ctx['branch']->id,
        'service_id' => $ctx['service']->id,
        'appointment_date' => $slot->toDateString(),
        'appointment_time' => $slot->format('H:i'),
        'end_time' => $slot->copy()->addMinutes(45)->format('H:i'),
        'status' => AppointmentStatus::pending->value,
        'payment_status' => AppointmentPaymentStatus::unpaid->value,
        'deposit_paid' => false,
        'total_price' => 10000,
        'grand_total' => 10000,
    ]);

    Http::fake([
        'https://api.paystack.co/transaction/initialize' => Http::response([
            'status' => true,
            'message' => 'Authorization URL created',
            'data' => [
                'authorization_url' => 'https://checkout.paystack.com/test',
                'access_code' => 'AC_TEST',
                'reference' => 'CC-PAY-01',
            ],
        ], 200),
        'https://api.paystack.co/refund' => Http::response([
            'status' => true,
            'message' => 'Refund has been queued for processing',
            'data' => [
                'id' => '998877',
                'status' => 'processed',
                'amount' => 1000000,
            ],
        ], 200),
    ]);

    $checkoutRes = $this->actingAs($ctx['customer'])->postJson('/api/v1/payments/checkout', [
        'appointment_id' => $appt->id,
        'payment_method' => 'paystack',
    ])->assertOk();

    // ₦10,000 service -> Paystack gross-up fee so CandyCutz nets ₦10,000 = 25,381 kobo; Total = 1,025,381 kobo
    expect($checkoutRes->json('data.checkout.service_amount_minor'))->toBe(1000000);
    expect($checkoutRes->json('data.checkout.gateway_fee_minor'))->toBe(25381);
    expect($checkoutRes->json('data.checkout.total_amount_minor'))->toBe(1025381);

    $payment = Payment::where('appointment_id', $appt->id)->firstOrFail();
    $payment->update([
        'status' => PaymentStatus::verified->value,
        'paid_at' => now(),
    ]);
    $appt->update([
        'status' => AppointmentStatus::confirmed->value,
        'payment_status' => AppointmentPaymentStatus::paid->value,
        'deposit_paid' => true,
    ]);

    $cancelRes = $this->actingAs($ctx['customer'])->patchJson("/api/v1/appointments/{$appt->id}/cancel", [
        'reason_category' => 'changed_mind',
        'reason' => 'Travelling earlier than expected',
    ])->assertOk();

    // Customer cancellation recovers 100% of service principal (1,000,000 minor), excluding 25,381 gateway fee
    expect($cancelRes->json('data.refund_request.refund_amount_minor'))->toBe(1000000);
    expect($cancelRes->json('data.refund_request.original_amount_minor'))->toBe(1025381);
    expect($cancelRes->json('data.refund_request.gateway_fee_minor'))->toBe(25381);
    expect($cancelRes->json('data.refund_request.status'))->toBe('completed');
});

test('refunds 100% of total paid including gateway fee when barber or admin cancels via status or cancel endpoint', function () {
    $ctx = createE2eRefundParticipants();
    Setting::updateOrCreate(['key' => 'paystack_secret_key'], ['value' => 'sk_test_mock_secret', 'group' => 'secrets']);

    $slot = now()->addHours(2);
    $appt = Appointment::factory()->create([
        'customer_id' => $ctx['customer']->id,
        'barber_id' => $ctx['barber']->id,
        'branch_id' => $ctx['branch']->id,
        'service_id' => $ctx['service']->id,
        'appointment_date' => $slot->toDateString(),
        'appointment_time' => $slot->format('H:i'),
        'end_time' => $slot->copy()->addMinutes(45)->format('H:i'),
        'status' => AppointmentStatus::confirmed->value,
        'payment_status' => AppointmentPaymentStatus::paid->value,
        'deposit_paid' => true,
        'total_price' => 10000,
        'grand_total' => 10000,
    ]);

    Payment::factory()->create([
        'appointment_id' => $appt->id,
        'customer_id' => $ctx['customer']->id,
        'provider' => 'paystack',
        'payment_method' => 'paystack',
        'reference' => 'TX-BCANCEL-01',
        'transaction_ref' => 'TX-BCANCEL-01',
        'amount' => 10250,
        'amount_minor' => 1025000,
        'fees_minor' => 25000,
        'status' => PaymentStatus::verified->value,
        'paid_at' => now(),
    ]);

    Http::fake([
        'https://api.paystack.co/refund' => Http::response([
            'status' => true,
            'message' => 'Processed',
            'data' => ['id' => '554433', 'status' => 'processed', 'amount' => 1025000],
        ], 200),
    ]);

    $res = $this->actingAs($ctx['barberUser'])->patchJson("/api/v1/appointments/{$appt->id}/status", [
        'status' => 'cancelled',
        'reason' => 'Emergency chair maintenance',
    ])->assertOk();

    expect($res->json('data.status'))->toBe('cancelled');
    $refund = RefundRequest::where('appointment_id', $appt->id)->firstOrFail();
    expect($refund->type)->toBe('barber_cancelled');
    expect($refund->refund_percentage)->toBe(100);
    expect($refund->refund_amount_minor)->toBe(1025000);
    expect($refund->status)->toBe('completed');
});

test('enforces customer encrypted payout bank masking, barber note submission, IDOR, and admin-only decision authority', function () {
    $ctx = createE2eRefundParticipants();
    $slot = now()->addHours(4);
    $appt = Appointment::factory()->create([
        'customer_id' => $ctx['customer']->id,
        'barber_id' => $ctx['barber']->id,
        'branch_id' => $ctx['branch']->id,
        'service_id' => $ctx['service']->id,
        'appointment_date' => $slot->toDateString(),
        'appointment_time' => $slot->format('H:i'),
        'end_time' => $slot->copy()->addMinutes(45)->format('H:i'),
        'status' => AppointmentStatus::confirmed->value,
        'payment_status' => AppointmentPaymentStatus::paid->value,
        'deposit_paid' => true,
        'total_price' => 10000,
        'grand_total' => 10000,
    ]);

    $payment = Payment::factory()->create([
        'appointment_id' => $appt->id,
        'customer_id' => $ctx['customer']->id,
        'provider' => 'manual_transfer',
        'payment_method' => 'manual_transfer',
        'reference' => 'TX-RBANK-01',
        'amount' => 10000,
        'amount_minor' => 1000000,
        'status' => PaymentStatus::verified->value,
        'paid_at' => now(),
    ]);

    $refund = RefundRequest::create([
        'appointment_id' => $appt->id,
        'payment_id' => $payment->id,
        'customer_id' => $ctx['customer']->id,
        'barber_id' => $ctx['barber']->id,
        'type' => 'compassionate',
        'reason_category' => 'illness',
        'reason_text' => 'Fever overnight',
        'refund_amount_minor' => 1000000,
        'original_amount_minor' => 1000000,
        'refund_percentage' => 100,
        'status' => 'pending',
    ]);

    // Customer saves encrypted payout bank details
    $this->actingAs($ctx['customer'])->patchJson("/api/v1/customer/refunds/{$refund->id}/payout-details", [
        'payout_bank_name' => 'GTBank',
        'payout_account_number' => '0123456789',
        'payout_account_name' => 'Test Guest',
    ])->assertOk()
        ->assertJsonPath('data.payout_account_number_masked', '••••••6789')
        ->assertJsonPath('data.payout_account_number', '••••••6789');

    $rawRow = DB::table('refund_requests')->where('id', $refund->id)->first();
    expect($rawRow->payout_account_number)->not->toBe('0123456789');

    // Other barber cannot view or respond (IDOR)
    $this->actingAs($ctx['otherBarberUser'])
        ->postJson("/api/v1/barber/refunds/{$refund->id}/respond", [
            'barber_recommendation' => 'confirm_refund',
            'barber_note' => 'Attempting cross-chair access',
        ])->assertForbidden();

    // Assigned barber can list chair refunds (account number stays masked) and submit note
    $barberList = $this->actingAs($ctx['barberUser'])->getJson('/api/v1/barber/refunds')->assertOk();
    expect($barberList->json('data.items.0.payout_account_number'))->toBe('••••••6789');

    $this->actingAs($ctx['barberUser'])
        ->postJson("/api/v1/barber/refunds/{$refund->id}/respond", [
            'barber_recommendation' => 'confirm_refund',
            'barber_note' => 'Guest messaged ahead and did not occupy chair',
        ])->assertOk()
        ->assertJsonPath('data.barber_recommendation', 'confirm_refund');

    // Barber cannot make final approve/reject decision
    $this->actingAs($ctx['barberUser'])
        ->postJson("/api/v1/admin/refunds/{$refund->id}/decide", [
            'decision' => 'approve',
        ])->assertForbidden();

    // Admin sees decrypted full account number & approves + completes manual payout
    $adminQueue = $this->actingAs($ctx['admin'])->getJson('/api/v1/admin/refunds')->assertOk();
    expect($adminQueue->json('data.items.0.payout_account_number'))->toBe('0123456789');
    expect($adminQueue->json('data.items.0.barber_recommendation'))->toBe('confirm_refund');

    $this->actingAs($ctx['admin'])
        ->postJson("/api/v1/admin/refunds/{$refund->id}/decide", [
            'decision' => 'approve',
            'note' => 'Approved based on barber verification',
        ])->assertOk()->assertJsonPath('data.status', 'processing');

    $this->actingAs($ctx['admin'])
        ->postJson("/api/v1/admin/refunds/{$refund->id}/complete-manual", [
            'transfer_reference' => 'NIP-998811',
        ])->assertOk()->assertJsonPath('data.status', 'completed');
});

test('reconciles async Paystack refund.pending to refund.processed and refund.failed via signed webhook', function () {
    $ctx = createE2eRefundParticipants();
    $secret = 'sk_test_webhook_signing_key';
    Setting::updateOrCreate(['key' => 'paystack_secret_key'], ['value' => $secret, 'group' => 'secrets']);

    $slot = now()->addDays(3);
    $appt = Appointment::factory()->create([
        'customer_id' => $ctx['customer']->id,
        'barber_id' => $ctx['barber']->id,
        'branch_id' => $ctx['branch']->id,
        'service_id' => $ctx['service']->id,
        'appointment_date' => $slot->toDateString(),
        'appointment_time' => $slot->format('H:i'),
        'end_time' => $slot->copy()->addMinutes(45)->format('H:i'),
        'status' => AppointmentStatus::confirmed->value,
        'payment_status' => AppointmentPaymentStatus::paid->value,
        'deposit_paid' => true,
        'total_price' => 10000,
        'grand_total' => 10000,
    ]);

    Payment::factory()->create([
        'appointment_id' => $appt->id,
        'customer_id' => $ctx['customer']->id,
        'provider' => 'paystack',
        'payment_method' => 'paystack',
        'reference' => 'TX-ASYNC-01',
        'transaction_ref' => 'TX-ASYNC-01',
        'amount' => 10250,
        'amount_minor' => 1025000,
        'fees_minor' => 25000,
        'status' => PaymentStatus::verified->value,
        'paid_at' => now(),
    ]);

    Http::fake([
        'https://api.paystack.co/refund' => Http::response([
            'status' => true,
            'message' => 'Refund pending bank settlement',
            'data' => [
                'id' => 'RF-ASYNC-777',
                'status' => 'pending',
                'amount' => 1000000,
            ],
        ], 200),
    ]);

    $this->actingAs($ctx['customer'])->patchJson("/api/v1/appointments/{$appt->id}/cancel", [
        'reason_category' => 'changed_mind',
    ])->assertOk();

    $refund = RefundRequest::where('appointment_id', $appt->id)->firstOrFail();
    expect($refund->status)->toBe('processing');
    expect($refund->gateway_status)->toBe('paystack_pending');
    expect($refund->gateway_refund_ref)->toBe('RF-ASYNC-777');

    $failedPayload = json_encode([
        'event' => 'refund.failed',
        'data' => [
            'id' => 'RF-ASYNC-777',
            'transaction_reference' => 'TX-ASYNC-01',
            'amount' => 1000000,
            'customer_note' => 'Issuing bank declined reversal',
        ],
    ]);
    $this->postJson('/api/v1/payments/webhook', json_decode($failedPayload, true), [
        'X-Paystack-Signature' => hash_hmac('sha512', $failedPayload, $secret),
    ])->assertOk();

    expect($refund->fresh()->status)->toBe('failed');
    expect($refund->fresh()->gateway_status)->toBe('refund_failed');

    $processedPayload = json_encode([
        'event' => 'refund.processed',
        'data' => [
            'id' => 'RF-ASYNC-777',
            'transaction_reference' => 'TX-ASYNC-01',
            'amount' => 1000000,
        ],
    ]);
    $this->postJson('/api/v1/payments/webhook', json_decode($processedPayload, true), [
        'X-Paystack-Signature' => hash_hmac('sha512', $processedPayload, $secret),
    ])->assertOk();

    expect($refund->fresh()->status)->toBe('completed');
    expect($refund->fresh()->gateway_status)->toBe('processed');
    expect($appt->fresh()->payment_status->value)->toBe('refunded');
});
