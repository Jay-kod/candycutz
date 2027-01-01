<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Errors\RateLimitForensicsService;
use Illuminate\Console\Command;

class SyncRateLimitForensicsCommand extends Command
{
    protected $signature = 'errors:sync-rate-limits';

    protected $description = 'Drain pending HTTP 429 rate-limit forensics spool entries into ErrorGroup, ErrorEvent, and Super Admin spike alerts.';

    public function handle(RateLimitForensicsService $forensics): int
    {
        $synced = $forensics->syncPendingSpool();
        $this->info("Synced {$synced} rate-limit forensics event(s).");

        return self::SUCCESS;
    }
}
