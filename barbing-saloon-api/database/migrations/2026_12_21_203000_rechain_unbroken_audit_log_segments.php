<?php

declare(strict_types=1);

use App\Domain\Shared\Services\AuditLogger;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('audit_logs') || ! Schema::hasColumn('audit_logs', 'entry_hash')) {
            return;
        }

        $result = AuditLogger::rechainUnbrokenSegments();

        if (! ($result['repaired'] ?? false)) {
            Log::warning('Audit log migration skipped re-chaining because integrity check failed.', $result);
        }
    }

    public function down(): void
    {
        // Re-chaining preserves all audit rows and cannot be safely reverted without losing chain continuity.
    }
};
