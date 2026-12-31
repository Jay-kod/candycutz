<?php

declare(strict_types=1);

namespace App\Domain\Payment\Actions;

use App\Domain\Media\Services\MediaUploadActivityRecorder;
use App\Domain\Payment\Enums\ManualTransferState;
use App\Domain\Payment\Services\ManualTransferStateMachine;
use App\Domain\Shared\Actions\SecureImageUpload;
use App\Models\Appointment;
use App\Models\AppointmentStatusHistory;
use App\Models\Payment;
use App\Models\User;
use App\Support\Crypto\EncryptedFileVault;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UploadReceipt
{
    public function __construct(
        protected ManualTransferStateMachine $stateMachine
    ) {}

    public function execute(Appointment $appointment, UploadedFile $file): Payment
    {
        // 1. Validate file manually (if not done in FormRequest)
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
        if (! in_array($file->getMimeType(), $allowedMimes)) {
            throw ValidationException::withMessages([
                'receipt' => ['Receipt must be a JPG, PNG, WEBP, or PDF.'],
            ]);
        }

        if ($file->getSize() > 10240 * 1024) {
            throw ValidationException::withMessages([
                'receipt' => ['Receipt may not be greater than 10MB.'],
            ]);
        }

        // 2. Optimize images to crisp WebP, then encrypt at rest with AES-256 Encrypt-then-MAC
        $extension = strtolower((string) ($file->guessExtension() ?: 'bin'));
        $uuidName = (string) Str::uuid().'.'.$extension;
        if (in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $rawPath = (string) $file->storeAs("receipts/{$appointment->id}", $uuidName, 'local');
            $optimized = app(SecureImageUpload::class)->optimizeStoredFile(
                disk: 'local',
                rawPath: $rawPath,
                maxDim: 1600,
                quality: 90,
                generateThumbnail: false,
                deleteOriginal: true,
            );
            $path = $optimized['path'] ?? $rawPath;
            app(EncryptedFileVault::class)->encryptStoredFile($path, 'local');
        } else {
            $path = app(EncryptedFileVault::class)->storeUploadedEncrypted(
                $file,
                "receipts/{$appointment->id}/{$uuidName}",
                'local'
            );
        }

        // 3. Find or initialize payment
        $payment = Payment::firstOrCreate(
            ['appointment_id' => $appointment->id],
            [
                'customer_id' => $appointment->customer_id ?? 1,
                'amount' => $appointment->grand_total ?: $appointment->total_price,
                'currency' => 'NGN',
                'status' => ManualTransferState::awaiting_transfer->value,
                'payment_method' => 'manual_transfer',
                'transaction_ref' => 'MANUAL_'.strtoupper(uniqid()),
            ]
        );

        // 4. Transition through state machine: receipt_uploaded -> under_review
        $payment = $this->stateMachine->transition(
            $payment,
            ManualTransferState::receipt_uploaded,
            ['receipt_path' => $path, 'actor_id' => $appointment->customer_id]
        );

        // If appointment was in draft state, transition to pending awaiting verification
        $statusVal = $appointment->status instanceof \BackedEnum ? $appointment->status->value : (string) $appointment->status;
        if ($statusVal === 'draft') {
            $appointment->update([
                'status' => 'pending',
                'draft_expires_at' => null,
            ]);
            try {
                AppointmentStatusHistory::create([
                    'appointment_id' => $appointment->id,
                    'previous_status' => 'draft',
                    'new_status' => 'pending',
                    'changed_by_user_id' => $appointment->customer_id,
                    'reason' => 'Bank transfer receipt uploaded; awaiting cashier verification.',
                    'created_at' => now(),
                ]);
            } catch (\Throwable) {
            }
        }

        $payment = $this->stateMachine->transition(
            $payment,
            ManualTransferState::under_review,
            ['actor_id' => $appointment->customer_id]
        );

        $actor = auth()->user();
        if (! $actor instanceof User && $appointment->customer_id) {
            $actor = User::find($appointment->customer_id);
        }
        if ($actor instanceof User) {
            app(MediaUploadActivityRecorder::class)->recordUpload(
                actor: $actor,
                contextLabel: 'Payment Receipt',
                target: $payment,
                targetLabel: $appointment->booking_reference,
                file: $file,
                actionUrl: '/superadmin/payments',
            );
        }

        return $payment;
    }
}
