<?php

use App\Models\Appointment;
use App\Models\Barber;
use App\Models\User;

it('returns customer and barber profile image urls for the admin dashboard', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->customer()->create();
    $barberUser = User::factory()->barber()->create();
    $customer->forceFill(['avatar' => 'avatars/customer.webp'])->save();
    $barberUser->forceFill(['avatar' => 'avatars/barber.webp'])->save();
    $barber = Barber::factory()->create(['user_id' => $barberUser->id]);

    Appointment::factory()->create([
        'customer_id' => $customer->id,
        'barber_id' => $barber->id,
        'appointment_date' => today()->toDateString(),
        'appointment_time' => '09:00:00',
    ]);

    $response = $this->actingAs($admin)->getJson('/api/v1/admin/dashboard')->assertOk();
    $dashboard = $response->json('data');
    $topBarber = collect($dashboard['top_barbers'])->firstWhere('id', $barber->id);

    expect($dashboard['recent_appointments'][0]['customer']['avatar_url'])
        ->toContain('storage/avatars/customer.webp')
        ->and($dashboard['recent_appointments'][0]['barber']['avatar_url'])
        ->toContain('storage/avatars/barber.webp')
        ->and($topBarber['avatar_url'])
        ->toContain('storage/avatars/barber.webp');
});
