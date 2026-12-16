<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Domain\Notification\NotificationDispatcher;
use App\Events\UserRegistered;
use Illuminate\Support\Facades\Log;

/**
 * Records the in-app welcome notification and the admin new-user alert
 * synchronously, so they appear immediately and never depend on a queue worker.
 *
 * Both dispatcher calls carry idempotency keys, so the queued
 * HandleUserRegistered listener can safely run the same calls again.
 */
class RecordUserRegisteredNotifications
{
    public function handle(UserRegistered $event): void
    {
        $user = $event->user;

        try {
            NotificationDispatcher::accountCreated($user);
        } catch (\Throwable $e) {
            Log::warning("Failed to record accountCreated notification for user {$user->id}: ".$e->getMessage());
        }

        try {
            NotificationDispatcher::newUserRegisteredAdmin($user, $event->provider);
        } catch (\Throwable $e) {
            Log::warning("Failed to record admin in-app notification for new user {$user->id}: ".$e->getMessage());
        }
    }
}
