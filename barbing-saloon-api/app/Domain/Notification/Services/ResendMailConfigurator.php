<?php

declare(strict_types=1);

namespace App\Domain\Notification\Services;

/**
 * Backwards-compatible delegate to BrevoMailConfigurator.
 */
class ResendMailConfigurator
{
    public static function hydrate(bool $forceActiveMailer = false): void
    {
        BrevoMailConfigurator::hydrate($forceActiveMailer);
    }
}
