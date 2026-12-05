<?php

namespace App\Policies;

use App\Models\Facility;
use App\Models\User;

class FacilityPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if (in_array($user->role->value ?? $user->role, ['admin', 'super_admin'], true)) {
            return true;
        }

        return null;
    }

    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Facility $facility): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Facility $facility): bool
    {
        return false;
    }

    public function delete(User $user, Facility $facility): bool
    {
        return false;
    }
}
