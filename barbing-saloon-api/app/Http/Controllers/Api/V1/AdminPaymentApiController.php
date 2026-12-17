<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Payment\Actions\ProcessRefund;
use App\Domain\Payment\Actions\ReconcileGatewayRefund;
use App\Domain\Payment\Contracts\PaymentGateway;
use App\Domain\Payment\DataObjects\WebhookEvent as WebhookEventDto;
use App\Domain\Payment\Enums\AppointmentPaymentStatus;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Gateways\PaystackGateway;
use App\Domain\Payment\Services\PaymentConfirmer;
use App\Domain\Payment\Services\PaymentService;
use App\Domain\Payment\Services\PaymentStateMachine;
use App\Domain\Shared\Enums\AppointmentSource;
use App\Domain\Shared\Enums\AppointmentStatus;
use App\Domain\Shared\Services\AuditLogger;
use App\Events\PaymentConfirmed;
use App\Http\Resources\Api\V1\AdminPaymentResource;
use App\Http\Responses\ApiResponse;
use App\Models\Appointment;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\RefundRequest;
use App\Models\Setting;
use App\Models\WebhookEvent;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AdminPaymentApiController
{
    /** @var list<string> */
    private const DETAIL_RELATIONS = [
        'appointment.customer',
        'appointment.barber.user',
        'appointment.service',
        'appointment.latestRefundRequest',
        'appointment.noShowRecord',
        'customer',
        'verifiedBy',
    ];

    public function __construct(
        protected PaymentConfirmer $paymentConfirmer,
        protected PaymentStateMachine $stateMachine,
        protected PaymentGateway $gateway,
        protected ?PaymentService $paymentService = null
    ) {
        $this->paymentService = $paymentService ?? app(PaymentService::class);
    }

    public function overview(Request $request): JsonResponse
    {
        $dbStatus = 'disconnected';
        $dbLatencyMs = 0;
        try {
            $t0 = microtime(true);
            DB::selectOne('SELECT 1');
            $dbLatencyMs = max(1, (int) round((microtime(true) - $t0) * 1000));
            $dbStatus = 'connected';
        } catch (\Throwable) {
            $dbStatus = 'disconnected';
        }

        $paystackDiag = app(PaystackGateway::class)->connectionDiagnostics(
            liveProbe: $request->boolean('probe'),
            force: $request->boolean('force')
        );

        $paidStatuses = [
            PaymentStatus::successful->value,
            PaymentStatus::verified->value,
            PaymentStatus::partially_refunded->value,
            PaymentStatus::refunded->value,
        ];

        $grossCollectedMinor = 0;
        $gatewayFeesMinor = 0;
        $servicePrincipalMinor = 0;
        $refundedMinor = 0;
        $walkInMinor = 0;
        $onlineMinor = 0;

        Payment::query()
            ->with(['appointment:id,source,walk_in_sequence,grand_total,total_price,service_id', 'appointment.service:id,price'])
            ->whereIn('status', $paidStatuses)
            ->orderBy('id')
            ->chunkById(200, function ($chunk) use (
                &$grossCollectedMinor,
                &$gatewayFeesMinor,
                &$servicePrincipalMinor,
                &$refundedMinor,
                &$walkInMinor,
                &$onlineMinor
            ): void {
                foreach ($chunk as $payment) {
                    $servicePrice = (float) ($payment->appointment?->service?->price ?? $payment->appointment?->grand_total ?? 0);
                    $paidMinor = AdminPaymentResource::resolveMinorAmount($payment, $servicePrice);
                    $feeMinor = (int) ($payment->fees_minor ?? 0);
                    $principal = max(0, $paidMinor - $feeMinor);
                    $refunded = min($paidMinor, (int) ($payment->refunded_minor ?? 0));

                    $grossCollectedMinor += $paidMinor;
                    $gatewayFeesMinor += $feeMinor;
                    $servicePrincipalMinor += $principal;
                    $refundedMinor += $refunded;

                    $isWalkIn = $payment->appointment !== null && (
                        $payment->appointment->source === AppointmentSource::walk_in
                        || $payment->appointment->walk_in_sequence !== null
                    );

                    $netItemMinor = max(0, $principal - min($principal, $refunded));
                    if ($isWalkIn) {
                        $walkInMinor += $netItemMinor;
                    } else {
                        $onlineMinor += $netItemMinor;
                    }
                }
            });

        $completedRequestRefundsMinor = (int) RefundRequest::query()
            ->where('status', 'completed')
            ->sum('refund_amount_minor');
        $effectiveRefundedMinor = max($refundedMinor, $completedRequestRefundsMinor);
        $netSalonRevenueMinor = max(0, $servicePrincipalMinor - min($servicePrincipalMinor, $effectiveRefundedMinor));

        $pendingRefundMinor = (int) RefundRequest::query()
            ->whereIn('status', ['pending', 'approved', 'processing'])
            ->sum('refund_amount_minor');

        $awaitingVerification = Payment::query()
            ->whereIn('status', ['awaiting_verification', 'receipt_uploaded', 'under_review', 'awaiting_transfer'])
            ->count();

        $pendingGateway = Payment::query()
            ->whereIn('provider', ['paystack', 'stripe'])
            ->whereIn('status', ['initiated', 'pending'])
            ->count();

        $pendingRefunds = RefundRequest::query()->where('status', 'pending')->count();
        $processingManualRefunds = RefundRequest::query()
            ->whereIn('status', ['processing', 'approved'])
            ->where(function ($q) {
                $q->whereNull('gateway_status')->orWhere('gateway_status', 'not like', 'paystack_%');
            })
            ->count();
        $processingGatewayRefunds = RefundRequest::query()
            ->where('status', 'processing')
            ->where('gateway_status', 'like', 'paystack_%')
            ->count();

        $failedWebhooks = WebhookEvent::query()->where('status', 'failed')->count();
        $processedWebhooks24h = WebhookEvent::query()
            ->where('status', 'processed')
            ->where('received_at', '>=', now()->subDay())
            ->count();
        $lastWebhookAt = WebhookEvent::query()->max('received_at');

        $todayStr = Carbon::today()->toDateString();
        $unpaidWalkInsToday = Appointment::query()
            ->whereDate('appointment_date', $todayStr)
            ->where('source', AppointmentSource::walk_in->value)
            ->where('payment_status', AppointmentPaymentStatus::unpaid->value)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->count();

        $outcomeCounts = [
            'session_completed' => 0,
            'scheduled_clean' => 0,
            'has_issue' => 0,
            'refunded' => 0,
        ];

        Payment::query()
            ->with(['appointment.latestRefundRequest', 'appointment.noShowRecord', 'appointment.service'])
            ->orderBy('id')
            ->chunkById(200, function ($chunk) use (&$outcomeCounts): void {
                foreach ($chunk as $p) {
                    $state = AdminPaymentResource::resolveSessionOutcome($p)['session_state'];
                    if (isset($outcomeCounts[$state])) {
                        $outcomeCounts[$state]++;
                    }
                }
            });

        $autoConfirmManual = filter_var(
            Setting::getValue('payment_auto_confirm', '0'),
            FILTER_VALIDATE_BOOLEAN
        );

        return ApiResponse::success([
            'connections' => [
                'database' => [
                    'status' => $dbStatus,
                    'latency_ms' => $dbLatencyMs,
                ],
                'paystack' => $paystackDiag,
                'webhooks' => [
                    'failed_count' => $failedWebhooks,
                    'processed_24h' => $processedWebhooks24h,
                    'last_received_at' => $lastWebhookAt ? Carbon::parse((string) $lastWebhookAt)->toIso8601String() : null,
                ],
                'manual_transfer_auto_confirm' => $autoConfirmManual,
            ],
            'kpis' => [
                'gross_collected_minor' => $grossCollectedMinor,
                'gross_collected' => round($grossCollectedMinor / 100, 2),
                'gateway_fees_minor' => $gatewayFeesMinor,
                'gateway_fees' => round($gatewayFeesMinor / 100, 2),
                'service_principal_minor' => $servicePrincipalMinor,
                'service_principal' => round($servicePrincipalMinor / 100, 2),
                'total_refunded_minor' => $effectiveRefundedMinor,
                'total_refunded' => round($effectiveRefundedMinor / 100, 2),
                'pending_refund_minor' => $pendingRefundMinor,
                'pending_refund_amount' => round($pendingRefundMinor / 100, 2),
                'net_salon_revenue_minor' => $netSalonRevenueMinor,
                'net_salon_revenue' => round($netSalonRevenueMinor / 100, 2),
                'walk_in_revenue_minor' => $walkInMinor,
                'walk_in_revenue' => round($walkInMinor / 100, 2),
                'online_revenue_minor' => $onlineMinor,
                'online_revenue' => round($onlineMinor / 100, 2),
            ],
            'queues' => [
                'awaiting_verification' => $awaitingVerification,
                'pending_gateway' => $pendingGateway,
                'pending_refunds' => $pendingRefunds,
                'processing_manual_refunds' => $processingManualRefunds,
                'processing_gateway_refunds' => $processingGatewayRefunds,
                'failed_webhooks' => $failedWebhooks,
                'unpaid_walk_ins_today' => $unpaidWalkInsToday,
            ],
            'outcomes' => $outcomeCounts,
            'synced_at' => now()->toIso8601String(),
        ], 'Payments & refunds overview retrieved.');
    }

    public function index(Request $request): JsonResponse
    {
        $query = Payment::with(self::DETAIL_RELATIONS)->orderByDesc('created_at')->orderByDesc('id');

        if ($status = trim((string) $request->input('status', ''))) {
            $statusMap = [
                'awaiting_review' => ['awaiting_verification', 'receipt_uploaded', 'under_review', 'awaiting_transfer'],
                'successful_all' => ['successful', 'verified', 'partially_refunded'],
                'refunded_all' => ['refunded', 'partially_refunded'],
                'pending_gateway' => ['initiated', 'pending'],
                'failed_all' => ['failed', 'rejected', 'abandoned', 'expired'],
            ];

            if (isset($statusMap[$status])) {
                $query->whereIn('status', $statusMap[$status]);
            } else {
                $query->where('status', $status);
            }
        }

        if ($provider = trim((string) $request->input('provider', ''))) {
            $query->where('provider', $provider);
        }

        if ($source = trim((string) $request->input('source', ''))) {
            if ($source === 'walk_in') {
                $query->whereHas('appointment', fn ($q) => $q->where('source', AppointmentSource::walk_in->value));
            } elseif ($source === 'online') {
                $query->whereHas('appointment', fn ($q) => $q->where('source', '!=', AppointmentSource::walk_in->value));
            }
        }

        if ($dateFrom = $request->input('date_from')) {
            $query->whereDate('created_at', '>=', (string) $dateFrom);
        }

        if ($dateTo = $request->input('date_to')) {
            $query->whereDate('created_at', '<=', (string) $dateTo);
        }

        if ($outcome = trim((string) $request->input('outcome', ''))) {
            $todayDate = Carbon::today()->toDateString();
            if ($outcome === 'refunded') {
                $query->where('status', PaymentStatus::refunded->value);
            } elseif ($outcome === 'has_issue') {
                $query->where('status', '!=', PaymentStatus::refunded->value)
                    ->where(function ($oq) use ($todayDate) {
                        $oq->whereIn('status', [
                            'failed', 'rejected', 'abandoned', 'expired',
                            'partially_refunded', 'awaiting_verification',
                            'receipt_uploaded', 'under_review', 'awaiting_transfer',
                        ])
                            ->orWhere(fn ($fq) => $fq->whereNotNull('flagged_reason')->where('flagged_reason', '!=', ''))
                            ->orWhereHas('appointment', function ($aq) use ($todayDate) {
                                $aq->whereIn('status', ['no_show', 'cancelled'])
                                    ->orWhereNotNull('no_show_marked_at')
                                    ->orWhereHas('noShowRecord')
                                    ->orWhereHas('refundRequests', fn ($rq) => $rq->whereIn('status', ['pending', 'approved', 'processing', 'failed']))
                                    ->orWhere(function ($overdue) use ($todayDate) {
                                        $overdue->whereDate('appointment_date', '<', $todayDate)
                                            ->whereIn('status', ['pending', 'confirmed']);
                                    });
                            });
                    });
            } elseif ($outcome === 'session_completed') {
                $query->whereIn('status', ['successful', 'verified'])
                    ->where(fn ($fq) => $fq->whereNull('flagged_reason')->orWhere('flagged_reason', ''))
                    ->whereHas('appointment', function ($aq) {
                        $aq->where('status', AppointmentStatus::completed->value)
                            ->whereNull('no_show_marked_at')
                            ->whereDoesntHave('noShowRecord')
                            ->whereDoesntHave('refundRequests', fn ($rq) => $rq->whereIn('status', ['pending', 'approved', 'processing', 'failed']));
                    });
            } elseif ($outcome === 'scheduled_clean') {
                $query->whereIn('status', ['successful', 'verified'])
                    ->where(fn ($fq) => $fq->whereNull('flagged_reason')->orWhere('flagged_reason', ''))
                    ->whereHas('appointment', function ($aq) use ($todayDate) {
                        $aq->whereIn('status', ['confirmed', 'in_progress', 'checked_in'])
                            ->whereDate('appointment_date', '>=', $todayDate)
                            ->whereNull('no_show_marked_at')
                            ->whereDoesntHave('noShowRecord')
                            ->whereDoesntHave('refundRequests', fn ($rq) => $rq->whereIn('status', ['pending', 'approved', 'processing', 'failed']));
                    });
            }
        }

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                    ->orWhere('transaction_ref', 'like', "%{$search}%")
                    ->orWhere('gateway_reference', 'like', "%{$search}%")
                    ->orWhere('customer_email', 'like', "%{$search}%")
                    ->orWhereHas('appointment', function ($aq) use ($search) {
                        $aq->where('booking_reference', 'like', "%{$search}%")
                            ->orWhere('client_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $perPage = min(max((int) $request->input('per_page', 20), 1), 100);
        $payments = $query->paginate($perPage);
        $payments->through(fn (Payment $payment) => (new AdminPaymentResource($payment))->resolve());

        return ApiResponse::success($payments, 'Payments retrieved successfully.');
    }

    public function show(int $id): JsonResponse
    {
        $payment = Payment::with(array_merge(self::DETAIL_RELATIONS, ['transactions']))->findOrFail($id);

        return ApiResponse::success(new AdminPaymentResource($payment), 'Payment details retrieved.');
    }

    public function reverify(Request $request, int $id): JsonResponse
    {
        $payment = Payment::with(self::DETAIL_RELATIONS)->findOrFail($id);
        $provider = strtolower((string) ($payment->provider ?: $payment->payment_method ?: 'paystack'));

        if (in_array($provider, ['venue', 'manual_transfer'], true)) {
            return ApiResponse::error(
                'Manual transfer and desk payments are verified by staff rather than the online gateway.',
                [],
                422,
                'GATEWAY_NOT_APPLICABLE'
            );
        }

        $reference = $payment->reference ?: $payment->transaction_ref ?: $payment->gateway_reference;
        if (! $reference) {
            return ApiResponse::error('Payment has no valid reference to re-verify.', [], 422, 'PAYMENT_NO_REFERENCE');
        }

        try {
            $gateway = $this->paymentService->resolveGateway($provider);
            $result = $gateway->verify($reference);

            if ($result->isSuccessful()) {
                $this->paymentConfirmer->confirm($reference, 'admin_reverify', $result->raw_payload);
            } elseif ($result->isFailed()) {
                $payment->update([
                    'status' => PaymentStatus::failed->value,
                    'failure_reason' => (string) ($result->raw_payload['gateway_response'] ?? $result->error_message ?? 'Verification failed'),
                    'gateway_response' => (string) ($result->raw_payload['gateway_response'] ?? 'Verification failed'),
                ]);
            } else {
                // Keep pending/initiated when gateway checkout is still open
                $payment->update([
                    'gateway_response' => (string) ($result->raw_payload['gateway_response'] ?? 'Awaiting gateway completion'),
                ]);
            }

            AuditLogger::log('payment.reverified', 'payments', $payment, [], [
                'reference' => $reference,
                'gateway_status' => $result->status,
            ]);
        } catch (\Throwable $e) {
            Log::error("Admin reverify error for payment [{$id}]: {$e->getMessage()}");

            return ApiResponse::error('Gateway verification failed: '.$e->getMessage(), [], 502, 'GATEWAY_ERROR');
        }

        return ApiResponse::success(
            new AdminPaymentResource($payment->fresh(self::DETAIL_RELATIONS)),
            'Payment synchronized with gateway.'
        );
    }

    public function reconcileGateway(Request $request): JsonResponse
    {
        $checkedPayments = 0;
        $confirmedPayments = 0;
        $failedPayments = 0;

        $pendingPayments = Payment::query()
            ->whereIn('provider', ['paystack'])
            ->whereIn('status', ['initiated', 'pending'])
            ->where('created_at', '>=', now()->subDays(7))
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        foreach ($pendingPayments as $payment) {
            $ref = $payment->reference ?: $payment->transaction_ref ?: $payment->gateway_reference;
            if (! $ref) {
                continue;
            }
            $checkedPayments++;
            try {
                $gateway = $this->paymentService->resolveGateway($payment->provider ?: 'paystack');
                $result = $gateway->verify($ref);
                if ($result->isSuccessful()) {
                    $this->paymentConfirmer->confirm($ref, 'admin_batch_reconcile', $result->raw_payload);
                    $confirmedPayments++;
                } elseif ($result->isFailed()) {
                    $payment->update([
                        'status' => PaymentStatus::failed->value,
                        'failure_reason' => (string) ($result->raw_payload['gateway_response'] ?? 'Transaction failed or abandoned'),
                        'gateway_response' => (string) ($result->raw_payload['gateway_response'] ?? 'Transaction failed or abandoned'),
                    ]);
                    $failedPayments++;
                }
            } catch (\Throwable $e) {
                Log::warning("Batch payment reconcile skipped for [{$ref}]: {$e->getMessage()}");
            }
        }

        $checkedRefunds = 0;
        $completedRefunds = 0;
        $failedRefunds = 0;

        $paystack = app(PaystackGateway::class);
        $reconciler = app(ReconcileGatewayRefund::class);

        $pendingRefunds = RefundRequest::query()
            ->with('payment')
            ->where('status', 'processing')
            ->whereNotNull('gateway_refund_ref')
            ->where('gateway_status', 'like', 'paystack_%')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        foreach ($pendingRefunds as $refundRequest) {
            $checkedRefunds++;
            try {
                $result = $paystack->verifyRefund((string) $refundRequest->gateway_refund_ref);
                if ($result->isSuccessful() || $result->isFailed()) {
                    $eventType = $result->isSuccessful() ? 'refund.processed' : 'refund.failed';
                    $reconciled = $reconciler->execute(new WebhookEventDto(
                        event_type: $eventType,
                        reference: $result->reference,
                        gateway_event_id: (string) ($result->gateway_event_id ?: $refundRequest->gateway_refund_ref),
                        amount_kobo: $result->amount_kobo,
                        status: $result->status,
                        gateway: 'paystack',
                        raw_payload: ['event' => $eventType, 'data' => $result->raw_payload],
                    ));
                    if ($reconciled?->status === 'completed') {
                        $completedRefunds++;
                    } elseif ($reconciled?->status === 'failed') {
                        $failedRefunds++;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning("Batch refund reconcile skipped for [{$refundRequest->id}]: {$e->getMessage()}");
            }
        }

        AuditLogger::log('payment.gateway_reconciled', 'payments', null, [], [
            'checked_payments' => $checkedPayments,
            'confirmed_payments' => $confirmedPayments,
            'failed_payments' => $failedPayments,
            'checked_refunds' => $checkedRefunds,
            'completed_refunds' => $completedRefunds,
            'failed_refunds' => $failedRefunds,
        ]);

        return ApiResponse::success([
            'checked_payments' => $checkedPayments,
            'confirmed_payments' => $confirmedPayments,
            'failed_payments' => $failedPayments,
            'checked_refunds' => $checkedRefunds,
            'completed_refunds' => $completedRefunds,
            'failed_refunds' => $failedRefunds,
            'synced_at' => now()->toIso8601String(),
        ], 'Live gateway reconciliation completed.');
    }

    public function refund(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'amount_minor' => 'nullable|integer|min:1',
            'reason' => 'nullable|string|max:500',
            'payout_bank_name' => 'nullable|string|max:120',
            'payout_account_number' => 'nullable|string|max:20',
            'payout_account_name' => 'nullable|string|max:120',
        ]);

        $payment = Payment::with(['appointment.noShowRecord', 'appointment.latestRefundRequest', 'appointment.service'])->findOrFail($id);
        $user = $request->user();

        $statusEnum = $payment->status instanceof PaymentStatus
            ? $payment->status
            : PaymentStatus::tryFrom((string) $payment->status);

        if ($statusEnum === PaymentStatus::refunded) {
            return ApiResponse::error('This payment has already been fully refunded.', [], 422, 'PAYMENT_ALREADY_REFUNDED');
        }

        if (! $statusEnum?->isSuccess()) {
            return ApiResponse::error('Only successful payments can be refunded.', [], 422, 'PAYMENT_NOT_REFUNDABLE');
        }

        if (! $payment->appointment) {
            return ApiResponse::error('Payment is missing a linked appointment record.', [], 422, 'NO_APPOINTMENT');
        }

        $outcome = AdminPaymentResource::resolveSessionOutcome($payment);
        if ($outcome['session_state'] === 'session_completed') {
            return ApiResponse::error(
                'Completed sessions without a recorded issue or refund request cannot be refunded directly.',
                ['session_state' => 'session_completed'],
                422,
                'SESSION_COMPLETED_NO_ISSUE'
            );
        }

        $totalPaidMinor = AdminPaymentResource::resolveMinorAmount($payment);
        $feesMinor = (int) ($payment->fees_minor ?? 0);
        $servicePrincipalMinor = max(0, $totalPaidMinor - $feesMinor);
        $alreadyRefundedMinor = (int) ($payment->refunded_minor ?? 0);
        $remainingRefundableMinor = max(0, $totalPaidMinor - $alreadyRefundedMinor);

        $defaultRefundMinor = $servicePrincipalMinor > 0
            ? max(0, $servicePrincipalMinor - $alreadyRefundedMinor)
            : $remainingRefundableMinor;

        $refundAmountMinor = (int) ($validated['amount_minor'] ?? $defaultRefundMinor);
        if ($refundAmountMinor <= 0 || $refundAmountMinor > $remainingRefundableMinor) {
            return ApiResponse::error(
                'Refund amount exceeds the remaining refundable balance for this payment.',
                ['remaining_refundable_minor' => $remainingRefundableMinor],
                422,
                'INVALID_REFUND_AMOUNT'
            );
        }

        $reason = trim((string) ($validated['reason'] ?? 'Customer refund requested by admin'));

        /** @var RefundRequest $refundRequest */
        $refundRequest = DB::transaction(function () use ($payment, $user, $refundAmountMinor, $totalPaidMinor, $servicePrincipalMinor, $feesMinor, $reason, $validated): RefundRequest {
            $existing = RefundRequest::query()
                ->where('appointment_id', $payment->appointment_id)
                ->whereIn('status', ['pending', 'approved', 'failed', 'processing'])
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            $percentage = $servicePrincipalMinor > 0
                ? (int) min(100, round(($refundAmountMinor / $servicePrincipalMinor) * 100))
                : 100;

            if ($existing) {
                if ($existing->status === 'processing') {
                    return $existing;
                }

                $existing->update([
                    'payment_id' => $payment->id,
                    'refund_amount_minor' => $refundAmountMinor,
                    'original_amount_minor' => $servicePrincipalMinor ?: $totalPaidMinor,
                    'gateway_fee_minor' => $feesMinor,
                    'refund_percentage' => $percentage,
                    'status' => 'approved',
                    'decided_by' => $user->id,
                    'decided_at' => now(),
                    'decision_note' => $reason,
                    'payout_bank_name' => $validated['payout_bank_name'] ?? $existing->payout_bank_name,
                    'payout_account_number' => $validated['payout_account_number'] ?? $existing->payout_account_number,
                    'payout_account_name' => $validated['payout_account_name'] ?? $existing->payout_account_name,
                ]);

                return $existing->fresh();
            }

            return RefundRequest::create([
                'appointment_id' => $payment->appointment_id,
                'payment_id' => $payment->id,
                'customer_id' => (int) ($payment->customer_id ?: $user->id),
                'barber_id' => $payment->appointment?->barber_id,
                'type' => 'standard',
                'reason_category' => 'other',
                'reason_text' => $reason,
                'refund_amount_minor' => $refundAmountMinor,
                'original_amount_minor' => $servicePrincipalMinor ?: $totalPaidMinor,
                'gateway_fee_minor' => $feesMinor,
                'refund_percentage' => $percentage,
                'status' => 'approved',
                'decided_by' => $user->id,
                'decided_at' => now(),
                'decision_note' => $reason,
                'payout_bank_name' => $validated['payout_bank_name'] ?? null,
                'payout_account_number' => $validated['payout_account_number'] ?? null,
                'payout_account_name' => $validated['payout_account_name'] ?? null,
            ]);
        }, 3);

        $processed = app(ProcessRefund::class)->execute($refundRequest, $user);

        if ($processed->status === 'failed') {
            return ApiResponse::error(
                $processed->decision_note ?: 'Gateway refund rejected by provider.',
                ['provider' => $payment->provider, 'amount_minor' => $refundAmountMinor],
                502,
                'PAYMENT_PROVIDER_REJECTED'
            );
        }

        $freshPayment = $payment->fresh(self::DETAIL_RELATIONS);

        return ApiResponse::success(
            new AdminPaymentResource($freshPayment),
            $processed->status === 'completed'
                ? 'Payment refund completed and synced across ledger.'
                : 'Refund initiated and queued for settlement.'
        );
    }

    public function webhookEvents(Request $request): JsonResponse
    {
        $query = WebhookEvent::orderByDesc('received_at')->orderByDesc('id');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $perPage = min(max((int) $request->input('per_page', 25), 1), 100);
        $events = $query->paginate($perPage);

        return ApiResponse::success($events, 'Webhook events retrieved.');
    }

    public function replayWebhookEvent(Request $request, int $id): JsonResponse
    {
        $event = WebhookEvent::findOrFail($id);

        try {
            $payload = is_array($event->payload) ? $event->payload : [];
            $data = $payload['data'] ?? $payload;
            $eventType = strtolower((string) $event->event);
            $reference = (string) ($data['reference'] ?? $data['transaction_reference'] ?? ($data['transaction']['reference'] ?? ''));

            if (str_starts_with($eventType, 'refund.')) {
                $status = match ($eventType) {
                    'refund.processed' => 'success',
                    'refund.failed', 'refund.needs-attention' => 'failed',
                    default => 'pending',
                };
                app(ReconcileGatewayRefund::class)->execute(new WebhookEventDto(
                    event_type: $eventType,
                    reference: $reference,
                    gateway_event_id: (string) ($data['id'] ?? ''),
                    amount_kobo: (int) ($data['amount'] ?? 0),
                    status: $status,
                    gateway: $event->provider ?: 'paystack',
                    raw_payload: $payload,
                ));
            } else {
                if (! $reference) {
                    return ApiResponse::error('Webhook payload has no reference to replay.', [], 422, 'INVALID_PAYLOAD');
                }
                if ($eventType === 'charge.success' || ($data['status'] ?? '') === 'success') {
                    $this->paymentConfirmer->confirm($reference, 'admin_replay', $data);
                }
            }

            $event->markProcessed();
            AuditLogger::log('webhook.replayed', 'payments', $event, [], ['event' => $event->event, 'reference' => $reference]);
        } catch (\Throwable $e) {
            $event->markFailed($e->getMessage());

            return ApiResponse::error('Webhook replay failed: '.$e->getMessage(), [], 500, 'REPLAY_FAILED');
        }

        return ApiResponse::success($event->fresh(), 'Webhook event replayed successfully.');
    }

    public function verifyPayment(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        /** @var array{payment: Payment, appointment: Appointment|null, was_already_successful: bool} $txResult */
        $txResult = DB::transaction(function () use ($id, $user) {
            $payment = Payment::with(['appointment'])->lockForUpdate()->findOrFail($id);

            $statusEnum = $payment->status instanceof PaymentStatus
                ? $payment->status
                : PaymentStatus::tryFrom((string) $payment->status);
            $wasAlreadySuccessful = $statusEnum?->isSuccess() ?? false;

            if ($wasAlreadySuccessful) {
                return [
                    'payment' => $payment,
                    'appointment' => $payment->appointment,
                    'was_already_successful' => true,
                ];
            }

            $amountMinor = AdminPaymentResource::resolveMinorAmount($payment);
            $amountNaira = (int) round($amountMinor / 100);

            $payment->update([
                'status' => PaymentStatus::successful->value,
                'amount' => $amountNaira,
                'amount_minor' => $amountMinor,
                'verified_at' => now(),
                'verified_by_user_id' => $user?->id,
                'gateway_response' => 'Payment manually verified and approved by admin',
            ]);

            if ($payment->appointment) {
                $lockedAppointment = Appointment::whereKey($payment->appointment->id)->lockForUpdate()->first();
                if ($lockedAppointment) {
                    $currStatus = $lockedAppointment->status instanceof AppointmentStatus
                        ? $lockedAppointment->status->value
                        : (string) $lockedAppointment->status;
                    $nextStatus = in_array($currStatus, ['in_progress', 'completed', 'checked_in'], true)
                        ? $currStatus
                        : AppointmentStatus::confirmed->value;

                    $lockedAppointment->update([
                        'status' => $nextStatus,
                        'payment_status' => AppointmentPaymentStatus::paid,
                        'deposit_paid' => true,
                        'amount_due_minor' => 0,
                    ]);
                }
            }

            PaymentTransaction::firstOrCreate(
                ['payment_id' => $payment->id, 'gateway_event_id' => 'admin_verify_'.$payment->id],
                [
                    'transaction_type' => 'verification',
                    'gateway' => $payment->provider ?: 'manual_transfer',
                    'amount' => $amountNaira,
                    'amount_minor' => $amountMinor,
                    'raw_payload' => ['verified_by' => $user?->id, 'action' => 'admin_manual_verification'],
                    'status' => 'successful',
                    'created_at' => now(),
                ]
            );

            AuditLogger::log('payment.verified', 'payments', $payment, [], [
                'status' => 'successful',
                'appointment_id' => $payment->appointment_id,
            ]);

            return [
                'payment' => $payment->fresh(),
                'appointment' => $payment->appointment?->fresh(),
                'was_already_successful' => false,
            ];
        }, 3);

        $payment = $txResult['payment'];
        $appointment = $txResult['appointment'];

        if (! $txResult['was_already_successful'] && $appointment) {
            try {
                PaymentConfirmed::dispatch($payment, $appointment);
            } catch (\Throwable $e) {
                Log::warning('Could not dispatch PaymentConfirmed for admin verification: '.$e->getMessage());
            }
        }

        return ApiResponse::success(
            new AdminPaymentResource($payment->load(self::DETAIL_RELATIONS)),
            $txResult['was_already_successful'] ? 'Payment already verified.' : 'Payment verified successfully.'
        );
    }

    public function reassignBarber(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'barber_id' => 'required|integer|exists:barbers,id',
        ]);

        $payment = Payment::with(['appointment.barber'])->findOrFail($id);

        if (! $payment->appointment) {
            return ApiResponse::error('This payment is not linked to any appointment.', [], 422, 'NO_APPOINTMENT');
        }

        $oldBarberId = $payment->appointment->barber_id;
        $newBarberId = (int) $validated['barber_id'];

        $payment->appointment->update([
            'barber_id' => $newBarberId,
        ]);

        AuditLogger::log(
            'appointment.barber_reassigned',
            'appointments',
            $payment->appointment,
            ['barber_id' => $oldBarberId],
            ['barber_id' => $newBarberId, 'payment_id' => $payment->id]
        );

        return ApiResponse::success(
            new AdminPaymentResource($payment->fresh(self::DETAIL_RELATIONS)),
            'Barber reassigned successfully.'
        );
    }

    public function rejectPayment(Request $request, int $id): JsonResponse
    {
        $payment = Payment::with(['appointment'])->findOrFail($id);
        $reason = trim((string) $request->input('reason', 'Verification rejected by administrator'));

        DB::transaction(function () use ($payment, $reason): void {
            $payment->update([
                'status' => PaymentStatus::failed->value,
                'failure_reason' => $reason,
                'gateway_response' => 'Payment rejected by admin: '.$reason,
            ]);

            if ($payment->appointment) {
                $payment->appointment->update([
                    'payment_status' => AppointmentPaymentStatus::unpaid,
                    'deposit_paid' => false,
                ]);
            }

            AuditLogger::log('payment.rejected', 'payments', $payment, [], [
                'status' => 'failed',
                'reason' => $reason,
            ]);
        });

        return ApiResponse::success(
            new AdminPaymentResource($payment->fresh(self::DETAIL_RELATIONS)),
            'Payment rejected.'
        );
    }
}
