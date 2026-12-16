<?php

declare(strict_types=1);

namespace App\Domain\Identity\Services;

use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\QueryException;

class UsernameIdentityService
{
    /**
     * @var array<int, string>
     */
    protected array $reservedUsernames = [
        'admin',
        'superadmin',
        'candycutz',
        'support',
        'root',
        'barber',
        'keffi',
        'billing',
        'help',
        'manager',
        'owner',
        'official',
        'staff',
    ];

    /**
     * Remaining cooldown days before the user may change their username again.
     */
    public function cooldownDaysRemaining(User $user): int
    {
        if (! $user->last_username_change_at) {
            return 0;
        }

        $lastChange = Carbon::parse($user->last_username_change_at);

        // Legacy accounts had last_username_change_at stamped during signup auto-generation.
        // Treat timestamps within 10 seconds of account creation as initial auto-assignment.
        if ($user->created_at !== null && abs($lastChange->diffInSeconds(Carbon::parse($user->created_at))) <= 10) {
            return 0;
        }

        $daysSinceChange = $lastChange->diffInDays(now());
        $roleValue = $user->role instanceof \BackedEnum ? $user->role->value : $user->role;
        $cooldownDays = ($roleValue === 'barber') ? 30 : 60;

        if ($daysSinceChange >= $cooldownDays) {
            return 0;
        }

        return (int) ceil($cooldownDays - $daysSinceChange);
    }

    /**
     * Validate and assign/update a user's @username.
     */
    public function updateUsername(
        User $user,
        string $newUsername,
        bool $isSuperAdminOverride = false,
        bool $requireAtPrefix = false
    ): User {
        $trimmed = strtolower(trim($newUsername));

        if ($requireAtPrefix && ! str_starts_with($trimmed, '@')) {
            throw new Exception('Username must start with @ (for example: @yourname).');
        }

        $hasAt = str_starts_with($trimmed, '@');
        $handle = $hasAt ? substr($trimmed, 1) : $trimmed;

        // 1. Format check: 3-30 chars, letters, numbers, underscore, hyphen
        if (! preg_match('/^[a-z0-9_-]{3,30}$/', $handle)) {
            if ($requireAtPrefix || $hasAt) {
                throw new Exception('Username must start with @ followed by 3-30 letters, numbers, underscores, or hyphens.');
            }

            throw new Exception('Username must be 3-30 characters and contain only letters, numbers, underscores, and hyphens.');
        }

        // 2. Reserved handle check
        if (in_array($handle, $this->reservedUsernames, true)) {
            throw new Exception('This username is reserved by the CandyCutz system.');
        }

        // 3. Uniqueness check across both legacy (handle) and prefixed (@handle) formats
        $exists = User::whereRaw('LOWER(username) IN (?, ?)', [$handle, '@'.$handle])
            ->where('id', '!=', $user->id)
            ->exists();

        if ($exists) {
            throw new Exception('This username is already taken. Please choose another.');
        }

        // 4. Cooldown enforcement: 30 days for barbers, 60 days for customers (unless bypassed by Super Admin)
        if (! $isSuperAdminOverride) {
            $daysRemaining = $this->cooldownDaysRemaining($user);
            if ($daysRemaining > 0) {
                $roleValue = $user->role instanceof \BackedEnum ? $user->role->value : $user->role;
                $cooldownDays = ($roleValue === 'barber') ? 30 : 60;

                throw new Exception("Username can only be changed once every {$cooldownDays} days. {$daysRemaining} days remaining.");
            }
        }

        // 5. Apply update (guard against concurrent unique-constraint race under heavy load)
        $user->username = ($requireAtPrefix || $hasAt) ? '@'.$handle : $handle;
        if ($user->status === 'username_pending') {
            $user->status = 'active';
        }
        $user->last_username_change_at = now();
        try {
            $user->save();
        } catch (QueryException $e) {
            if ($e->getCode() === '23000' || str_contains($e->getMessage(), 'Duplicate') || str_contains($e->getMessage(), 'UNIQUE')) {
                throw new Exception('This username is already taken. Please choose another.');
            }

            throw $e;
        }

        return $user;
    }

    /**
     * Generate a unique, compliant @username from a name or email string.
     */
    public function generateUniqueUsername(string $base): string
    {
        $clean = preg_replace('/[^a-z0-9]/', '', strtolower($base));
        if (strlen($clean) < 3) {
            $clean = 'vip'.str_pad($clean, 3, '0');
        }
        $clean = substr($clean, 0, 18);

        $candidate = $clean;
        $counter = 1;
        while (User::whereRaw('LOWER(username) = ?', [$candidate])->exists() || in_array($candidate, $this->reservedUsernames, true)) {
            $candidate = $clean.'_'.rand(100, 999);
            $counter++;
            if ($counter > 20) {
                $candidate = $clean.'_'.substr(uniqid(), -5);
                break;
            }
        }

        return $candidate;
    }
}
