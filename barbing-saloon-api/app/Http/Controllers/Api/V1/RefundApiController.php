<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Content\Actions\UpdateSettings;
use App\Domain\Notification\NotificationDispatcher;
use App\Domain\Payment\Actions\DecideRefundRequest;
use App\Domain\Payment\Actions\ProcessRefund;
use App\Domain\Payment\Actions\RequestRefund;
use App\Domain\Payment\Services\RefundPolicyEngine;
use App\Domain\Shared\Services\AuditLogger;
use App\Http\Requests\Payment\CompleteManualRefundRequest;
use App\Http\Requests\Payment\DecideRefundRequest as DecideRefundHttpRequest;
use App\Http\Requests\Payment\RequestRefundRequest;
use App\Http\Requests\Payment\UpdateRefundPolicyRequest;
use App\Http\Resources\RefundRequestResource;
use App\Http\Responses\ApiResponse;
use App\Models\Appointment;
use App\Models\RefundRequest;
use App\Support\Crypto\EncryptedFileVault;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RefundApiController
{
    use AuthorizesRequests;

    public function index(Request $request): JsonResponse
    {
        $query = RefundRequest::with(['appointment.service', 'appointment.barber.user', 'customer', 'payment', 'decider'])
            ->latest();

        if ($request->filled('status') && $request->string('status')->toString() !== 'all') {
            $query->where('status', $request->string('status')->toString());
        }
        if ($request->filled('type') && $request->string('type')->toString() !== 'all') {
            $query->where('type', $request->string('type')->toString());
        }

        $refunds = $query->paginate(min(50, max(10, (int) $request->integer('per_page', 20))));

        return ApiResponse::success([
            'items' => RefundRequestResource::collection($refunds->items()),
            'meta' => [
                'current_page' => $refunds->currentPage(),
                'last_page' => $refunds->lastPage(),
                'total' => $refunds->total(),
            ],
            'stats' => [
                'pending' => RefundRequest::where('status', 'pending')->count(),
                'processing' => RefundRequest::where('status', 'processing')->count(),
                'completed' => RefundRequest::where('status', 'completed')->count(),
                'rejected' => RefundRequest::where('status', 'rejected')->count(),
                'total_refunded_minor' => (int) RefundRequest::where('status', 'completed')->sum('refund_amount_minor'),
            ],
        ]);
    }

    public function myRefunds(Request $request): JsonResponse
    {
        $refunds = RefundRequest::with(['appointment.service', 'appointment.barber.user', 'payment', 'decider'])
            ->where('customer_id', $request->user()->id)
            ->latest()
            ->paginate(20);

        return ApiResponse::success([
            'items' => RefundRequestResource::collection($refunds->items()),
            'meta' => [
                'current_page' => $refunds->currentPage(),
                'last_page' => $refunds->lastPage(),
                'total' => $refunds->total(),
            ],
        ]);
    }

    public function show(int $id): JsonResponse
    {
        $refund = RefundRequest::with(['appointment.service', 'appointment.barber.user', 'customer', 'payment', 'decider'])->findOrFail($id);
        $this->authorize('view', $refund);

        return ApiResponse::success(new RefundRequestResource($refund));
    }

    public function eligibility(Request $request, int $id, RefundPolicyEngine $engine): JsonResponse
    {
        $appointment = Appointment::with('payment')->findOrFail($id);
        $this->authorize('view', $appointment);

        $reasonCategory = $request->string('reason_category', 'changed_mind')->toString();
        $isCompassionate = $request->boolean('compassionate', false);
        $eligibility = $engine->evaluate($appointment, $reasonCategory, $isCompassionate);

        return ApiResponse::success($eligibility->toArray());
    }

    public function store(RequestRefundRequest $request, RequestRefund $action): JsonResponse
    {
        $appointment = Appointment::with('payment')->findOrFail((int) $request->validated('appointment_id'));
        $this->authorize('cancel', $appointment);

        $refundRequest = $action->execute(
            appointment: $appointment,
            actor: $request->user(),
            reasonCategory: (string) $request->validated('reason_category'),
            reasonText: $request->validated('reason_text'),
            isCompassionate: (bool) $request->boolean('is_compassionate', false),
            evidence: $request->file('evidence'),
            payoutDetails: $request->only(['payout_bank_name', 'payout_bank_code', 'payout_account_number', 'payout_account_name']),
        );

        if (! $refundRequest) {
            throw ValidationException::withMessages([
                'appointment_id' => ['This appointment does not currently qualify for a refund request.'],
            ]);
        }

        return ApiResponse::success(
            new RefundRequestResource($refundRequest->load(['appointment.service', 'appointment.barber.user', 'customer', 'payment'])),
            'Refund request submitted successfully.',
            201
        );
    }

    public function decide(int $id, DecideRefundHttpRequest $request, DecideRefundRequest $action): JsonResponse
    {
        $refund = RefundRequest::findOrFail($id);
        $this->authorize('decide', $refund);

        $updated = $action->execute(
            refundRequest: $refund,
            admin: $request->user(),
            decision: (string) $request->validated('decision'),
            note: $request->validated('note'),
            overrideAmountMinor: $request->validated('refund_amount_minor') !== null ? (int) $request->validated('refund_amount_minor') : null,
        );

        return ApiResponse::success(new RefundRequestResource($updated), 'Refund decision recorded.');
    }

    public function completeManual(int $id, CompleteManualRefundRequest $request, ProcessRefund $action): JsonResponse
    {
        $refund = RefundRequest::findOrFail($id);
        $this->authorize('decide', $refund);

        $updated = $action->completeManual(
            refundRequest: $refund,
            actor: $request->user(),
            transferReference: $request->validated('transfer_reference'),
            note: $request->validated('note'),
        );

        return ApiResponse::success(new RefundRequestResource($updated), 'Manual refund marked as completed.');
    }

    public function policy(RefundPolicyEngine $engine): JsonResponse
    {
        return ApiResponse::success($engine->getPolicy());
    }

    public function updatePolicy(UpdateRefundPolicyRequest $request, UpdateSettings $updateSettings, RefundPolicyEngine $engine): JsonResponse
    {
        $validated = $request->validated();
        $payload = [];
        foreach ($validated as $key => $value) {
            $payload[] = [
                'key' => $key,
                'value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value,
                'group' => 'booking',
            ];
        }
        $updateSettings->execute(['settings' => $payload]);

        return ApiResponse::success($engine->getPolicy(), 'Refund policy settings updated.');
    }

    public function updatePayoutDetails(Request $request, int $id): JsonResponse
    {
        $refund = RefundRequest::findOrFail($id);
        $this->authorize('updatePayoutDetails', $refund);

        $validated = $request->validate([
            'payout_bank_name' => ['required', 'string', 'max:191'],
            'payout_bank_code' => ['nullable', 'string', 'max:32'],
            'payout_account_number' => ['required', 'regex:/^\d{10}$/'],
            'payout_account_name' => ['required', 'string', 'max:191'],
        ]);

        $refund->update($validated);

        AuditLogger::log('refund.payout_details_updated', 'refunds', $refund, [], [
            'payout_bank_name' => $validated['payout_bank_name'],
            'account_last4' => substr($validated['payout_account_number'], -4),
        ]);

        return ApiResponse::success(
            new RefundRequestResource($refund->fresh(['appointment.service', 'appointment.barber.user', 'payment', 'decider'])),
            'Refund payout bank details saved securely.'
        );
    }

    public function barberIndex(Request $request): JsonResponse
    {
        $barber = $request->user()->barber;
        if (! $barber) {
            return ApiResponse::error('Authenticated user is not an active barber.', [], 403, 'FORBIDDEN_ROLE');
        }

        $baseQuery = RefundRequest::query()->where(function ($q) use ($barber): void {
            $q->where('barber_id', $barber->id)
                ->orWhereHas('appointment', fn ($aq) => $aq->where('barber_id', $barber->id));
        });

        $query = (clone $baseQuery)
            ->with(['appointment.service', 'appointment.barber.user', 'customer', 'payment', 'decider'])
            ->latest();

        if ($request->filled('status') && $request->string('status')->toString() !== 'all') {
            $query->where('status', $request->string('status')->toString());
        }

        $refunds = $query->paginate(min(50, max(10, (int) $request->integer('per_page', 20))));

        return ApiResponse::success([
            'items' => RefundRequestResource::collection($refunds->items()),
            'meta' => [
                'current_page' => $refunds->currentPage(),
                'last_page' => $refunds->lastPage(),
                'total' => $refunds->total(),
            ],
            'stats' => [
                'pending_input' => (clone $baseQuery)->where('status', 'pending')->whereNull('barber_responded_at')->count(),
                'processing' => (clone $baseQuery)->where('status', 'processing')->count(),
                'completed' => (clone $baseQuery)->where('status', 'completed')->count(),
                'total_refunded_impact_minor' => (int) (clone $baseQuery)->where('status', 'completed')->sum('refund_amount_minor'),
            ],
        ]);
    }

    public function barberRespond(Request $request, int $id): JsonResponse
    {
        $refund = RefundRequest::with(['appointment.barber.user', 'barber'])->findOrFail($id);
        $this->authorize('respondAsBarber', $refund);

        $validated = $request->validate([
            'barber_note' => ['required', 'string', 'max:1000'],
            'barber_recommendation' => ['required', 'string', 'in:confirm_refund,dispute,neutral'],
        ]);

        $refund->update([
            'barber_id' => $refund->barber_id ?: $refund->appointment?->barber_id,
            'barber_note' => trim($validated['barber_note']),
            'barber_recommendation' => $validated['barber_recommendation'],
            'barber_responded_at' => now(),
        ]);

        AuditLogger::log('refund.barber_responded', 'refunds', $refund, [], [
            'barber_recommendation' => $validated['barber_recommendation'],
        ]);

        NotificationDispatcher::refundBarberResponded($refund->fresh(['appointment.barber.user', 'customer']));

        return ApiResponse::success(
            new RefundRequestResource($refund->fresh(['appointment.service', 'appointment.barber.user', 'customer', 'payment', 'decider'])),
            'Barber statement submitted to admin for final review.'
        );
    }

    public function evidence(int $id): StreamedResponse
    {
        $refund = RefundRequest::findOrFail($id);
        $this->authorize('viewEvidence', $refund);

        $path = $refund->supporting_evidence;
        if (! $path || ! Storage::disk('local')->exists($path)) {
            abort(404, 'Supporting evidence not found.');
        }

        $bytes = app(EncryptedFileVault::class)->readDecryptedBytes($path, 'local');
        $filename = basename($path);
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $mimeType = match ($ext) {
            'pdf' => 'application/pdf',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'application/octet-stream',
        };

        return response()->streamDownload(function () use ($bytes): void {
            echo $bytes;
        }, $filename, [
            'Content-Type' => $mimeType,
            'Content-Length' => (string) strlen($bytes),
            'Content-Disposition' => 'inline; filename="evidence-'.$filename.'"',
            'Cache-Control' => 'private, no-store, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
