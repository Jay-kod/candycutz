<?php

declare(strict_types=1);

namespace App\Domain\Booking\Services;

use App\Domain\Booking\Actions\MarkNoShow;
use App\Domain\Booking\AppointmentStateMachine;
use App\Domain\Booking\DataObjects\BookingData;
use App\Domain\Payment\Enums\AppointmentPaymentStatus;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Shared\Enums\AppointmentSource;
use App\Domain\Shared\Enums\AppointmentStatus;
use App\Domain\Shared\Enums\UserRole;
use App\Domain\Shared\Services\AuditLogger;
use App\Events\AppointmentStatusChanged;
use App\Events\BookingCreated;
use App\Exceptions\BookingSlotUnavailableException;
use App\Models\Appointment;
use App\Models\AppointmentItem;
use App\Models\AppointmentStatusHistory;
use App\Models\Barber;
use App\Models\BlockedPeriod;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\Service;
use App\Models\ServiceZone;
use App\Models\User;
use App\Models\WorkingHour;
use App\Support\Errors\AuthException;
use App\Support\Errors\BookingException;
use App\Support\Errors\ErrorCode;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BookingService
{
    /**
     * Atomically create an appointment with pessimistic collision locking.
     * Guarantees zero double-booking across simultaneous concurrent requests.
     *
     * @throws BookingSlotUnavailableException
     */
    public function createBooking(User $customer, BookingData $data, AppointmentSource $source = AppointmentSource::web): Appointment
    {
        return DB::transaction(function () use ($customer, $data, $source) {
            // 1. Resolve & normalize appointment parameters
            $dateStr = $data->appointmentDate;
            if (! $dateStr) {
                throw new \InvalidArgumentException('Appointment date is required.');
            }
            $date = Carbon::parse($dateStr)->toDateString();

            $rawTime = $data->appointmentTime;
            if (! $rawTime) {
                throw new \InvalidArgumentException('Appointment time is required.');
            }
            $startTime = substr(trim((string) $rawTime), 0, 5); // HH:MM

            // Resolve barber
            $barberId = $data->barberId
                ? $data->barberId
                : (Barber::query()->activeForBooking()->value('id') ?? 1);
            // Serialize bookings per barber before checking an empty slot. Appointment-row
            // locks alone cannot protect a slot that has no appointment yet.
            $barber = Barber::query()
                ->activeForBooking()
                ->whereKey($barberId)
                ->lockForUpdate()
                ->firstOrFail();
            $branchId = $this->resolveBranchId($barber);

            // Resolve service(s)
            $serviceId = $data->serviceId;
            $service = Service::findOrFail($serviceId);

            $services = collect([$service]);
            // Multi-service logic can be expanded if BookingData supports it in future.

            $totalDurationMinutes = (int) $services->sum('duration_minutes') ?: 30;
            $totalAmount = (float) $services->sum('price');

            // Handle home service travel calculation
            $type = $data->appointmentType ?? 'in_shop';
            $travelFee = 0.0;
            $zoneId = null;

            if ($type === 'home_service') {
                $zoneId = $data->destinationAddress['service_zone_id'] ?? null;
                $zone = $zoneId ? ServiceZone::find($zoneId) : ServiceZone::where('is_active', true)->first();
                $zoneId = $zone?->id;
                $travelFee = (float) ($zone->base_travel_fee ?? 1500.0);
            }

            $grandTotal = $totalAmount + $travelFee;
            $endTime = Carbon::parse("{$date} {$startTime}")->addMinutes($totalDurationMinutes)->format('H:i');

            // 2. Business Boundary Check: Barber working hours
            $carbonDate = Carbon::parse($date);
            $dayOfWeek = (int) $carbonDate->dayOfWeekIso % 7; // 0 = Sunday, 1 = Monday ... 6 = Saturday

            $workingHour = WorkingHour::where('barber_id', $barber->id)
                ->where('day_of_week', $dayOfWeek)
                ->first();

            if ($workingHour && $workingHour->is_closed) {
                throw new BookingSlotUnavailableException(
                    'The selected barber is off on this day.',
                    "{$date} {$startTime}"
                );
            }

            if ($workingHour && $workingHour->open_time && $workingHour->close_time) {
                $openTime = substr((string) $workingHour->open_time, 0, 5);
                $closeTime = substr((string) $workingHour->close_time, 0, 5);

                if ($startTime < $openTime || $endTime > $closeTime) {
                    throw new BookingSlotUnavailableException(
                        "The selected time window ({$startTime} - {$endTime}) is outside the barber's operating hours ({$openTime} - {$closeTime}).",
                        "{$date} {$startTime}"
                    );
                }
            }

            // 3. Blackout / Break Check: Blocked periods
            $startDateTime = "{$date} {$startTime}:00";
            $endDateTime = "{$date} {$endTime}:00";

            $hasBlackout = BlockedPeriod::where('barber_id', $barber->id)
                ->whereDate('start_datetime', $date)
                ->where(function ($query) use ($startDateTime, $endDateTime) {
                    $query->where('start_datetime', '<', $endDateTime)
                        ->where('end_datetime', '>', $startDateTime);
                })
                ->exists();

            if ($hasBlackout) {
                throw new BookingSlotUnavailableException(
                    'The barber is unavailable during this time period due to a scheduled break or leave.',
                    "{$date} {$startTime}"
                );
            }

            // 4. PESSIMISTIC ROW-LEVEL COLLISION LOCK (SELECT FOR UPDATE)
            // Cancel any prior uncompleted drafts for this customer
            Appointment::where('customer_id', $customer->id)
                ->where('status', AppointmentStatus::draft->value)
                ->update([
                    'status' => AppointmentStatus::cancelled->value,
                    'cancellation_reason' => 'Superseded by booking confirmation.',
                    'draft_expires_at' => null,
                ]);

            // Clean up any stale expired drafts for this barber and date before checking collisions or inserting
            Appointment::where('barber_id', $barber->id)
                ->where('appointment_date', $date)
                ->where('status', AppointmentStatus::draft->value)
                ->whereNotNull('draft_expires_at')
                ->where('draft_expires_at', '<=', now())
                ->update([
                    'status' => AppointmentStatus::cancelled->value,
                    'cancellation_reason' => 'Draft slot hold expired without payment.',
                    'draft_expires_at' => null,
                ]);

            // Checks for any overlapping appointment interval
            $conflict = Appointment::where('barber_id', $barber->id)
                ->where('appointment_date', $date)
                ->whereNotIn('status', [AppointmentStatus::cancelled->value, AppointmentStatus::no_show->value, 'cancelled', 'no_show'])
                ->where(function ($q) {
                    $q->whereNotIn('status', [AppointmentStatus::draft->value, 'draft'])
                        ->orWhere(function ($draftQuery) {
                            $draftQuery->whereIn('status', [AppointmentStatus::draft->value, 'draft'])
                                ->where(function ($tq) {
                                    $tq->whereNull('draft_expires_at')
                                        ->orWhere('draft_expires_at', '>', now());
                                });
                        });
                })
                ->where(function ($query) use ($startTime, $endTime) {
                    $query->where('appointment_time', '<', $endTime)
                        ->where(function ($q) use ($startTime) {
                            $q->where('end_time', '>', $startTime)
                                ->orWhereNull('end_time');
                        });
                })
                ->lockForUpdate()
                ->first();

            if ($conflict) {
                throw new BookingSlotUnavailableException(
                    'This appointment slot has just been reserved by another customer. Please select another time slot.',
                    "{$date} {$startTime}"
                );
            }

            // 5. Create Canonical Appointment Header
            $bookingReference = 'CC-'.strtoupper(Str::random(6));

            $appointment = Appointment::create([
                'booking_reference' => $bookingReference,
                'branch_id' => $branchId,
                'customer_id' => $customer->id,
                'client_name' => $data->clientName ?? ($customer->real_name ?: $customer->name),
                'client_phone' => $data->clientPhone ?? ($customer->phone ?: ''),
                'client_email' => $customer->email,
                'barber_id' => $barber->id,
                'service_id' => $service->id,
                'service_zone_id' => $zoneId,
                'appointment_type' => $type,
                'appointment_date' => $date,
                'appointment_time' => $startTime,
                'end_time' => $endTime,
                'total_duration_minutes' => $totalDurationMinutes,
                'total_price' => $totalAmount,
                'total_amount' => $totalAmount,
                'travel_fee' => $travelFee,
                'grand_total' => $grandTotal,
                'status' => AppointmentStatus::pending->value,
                'notes' => $data->notes,
                'deposit_paid' => $data->paymentMethod === 'pay_at_venue',
                'deposit_amount' => 0.0,
                'source' => $source->value,
            ]);

            // 6. Record items if table exists
            foreach ($services as $srv) {
                AppointmentItem::create([
                    'appointment_id' => $appointment->id,
                    'service_id' => $srv->id,
                    'price' => $srv->price,
                    'duration_minutes' => $srv->duration_minutes,
                    'created_at' => now(),
                ]);
            }

            // 7. Audit Status History
            AppointmentStatusHistory::create([
                'appointment_id' => $appointment->id,
                'previous_status' => null,
                'new_status' => AppointmentStatus::pending->value,
                'changed_by_user_id' => $customer->id,
                'reason' => 'Online customer reservation created',
                'created_at' => now(),
            ]);

            // 8. Dispatch domain event — listeners handle email + notifications
            BookingCreated::dispatch($appointment, $customer);

            return $appointment->load(['service.category', 'barber.user', 'serviceZone']);
        }, 3);
    }

    /**
     * Create immediate walk-in guest appointment from staff desk with atomic daily counter & ledger entry.
     *
     * @throws BookingSlotUnavailableException
     */
    public function createWalkIn(User $actor, Barber $barber, BookingData $data, AppointmentSource $source = AppointmentSource::walk_in): Appointment
    {
        return DB::transaction(function () use ($actor, $barber, $data, $source) {
            $branchId = $this->resolveBranchId($barber);
            $service = Service::findOrFail($data->serviceId);
            $date = Carbon::parse($data->appointmentDate)->toDateString();
            $displayTime = substr(trim((string) ($data->appointmentTime ?: now()->format('H:i'))), 0, 5);
            if (! preg_match('/^\d{2}:\d{2}$/', $displayTime)) {
                $displayTime = now()->format('H:i');
            }
            $durationMinutes = (int) ($service->duration_minutes ?: 30);

            // Lock today's walk-ins and derive atomic daily resetting sequence (#001, #002, ...)
            $maxSeq = (int) Appointment::withTrashed()
                ->whereDate('appointment_date', $date)
                ->where('source', AppointmentSource::walk_in->value)
                ->lockForUpdate()
                ->max('walk_in_sequence');
            $fallbackCount = (int) Appointment::withTrashed()
                ->whereDate('appointment_date', $date)
                ->where('source', AppointmentSource::walk_in->value)
                ->count();
            $dailySeq = max($maxSeq, $fallbackCount) + 1;
            $seqTag = sprintf('#%03d', $dailySeq);

            $providedName = trim((string) ($data->clientName ?? ''));
            $clientName = $providedName !== ''
                ? $providedName
                : "CUS/WALK-IN/{$date}/{$displayTime} {$seqTag}";

            // Hard-block only against scheduled online customer bookings occupying the interval
            $slotCursor = Carbon::parse("{$date} {$displayTime}");
            $proposedStart = $slotCursor->format('H:i');
            $proposedEnd = $slotCursor->copy()->addMinutes($durationMinutes)->format('H:i');

            $onlineConflict = Appointment::where('barber_id', $barber->id)
                ->whereDate('appointment_date', $date)
                ->whereNotNull('customer_id')
                ->where('source', '!=', AppointmentSource::walk_in->value)
                ->whereNotIn('status', [AppointmentStatus::cancelled->value, AppointmentStatus::no_show->value, 'cancelled', 'no_show'])
                ->where(function ($q) {
                    $q->whereNotIn('status', [AppointmentStatus::draft->value, 'draft'])
                        ->orWhere(function ($draftQuery) {
                            $draftQuery->whereIn('status', [AppointmentStatus::draft->value, 'draft'])
                                ->where(function ($tq) {
                                    $tq->whereNull('draft_expires_at')
                                        ->orWhere('draft_expires_at', '>', now());
                                });
                        });
                })
                ->where(function ($query) use ($proposedStart, $proposedEnd) {
                    $query->where('appointment_time', '<', $proposedEnd)
                        ->where(function ($q) use ($proposedStart) {
                            $q->where('end_time', '>', $proposedStart)
                                ->orWhereNull('end_time');
                        });
                })
                ->lockForUpdate()
                ->first();

            if ($onlineConflict) {
                throw new BookingSlotUnavailableException(
                    "This chair interval is currently occupied by appointment #{$onlineConflict->booking_reference}.",
                    "{$date} {$proposedStart}"
                );
            }

            // Guarantee unique (barber_id, appointment_date, appointment_time) for active_slot_key without blocking rapid walk-ins
            for ($attempt = 0; $attempt < 60; $attempt++) {
                $candidate = $slotCursor->format('H:i');
                $slotBusy = Appointment::where('barber_id', $barber->id)
                    ->whereDate('appointment_date', $date)
                    ->where(function ($q) use ($candidate) {
                        $q->where('appointment_time', $candidate)
                            ->orWhere('appointment_time', "{$candidate}:00");
                    })
                    ->whereIn('status', ['pending', 'confirmed', 'checked_in', 'in_progress'])
                    ->exists();

                if (! $slotBusy) {
                    $proposedStart = $candidate;
                    $proposedEnd = $slotCursor->copy()->addMinutes($durationMinutes)->format('H:i');
                    break;
                }
                $slotCursor->addMinute();
            }

            // Resolve payment status & method (default unpaid when staff omits payment option)
            $rawMethod = strtolower(trim((string) ($data->paymentMethod ?: 'pending')));
            $requestedPayStatus = strtolower(trim((string) ($data->paymentStatus ?? '')));
            if ($requestedPayStatus === 'unpaid' || in_array($rawMethod, ['pending', 'unpaid', 'pay_at_venue'], true)) {
                $isPaid = false;
                $isPendingTransfer = false;
                $channel = 'pay_at_venue';
            } elseif ($requestedPayStatus === 'awaiting_verification') {
                $isPaid = false;
                $isPendingTransfer = true;
                $channel = 'transfer';
            } else {
                $isPaid = true;
                $isPendingTransfer = false;
                $channel = in_array($rawMethod, ['cash', 'pos', 'transfer'], true) ? $rawMethod : 'cash';
            }

            $priceNaira = (int) round((float) $service->price);
            $priceMinor = $priceNaira * 100;
            $bookingReference = 'CC-'.strtoupper(Str::random(6));
            $initialStatus = $data->takeImmediately ? 'in_progress' : 'confirmed';

            $appointment = Appointment::create([
                'booking_reference' => $bookingReference,
                'branch_id' => $branchId,
                'customer_id' => null,
                'client_name' => $clientName,
                'client_phone' => trim((string) ($data->clientPhone ?? '')),
                'client_email' => trim((string) ($data->clientEmail ?? '')) ?: 'walkin@candycutz.com',
                'barber_id' => $barber->id,
                'service_id' => $service->id,
                'appointment_type' => 'in_shop',
                'appointment_date' => $date,
                'appointment_time' => $proposedStart,
                'end_time' => $proposedEnd,
                'total_duration_minutes' => $durationMinutes,
                'total_price' => $priceNaira,
                'total_amount' => $priceNaira,
                'travel_fee' => 0,
                'grand_total' => $priceNaira,
                'status' => $initialStatus,
                'deposit_paid' => $isPaid,
                'deposit_amount' => $priceNaira,
                'payment_method' => $channel,
                'payment_status' => $isPaid ? AppointmentPaymentStatus::paid->value : AppointmentPaymentStatus::unpaid->value,
                'amount_due_minor' => $isPaid ? 0 : $priceMinor,
                'notes' => trim((string) ($data->notes ?? '')) ?: "Walk-in {$seqTag}",
                'source' => $source->value,
                'walk_in_sequence' => $dailySeq,
            ]);

            $paymentRef = sprintf('WI-%s-%03d-%s', str_replace('-', '', $date), $dailySeq, strtoupper(Str::random(4)));
            $payment = Payment::create([
                'appointment_id' => $appointment->id,
                'customer_id' => null,
                'provider' => $isPendingTransfer ? 'manual_transfer' : 'venue',
                'payment_method' => $channel,
                'channel' => $channel,
                'reference' => $paymentRef,
                'transaction_ref' => $paymentRef,
                'amount' => $priceNaira,
                'amount_minor' => $priceMinor,
                'fees_minor' => 0,
                'refunded_minor' => 0,
                'currency' => 'NGN',
                'customer_email' => $appointment->client_email,
                'status' => $isPaid
                    ? PaymentStatus::successful->value
                    : ($isPendingTransfer ? PaymentStatus::awaiting_verification->value : PaymentStatus::pending->value),
                'paid_at' => $isPaid ? now() : null,
                'verified_at' => $isPaid ? now() : null,
                'verified_by_user_id' => $isPaid ? $actor->id : null,
                'gateway_response' => $isPaid
                    ? "Walk-in {$seqTag} settled at desk via {$channel}"
                    : "Walk-in {$seqTag} queued for payment after cut",
            ]);

            if ($isPaid) {
                PaymentTransaction::firstOrCreate(
                    ['idempotency_key' => "walkin:capture:{$appointment->id}"],
                    [
                        'payment_id' => $payment->id,
                        'transaction_type' => 'capture',
                        'gateway' => 'venue',
                        'gateway_event_id' => "walkin_{$appointment->id}",
                        'amount' => $priceNaira,
                        'amount_minor' => $priceMinor,
                        'raw_payload' => [
                            'walk_in_sequence' => $dailySeq,
                            'channel' => $channel,
                            'recorded_by' => $actor->id,
                        ],
                        'status' => 'successful',
                        'created_at' => now(),
                    ]
                );

                AuditLogger::log('walk_in.payment_recorded', 'payments', $payment, [], [
                    'appointment_id' => $appointment->id,
                    'walk_in_sequence' => $dailySeq,
                    'channel' => $channel,
                    'amount_minor' => $priceMinor,
                ]);
            }

            // Audit status history
            try {
                AppointmentStatusHistory::create([
                    'appointment_id' => $appointment->id,
                    'previous_status' => null,
                    'new_status' => $initialStatus,
                    'changed_by_user_id' => $actor->id,
                    'reason' => "Walk-in {$seqTag} added by staff desk",
                    'created_at' => now(),
                ]);
            } catch (\Throwable $e) {
                Log::warning('Could not create status history for walk-in: '.$e->getMessage());
            }

            BookingCreated::dispatch($appointment, $actor);

            return $appointment->load(['service.category', 'barber.user', 'payment']);
        }, 3);
    }

    private function resolveBranchId(Barber $barber): int
    {
        // 1. Direct branch on the barber record
        if ($barber->branch_id && Branch::whereKey($barber->branch_id)->exists()) {
            return (int) $barber->branch_id;
        }

        // 2. Any active branch in the system
        $branchId = Branch::query()->where('is_active', true)->value('id');
        if ($branchId) {
            $barber->updateQuietly(['branch_id' => $branchId]);

            return (int) $branchId;
        }

        // 3. Any branch in the system (reactivate if marked inactive)
        $firstBranch = Branch::query()->first();
        if ($firstBranch) {
            if (! $firstBranch->is_active) {
                $firstBranch->updateQuietly(['is_active' => true]);
            }
            $barber->updateQuietly(['branch_id' => $firstBranch->id]);

            return (int) $firstBranch->id;
        }

        // 4. Auto-heal: Ensure business and flagship Keffi Main Hub branch exist
        $business = Business::query()->first();
        if (! $business) {
            $business = Business::create([
                'name' => 'CandyCutz Grooming Lounge',
                'legal_name' => 'CandyCutz Grooming Ltd.',
                'phone' => '+234 810 000 0000',
                'email' => 'concierge@candycutz.com',
                'logo' => '/images/logo.png',
            ]);
        }

        $branch = Branch::firstOrCreate(
            ['slug' => 'keffi-central'],
            [
                'business_id' => $business->id,
                'name' => 'Keffi Main Hub',
                'address' => 'Angwan Kare, BCG, Beside Angwan Kare BCG Gas Station, beside Wealths Khort Apartments, BCG, Keffi 961101, Nasarawa, Nigeria',
                'latitude' => 8.8486,
                'longitude' => 7.8736,
                'phone' => '+234 810 000 0000',
                'email' => 'keffi@candycutz.com',
                'is_active' => true,
            ]
        );

        $barber->updateQuietly(['branch_id' => $branch->id]);

        return (int) $branch->id;
    }

    /**
     * Create customer draft reservation with 15-minute slot hold.
     */
    public function createDraftBooking(User $customer, BookingData $data, AppointmentSource $source = AppointmentSource::web): Appointment
    {
        return DB::transaction(function () use ($customer, $data, $source) {
            $barber = Barber::with('user')
                ->whereKey($data->barberId)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $barber->user->is_active) {
                throw BookingException::failed('Selected barber profile is currently inactive.');
            }

            // Supersede any existing uncompleted draft by this customer so they hold at most 1 slot at a time
            Appointment::where('customer_id', $customer->id)
                ->where('status', AppointmentStatus::draft->value)
                ->lockForUpdate()
                ->update([
                    'status' => AppointmentStatus::cancelled->value,
                    'cancellation_reason' => 'Superseded by new draft booking',
                    'draft_expires_at' => null,
                ]);

            $service = Service::findOrFail($data->serviceId);
            $services = collect([$service]);
            $date = Carbon::parse($data->appointmentDate)->toDateString();
            $startTime = substr(trim((string) $data->appointmentTime), 0, 5);
            $totalDurationMinutes = (int) $services->sum(fn ($s) => $s->duration_minutes ?: 30);
            $endTime = Carbon::parse("{$date} {$startTime}")->addMinutes($totalDurationMinutes)->format('H:i');

            // 1. Working Hours Check
            $dayOfWeek = (int) Carbon::parse($date)->dayOfWeekIso % 7;
            $workingHour = $barber->workingHours()->where('day_of_week', $dayOfWeek)->first();

            if ($workingHour) {
                if ($workingHour->is_closed) {
                    throw new BookingSlotUnavailableException(
                        'The barber is not working on this day.',
                        "{$date} {$startTime}"
                    );
                }
                $openTime = substr($workingHour->open_time, 0, 5);
                $closeTime = substr($workingHour->close_time, 0, 5);
                if ($startTime < $openTime || $endTime > $closeTime) {
                    throw new BookingSlotUnavailableException(
                        "Appointment must be between {$openTime} and {$closeTime}.",
                        "{$date} {$startTime}"
                    );
                }
            }

            // 2. Blackout / Break Check
            $startDateTime = "{$date} {$startTime}:00";
            $endDateTime = "{$date} {$endTime}:00";

            $hasBlackout = BlockedPeriod::where('barber_id', $barber->id)
                ->whereDate('start_datetime', $date)
                ->where(function ($query) use ($startDateTime, $endDateTime) {
                    $query->where('start_datetime', '<', $endDateTime)
                        ->where('end_datetime', '>', $startDateTime);
                })
                ->exists();

            if ($hasBlackout) {
                throw new BookingSlotUnavailableException(
                    'The barber is unavailable during this time period due to a scheduled break or leave.',
                    "{$date} {$startTime}"
                );
            }

            // Clean up any stale expired drafts for this barber and date before checking collisions or inserting
            Appointment::where('barber_id', $barber->id)
                ->where('appointment_date', $date)
                ->where('status', AppointmentStatus::draft->value)
                ->whereNotNull('draft_expires_at')
                ->where('draft_expires_at', '<=', now())
                ->update([
                    'status' => AppointmentStatus::cancelled->value,
                    'cancellation_reason' => 'Draft slot hold expired without payment.',
                    'draft_expires_at' => null,
                ]);

            // 3. Pessimistic Row-Level Collision Lock (direct index on appointment_date)
            $conflict = Appointment::where('barber_id', $barber->id)
                ->where('appointment_date', $date)
                ->whereNotIn('status', [AppointmentStatus::cancelled->value, AppointmentStatus::no_show->value, 'cancelled', 'no_show'])
                ->where(function ($q) {
                    $q->whereNotIn('status', [AppointmentStatus::draft->value, 'draft'])
                        ->orWhere(function ($draftQuery) {
                            $draftQuery->whereIn('status', [AppointmentStatus::draft->value, 'draft'])
                                ->where(function ($tq) {
                                    $tq->whereNull('draft_expires_at')
                                        ->orWhere('draft_expires_at', '>', now());
                                });
                        });
                })
                ->where(function ($query) use ($startTime, $endTime) {
                    $query->where('appointment_time', '<', $endTime)
                        ->where(function ($q) use ($startTime) {
                            $q->where('end_time', '>', $startTime)
                                ->orWhereNull('end_time');
                        });
                })
                ->lockForUpdate()
                ->first();

            if ($conflict) {
                throw new BookingSlotUnavailableException(
                    'This appointment slot has just been reserved by another customer. Please select another time slot.',
                    "{$date} {$startTime}"
                );
            }

            // 4. Calculate Financials
            $totalAmount = (int) $services->sum('price');
            $type = $data->appointmentType ?? 'in_shop';
            $zoneId = null;
            $travelFee = 0;

            if ($type === 'home_service') {
                $zoneId = $data->destinationAddress['service_zone_id'] ?? null;
                $zone = $zoneId ? ServiceZone::find($zoneId) : ServiceZone::where('is_active', true)->first();
                $zoneId = $zone?->id;
                $travelFee = (int) ($zone->base_travel_fee ?? 1500);
            }

            $grandTotal = $totalAmount + $travelFee;
            $branchId = $this->resolveBranchId($barber);
            $bookingReference = 'CC-'.strtoupper(Str::random(6));

            $appointment = Appointment::create([
                'booking_reference' => $bookingReference,
                'branch_id' => $branchId,
                'customer_id' => $customer->id,
                'client_name' => $data->clientName ?? ($customer->real_name ?: $customer->name),
                'client_phone' => $data->clientPhone ?? ($customer->phone ?: ''),
                'client_email' => $customer->email,
                'barber_id' => $barber->id,
                'service_id' => $service->id,
                'service_zone_id' => $zoneId,
                'appointment_type' => $type,
                'appointment_date' => $date,
                'appointment_time' => $startTime,
                'end_time' => $endTime,
                'total_duration_minutes' => $totalDurationMinutes,
                'total_price' => $totalAmount,
                'total_amount' => $totalAmount,
                'travel_fee' => $travelFee,
                'grand_total' => $grandTotal,
                'status' => AppointmentStatus::draft->value,
                'draft_expires_at' => now()->addMinutes(15),
                'draft_step' => 'payment',
                'notes' => $data->notes,
                'deposit_paid' => false,
                'deposit_amount' => 0.0,
                'source' => $source->value,
            ]);

            // Record items
            foreach ($services as $srv) {
                AppointmentItem::create([
                    'appointment_id' => $appointment->id,
                    'service_id' => $srv->id,
                    'price' => $srv->price,
                    'duration_minutes' => $srv->duration_minutes,
                    'created_at' => now(),
                ]);
            }

            // Status history
            AppointmentStatusHistory::create([
                'appointment_id' => $appointment->id,
                'previous_status' => null,
                'new_status' => AppointmentStatus::draft->value,
                'changed_by_user_id' => $customer->id,
                'reason' => 'Online customer draft reservation created (15-min hold)',
                'created_at' => now(),
            ]);

            return $appointment->load(['service.category', 'barber.user', 'serviceZone']);
        }, 3);
    }

    /**
     * Transition appointment status with audit logging and cancellation email.
     */
    public function transitionStatus(Appointment $appointment, string $newStatus, User $actor, ?string $reason = null): Appointment
    {
        if ($newStatus === AppointmentStatus::no_show->value) {
            app(MarkNoShow::class)->execute($appointment, $actor, $reason, false);

            return $appointment->fresh();
        }

        $previousStatus = $appointment->status instanceof AppointmentStatus
            ? $appointment->status->value
            : (string) $appointment->status;

        // 1. Enforce State Machine allowed transitions
        if (! AppointmentStateMachine::isAllowed($previousStatus, $newStatus)) {
            throw BookingException::invalidTransition(
                "Cannot transition appointment status from '{$previousStatus}' to '{$newStatus}'.",
                [
                    'appointment_id' => $appointment->id,
                    'current_status' => $previousStatus,
                    'requested_status' => $newStatus,
                ]
            );
        }

        // 2. Enforce Role Permissions for transition
        $role = $actor->role instanceof UserRole ? $actor->role->value : (string) ($actor->role ?? 'customer');
        if (! AppointmentStateMachine::isRoleAllowed($previousStatus, $newStatus, $role)) {
            throw new AuthException(
                ErrorCode::AUTH_FORBIDDEN_ROLE,
                "Role '{$role}' is not authorized to transition appointment status from '{$previousStatus}' to '{$newStatus}'."
            );
        }

        $appointment->update([
            'status' => $newStatus,
            'cancellation_reason' => ($newStatus === 'cancelled') ? $reason : $appointment->cancellation_reason,
        ]);

        AppointmentStatusHistory::create([
            'appointment_id' => $appointment->id,
            'previous_status' => $previousStatus,
            'new_status' => $newStatus,
            'changed_by_user_id' => $actor->id,
            'reason' => $reason,
            'created_at' => now(),
        ]);

        // 3. Dispatch domain event
        AppointmentStatusChanged::dispatch(
            $appointment,
            $previousStatus,
            $newStatus,
            $actor,
            $reason
        );

        // Listeners (HandleAppointmentStatusChanged) handle notifications + emails

        return $appointment;
    }
}
