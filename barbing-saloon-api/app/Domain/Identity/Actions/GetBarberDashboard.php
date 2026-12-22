<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Shared\Enums\AppointmentSource;
use App\Domain\Shared\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Barber;

class GetBarberDashboard
{
    /**
     * @return array<string, mixed>
     */
    public function execute(Barber $barber): array
    {
        $today = today()->toDateString();

        $todayAppointments = Appointment::with(['service', 'customer'])
            ->where('barber_id', $barber->id)
            ->whereDate('appointment_date', $today)
            ->orderBy('appointment_time')
            ->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'booking_reference' => $a->booking_reference,
                'booking_type' => ($a->customer_id === null || $a->source === AppointmentSource::walk_in || str_contains((string) $a->client_name, 'Walk-In')) ? 'walk_in' : 'online',
                'client_name' => $a->customer->name ?? $a->client_name ?? 'Client',
                'customer_name' => $a->customer->name ?? $a->client_name ?? 'Client',
                'appointment_time' => substr((string) $a->appointment_time, 0, 5),
                'appointment_date' => $a->appointment_date?->toDateString() ?? $a->appointment_date,
                'status' => $a->status->value ?? $a->status,
                'verification_code' => $a->verification_code,
                'service_name' => $a->service->name ?? 'General Service',
                'service' => [
                    'id' => $a->service?->id,
                    'name' => $a->service->name ?? 'General Service',
                    'price' => (float) ($a->service->price ?? $a->total_price ?? 0),
                ],
                'price' => (float) ($a->total_price ?? $a->service->price ?? 0),
            ]);

        $statsRow = Appointment::where('barber_id', $barber->id)
            ->selectRaw(
                'SUM(CASE WHEN DATE(appointment_date) = ? THEN 1 ELSE 0 END) as today_bookings, '
                .'SUM(CASE WHEN DATE(appointment_date) >= ? AND status IN (?, ?) THEN 1 ELSE 0 END) as upcoming_bookings, '
                .'SUM(CASE WHEN DATE(appointment_date) = ? AND status = ? THEN 1 ELSE 0 END) as completed_bookings, '
                .'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as no_show_count',
                [
                    $today,
                    $today,
                    AppointmentStatus::pending->value,
                    AppointmentStatus::confirmed->value,
                    $today,
                    AppointmentStatus::completed->value,
                    AppointmentStatus::no_show->value,
                ]
            )
            ->first();

        $todayBookingsCount = (int) ($statsRow?->getAttribute('today_bookings') ?? 0);
        $upcomingCount = (int) ($statsRow?->getAttribute('upcoming_bookings') ?? 0);
        $completedToday = (int) ($statsRow?->getAttribute('completed_bookings') ?? 0);
        $noShowCount = (int) ($statsRow?->getAttribute('no_show_count') ?? 0);

        // Pending payments: bookings assigned to this barber where payment is awaiting verification or pending
        $pendingPayments = Appointment::with(['service', 'customer', 'payment'])
            ->where('barber_id', $barber->id)
            ->where(function ($q) {
                $q->whereHas('payment', function ($pq) {
                    $pq->whereIn('status', ['awaiting_verification', 'pending']);
                })->orWhere(function ($sq) {
                    $sq->where('status', AppointmentStatus::pending->value)
                        ->whereNotNull('notes');
                });
            })
            ->latest('appointment_date')
            ->limit(10)
            ->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'customer_name' => $a->customer->name ?? $a->client_name ?? 'Client',
                'customer_email' => $a->customer->email ?? $a->client_email ?? '',
                'customer_phone' => $a->customer->phone ?? $a->client_phone ?? '',
                'price' => (float) ($a->total_price ?? $a->service->price ?? 0),
                'service_name' => $a->service->name ?? 'General Service',
                'duration_minutes' => $a->service->duration_minutes ?? 30,
                'receipt_image' => $a->payment->receipt_image ?? $a->payment->receipt_url ?? null,
                'appointment_date' => $a->appointment_date,
                'appointment_time' => substr((string) $a->appointment_time, 0, 5),
                'status' => $a->status->value ?? $a->status,
                'payment_status' => $a->payment->status ?? 'awaiting_verification',
            ]);

        return [
            'barber_status' => $barber->status,
            'today_appointments' => $todayAppointments,
            'pending_payments' => $pendingPayments,
            'stats' => [
                'today_bookings' => $todayBookingsCount,
                'upcoming_bookings' => $upcomingCount,
                'completed_bookings' => $completedToday,
                'no_show_count' => $noShowCount,
                // Legacy keys
                'upcoming' => $upcomingCount,
                'completed_today' => $completedToday,
            ],
        ];
    }
}
