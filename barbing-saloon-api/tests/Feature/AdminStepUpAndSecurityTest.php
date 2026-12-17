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
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('enforces 428 step-up verification on sensitive admin actions and issues temporary step-up token on password or OTP verify', function () {
    Setting::updateOrCreate(['key' => 'admin_step_up_required'], ['value' => '1', 'group' => 'security']);
    Setting::updateOrCreate(['key' => 'admin_step_up_allow_password'], ['value' => '1', 'group' => 'security']);

    $admin = User::factory()->admin()->create([
        'password' => Hash::make('AdminPass123!'),
    ]);

    $customer = User::factory()->customer()->create();

    $this->actingAs($customer)
        ->postJson('/api/v1/auth/step-up/request-otp')
        ->assertForbidden();

    $this->actingAs($admin)
        ->postJson('/api/v1/admin/refunds/policy', [
            'refund_full_hours' => 48,
            'refund_partial_hours' => 12,
            'refund_partial_percent' => 50,
            'refund_compassionate_enabled' => true,
            'refund_sla_hours' => 24,
        ])
        ->assertStatus(428)
        ->assertJsonPath('error.code', 'STEP_UP_AUTH_REQUIRED');

    $this->actingAs($admin)
        ->postJson('/api/v1/auth/step-up/request-otp')
        ->assertOk();

    $verifyRes = $this->actingAs($admin)
        ->postJson('/api/v1/auth/step-up/verify', [
            'password' => 'AdminPass123!',
        ])
        ->assertOk();

    $stepUpToken = $verifyRes->json('data.step_up_token');
    expect($stepUpToken)->not->toBeEmpty();

    $this->actingAs($admin)
        ->withHeader('X-Step-Up-Token', $stepUpToken)
        ->postJson('/api/v1/admin/refunds/policy', [
            'refund_full_hours' => 48,
            'refund_partial_hours' => 12,
            'refund_partial_percent' => 50,
            'refund_compassionate_enabled' => true,
            'refund_sla_hours' => 24,
        ])
        ->assertOk();

    expect(Setting::getValue('refund_full_hours'))->toBe('48');
});

test('locks out admin account after 5 consecutive failed logins', function () {
    $admin = User::factory()->admin()->create([
        'email' => 'lockoutadmin@candycutz.test',
        'password' => Hash::make('CorrectPass123!'),
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/v1/auth/login', [
            'email' => $admin->email,
            'password' => 'WrongPassword!',
        ])->assertStatus(401);
    }

    $lockedRes = $this->postJson('/api/v1/auth/login', [
        'email' => $admin->email,
        'password' => 'CorrectPass123!',
    ]);
    expect($lockedRes->status())->toBeIn([401, 429]);
    expect($lockedRes->json('message'))->toContain('Too many failed login attempts');
});

test('challenges admin login with 2FA code when enabled and issues token on verify-2fa', function () {
    Setting::updateOrCreate(['key' => 'admin_login_2fa_enabled'], ['value' => '1', 'group' => 'security']);

    $admin = User::factory()->admin()->create([
        'email' => 'twofa@candycutz.test',
        'password' => Hash::make('AdminPass123!'),
        'two_factor_enabled' => true,
    ]);

    $loginRes = $this->postJson('/api/v1/auth/login', [
        'email' => $admin->email,
        'password' => 'AdminPass123!',
    ])->assertOk();

    expect($loginRes->json('data.requires_2fa'))->toBeTrue();
    $challengeToken = $loginRes->json('data.challenge_token');
    expect($challengeToken)->not->toBeEmpty();
    expect($loginRes->json('data.token'))->toBeNull();

    $cacheKey = 'login_2fa_challenge:'.hash('sha256', $challengeToken);
    $cached = Cache::get($cacheKey);
    expect($cached)->toBeArray();
    $cached['code_hash'] = hash('sha256', '654321');
    Cache::put($cacheKey, $cached, now()->addMinutes(5));

    $verifyRes = $this->postJson('/api/v1/auth/verify-2fa', [
        'challenge_token' => $challengeToken,
        'code' => '654321',
    ])->assertOk();

    expect($verifyRes->json('data.token'))->not->toBeEmpty();
    expect($verifyRes->json('data.user.email'))->toBe('twofa@candycutz.test');
});

test('enforces step-up verification on admin refund approval decisions when enabled', function () {
    Setting::updateOrCreate(['key' => 'admin_step_up_required'], ['value' => '1', 'group' => 'security']);

    $admin = User::factory()->admin()->create([
        'password' => Hash::make('AdminPass123!'),
    ]);
    $customer = User::factory()->customer()->create();
    $barberUser = User::factory()->barber()->create();
    $barber = Barber::factory()->create(['user_id' => $barberUser->id]);
    $branch = Branch::factory()->create();
    $service = Service::factory()->create(['price' => 10000]);

    $appointment = Appointment::factory()->create([
        'customer_id' => $customer->id,
        'barber_id' => $barber->id,
        'branch_id' => $branch->id,
        'service_id' => $service->id,
        'status' => AppointmentStatus::cancelled->value,
        'payment_status' => AppointmentPaymentStatus::paid->value,
        'deposit_paid' => true,
        'total_price' => 10000,
        'grand_total' => 10000,
    ]);

    $payment = Payment::factory()->create([
        'appointment_id' => $appointment->id,
        'customer_id' => $customer->id,
        'provider' => 'manual_transfer',
        'payment_method' => 'manual_transfer',
        'amount' => 10000,
        'amount_minor' => 1000000,
        'status' => PaymentStatus::verified->value,
        'paid_at' => now(),
    ]);

    $refund = RefundRequest::create([
        'appointment_id' => $appointment->id,
        'payment_id' => $payment->id,
        'customer_id' => $customer->id,
        'barber_id' => $barber->id,
        'type' => 'compassionate',
        'reason_category' => 'illness',
        'reason_text' => 'Sick overnight',
        'refund_amount_minor' => 1000000,
        'original_amount_minor' => 1000000,
        'refund_percentage' => 100,
        'status' => 'pending',
    ]);

    $this->actingAs($admin)
        ->postJson("/api/v1/admin/refunds/{$refund->id}/decide", [
            'decision' => 'approve',
            'note' => 'Blocked without token',
        ])
        ->assertStatus(428)
        ->assertJsonPath('error.code', 'STEP_UP_AUTH_REQUIRED');

    $verifyRes = $this->actingAs($admin)
        ->postJson('/api/v1/auth/step-up/verify', ['password' => 'AdminPass123!'])
        ->assertOk();

    $token = $verifyRes->json('data.step_up_token');

    $this->actingAs($admin)
        ->withHeader('X-Step-Up-Token', $token)
        ->postJson("/api/v1/admin/refunds/{$refund->id}/decide", [
            'decision' => 'approve',
            'note' => 'Approved with step-up token',
        ])
        ->assertOk()
        ->assertJsonPath('data.status', 'processing');
});
