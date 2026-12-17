<?php

declare(strict_types=1);

namespace App\Domain\Payment\Actions;

use App\Domain\Notification\NotificationDispatcher;
use App\Domain\Payment\DataObjects\WebhookEvent;
use App\Domain\Payment\Enums\AppointmentPaymentStatus;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Services\RefundPolicyEngine;
use App\Domain\Shared\Services\AuditLogger;
use App\Models\Appointment;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\RefundRequest;
use Illuminate\Support\Facades\DB;

class ReconcileGatewayRefund
{
    public function __construct(
        private readonly RefundPolicyEngine $policyEngine,
    ) {}

    public function execute(WebhookEvent $event): ?RefundRequest
    {
        $completedAppointment = null;
        $completedAmountNaira = null;

        /** @var RefundRequest|null $refundRequest */
        $refundRequest = DB::transaction(function () use ($event, &$completedAppointment, &$completedAmountNaira): ?RefundRequest {
            $refundId = trim((string) $event->gateway_event_id);
            $txRef = trim((string) $event->reference);

            /** @var RefundRequest|null $locked */
            $locked = RefundRequest::query()
                ->when($refundId !== '', fn ($q) => $q->where('gateway_refund_ref', $refundId))
                ->when($refundId === '' && $txRef !== '', fn ($q) => $q->whereHas('payment', fn ($pq) => $pq->where('reference', $txRef)->orWhere('gateway_reference', $txRef)))
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if (! $locked && $txRef !== '') {
                $payment = Payment::query()
                    ->where('reference', $txRef)
                    ->orWhere('transaction_ref', $txRef)
                    ->orWhere('gateway_reference', $txRef)
                    ->first();

                if ($payment) {
                    $locked = RefundRequest::query()
                        ->where('payment_id', $payment->id)
                        ->whereIn('status', ['processing', 'approved'])
                        ->orderByDesc('id')
                        ->lockForUpdate()
                        ->first();
                }
            }

            if (! $locked) {
                return null;
            }

            if ($locked->status === 'completed') {
                return $locked;
            }

            $eventType = strtolower((string) $event->event_type);
            if ($eventType === 'refund.failed' || $eventType === 'refund.needs-attention' || $event->isFailed()) {
                $reason = (string) ($event->raw_payload['data']['customer_note']
                    ?? $event->raw_payload['data']['merchant_note']
                    ?? 'Gateway refund settlement failed.');

                $locked->update([
                    'status' => 'failed',
                    'gateway_status' => str_replace('.', '_', $eventType),
                    'decision_note' => trim(($locked->decision_note ? $locked->decision_note."\n" : '')."Gateway webhook: {$reason}"),
                ]);

                AuditLogger::log('refund.webhook_failed', 'refunds', $locked, [], [
                    'event' => $eventType,
                    'gateway_refund_ref' => $refundId,
                ]);

                return $locked->fresh(['appointment', 'payment', 'customer', 'decider']);
            }

            if ($eventType === 'refund.processed' || $event->isSuccessful()) {
                $now = now();
                $appointment = Appointment::lockForUpdate()->findOrFail($locked->appointment_id);
                $payment = $locked->payment_id ? Payment::lockForUpdate()->find($locked->payment_id) : null;
                $resolvedRef = $refundId !== '' ? $refundId : ($locked->gateway_refund_ref ?: $txRef);

                $locked->update([
                    'status' => 'completed',
                    'gateway_refund_ref' => $resolvedRef,
                    'gateway_status' => 'processed',
                    'refunded_at' => $now,
                ]);

                if ($payment) {
                    $paidMinor = max($this->policyEngine->resolvePaidMinor($appointment, $payment), $locked->original_amount_minor);
                    $newRefundedMinor = (int) $payment->refunded_minor + $locked->refund_amount_minor;
                    $isFull = $paidMinor > 0 && $newRefundedMinor >= $paidMinor;

                    $payment->update([
                        'refunded_minor' => $newRefundedMinor,
                        'refund_reason' => $locked->reason_text ?: $locked->reason_category,
                        'refunded_at' => $now,
                        'status' => $isFull ? PaymentStatus::refunded->value : PaymentStatus::partially_refunded->value,
                    ]);

                    $idempotencyKey = "refund-req:{$locked->id}:{$resolvedRef}";
                    if (! PaymentTransaction::where('idempotency_key', $idempotencyKey)->exists()) {
                        PaymentTransaction::create([
                            'payment_id' => $payment->id,
                            'transaction_type' => 'refund',
                            'gateway' => $event->gateway,
                            'gateway_event_id' => $resolvedRef,
                            'amount' => (int) round($locked->refund_amount_minor / 100),
                            'amount_minor' => $locked->refund_amount_minor,
                            'idempotency_key' => $idempotencyKey,
                            'raw_payload' => $event->raw_payload,
                            'status' => 'completed',
                            'created_at' => $now,
                        ]);
                    }
                }

                $appointment->update([
                    'payment_status' => AppointmentPaymentStatus::refunded->value,
                ]);

                AuditLogger::log('refund.webhook_completed', 'refunds', $locked, [], [
                    'gateway_refund_ref' => $resolvedRef,
                    'refund_amount_minor' => $locked->refund_amount_minor,
                ]);

                $completedAppointment = $appointment->fresh();
                $completedAmountNaira = round($locked->refund_amount_minor / 100, 2);

                return $locked->fresh(['appointment', 'payment', 'customer', 'decider']);
            }

            // Intermediate webhook (refund.pending / refund.processing)
            $locked->update([
                'gateway_refund_ref' => $locked->gateway_refund_ref ?: $refundId,
                'gateway_status' => str_replace('.', '_', $eventType),
            ]);

            return $locked->fresh(['appointment', 'payment', 'customer', 'decider']);
        }, 3);

        if ($completedAppointment && $completedAmountNaira !== null) {
            NotificationDispatcher::refundCompleted($completedAppointment, $completedAmountNaira);
        }

        return $refundRequest;
    }
}
