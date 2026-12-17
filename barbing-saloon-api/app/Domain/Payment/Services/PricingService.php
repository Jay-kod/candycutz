<?php

declare(strict_types=1);

namespace App\Domain\Payment\Services;

use App\Models\Appointment;
use App\Models\Payment;
use App\Models\Setting;

class PricingService
{
    /**
     * Normalize an amount stored as Naira (< 100,000) or kobo (>= 100,000) into kobo minor units.
     */
    public function toKobo(int|float $raw): int
    {
        if ($raw <= 0) {
            return 0;
        }

        return $raw < 100000 ? (int) round($raw * 100) : (int) round($raw);
    }

    public function isCustomerFeePassThroughEnabled(string $paymentMethod): bool
    {
        if ($paymentMethod !== 'paystack') {
            return false;
        }

        try {
            return filter_var(Setting::getValue('payment_pass_fee_to_customer', '1'), FILTER_VALIDATE_BOOLEAN);
        } catch (\Throwable) {
            return true;
        }
    }

    /**
     * Compute Paystack Nigeria NGN processing fee passed to the customer so the salon
     * nets 100% of the service principal. (1.5% + NGN 100 flat waived below NGN 2,500, capped at NGN 2,000).
     */
    public function calculateGatewayFeeMinor(int $principalKobo, string $paymentMethod): int
    {
        if ($principalKobo <= 0 || ! $this->isCustomerFeePassThroughEnabled($paymentMethod)) {
            return 0;
        }

        $grossNoFlat = (int) ceil($principalKobo / 0.985);
        if ($grossNoFlat < 250000) {
            return max(0, $grossNoFlat - $principalKobo);
        }

        $grossWithFlat = (int) ceil(($principalKobo + 10000) / 0.985);
        $fee = $grossWithFlat - $principalKobo;

        return max(0, min(200000, $fee));
    }
    /**
     * Compute the amount due for an appointment in kobo (minor units).
     * The server is the sole authority; client-supplied amounts are ignored.
     */
    public function amountDue(Appointment $appointment): int
    {
        // grand_total is authoritative and includes travel_fee, tip, discount
        $totalMinor = (int) ($appointment->grand_total ?: $appointment->total_price ?: $appointment->total_amount ?: 0);

        if ($appointment->deposit_paid) {
            return 0;
        }

        $mode = (string) config('payments.mode', 'full');

        return match ($mode) {
            'deposit_fixed' => $this->calculateFixedDeposit($appointment, $totalMinor),
            'deposit_percent' => $this->calculatePercentDeposit($totalMinor),
            default => $totalMinor,
        };
    }

    /**
     * Resolve the authoritative Naira amount from a payment or appointment,
     * normalizing both Naira integers and kobo minor-unit values consistently.
     */
    public function resolvedNairaAmount(Appointment $appointment, ?Payment $payment = null): float
    {
        $payment ??= $appointment->relationLoaded('payment') ? $appointment->payment : $appointment->payment()->first();

        if ($payment !== null && (int) ($payment->amount_minor ?? 0) > 0) {
            $minor = (int) $payment->amount_minor;
            $base = (int) ($payment->amount ?: $appointment->grand_total ?: 0);
            if ($base > 0 && $minor === $base * 100) {
                return (float) $base;
            }

            return $minor >= 100000 ? ($minor / 100) : (float) $minor;
        }

        if ($payment !== null && (int) $payment->amount > 0) {
            $amt = (int) $payment->amount;

            return $amt >= 100000 ? ($amt / 100) : (float) $amt;
        }

        $raw = (int) ($appointment->grand_total ?: $appointment->total_price ?: $appointment->total_amount ?: 0);

        return $raw >= 100000 ? ($raw / 100) : (float) $raw;
    }

    /**
     * Format a Naira amount with 2 decimal places (without currency symbol).
     */
    public function formatNaira(float|int $amountNaira): string
    {
        return number_format((float) $amountNaira, 2);
    }

    protected function calculateFixedDeposit(Appointment $appointment, int $totalMinor): int
    {
        $configuredFixed = (int) config('payments.deposit_fixed_amount_minor', 0);
        $depositMinor = $configuredFixed > 0 ? $configuredFixed : (int) ($appointment->deposit_amount ?: 0);

        if ($depositMinor <= 0) {
            return $totalMinor;
        }

        return min($depositMinor, $totalMinor);
    }

    protected function calculatePercentDeposit(int $totalMinor): int
    {
        $percent = (int) config('payments.deposit_percent', 100);

        if ($percent <= 0 || $percent >= 100) {
            return $totalMinor;
        }

        return (int) intdiv($totalMinor * $percent, 100);
    }
}
