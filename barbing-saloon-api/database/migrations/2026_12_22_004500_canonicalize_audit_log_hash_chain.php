<?php

declare(strict_types=1);

use App\Domain\Shared\Services\AuditLogger;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('audit_logs') || ! Schema::hasColumn('audit_logs', 'entry_hash')) {
            return;
        }

        AuditLogger::canonicalizeChain();
    }

    public function down(): void
    {
        // Canonical re-hashing preserves all audit records and cannot be reverted safely.
    }
};
