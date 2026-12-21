<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Shared\Services\AuditLogger;
use App\Models\User;
use App\Models\UserConsent;

class RecordConsent
{
    /**
     * Record a consent decision. Repeating the same user + type + version is
     * idempotent and returns the original evidence row unchanged.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function execute(
        User $user,
        string $type,
        string $version,
        string $source,
        array $metadata = []
    ): UserConsent {
        $consent = UserConsent::query()->firstOrCreate(
            [
                'user_id' => $user->id,
                'type' => $type,
                'version' => $version,
            ],
            [
                'accepted_at' => now(),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'source' => $source,
                'metadata' => $metadata,
            ]
        );

        if ($consent->wasRecentlyCreated) {
            AuditLogger::log(
                action: "consent.{$type}_accepted",
                module: 'Consent',
                target: $user,
                oldValue: [],
                newValue: [
                    'type' => $type,
                    'version' => $version,
                    'source' => $source,
                ],
                actor: $user,
                preserveTargetClass: true,
            );
        }

        return $consent;
    }
}
