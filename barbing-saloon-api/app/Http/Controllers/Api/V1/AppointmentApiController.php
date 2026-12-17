<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Booking\Actions\CancelAppointment;
use App\Domain\Booking\Actions\CompleteAppointment;
use App\Domain\Booking\Actions\CreateBooking;
use App\Domain\Booking\Actions\CreateDraftBooking;
use App\Domain\Booking\Actions\CreateWalkInAppointment;
use App\Domain\Booking\Actions\DiscardDraftBooking;
use App\Domain\Booking\Actions\GetAppointments;
use App\Domain\Booking\Actions\MarkNoShow;
use App\Domain\Booking\Actions\ResumeDraftBooking;
use App\Domain\Booking\DataObjects\BookingData;
use App\Domain\Booking\Services\BookingService;
use App\Domain\Shared\Enums\AppointmentSource;
use App\Domain\Shared\Enums\AppointmentStatus;
use App\Domain\Shared\Enums\UserRole;
use App\Domain\Payment\Enums\AppointmentPaymentStatus;
use App\Http\Requests\Booking\CancelAppointmentRequest;
use App\Http\Requests\StoreAppointmentRequest;
use App\Http\Requests\StoreWalkInRequest;
use App\Http\Requests\UpdateAppointmentStatusRequest;
use App\Http\Resources\AppointmentResource;
use App\Http\Resources\RefundRequestResource;
use App\Http\Responses\ApiResponse;
use App\Models\Appointment;
use App\Models\Barber;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AppointmentApiController
{
    use AuthorizesRequests;

    public function __construct(
        protected CreateBooking $createBooking,
        protected CreateWalkInAppointment $createWalkIn,
        protected BookingService $bookingService
    ) {}

    public function index(Request $request, GetAppointments $action): JsonResponse
    {
        $source = $request->query('source');
        if ($source && in_array($source, ['web', 'app', 'walk_in'], true)) {
            $source = AppointmentSource::tryFrom($source);
        }

        $appointments = $action->execute(
            $request->user(),
            $request->query('status'),
            (int) $request->input('per_page', 15),
            $source
        );

        $items = AppointmentResource::collection($appointments->getCollection());

        return response()->json([
            'success' => true,
            'message' => 'Appointments retrieved successfully',
            'data' => $items,
            'items' => $items,
            'pagination' => [
                'current_page' => $appointments->currentPage(),
                'last_page' => $appointments->lastPage(),
                'per_page' => $appointments->perPage(),
                'total' => $appointments->total(),
            ],
        ], 200);
    }

    public function complete(Request $request, int $id, CompleteAppointment $action): JsonResponse
    {
        $appointment = Appointment::findOrFail($id);
        $this->authorize('complete', $appointment);

        $action->execute(
            $appointment,
            $request->user(),
            $request->input('verification_code'),
            $request->input('reason', 'Completed by barber')
        );

        return ApiResponse::success(new AppointmentResource($appointment->load(['service.category', 'barber.user', 'serviceZone'])), 'Appointment marked as completed.');
    }

    public function noShow(Request $request, int $id, MarkNoShow $action): JsonResponse
    {
        $appointment = Appointment::findOrFail($id);
        $this->authorize('markNoShow', $appointment);

        $reason = $request->input('reason', 'Marked no-show by barber');
        $forfeitDeposit = $request->has('forfeit_deposit') ? $request->boolean('forfeit_deposit') : null;
        $action->execute($appointment, $request->user(), $reason, false, $forfeitDeposit);

        return ApiResponse::success(
            new AppointmentResource($appointment->fresh(['service.category', 'barber.user', 'serviceZone', 'payment', 'noShowRecord'])),
            'Appointment marked as no-show.'
        );
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $appointment = Appointment::query()
            ->with(['service.category', 'barber.user', 'serviceZone'])
            ->findOrFail($id);

        $this->authorize('view', $appointment);

        return ApiResponse::success(new AppointmentResource($appointment), 'Appointment details retrieved');
    }

    public function store(StoreAppointmentRequest $request): JsonResponse
    {
        if ($blocked = $this->ensureVerifiedCustomerForBooking($request->user())) {
            return $blocked;
        }

        $sourceInput = $request->input('source');
        $source = match ($sourceInput) {
            'app' => AppointmentSource::app,
            'walk_in' => AppointmentSource::walk_in,
            'web' => AppointmentSource::web,
            default => ($request->header('X-Client-Type') === 'mobile' || $request->hasHeader('X-App-Version'))
                ? AppointmentSource::app
                : AppointmentSource::web,
        };

        $appointment = $this->createBooking->execute(
            $request->user(),
            BookingData::fromRequest($request),
            $source
        );

        return ApiResponse::success(new AppointmentResource($appointment), 'Appointment reserved successfully.', 201);
    }

    public function cancel(CancelAppointmentRequest $request, int $id, CancelAppointment $cancelAppointment): JsonResponse
    {
        $appointment = Appointment::findOrFail($id);
        $this->authorize('cancel', $appointment);

        $actor = $request->user();
        $actorRole = $actor->role instanceof UserRole ? $actor->role->value : (string) $actor->role;
        $isStaffActor = in_array($actorRole, [UserRole::barber->value, UserRole::admin->value, UserRole::super_admin->value], true)
            && (int) $appointment->customer_id !== (int) $actor->id;

        $reasonCategory = $request->validated('reason_category')
            ?: ($isStaffActor ? 'barber_cancelled' : 'changed_mind');
        if ($isStaffActor && $reasonCategory === 'changed_mind') {
            $reasonCategory = 'barber_cancelled';
        }

        $result = $cancelAppointment->execute(
            appointment: $appointment,
            actor: $actor,
            reason: (string) ($request->validated('reason') ?: ($isStaffActor ? 'Cancelled by barber/salon' : 'Customer requested cancellation')),
            reasonCategory: (string) $reasonCategory,
            requestCompassionate: (bool) $request->boolean('request_compassionate', false),
            evidence: $request->file('evidence'),
            payoutDetails: $request->only(['payout_bank_name', 'payout_bank_code', 'payout_account_number', 'payout_account_name']),
        );

        $payload = (new AppointmentResource($result->appointment))->resolve($request);
        $payload['refund_eligibility'] = $result->eligibility->toArray();
        $payload['refund_request'] = $result->refundRequest ? (new RefundRequestResource($result->refundRequest))->resolve($request) : null;

        return ApiResponse::success($payload, 'Appointment cancelled successfully.');
    }

    public function updateStatus(UpdateAppointmentStatusRequest $request, int $id, CancelAppointment $cancelAppointment): JsonResponse
    {
        $appointment = Appointment::findOrFail($id);
        $this->authorize('manageForBarber', $appointment);

        $reason = $request->reason ?? "Status updated to {$request->status}";

        if ($request->status === AppointmentStatus::cancelled->value) {
            $result = $cancelAppointment->execute(
                appointment: $appointment,
                actor: $request->user(),
                reason: $reason,
                reasonCategory: 'barber_cancelled',
            );

            $payload = (new AppointmentResource($result->appointment))->resolve($request);
            $payload['refund_eligibility'] = $result->eligibility->toArray();
            $payload['refund_request'] = $result->refundRequest ? (new RefundRequestResource($result->refundRequest))->resolve($request) : null;

            return ApiResponse::success($payload, 'Appointment cancelled and 100% refund triggered.');
        }

        $this->bookingService->transitionStatus($appointment, $request->status, $request->user(), $reason);
        $appointment->load(['service.category', 'barber.user', 'serviceZone']);

        return ApiResponse::success(new AppointmentResource($appointment), "Appointment status updated to {$request->status}.");
    }

    public function storeWalkIn(StoreWalkInRequest $request): JsonResponse
    {
        $actor = $request->user();
        $role = $actor->role instanceof UserRole ? $actor->role->value : (string) $actor->role;
        $barber = $actor->barber;

        if ($role === UserRole::barber->value && ! $barber) {
            abort(403);
        }

        $barberId = $barber->id ?? $request->barber_id;

        if (! $barberId) {
            throw ValidationException::withMessages([
                'barber_id' => ['A valid barber_id is required for walk-in appointments.'],
            ]);
        }

        $appointment = $this->createWalkIn->execute(
            $actor,
            Barber::findOrFail((int) $barberId),
            BookingData::fromRequest($request)
        );

        return ApiResponse::success(new AppointmentResource($appointment), 'Walk-in client booked successfully.', 201);
    }

    public function walkInNextTicket(Request $request): JsonResponse
    {
        $date = $request->filled('date')
            ? Carbon::parse((string) $request->query('date'))->toDateString()
            : Carbon::today()->toDateString();

        $baseQuery = Appointment::query()
            ->whereDate('appointment_date', $date)
            ->where('source', AppointmentSource::walk_in->value);

        if ($request->filled('barber_id')) {
            $baseQuery->where('barber_id', (int) $request->query('barber_id'));
        }

        $todayCount = (clone $baseQuery)->count();
        $maxSeq = (int) Appointment::withTrashed()
            ->whereDate('appointment_date', $date)
            ->where('source', AppointmentSource::walk_in->value)
            ->max('walk_in_sequence');
        $allCountForDate = (int) Appointment::withTrashed()
            ->whereDate('appointment_date', $date)
            ->where('source', AppointmentSource::walk_in->value)
            ->count();

        $nextSeq = max($maxSeq, $allCountForDate) + 1;
        $formattedCounter = sprintf('#%03d', $nextSeq);
        $nowTime = now()->format('H:i');

        $paidQuery = (clone $baseQuery)->where('payment_status', AppointmentPaymentStatus::paid->value);
        $paidCount = (clone $paidQuery)->count();
        $unpaidCount = max(0, $todayCount - $paidCount);
        $paidRevenue = (float) (clone $paidQuery)->sum('grand_total');

        return ApiResponse::success([
            'date' => $date,
            'daily_sequence' => $nextSeq,
            'formatted_counter' => $formattedCounter,
            'preview_label' => "CUS/WALK-IN/{$date}/{$nowTime} {$formattedCounter}",
            'today_count' => $todayCount,
            'today_paid_count' => $paidCount,
            'today_unpaid_count' => $unpaidCount,
            'today_paid_revenue' => $paidRevenue,
        ], 'Next daily walk-in ticket retrieved.');
    }

    public function approve(Request $request, int $id): JsonResponse
    {
        $appointment = Appointment::findOrFail($id);
        $this->authorize('manageForBarber', $appointment);

        $reason = $request->input('reason', 'Appointment approved');
        $this->bookingService->transitionStatus($appointment, AppointmentStatus::confirmed->value, $request->user(), $reason);

        return ApiResponse::success(new AppointmentResource($appointment->load(['service.category', 'barber.user', 'serviceZone'])), 'Appointment approved successfully.');
    }

    public function forceApprove(Request $request, int $id): JsonResponse
    {
        $appointment = Appointment::findOrFail($id);
        $this->authorize('manageForBarber', $appointment);

        $reason = $request->input('reason', 'Appointment force-approved');
        $this->bookingService->transitionStatus($appointment, AppointmentStatus::confirmed->value, $request->user(), $reason);

        return ApiResponse::success(new AppointmentResource($appointment->load(['service.category', 'barber.user', 'serviceZone'])), 'Appointment force-approved successfully.');
    }

    public function drafts(Request $request): JsonResponse
    {
        $user = $request->user();
        $drafts = Appointment::where('customer_id', $user->id)
            ->where('status', AppointmentStatus::draft->value)
            ->with(['service.category', 'barber.user', 'serviceZone'])
            ->orderByDesc('created_at')
            ->get();

        return ApiResponse::success(AppointmentResource::collection($drafts), 'Draft bookings retrieved successfully.');
    }

    public function storeDraft(StoreAppointmentRequest $request, CreateDraftBooking $action): JsonResponse
    {
        if ($blocked = $this->ensureVerifiedCustomerForBooking($request->user())) {
            return $blocked;
        }

        $sourceInput = $request->input('source');
        $source = match ($sourceInput) {
            'app' => AppointmentSource::app,
            'walk_in' => AppointmentSource::walk_in,
            'web' => AppointmentSource::web,
            default => ($request->header('X-Client-Type') === 'mobile' || $request->hasHeader('X-App-Version'))
                ? AppointmentSource::app
                : AppointmentSource::web,
        };

        $draft = $action->execute(
            $request->user(),
            BookingData::fromRequest($request),
            $source
        );

        return ApiResponse::success(new AppointmentResource($draft), 'Draft booking created with 15-minute slot hold.', 201);
    }

    public function resumeDraft(Request $request, int $id, ResumeDraftBooking $action): JsonResponse
    {
        if ($blocked = $this->ensureVerifiedCustomerForBooking($request->user())) {
            return $blocked;
        }

        $appointment = Appointment::with(['service.category', 'barber.user', 'serviceZone'])->findOrFail($id);
        $this->authorize('resume', $appointment);

        $resumed = $action->execute($appointment, $request->user());

        return ApiResponse::success(new AppointmentResource($resumed), 'Draft booking resumed. Slot hold renewed for 15 minutes.');
    }

    public function discardDraft(Request $request, int $id, DiscardDraftBooking $action): JsonResponse
    {
        $appointment = Appointment::findOrFail($id);
        $this->authorize('discard', $appointment);

        $reason = $request->input('reason', 'Discarded by customer');
        $discarded = $action->execute($appointment, $request->user(), $reason);

        return ApiResponse::success(new AppointmentResource($discarded), 'Draft booking discarded. Slot released immediately.');
    }

    private function ensureVerifiedCustomerForBooking(?User $user): ?JsonResponse
    {
        if (! $user) {
            return null;
        }

        $role = $user->role instanceof UserRole ? $user->role->value : (string) $user->role;
        if ($role === UserRole::customer->value && ! $user->hasVerifiedEmail()) {
            return ApiResponse::error(
                'Please verify your email address before booking an appointment.',
                ['email_verified' => false],
                403,
                'EMAIL_NOT_VERIFIED'
            );
        }

        return null;
    }
}
