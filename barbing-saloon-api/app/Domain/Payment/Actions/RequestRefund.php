<?php

declare(strict_types=1);

namespace App\Domain\Payment\Actions;

use App\Domain\Media\Services\MediaUploadActivityRecorder;
use App\Domain\Notification\NotificationDispatcher;
use App\Domain\Payment\Enums\AppointmentPaymentStatus;
use App\Domain\Payment\Services\RefundPolicyEngine;
use App\Domain\Shared\Services\AuditLogger;
use App\Models\Appointment;
use App\Models\RefundRequest;
use App\Models\User;
use App\Support\Crypto\EncryptedFileVault;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RequestRefund
{
    public function __construct(
        private readonly RefundPolicyEngine $policyEngine,
        private readonly ProcessRefund $processRefund,
    ) {}

    /**
     * @param  array<string, mixed>  $payoutDetails
     */
    public function execute(
        Appointment $appointment,
        User $actor,
        string $reasonCategory = 'changed_mind',
        ?string $reasonText = null,
        bool $isCompassionate = false,
        ?UploadedFile $evidence = null,
        string $typeOverride = '',
        array $payoutDetails = [],
    ): ?RefundRequest {
        $isCompassionateRequest = $isCompassionate || in_array($reasonCategory, ['illness', 'emergency'], true);
        $policy = $this->policyEngine->getPolicy();

        if ($isCompassionateRequest && $policy[RefundPolicyEngine::KEY_REQUIRE_EVIDENCE] && $evidence === null) {
            throw ValidationException::withMessages([
                'evidence' => ['Supporting evidence is required for compassionate refund requests under current salon policy.'],
            ]);
        }

        $evidencePath = null;
        if ($evidence !== null) {
            $extension = strtolower($evidence->getClientOriginalExtension() ?: $evidence->guessExtension() ?: 'bin');
            $filename = Str::uuid().'.'.$extension;
            $evidencePath = app(EncryptedFileVault::class)->storeUploadedEncrypted(
                $evidence,
                "refund-evidence/{$filename}",
                'local'
            );
        }

        $requiresApproval = false;

        try {
            $refundRequest = DB::transaction(function () use (
                $appointment,
                $actor,
                $reasonCategory,
                $reasonText,
                $isCompassionateRequest,
                $evidencePath,
                $typeOverride,
                $payoutDetails,
                &$requiresApproval
            ): ?RefundRequest {
                /** @var Appointment $locked */
                $locked = Appointment::with('payment')->whereKey($appointment->id)->lockForUpdate()->firstOrFail();

                $activeExists = RefundRequest::where('appointment_id', $locked->id)
                    ->whereIn('status', ['pending', 'approved', 'processing', 'completed'])
                    ->lockForUpdate()
                    ->exists();

                if ($activeExists) {
                    throw ValidationException::withMessages([
                        'appointment' => ['A refund request already exists for this appointment.'],
                    ]);
                }

                if ($locked->deposit_forfeited && $typeOverride !== 'no_show_dispute') {
                    throw ValidationException::withMessages([
                        'appointment' => ['The deposit for this appointment was marked forfeited. Submit a no-show appeal for admin review instead.'],
                    ]);
                }

                $eligibility = $this->policyEngine->evaluate($locked, $reasonCategory, $isCompassionateRequest);
                if (! $eligibility->eligible || $eligibility->refundAmountMinor <= 0) {
                    return null;
                }

                $type = $typeOverride !== '' ? $typeOverride : $eligibility->type;
                $requiresApproval = $eligibility->requiresApproval;

                $created = RefundRequest::create([
                    'appointment_id' => $locked->id,
                    'payment_id' => $locked->payment?->id,
                    'customer_id' => (int) ($locked->customer_id ?: $actor->id),
                    'barber_id' => $locked->barber_id,
                    'type' => $type,
                    'reason_category' => $reasonCategory,
                    'reason_text' => $reasonText,
                    'supporting_evidence' => $evidencePath,
                    'refund_amount_minor' => $eligibility->refundAmountMinor,
                    'original_amount_minor' => $eligibility->originalAmountMinor,
                    'gateway_fee_minor' => $eligibility->gatewayFeeMinor,
                    'refund_percentage' => $eligibility->percentage,
                    'status' => $requiresApproval ? 'pending' : 'approved',
                    'payout_bank_name' => $payoutDetails['payout_bank_name'] ?? null,
                    'payout_bank_code' => $payoutDetails['payout_bank_code'] ?? null,
                    'payout_account_number' => $payoutDetails['payout_account_number'] ?? null,
                    'payout_account_name' => $payoutDetails['payout_account_name'] ?? null,
                ]);

                if ($requiresApproval) {
                    $locked->update([
                        'payment_status' => AppointmentPaymentStatus::refund_pending->value,
                    ]);
                }

                AuditLogger::log('refund.requested', 'refunds', $created, [], [
                    'type' => $type,
                    'reason_category' => $reasonCategory,
                    'refund_amount_minor' => $eligibility->refundAmountMinor,
                    'requires_approval' => $requiresApproval,
                ]);

                return $created;
            }, 3);
        } catch (\Throwable $e) {
            if ($evidencePath !== null) {
                Storage::disk('local')->delete($evidencePath);
            }

            throw $e;
        }

        if ($refundRequest === null) {
            if ($evidencePath !== null) {
                Storage::disk('local')->delete($evidencePath);
            }

            return null;
        }

        if ($evidence !== null) {
            app(MediaUploadActivityRecorder::class)->recordUpload(
                actor: $actor,
                contextLabel: 'Refund Supporting Evidence',
                target: $refundRequest,
                targetLabel: $appointment->booking_reference,
                file: $evidence,
                actionUrl: '/superadmin/refunds',
            );
        }

        if ($requiresApproval) {
            NotificationDispatcher::refundRequested($refundRequest);

            return $refundRequest->fresh(['appointment', 'payment', 'customer']);
        }

        return $this->processRefund->execute($refundRequest, $actor);
    }
}
