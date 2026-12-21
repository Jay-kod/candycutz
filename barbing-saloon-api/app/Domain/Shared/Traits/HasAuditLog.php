<?php

namespace App\Domain\Shared\Traits;

use App\Domain\Shared\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;

trait HasAuditLog
{
    /**
     * @param  array<string, mixed>  $oldValue
     * @param  array<string, mixed>  $newValue
     */
    public function logAction(string $action, Model $target, array $oldValue = [], array $newValue = []): void
    {
        AuditLogger::log(
            action: $action,
            module: class_basename(static::class),
            target: $target,
            oldValue: $oldValue,
            newValue: $newValue,
            preserveTargetClass: true,
        );
    }
}
