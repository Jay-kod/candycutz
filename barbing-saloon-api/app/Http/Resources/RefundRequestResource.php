<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Payment\Services\RefundPolicyEngine;
use App\Models\RefundRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin RefundRequest */
class RefundRequestResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $appointment = $this->relationLoaded('appointment') ? $this->appointment : null;
        $customer = $this->relationLoaded('customer') ? $this->customer : null;
        $decider = $this->relationLoaded('decider') ? $this->decider : null;
        $payment = $this->relationLoaded('payment') ? $this->payment : null;

        $caller = $request->user();
        $callerRole = $caller?->role instanceof \BackedEnum ? (string) $caller->role->value : (string) ($caller?->role ?? '');
        $isAdmin = in_array($callerRole, ['admin', 'super_admin'], true);

        $slaHours = (int) (app(RefundPolicyEngine::class)->getPolicy()[RefundPolicyEngine::KEY_SLA_HOURS] ?? 48);
        $slaDeadline = $this->created_at?->copy()->addHours($slaHours);
        $provider = strtolower((string) ($payment?->provider ?: $payment?->payment_method ?: 'manual_transfer'));
        $isPaystack = $provider === 'paystack';
        $channel = $isPaystack ? 'paystack' : ($provider === 'stripe' ? 'stripe' : 'manual');
        $isOverdue = $slaDeadline !== null
            && in_array($this->status, ['pending', 'approved', 'processing'], true)
            && now()->gt($slaDeadline);

        $rawAcct = (string) ($this->payout_account_number ?? '');
        $maskedAcct = $rawAcct !== ''
            ? str_repeat('•', max(4, strlen($rawAcct) - 4)).substr($rawAcct, -4)
            : null;

        return [
            'id' => $this->id,
            'appointment_id' => $this->appointment_id,
            'payment_id' => $this->payment_id,
            'customer_id' => $this->customer_id,
            'barber_id' => $this->barber_id ?? $appointment?->barber_id,
            'type' => $this->type,
            'reason_category' => $this->reason_category,
            'reason_text' => $this->reason_text,
            'has_evidence' => ! empty($this->supporting_evidence),
            'evidence_url' => ! empty($this->supporting_evidence)
                ? url("/api/v1/refunds/{$this->id}/evidence")
                : null,
            'refund_amount_minor' => (int) $this->refund_amount_minor,
            'refund_amount' => round($this->refund_amount_minor / 100, 2),
            'original_amount_minor' => (int) $this->original_amount_minor,
            'original_amount' => round($this->original_amount_minor / 100, 2),
            'gateway_fee_minor' => (int) ($this->gateway_fee_minor ?? 0),
            'gateway_fee' => round((int) ($this->gateway_fee_minor ?? 0) / 100, 2),
            'refund_percentage' => (int) $this->refund_percentage,
            'status' => $this->status,
            'gateway_status' => $this->gateway_status,
            'decided_by' => $this->decided_by,
            'decided_at' => $this->decided_at?->toIso8601String(),
            'decision_note' => $this->decision_note,
            'barber_note' => $this->barber_note,
            'barber_recommendation' => $this->barber_recommendation,
            'barber_responded_at' => $this->barber_responded_at?->toIso8601String(),
            'payout_bank_name' => $this->payout_bank_name,
            'payout_bank_code' => $this->payout_bank_code,
            'payout_account_name' => $this->payout_account_name,
            'payout_account_number_masked' => $maskedAcct,
            'payout_account_number' => $isAdmin && $rawAcct !== '' ? $rawAcct : $maskedAcct,
            'has_payout_details' => $rawAcct !== '' && ! empty($this->payout_bank_name),
            'sla_deadline_at' => $slaDeadline?->toIso8601String(),
            'gateway_refund_ref' => $this->gateway_refund_ref,
            'refunded_at' => $this->refunded_at?->toIso8601String(),
            'can_decide' => in_array($this->status, ['pending', 'failed'], true),
            'can_complete_manual' => ! $isPaystack && in_array($this->status, ['processing', 'approved', 'failed'], true) && ! str_starts_with((string) ($this->gateway_status ?? ''), 'paystack_'),
            'can_sync_paystack' => $isPaystack && $this->status === 'processing' && ! empty($this->gateway_refund_ref),
            'can_retry_paystack' => $isPaystack && in_array($this->status, ['approved', 'failed'], true),
            'can_barber_respond' => in_array($this->status, ['pending', 'failed'], true),
            'channel' => $channel,
            'is_paystack' => $isPaystack,
            'is_overdue' => $isOverdue,
            'customer' => $customer ? [
                'id' => $customer->id,
                'name' => $customer->real_name ?: $customer->name,
                'email' => $customer->email,
                'phone' => $isAdmin ? $customer->phone : null,
            ] : null,
            'decider' => $decider ? [
                'id' => $decider->id,
                'name' => $decider->name,
            ] : null,
            'payment' => $payment ? [
                'id' => $payment->id,
                'provider' => $payment->provider ?: $payment->payment_method,
                'payment_method' => $payment->payment_method,
                'reference' => $payment->reference ?: $payment->transaction_ref,
            ] : null,
            'appointment' => $appointment ? [
                'id' => $appointment->id,
                'booking_reference' => $appointment->booking_reference,
                'appointment_date' => $appointment->appointment_date->format('Y-m-d'),
                'appointment_time' => $appointment->appointment_time,
                'status' => $appointment->status instanceof \BackedEnum ? $appointment->status->value : $appointment->status,
                'payment_status' => $appointment->payment_status instanceof \BackedEnum ? $appointment->payment_status->value : $appointment->payment_status,
                'service_name' => $appointment->service?->name,
                'barber_name' => $appointment->barber?->user?->name,
            ] : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
