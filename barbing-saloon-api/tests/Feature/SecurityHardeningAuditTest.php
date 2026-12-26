<?php

declare(strict_types=1);

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;

it('rejects unauthenticated access to payment checkout data and transfer confirmation', function () {
    $this->getJson('/api/v1/payments/checkout-data')->assertUnauthorized();

    $this->postJson('/api/v1/payments/confirm-transfer', [
        'payment_method' => 'bank_transfer',
        'amount' => 100,
    ])->assertUnauthorized();
});

it('prevents cross-customer checkout IDOR, omits barber bank accounts, and ignores tampered client amounts', function () {
    Setting::updateOrCreate(['key' => 'payment_auto_confirm'], ['value' => '1', 'group' => 'payment']);

    $customerA = User::factory()->create(['role' => 'customer']);
    $customerB = User::factory()->create(['role' => 'customer']);
    $barberUser = User::factory()->create(['role' => 'barber']);
    $barber = Barber::factory()->create([
        'user_id' => $barberUser->id,
        'bank_name' => 'Secret Personal Bank',
        'account_name' => 'Barber Private Name',
        'account_number' => '9988776655',
    ]);
    $service = Service::factory()->create(['price' => 15000]);

    $appointmentB = Appointment::factory()->create([
        'customer_id' => $customerB->id,
        'barber_id' => $barber->id,
        'service_id' => $service->id,
        'total_price' => 15000,
        'total_amount' => 15000,
        'grand_total' => 15000,
        'status' => 'pending',
        'payment_status' => 'unpaid',
        'deposit_paid' => false,
    ]);

    // Cross-customer checkout-data must return 403
    $this->actingAs($customerA)
        ->getJson("/api/v1/payments/checkout-data?appointment_id={$appointmentB->id}")
        ->assertForbidden();

    // Owner checkout-data succeeds and strips individual barber bank fields
    $ownerRes = $this->actingAs($customerB)
        ->getJson("/api/v1/payments/checkout-data?appointment_id={$appointmentB->id}")
        ->assertOk();

    $barbersPayload = $ownerRes->json('data.barbers') ?? [];
    expect($barbersPayload)->not->toBeEmpty();
    expect($barbersPayload[0])->not->toHaveKeys(['bank_name', 'account_name', 'account_number']);

    // Cross-customer confirm-transfer must return 403
    $this->actingAs($customerA)
        ->postJson('/api/v1/payments/confirm-transfer', [
            'appointment_id' => $appointmentB->id,
            'amount' => 1,
            'payment_method' => 'bank_transfer',
        ])
        ->assertForbidden();

    // Owner confirm-transfer with tampered amount=1 still charges authoritative grand_total=15000
    $this->actingAs($customerB)
        ->postJson('/api/v1/payments/confirm-transfer', [
            'appointment_id' => $appointmentB->id,
            'amount' => 1,
            'payment_method' => 'bank_transfer',
            'reference' => 'TAMPER-TEST-01',
        ])
        ->assertOk();

    $payment = Payment::where('appointment_id', $appointmentB->id)->first();
    expect($payment)->not->toBeNull();
    expect((int) $payment->amount)->toBe(15000);
    expect((int) $payment->amount_minor)->toBe(1500000);
});

it('disables demo login by default in production and permanently blocks privileged demo roles in production', function () {
    $originalDetector = app()->detectEnvironment(fn () => 'production');
    config()->set('security.demo_login_allowed', false);

    try {
        $this->postJson('/api/v1/auth/demo-login', ['role' => 'customer'])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'DEMO_LOGIN_DISABLED');

        config()->set('security.demo_login_allowed', true);

        $this->postJson('/api/v1/auth/demo-login', ['role' => 'admin'])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'DEMO_LOGIN_DISABLED');

        $this->postJson('/api/v1/auth/demo-login', ['role' => 'super_admin'])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'DEMO_LOGIN_DISABLED');
    } finally {
        config()->set('security.demo_login_allowed', true);
        app()->detectEnvironment(fn () => 'testing');
        unset($originalDetector);
    }
});

it('returns only minimal readiness state from public health ready without internal diagnostics', function () {
    $response = $this->getJson('/api/v1/health/ready');

    $response->assertOk()
        ->assertJsonStructure([
            'data' => [
                'status',
                'checks' => ['database', 'cache'],
                'timestamp',
            ],
        ]);

    $payload = $response->json('data');
    expect($payload)->not->toHaveKeys(['checks.environment', 'checks.mail', 'checks.payments', 'checks.storage']);
    expect($payload['checks']['database'] ?? null)->not->toBeArray();
    expect(json_encode($payload))->not->toContain('php_version');
    expect(json_encode($payload))->not->toContain('tables_count');
});

it('blocks customer and unrelated barber notification spoofing on POST /notifications', function () {
    $customerA = User::factory()->create(['role' => 'customer']);
    $customerB = User::factory()->create(['role' => 'customer']);
    $barberUser = User::factory()->create(['role' => 'barber']);
    Barber::factory()->create(['user_id' => $barberUser->id]);
    $admin = User::factory()->create(['role' => 'admin']);

    // Customer cannot spoof notifications to another user or broadcast
    $this->actingAs($customerA)->postJson('/api/v1/notifications', [
        'title' => 'Fake Alert',
        'message' => 'Your payment was verified',
        'recipient_id' => $customerB->id,
        'type' => 'payment_verified',
    ])->assertForbidden();

    // Barber cannot message an unrelated customer without an appointment relationship
    $this->actingAs($barberUser)->postJson('/api/v1/notifications', [
        'title' => 'Chair Note',
        'message' => 'Hello',
        'recipient_id' => $customerB->id,
        'type' => 'booking_update',
    ])->assertForbidden();

    // Admin can send authorized notification
    $this->actingAs($admin)->postJson('/api/v1/notifications', [
        'title' => 'Official Update',
        'message' => 'Salon notice',
        'recipient_id' => $customerB->id,
        'type' => 'system_update',
    ])->assertCreated();
});

it('enforces coarse barber role middleware across /barber endpoints', function () {
    $customer = User::factory()->create(['role' => 'customer']);

    $this->actingAs($customer)->getJson('/api/v1/barber/bank-details')->assertForbidden();
    $this->actingAs($customer)->getJson('/api/v1/barber/account')->assertForbidden();
    $this->actingAs($customer)->getJson('/api/v1/barber/schedule')->assertForbidden();
    $this->actingAs($customer)->postJson('/api/v1/barber/notifications', [
        'title' => 'Spoof',
        'message' => 'Unauthorized',
        'recipient_id' => $customer->id,
    ])->assertForbidden();
});

it('rate limits public contact submissions at 5 requests per minute', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/v1/contact', [
            'name' => 'Client Test',
            'email' => "client{$i}@example.com",
            'phone' => '08012345678',
            'message' => 'Inquiry about haircut booking availability today.',
        ])->assertOk();
    }

    $this->postJson('/api/v1/contact', [
        'name' => 'Client Spam',
        'email' => 'spam@example.com',
        'phone' => '08012345678',
        'message' => 'Sixth attempt should trigger rate limiter.',
    ])->assertStatus(429);
});
