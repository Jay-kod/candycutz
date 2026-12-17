<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Shared\Enums\AppointmentSource;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Normalized Financial & Payment Ledger Resource for Admin / SuperAdmin Command Center.
 *
 * @mixin Payment
 */
class AdminPaymentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $appointment = $this->relationLoaded('appointment') ? $this->appointment : null;
        $service = $appointment && $appointment->relationLoaded('service') ? $appointment->service : null;
        $barber = $appointment && $appointment->relationLoaded('barber') ? $appointment->barber : null;
        $barberUser = $barber && $barber->relationLoaded('user') ? $barber->user : null;
        $customer = $this->relationLoaded('customer') ? $this->customer : ($appointment && $appointment->relationLoaded('customer') ? $appointment->customer : null);
        $verifiedBy = $this->relationLoaded('verifiedBy') ? $this->verifiedBy : null;
        $latestRefund = $appointment && $appointment->relationLoaded('latestRefundRequest') ? $appointment->latestRefundRequest : null;

        $statusEnum = $this->status instanceof PaymentStatus
            ? $this->status
            : PaymentStatus::tryFrom((string) $this->status);
        $statusVal = $statusEnum?->value ?? (string) $this->status;

        $servicePriceNaira = (float) ($service?->price ?? $appointment?->grand_total ?? $appointment?->total_price ?? 0);
        $totalPaidMinor = self::resolveMinorAmount($this->resource, $servicePriceNaira);
        $gatewayFeeMinor = (int) ($this->fees_minor ?? 0);
        $servicePrincipalMinor = max(0, $totalPaidMinor - $gatewayFeeMinor);
        $refundedMinor = (int) ($this->refunded_minor ?? 0);
        $netAmountMinor = max(0, $servicePrincipalMinor - min($servicePrincipalMinor, $refundedMinor));

        $provider = strtolower((string) ($this->provider ?: $this->payment_method ?: 'paystack'));
        $isWalkIn = $appointment !== null && (
            $appointment->source === AppointmentSource::walk_in
            || (is_string($appointment->source) && $appointment->source === 'walk_in')
            || $appointment->walk_in_sequence !== null
        );

        $syncState = match (true) {
            in_array($statusVal, ['refunded', 'partially_refunded'], true) => $statusVal,
            in_array($statusVal, ['successful', 'verified'], true) && in_array($provider, ['paystack', 'stripe'], true) => 'verified_gateway',
            in_array($statusVal, ['successful', 'verified'], true) && $provider === 'venue' => 'verified_venue',
            in_array($statusVal, ['successful', 'verified'], true) => 'verified_manual',
            in_array($statusVal, ['awaiting_verification', 'receipt_uploaded', 'under_review', 'awaiting_transfer'], true) => 'awaiting_review',
            in_array($statusVal, ['initiated', 'pending'], true) && in_array($provider, ['paystack', 'stripe'], true) => 'pending_gateway',
            in_array($statusVal, ['failed', 'rejected', 'abandoned', 'expired'], true) => 'failed',
            default => 'pending_desk',
        };

        $seq = $appointment?->walk_in_sequence ? (int) $appointment->walk_in_sequence : null;
        $walkInCounter = $seq ? sprintf('#%03d', $seq) : null;
        $outcome = self::resolveSessionOutcome($this->resource);

        return [
            'id' => $this->id,
            'appointment_id' => $this->appointment_id,
            'customer_id' => $this->customer_id,
            'reference' => $this->reference ?: $this->transaction_ref,
            'transaction_ref' => $this->transaction_ref ?: $this->reference,
            'gateway_reference' => $this->gateway_reference,
            'provider' => $provider,
            'channel' => $this->channel ?: $this->payment_method ?: $provider,
            'payment_method' => $this->payment_method ?: $this->channel ?: $provider,
            'currency' => $this->currency ?: 'NGN',
            'service_amount_minor' => $servicePrincipalMinor,
            'service_amount' => round($servicePrincipalMinor / 100, 2),
            'gateway_fee_minor' => $gatewayFeeMinor,
            'gateway_fee' => round($gatewayFeeMinor / 100, 2),
            'total_paid_minor' => $totalPaidMinor,
            'amount_minor' => $totalPaidMinor,
            'total_paid' => round($totalPaidMinor / 100, 2),
            'amount' => round($totalPaidMinor / 100, 2),
            'refunded_minor' => $refundedMinor,
            'refunded_amount' => round($refundedMinor / 100, 2),
            'net_amount_minor' => $netAmountMinor,
            'net_amount' => round($netAmountMinor / 100, 2),
            'status' => $statusVal,
            'gateway_sync_state' => $syncState,
            'session_state' => $outcome['session_state'],
            'session_label' => $outcome['session_label'],
            'has_issue' => $outcome['has_issue'],
            'issue_type' => $outcome['issue_type'],
            'issue_detail' => $outcome['issue_detail'],
            'can_refund' => $outcome['can_refund'],
            'gateway_response' => $this->gateway_response,
            'failure_reason' => $this->failure_reason ?: $this->error_message,
            'flagged_reason' => $this->flagged_reason,
            'has_receipt' => ! empty($this->receipt_url),
            'receipt_url' => ! empty($this->receipt_url) && $this->appointment_id
                ? url("/api/v1/payments/appointments/{$this->appointment_id}/receipt")
                : null,
            'receipt_uploaded_at' => $this->receipt_uploaded_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'verified_at' => $this->verified_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'is_walk_in' => $isWalkIn,
            'walk_in_sequence' => $seq,
            'walk_in_counter' => $walkInCounter,
            'verified_by' => $verifiedBy ? [
                'id' => $verifiedBy->id,
                'name' => $verifiedBy->name,
            ] : null,
            'customer' => [
                'id' => $customer?->id,
                'name' => $customer?->name ?: ($appointment?->client_name ?: 'Walk-In Guest'),
                'email' => $customer?->email ?: ($this->customer_email ?: $appointment?->client_email),
                'phone' => $customer?->phone ?: $appointment?->client_phone,
            ],
            'appointment' => $appointment ? [
                'id' => $appointment->id,
                'booking_reference' => $appointment->booking_reference ?: "CC-{$appointment->id}",
                'status' => $appointment->status instanceof \BackedEnum ? $appointment->status->value : (string) $appointment->status,
                'payment_status' => $appointment->payment_status instanceof \BackedEnum ? $appointment->payment_status->value : (string) ($appointment->payment_status ?? 'unpaid'),
                'appointment_date' => $appointment->appointment_date?->format('Y-m-d'),
                'appointment_time' => $appointment->appointment_time ? substr((string) $appointment->appointment_time, 0, 5) : null,
                'source' => $appointment->source instanceof \BackedEnum ? $appointment->source->value : (string) ($appointment->source ?? 'web'),
                'walk_in_sequence' => $seq,
                'walk_in_counter' => $walkInCounter,
                'client_name' => $appointment->client_name ?: ($customer?->name ?? 'Walk-In Guest'),
                'client_phone' => $appointment->client_phone ?: $customer?->phone,
                'service' => $service ? [
                    'id' => $service->id,
                    'name' => $service->name,
                    'price' => (float) $service->price,
                ] : null,
                'barber' => $barber ? [
                    'id' => $barber->id,
                    'name' => $barberUser?->name ?? 'Master Barber',
                ] : null,
            ] : null,
            'latest_refund' => $latestRefund ? [
                'id' => $latestRefund->id,
                'status' => $latestRefund->status,
                'refund_amount_minor' => (int) $latestRefund->refund_amount_minor,
                'refund_amount' => round($latestRefund->refund_amount_minor / 100, 2),
                'gateway_status' => $latestRefund->gateway_status,
                'gateway_refund_ref' => $latestRefund->gateway_refund_ref,
                'payout_bank_name' => $latestRefund->payout_bank_name,
                'has_payout_details' => ! empty($latestRefund->payout_account_number) && ! empty($latestRefund->payout_bank_name),
            ] : null,
            'transactions' => $this->whenLoaded('transactions', function () {
                return $this->transactions->map(fn ($tx) => [
                    'id' => $tx->id,
                    'transaction_type' => $tx->transaction_type,
                    'gateway' => $tx->gateway,
                    'gateway_event_id' => $tx->gateway_event_id,
                    'amount_minor' => (int) ($tx->amount_minor ?: ((int) $tx->amount * 100)),
                    'amount' => round((int) ($tx->amount_minor ?: ((int) $tx->amount * 100)) / 100, 2),
                    'status' => $tx->status,
                    'created_at' => $tx->created_at?->toIso8601String(),
                ])->values()->all();
            }),
        ];
    }

    public static function resolveMinorAmount(Payment $payment, float $fallbackNaira = 0.0): int
    {
        $rawMinor = (int) ($payment->amount_minor ?? 0);
        $rawAmount = (int) ($payment->amount ?? 0);

        if ($rawMinor > 0 && $rawAmount > 0 && (int) round($rawMinor / 100) === $rawAmount) {
            return $rawMinor;
        }

        if ($rawMinor > 0 && $rawAmount > 0 && $rawMinor === $rawAmount && $rawMinor < 100000) {
            return $rawMinor * 100;
        }

        if ($rawMinor >= 100000) {
            return $rawMinor;
        }

        if ($rawAmount > 0) {
            return $rawAmount < 100000 ? $rawAmount * 100 : $rawAmount;
        }

        if ($rawMinor > 0) {
            return $rawMinor < 100000 ? $rawMinor * 100 : $rawMinor;
        }

        return (int) round($fallbackNaira * 100);
    }

    /**
     * Classify the booking/payment outcome and determine whether direct refund controls apply.
     * Clean completed or active sessions hide direct refund actions; only No-Shows or flagged/cancelled/issue rows qualify.
     *
     * @return array{session_state: string, session_label: string, has_issue: bool, issue_type: ?string, issue_detail: ?string, can_refund: bool}
     */
    public static function resolveSessionOutcome(Payment $payment): array
    {
        $appointment = $payment->relationLoaded('appointment') ? $payment->appointment : null;
        $service = $appointment && $appointment->relationLoaded('service') ? $appointment->service : null;
        $noShowRecord = $appointment && $appointment->relationLoaded('noShowRecord') ? $appointment->noShowRecord : null;
        $latestRefund = $appointment && $appointment->relationLoaded('latestRefundRequest') ? $appointment->latestRefundRequest : null;

        $payStatus = $payment->status instanceof PaymentStatus
            ? $payment->status->value
            : (string) $payment->status;

        $apptStatus = $appointment
            ? ($appointment->status instanceof \BackedEnum ? (string) $appointment->status->value : (string) $appointment->status)
            : '';

        $servicePriceNaira = (float) ($service?->price ?? $appointment?->grand_total ?? $appointment?->total_price ?? 0);
        $totalPaidMinor = self::resolveMinorAmount($payment, $servicePriceNaira);
        $refundedMinor = (int) ($payment->refunded_minor ?? 0);
        $remainingRefundableMinor = max(0, $totalPaidMinor - $refundedMinor);
        $isPaidOrPartial = in_array($payStatus, ['successful', 'verified', 'partially_refunded'], true);

        $isPaystackRefundInFlight = $latestRefund !== null
            && $latestRefund->status === 'processing'
            && str_starts_with((string) ($latestRefund->gateway_status ?? ''), 'paystack_');

        if ($payStatus === PaymentStatus::refunded->value) {
            return [
                'session_state' => 'refunded',
                'session_label' => 'Refund Settled',
                'has_issue' => false,
                'issue_type' => null,
                'issue_detail' => $latestRefund?->reason_text ?: ($payment->flagged_reason ? null : null),
                'can_refund' => false,
            ];
        }

        $issueType = null;
        $sessionLabel = null;
        $issueDetail = null;

        $isNoShow = $apptStatus === 'no_show'
            || ($appointment !== null && $appointment->no_show_marked_at !== null)
            || $noShowRecord !== null;

        if ($isNoShow) {
            $issueType = 'no_show';
            $sessionLabel = ($noShowRecord?->appealed && $noShowRecord?->appeal_outcome === null)
                ? 'No-Show (Appeal Pending)'
                : ($appointment?->deposit_forfeited ? 'No-Show (Forfeited)' : 'No-Show Recorded');
            $issueDetail = $noShowRecord?->appeal_reason ?: $noShowRecord?->reason ?: 'Customer was marked no-show.';
        } elseif ($apptStatus === 'cancelled') {
            $issueType = 'cancelled';
            $sessionLabel = 'Session Cancelled';
            $issueDetail = $appointment?->cancellation_reason ?: 'Appointment was cancelled.';
        } elseif ($latestRefund !== null && in_array($latestRefund->status, ['pending', 'approved', 'processing', 'failed'], true)) {
            $issueType = 'refund_requested';
            $sessionLabel = match ($latestRefund->status) {
                'failed' => 'Refund Failed',
                'processing' => 'Refund Processing',
                'approved' => 'Refund Approved',
                default => $latestRefund->type === 'compassionate' ? 'Compassionate Claim' : 'Refund Requested',
            };
            $issueDetail = $latestRefund->reason_text ?: $latestRefund->decision_note ?: 'Active refund request on record.';
        } elseif (! empty($payment->flagged_reason)) {
            $issueType = 'payment_flagged';
            $sessionLabel = 'Flagged Payment';
            $issueDetail = (string) $payment->flagged_reason;
        } elseif ($payStatus === PaymentStatus::partially_refunded->value) {
            $issueType = 'partially_refunded';
            $sessionLabel = 'Partially Refunded';
            $issueDetail = 'Partial refund recorded; remaining refundable balance exists.';
        } elseif (in_array($payStatus, ['failed', 'rejected', 'abandoned', 'expired'], true)) {
            $issueType = 'payment_failed';
            $sessionLabel = 'Payment Failed';
            $issueDetail = $payment->failure_reason ?: $payment->error_message ?: $payment->gateway_response ?: 'Transaction did not settle.';
        } elseif (in_array($payStatus, ['awaiting_verification', 'receipt_uploaded', 'under_review', 'awaiting_transfer'], true)) {
            $issueType = 'verification_needed';
            $sessionLabel = 'Needs Verification';
            $issueDetail = 'Manual transfer proof awaiting staff approval.';
        } elseif (
            $appointment !== null
            && $appointment->appointment_date !== null
            && Carbon::parse($appointment->appointment_date)->lt(Carbon::today())
            && in_array($apptStatus, ['pending', 'confirmed'], true)
            && $isPaidOrPartial
        ) {
            $issueType = 'overdue_uncompleted';
            $sessionLabel = 'Past Date • Not Completed';
            $issueDetail = 'Appointment date passed without being marked completed.';
        }

        if ($issueType !== null) {
            $canRefund = $isPaidOrPartial && $remainingRefundableMinor > 0 && ! $isPaystackRefundInFlight;

            return [
                'session_state' => 'has_issue',
                'session_label' => (string) $sessionLabel,
                'has_issue' => true,
                'issue_type' => $issueType,
                'issue_detail' => $issueDetail,
                'can_refund' => $canRefund,
            ];
        }

        if ($apptStatus === 'completed' && $isPaidOrPartial) {
            return [
                'session_state' => 'session_completed',
                'session_label' => 'Session Completed',
                'has_issue' => false,
                'issue_type' => null,
                'issue_detail' => null,
                'can_refund' => false,
            ];
        }

        if (in_array($apptStatus, ['confirmed', 'in_progress', 'checked_in'], true) && $isPaidOrPartial) {
            return [
                'session_state' => 'scheduled_clean',
                'session_label' => $apptStatus === 'in_progress' ? 'In Chair • Active' : 'Confirmed • On Track',
                'has_issue' => false,
                'issue_type' => null,
                'issue_detail' => null,
                'can_refund' => false,
            ];
        }

        return [
            'session_state' => 'checkout_open',
            'session_label' => 'Checkout In Progress',
            'has_issue' => false,
            'issue_type' => null,
            'issue_detail' => null,
            'can_refund' => false,
        ];
    }
}
