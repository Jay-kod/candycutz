<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\System\Services\DocumentationCatalogService;
use Illuminate\Console\Command;

class SyncDocumentationBundleCommand extends Command
{
    protected $signature = 'docs:sync';

    protected $description = 'Sync allowlisted technical documentation and OpenAPI spec into resources/docs for secure container delivery';

    public function handle(DocumentationCatalogService $catalog): int
    {
        $result = $catalog->syncBundleToResources();

        $this->info('Synced '.count($result['synced']).' documentation file(s) to resources/docs.');

        if ($result['missing'] !== []) {
            $this->warn('Skipped missing source file(s): '.implode(', ', $result['missing']));
        }

        return self::SUCCESS;
    }
}
