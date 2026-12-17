<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Payment\Actions\ReconcileGatewayRefund;
use App\Domain\Payment\DataObjects\WebhookEvent;
use App\Domain\Payment\Gateways\PaystackGateway;
use App\Models\RefundRequest;
use Illuminate\Console\Command;

class ReconcilePendingRefundsCommand extends Command
{
    protected $signature = 'payments:reconcile-refunds {--minutes=30 : Minimum age in minutes before polling Paystack}';

    protected $description = 'Poll Paystack refund status for refunds stuck in processing and finalize completed reversals.';

    public function handle(PaystackGateway $paystack, ReconcileGatewayRefund $reconcile): int
    {
        $minutes = max(5, (int) $this->option('minutes'));
        $cutoff = now()->subMinutes($minutes);

        $pending = RefundRequest::query()
            ->where('status', 'processing')
            ->whereNotNull('gateway_refund_ref')
            ->where('gateway_status', 'like', 'paystack_%')
            ->where('updated_at', '<=', $cutoff)
            ->limit(30)
            ->get();

        $reconciled = 0;
        foreach ($pending as $refund) {
            try {
                $result = $paystack->verifyRefund((string) $refund->gateway_refund_ref);
                $eventType = match ($result->status) {
                    'success' => 'refund.processed',
                    'failed' => 'refund.failed',
                    default => 'refund.processing',
                };

                $reconcile->execute(new WebhookEvent(
                    event_type: $eventType,
                    reference: $result->reference,
                    gateway_event_id: (string) ($result->gateway_event_id ?: $refund->gateway_refund_ref),
                    amount_kobo: $result->amount_kobo,
                    status: $result->status,
                    gateway: 'paystack',
                    raw_payload: ['data' => $result->raw_payload],
                ));
                $reconciled++;
            } catch (\Throwable $e) {
                $this->warn("Refund #{$refund->id} reconciliation skipped: {$e->getMessage()}");
            }
        }

        $this->info("Reconciled {$reconciled} pending gateway refund(s).");

        return self::SUCCESS;
    }
}
