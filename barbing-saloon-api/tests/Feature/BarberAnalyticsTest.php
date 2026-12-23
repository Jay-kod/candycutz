<?php

use App\Domain\Shared\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('returns barber-scoped analytics across KPIs, trends, status breakdown, top services, and busiest days', function () {
    $barber = Barber::factory()->create(['rating' => 4.2]);
    $barberUser = User::findOrFail($barber->user_id);
    $otherBarber = Barber::factory()->create();

    $skinFade = Service::factory()->create(['name' => 'Skin Fade', 'price' => 5000]);
    $beardTrim = Service::factory()->create(['name' => 'Beard Trim', 'price' => 3000]);

    $dayOne = today()->subDays(2);
    $dayTwo = today()->subDays(1);

    // Completed appointment 1 (5000 NGN with 1000 NGN completed refund -> 4000 NGN net)
    $completedRefunded = Appointment::factory()->create([
        'barber_id' => $barber->id,
        'service_id' => $skinFade->id,
        'status' => AppointmentStatus::completed,
        'appointment_date' => $dayOne->toDateString(),
        'total_price' => 5000,
    ]);

    DB::table('refund_requests')->insert([
        'appointment_id' => $completedRefunded->id,
        'customer_id' => $completedRefunded->customer_id,
        'type' => 'partial',
        'reason_category' => 'service_delay',
        'original_amount_minor' => 500000,
        'refund_percentage' => 20,
        'refund_amount_minor' => 100000,
        'status' => 'completed',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Completed appointment 2 (3000 NGN net)
    Appointment::factory()->create([
        'barber_id' => $barber->id,
        'service_id' => $beardTrim->id,
        'status' => AppointmentStatus::completed,
        'appointment_date' => $dayTwo->toDateString(),
        'total_price' => 3000,
    ]);

    // Pending appointment on dayOne (counts in bookings/status breakdown, not completed revenue)
    Appointment::factory()->create([
        'barber_id' => $barber->id,
        'service_id' => $skinFade->id,
        'status' => AppointmentStatus::pending,
        'appointment_date' => $dayOne->toDateString(),
        'total_price' => 5000,
    ]);

    // Draft appointment must be excluded
    Appointment::factory()->create([
        'barber_id' => $barber->id,
        'service_id' => $skinFade->id,
        'status' => AppointmentStatus::draft,
        'appointment_date' => $dayOne->toDateString(),
        'total_price' => 9000,
    ]);

    // Other barber's appointment must not leak
    Appointment::factory()->create([
        'barber_id' => $otherBarber->id,
        'service_id' => $skinFade->id,
        'status' => AppointmentStatus::completed,
        'appointment_date' => $dayOne->toDateString(),
        'total_price' => 15000,
    ]);

    // Barber reviews
    Testimonial::factory()->create(['barber_id' => $barber->id, 'rating' => 5]);
    Testimonial::factory()->create(['barber_id' => $barber->id, 'rating' => 4]);
    Testimonial::factory()->create(['barber_id' => $otherBarber->id, 'rating' => 1]);

    $response = $this->actingAs($barberUser)
        ->getJson('/api/v1/barber/analytics?range=7d')
        ->assertOk()
        ->assertJsonPath('data.performance_metrics.total_revenue', 7000)
        ->assertJsonPath('data.performance_metrics.gross_revenue', 8000)
        ->assertJsonPath('data.performance_metrics.refunded_revenue', 1000)
        ->assertJsonPath('data.performance_metrics.clients_served', 2)
        ->assertJsonPath('data.performance_metrics.total_appointments', 3)
        ->assertJsonPath('data.performance_metrics.completion_rate', 67)
        ->assertJsonPath('data.performance_metrics.avg_rating', 4.5)
        ->assertJsonPath('data.performance_metrics.average_rating', 4.5)
        ->assertJsonPath('data.performance_metrics.reviews_count', 2)
        ->assertJsonPath('data.status_breakdown.completed', 2)
        ->assertJsonPath('data.status_breakdown.pending', 1)
        ->assertJsonPath('data.status_breakdown.cancelled', 0)
        ->assertJsonPath('data.completed_count', 2)
        ->assertJsonPath('data.revenue', 7000);

    $topServices = collect($response->json('data.top_services'));
    expect($topServices->first()['name'])->toBe('Skin Fade');
    expect($topServices->first()['count'])->toBe(2);
    expect($topServices->first()['revenue'])->toBe(4000);

    $busiestDays = collect($response->json('data.busiest_days'));
    expect($busiestDays->first()['day'])->toBe($dayOne->format('l'));
    expect($busiestDays->first()['count'])->toBe(2);

    $trends = collect($response->json('data.revenue_trends'));
    expect($trends)->toHaveCount(7);
    expect($trends->firstWhere('date', $dayOne->toDateString())['revenue'])->toBe(4000);
});

it('filters barber analytics by time range and rejects unsupported ranges', function () {
    $barber = Barber::factory()->create();
    $barberUser = User::findOrFail($barber->user_id);

    Appointment::factory()->create([
        'barber_id' => $barber->id,
        'status' => AppointmentStatus::completed,
        'appointment_date' => today()->subDays(45)->toDateString(),
        'total_price' => 6500,
    ]);

    $this->actingAs($barberUser)
        ->getJson('/api/v1/barber/analytics?range=30d')
        ->assertOk()
        ->assertJsonPath('data.performance_metrics.clients_served', 0)
        ->assertJsonPath('data.performance_metrics.total_revenue', 0);

    $this->actingAs($barberUser)
        ->getJson('/api/v1/barber/analytics?range=all')
        ->assertOk()
        ->assertJsonPath('data.performance_metrics.clients_served', 1)
        ->assertJsonPath('data.performance_metrics.total_revenue', 6500);

    $this->actingAs($barberUser)
        ->getJson('/api/v1/barber/analytics?range=90d')
        ->assertUnprocessable();
});

it('denies non-barber users on GET /api/v1/barber/analytics', function () {
    $customer = User::factory()->customer()->create();

    $this->actingAs($customer)
        ->getJson('/api/v1/barber/analytics')
        ->assertStatus(403)
        ->assertJsonPath('error.code', 'FORBIDDEN_ROLE');
});
