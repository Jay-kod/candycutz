<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Events\UserSuspended;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ManageUsers
{
    public function __construct(
        protected SetUserPassword $setUserPassword
    ) {}

    /**
     * @return LengthAwarePaginator<int, User>
     */
    public function listUsers(?string $role = null, ?string $search = null, int $perPage = 15): LengthAwarePaginator
    {
        Gate::authorize('manage-users');

        $perPage = max(1, min($perPage, 200));
        $query = User::query();

        if ($role && $role !== 'all') {
            $query->where('role', $role);
        }

        if ($search && trim($search) !== '') {
            $term = trim($search);
            $query->where(function ($q) use ($term): void {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('username', 'like', "%{$term}%");
            });
        }

        return $query->latest()->paginate($perPage);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function storeUser(array $data): User
    {
        Gate::authorize('manage-users');

        // Extract privilege fields before mass-assigning
        $role = $data['role'] ?? 'customer';
        $isActive = $data['is_active'] ?? true;
        $status = $data['status'] ?? 'active';
        unset($data['role'], $data['is_active'], $data['status']);

        $user = new User($data);
        $user->role = $role;
        $user->is_active = $isActive;
        $user->status = $status;
        $user->save();

        return $user;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateUser(User $user, array $data): User
    {
        Gate::authorize('manage-users');

        // Extract and apply privilege fields explicitly
        if (array_key_exists('role', $data)) {
            $user->role = $data['role'];
            unset($data['role']);
        }
        if (array_key_exists('is_active', $data)) {
            $user->is_active = $data['is_active'];
            unset($data['is_active']);
        }
        if (array_key_exists('status', $data)) {
            $user->status = $data['status'];
            unset($data['status']);
        }

        $user->fill($data);
        $user->save();

        return $user->refresh();
    }

    public function activateUser(User $user): User
    {
        Gate::authorize('manage-users');

        $user->is_active = true;
        $user->status = 'active';
        $user->save();

        return $user->refresh();
    }

    public function deactivateUser(User $user): User
    {
        Gate::authorize('manage-users');

        $user->is_active = false;
        $user->status = 'deactivated';
        $user->deactivated_at = now();
        $user->save();

        $user->tokens()->delete();
        UserSuspended::dispatch($user, auth()->user(), 'Admin deactivated user account');

        return $user->refresh();
    }

    public function adminResetPassword(User $user, string $newPassword): User
    {
        Gate::authorize('manage-users');

        return DB::transaction(function () use ($user, $newPassword): User {
            /** @var User $lockedUser */
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
            $this->setUserPassword->execute($lockedUser, $newPassword);

            return $lockedUser->refresh();
        });
    }

    public function deleteUser(User $user): void
    {
        Gate::authorize('manage-users');

        $user->delete();
    }
}
