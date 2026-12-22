<?php

declare(strict_types=1);

use App\Domain\Shared\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Branch;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('returns live additions, deductions, 6-week activity, and review telemetry for customer dashboard', function () {
    $customer = User::factory()->customer()->create();
    $barber = Barber::factory()->create();
    $branch = Branch::factory()->create();
    $service = Service::factory()->create(['name' => 'Executive Skin Fade', 'price' => 5000]);

    // 1. Upcoming confirmed (created 2 days ago)
    Appointment::factory()->create([
        'customer_id' => $customer->id,
        'barber_id' => $barber->id,
        'branch_id' => $branch->id,
        'service_id' => $service->id,
        'status' => AppointmentStatus::confirmed->value,
        'appointment_date' => today()->addDays(2)->toDateString(),
        'appointment_time' => '14:00:00',
        'total_price' => 5000,
        'created_at' => now()->subDays(2),
        'updated_at' => now()->subDays(2),
    ]);

    // 2. Upcoming pending (created 10 days ago)
    Appointment::factory()->create([
        'customer_id' => $customer->id,
        'barber_id' => $barber->id,
        'branch_id' => $branch->id,
        'service_id' => $service->id,
        'status' => AppointmentStatus::pending->value,
        'appointment_date' => today()->addDays(4)->toDateString(),
        'appointment_time' => '16:30:00',
        'total_price' => 5000,
        'created_at' => now()->subDays(10),
        'updated_at' => now()->subDays(10),
    ]);

    // 3. Completed visit (updated 5 days ago)
    Appointment::factory()->create([
        'customer_id' => $customer->id,
        'barber_id' => $barber->id,
        'branch_id' => $branch->id,
        'service_id' => $service->id,
        'status' => AppointmentStatus::completed->value,
        'appointment_date' => today()->subDays(5)->toDateString(),
        'appointment_time' => '11:00:00',
        'total_price' => 5000,
        'created_at' => now()->subDays(12),
        'updated_at' => now()->subDays(5),
    ]);

    // 4. Older completed visit (45 days ago)
    Appointment::factory()->create([
        'customer_id' => $customer->id,
        'barber_id' => $barber->id,
        'branch_id' => $branch->id,
        'service_id' => $service->id,
        'status' => AppointmentStatus::completed->value,
        'appointment_date' => today()->subDays(45)->toDateString(),
        'appointment_time' => '10:00:00',
        'total_price' => 5000,
        'created_at' => now()->subDays(48),
        'updated_at' => now()->subDays(45),
    ]);

    // 5. Cancelled visit (updated 3 days ago)
    Appointment::factory()->create([
        'customer_id' => $customer->id,
        'barber_id' => $barber->id,
        'branch_id' => $branch->id,
        'service_id' => $service->id,
        'status' => AppointmentStatus::cancelled->value,
        'appointment_date' => today()->addDay()->toDateString(),
        'appointment_time' => '09:00:00',
        'total_price' => 5000,
        'created_at' => now()->subDays(4),
        'updated_at' => now()->subDays(3),
    ]);

    // 1 recent review (4 stars, approved)
    Testimonial::factory()->create([
        'customer_id' => $customer->id,
        'service_id' => $service->id,
        'barber_id' => $barber->id,
        'rating' => 4,
        'is_approved' => true,
        'created_at' => now()->subDays(4),
    ]);

    $response = $this->actingAs($customer)->getJson('/api/v1/customer/dashboard');
    $response->assertOk()->assertJsonPath('success', true);

    $stats = $response->json('data.stats');

    expect($stats['total_bookings'])->toBe(5)
        ->and($stats['upcoming_bookings'])->toBe(2)
        ->and($stats['upcoming_confirmed'])->toBe(1)
        ->and($stats['upcoming_pending'])->toBe(1)
        ->and($stats['completed_bookings'])->toBe(2)
        ->and($stats['cancelled_bookings'])->toBe(1)
        ->and($stats['bookings_added_30d'])->toBe(4)
        ->and($stats['bookings_deducted_30d'])->toBe(1)
        ->and($stats['upcoming_added_7d'])->toBe(1)
        ->and($stats['upcoming_deducted_7d'])->toBe(1)
        ->and($stats['completed_added_30d'])->toBe(1)
        ->and($stats['completion_rate'])->toBe(40)
        ->and($stats['bookings_last_6_weeks'])->toHaveCount(6)
        ->and(array_sum($stats['bookings_last_6_weeks']))->toBeGreaterThanOrEqual(3)
        ->and($stats['next_appointment'])->not->toBeNull()
        ->and($stats['next_appointment']['service_name'])->toBe('Executive Skin Fade')
        ->and($stats['reviews_count'])->toBe(1)
        ->and($stats['reviews_added_30d'])->toBe(1)
        ->and($stats['reviews_approved_count'])->toBe(1)
        ->and((float) $stats['reviews_average_rating'])->toBe(4.0)
        ->and($stats['reviews_pending_count'])->toBe(1);
});

it('returns clean zeroed defaults for a brand new customer with no bookings or reviews', function () {
    $customer = User::factory()->customer()->create();

    $response = $this->actingAs($customer)->getJson('/api/v1/customer/dashboard');
    $response->assertOk();

    $stats = $response->json('data.stats');

    expect($stats['total_bookings'])->toBe(0)
        ->and($stats['upcoming_bookings'])->toBe(0)
        ->and($stats['completed_bookings'])->toBe(0)
        ->and($stats['cancelled_bookings'])->toBe(0)
        ->and($stats['bookings_added_30d'])->toBe(0)
        ->and($stats['bookings_deducted_30d'])->toBe(0)
        ->and($stats['upcoming_added_7d'])->toBe(0)
        ->and($stats['upcoming_deducted_7d'])->toBe(0)
        ->and($stats['completed_added_30d'])->toBe(0)
        ->and($stats['completion_rate'])->toBe(0)
        ->and($stats['bookings_last_6_weeks'])->toBe([0, 0, 0, 0, 0, 0])
        ->and($stats['next_appointment'])->toBeNull()
        ->and($stats['reviews_count'])->toBe(0)
        ->and($stats['reviews_added_30d'])->toBe(0)
        ->and($stats['reviews_average_rating'])->toBeNull()
        ->and($stats['reviews_pending_count'])->toBe(0);
});
