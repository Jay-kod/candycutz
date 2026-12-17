<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\RefundRequest;
use App\Models\User;

class RefundRequestPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        $role = $user->role instanceof \BackedEnum ? (string) $user->role->value : (string) $user->role;

        if (in_array($role, ['admin', 'super_admin'], true)) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, RefundRequest $refundRequest): bool
    {
        if ((int) $refundRequest->customer_id === (int) $user->id) {
            return true;
        }

        return $this->isAssignedBarber($user, $refundRequest);
    }

    public function viewEvidence(User $user, RefundRequest $refundRequest): bool
    {
        return (int) $refundRequest->customer_id === (int) $user->id;
    }

    public function updatePayoutDetails(User $user, RefundRequest $refundRequest): bool
    {
        return (int) $refundRequest->customer_id === (int) $user->id
            && in_array($refundRequest->status, ['pending', 'approved', 'processing', 'failed'], true);
    }

    public function respondAsBarber(User $user, RefundRequest $refundRequest): bool
    {
        return $this->isAssignedBarber($user, $refundRequest)
            && in_array($refundRequest->status, ['pending', 'failed'], true);
    }

    public function decide(User $user, RefundRequest $refundRequest): bool
    {
        return false;
    }

    private function isAssignedBarber(User $user, RefundRequest $refundRequest): bool
    {
        $barber = $refundRequest->barber ?? $refundRequest->appointment?->barber;
        if (! $barber) {
            return false;
        }

        return (int) $barber->user_id === (int) $user->id;
    }
}
