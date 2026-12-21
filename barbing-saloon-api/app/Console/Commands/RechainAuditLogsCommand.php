<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Shared\Services\AuditLogger;
use Illuminate\Console\Command;

class RechainAuditLogsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'security:rechain-audit-logs';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Safely re-chain audit_logs rows broken by legacy unsigned entries after verifying zero tampering';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $result = AuditLogger::rechainUnbrokenSegments();

        if (! ($result['repaired'] ?? false)) {
            $reason = (string) ($result['reason'] ?? 'unknown');
            $tamperedId = (string) ($result['tampered_id'] ?? 'unknown');
            $this->error("Refused to re-chain audit_logs: {$reason} at entry ID #{$tamperedId}.");

            return self::FAILURE;
        }

        $updated = (int) ($result['updated_rows'] ?? 0);
        $total = (int) ($result['total_rows'] ?? 0);
        $this->info("Audit log chain verified and re-chained successfully ({$updated} updated / {$total} total rows).");

        return self::SUCCESS;
    }
}
