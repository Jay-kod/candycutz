<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Shared\Services\ScheduledBackupEmailService;
use Illuminate\Console\Command;
use Throwable;

class SendScheduledBackupEmailCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:backup-email
                            {--cadence=weekly : Schedule cadence (weekly|monthly|manual)}
                            {--force : Send immediately even outside the scheduled window}
                            {--recipient= : Override recipient email address}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate a compressed encrypted database snapshot and email it to the Super Admin inbox';

    /**
     * Execute the console command.
     */
    public function handle(ScheduledBackupEmailService $service): int
    {
        $cadence = strtolower(trim((string) $this->option('cadence')));
        if (! in_array($cadence, ['weekly', 'monthly', 'manual'], true)) {
            $this->error('Cadence must be weekly, monthly, or manual.');

            return self::FAILURE;
        }

        $force = (bool) $this->option('force');
        if (! $force && $cadence === 'manual') {
            $this->error('Manual cadence requires --force.');

            return self::FAILURE;
        }

        if (! $force && ! $service->isDueNow($cadence)) {
            $this->line("No {$cadence} backup email is due right now.");

            return self::SUCCESS;
        }

        $recipient = $this->option('recipient') ? trim((string) $this->option('recipient')) : null;

        try {
            $result = $service->generateAndEmail($cadence, $recipient);
            $this->info("Scheduled [{$cadence}] backup emailed to {$result['recipient']}.");
            $this->line("Archive: <comment>{$result['filename']}</comment> ({$result['size_formatted']})");
            $this->line('Attached: <comment>'.($result['attached'] ? 'Yes' : 'No (link fallback)').'</comment>');

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Scheduled backup email failed: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
