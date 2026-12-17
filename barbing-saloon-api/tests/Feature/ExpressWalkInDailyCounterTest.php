<?php

declare(strict_types=1);

use App\Domain\Payment\Enums\AppointmentPaymentStatus;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Payment;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Support\Carbon;

it('issues daily resetting walk-in counter #001, #002 and auto-generates CUS/WALK-IN label for express mode', function () {
    $barberUser = User::factory()->create(['role' => 'barber']);
    $barber = Barber::factory()->create(['user_id' => $barberUser->id]);
    $cat = ServiceCategory::create(['name' => 'Cuts', 'slug' => 'cuts-wi', 'display_order' => 1]);
    $service = Service::create([
        'name' => 'Executive Skin Fade',
        'slug' => 'exec-skin-fade',
        'description' => 'Sharp skin fade',
        'price' => 5000,
        'duration_minutes' => 30,
        'category_id' => $cat->id,
        'is_active' => true,
    ]);

    $today = Carbon::today()->toDateString();

    // Before any walk-in today -> counter starts at #001
    $nextRes = $this->actingAs($barberUser)->getJson('/api/v1/barber/appointments/walk-in/next-ticket');
    $nextRes->assertOk()
        ->assertJsonPath('data.daily_sequence', 1)
        ->assertJsonPath('data.formatted_counter', '#001')
        ->assertJsonPath('data.today_count', 0);

    // 1st Express walk-in (only service_id + payment_method = cash; no customer details!)
    $first = $this->actingAs($barberUser)->postJson('/api/v1/barber/appointments/walk-in', [
        'walk_in_mode' => 'express',
        'service_id' => $service->id,
        'appointment_date' => $today,
        'appointment_time' => '10:00',
        'payment_method' => 'cash',
        'take_immediately' => true,
    ]);
    $first->assertStatus(201)
        ->assertJsonPath('data.walk_in_sequence', 1)
        ->assertJsonPath('data.walk_in_counter', '#001')
        ->assertJsonPath('data.payment_status', 'paid');

    expect($first->json('data.client_name'))->toStartWith("CUS/WALK-IN/{$today}/10:00 #001");

    // Atomic Payment & PaymentTransaction created immediately
    $firstApptId = $first->json('data.id');
    $payment = Payment::where('appointment_id', $firstApptId)->first();
    expect($payment)->not->toBeNull();
    expect($payment->customer_id)->toBeNull();
    expect($payment->status)->toBe(PaymentStatus::successful);
    expect((int) $payment->amount_minor)->toBe(500000);

    // 2nd rapid walk-in in the same minute does NOT falsely block against the 1st walk-in
    $second = $this->actingAs($barberUser)->postJson('/api/v1/barber/appointments/walk-in', [
        'walk_in_mode' => 'express',
        'service_id' => $service->id,
        'appointment_date' => $today,
        'appointment_time' => '10:00',
        'payment_method' => 'pos',
        'take_immediately' => true,
    ]);
    $second->assertStatus(201)
        ->assertJsonPath('data.walk_in_sequence', 2)
        ->assertJsonPath('data.walk_in_counter', '#002')
        ->assertJsonPath('data.payment_status', 'paid');

    // Next calendar day automatically resets counter back to #001
    $tomorrow = Carbon::tomorrow()->toDateString();
    $tomorrowTicket = $this->actingAs($barberUser)->getJson("/api/v1/appointments/walk-in/next-ticket?date={$tomorrow}");
    $tomorrowTicket->assertOk()
        ->assertJsonPath('data.daily_sequence', 1)
        ->assertJsonPath('data.formatted_counter', '#001');
});

it('supports unpaid deferred walk-in and 1-click venue collection preserving in_progress status', function () {
    $barberUser = User::factory()->create(['role' => 'barber']);
    Barber::factory()->create(['user_id' => $barberUser->id]);
    $cat = ServiceCategory::create(['name' => 'Trim', 'slug' => 'trim-wi', 'display_order' => 1]);
    $service = Service::create([
        'name' => 'Beard Sculpt',
        'slug' => 'beard-sculpt-wi',
        'description' => 'Hot towel trim',
        'price' => 3000,
        'duration_minutes' => 20,
        'category_id' => $cat->id,
        'is_active' => true,
    ]);

    $res = $this->actingAs($barberUser)->postJson('/api/v1/barber/appointments/walk-in', [
        'walk_in_mode' => 'detailed',
        'client_name' => 'Tunde Balogun',
        'client_phone' => '08031112222',
        'service_id' => $service->id,
        'appointment_time' => '11:30',
        'payment_method' => 'pending',
        'payment_status' => 'unpaid',
        'take_immediately' => true,
    ]);

    $res->assertStatus(201)
        ->assertJsonPath('data.client_name', 'Tunde Balogun')
        ->assertJsonPath('data.walk_in_counter', '#001')
        ->assertJsonPath('data.status', 'in_progress')
        ->assertJsonPath('data.payment_status', 'pending');

    $apptId = $res->json('data.id');
    $appt = Appointment::findOrFail($apptId);
    expect($appt->payment_status)->toBe(AppointmentPaymentStatus::unpaid);
    expect($appt->payment->status)->toBe(PaymentStatus::pending);

    // 1-click Mark Paid at venue
    $collectRes = $this->actingAs($barberUser)->postJson("/api/v1/barber/appointments/{$apptId}/collect-payment", [
        'payment_method' => 'cash',
    ]);
    $collectRes->assertOk()
        ->assertJsonPath('data.payment_status', 'paid')
        ->assertJsonPath('data.payment_method', 'cash')
        ->assertJsonPath('data.amount_collected', 3000);

    $appt->refresh();
    expect($appt->payment_status)->toBe(AppointmentPaymentStatus::paid);
    expect($appt->status->value)->toBe('in_progress');
    expect($appt->payment->fresh()->status)->toBe(PaymentStatus::successful);
});

it('still blocks walk-in against an occupied scheduled online customer booking', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->customer()->create();
    $barber = Barber::factory()->create();
    $cat = ServiceCategory::create(['name' => 'Classic', 'slug' => 'classic-wi', 'display_order' => 1]);
    $service = Service::create([
        'name' => 'Classic Cut',
        'slug' => 'classic-cut-wi',
        'description' => 'Classic cut',
        'price' => 4000,
        'duration_minutes' => 45,
        'category_id' => $cat->id,
        'is_active' => true,
    ]);

    $today = Carbon::today()->toDateString();
    Appointment::factory()->create([
        'customer_id' => $customer->id,
        'barber_id' => $barber->id,
        'service_id' => $service->id,
        'appointment_date' => $today,
        'appointment_time' => '14:00',
        'end_time' => '14:45',
        'status' => 'confirmed',
        'source' => 'web',
    ]);

    $conflictRes = $this->actingAs($admin)->postJson('/api/v1/admin/appointments/walk-in', [
        'barber_id' => $barber->id,
        'service_id' => $service->id,
        'appointment_date' => $today,
        'appointment_time' => '14:15',
        'payment_method' => 'cash',
    ]);

    $conflictRes->assertStatus(409);
});
