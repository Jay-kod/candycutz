<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Identity\Actions\CreateBarber;
use App\Domain\Identity\Actions\DeleteBarber;
use App\Domain\Identity\Actions\GetBarberAnalytics;
use App\Domain\Identity\Actions\GetBarberDashboard;
use App\Domain\Identity\Actions\GetBarberSchedule;
use App\Domain\Identity\Actions\StoreBlockedPeriod;
use App\Domain\Identity\Actions\UpdateBarber;
use App\Domain\Identity\Actions\UpdateBarberAccount;
use App\Domain\Identity\Actions\UpdateBarberSchedule;
use App\Domain\Identity\Actions\UpdateBarberStatus;
use App\Domain\Identity\Services\CustomerService;
use App\Domain\Identity\Services\UsernameIdentityService;
use App\Domain\Media\Services\MediaUploadActivityRecorder;
use App\Domain\Shared\Actions\SecureImageUpload;
use App\Domain\Shared\Services\CatalogueCache;
use App\Http\Resources\Api\V1\AuthUserResource;
use App\Http\Resources\BarberResource;
use App\Http\Responses\ApiResponse;
use App\Models\Barber;
use App\Models\BlockedPeriod;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BarberApiController
{
    use AuthorizesRequests;

    public function index(Request $request): JsonResponse
    {
        $query = Barber::query()
            ->with(['user', 'workingHours'])
            ->orderBy('display_order')
            ->orderByDesc('rating');

        if (! $request->is('api/v1/admin/barbers*')) {
            $query->activeForBooking();
        }

        $barbers = $query->get();

        return ApiResponse::success(BarberResource::collection($barbers), 'Barbers retrieved successfully');
    }

    public function dashboard(Request $request, GetBarberDashboard $action): JsonResponse
    {
        $user = $request->user();
        $barber = $user->barber;
        if (! $barber) {
            return ApiResponse::error('Authenticated user is not an active barber.', [], 403, 'FORBIDDEN_ROLE');
        }

        $data = $action->execute($barber);

        return ApiResponse::success($data, 'Barber dashboard loaded');
    }

    public function analytics(Request $request, GetBarberAnalytics $action): JsonResponse
    {
        $user = $request->user();
        $barber = $user->barber;

        if (! $barber) {
            return ApiResponse::error('Authenticated user is not an active barber.', [], 403, 'FORBIDDEN_ROLE');
        }

        $validated = $request->validate([
            'range' => ['sometimes', 'string', 'in:7d,30d,month,all'],
        ]);

        return ApiResponse::success(
            $action->execute($barber, $validated['range'] ?? '7d'),
            'Barber analytics loaded'
        );
    }

    public function account(Request $request): JsonResponse
    {
        $user = $request->user();
        $barber = $user->barber;

        return ApiResponse::success([
            'user' => new AuthUserResource($user),
            'barber' => $barber ? new BarberResource($barber) : null,
            'account_activities' => app(CustomerService::class)->recentAccountActivities($user),
        ], 'Account details loaded');
    }

    public function updateAccount(Request $request, UpdateBarberAccount $action, SecureImageUpload $imageUpload): JsonResponse
    {
        $user = $request->user();
        $barber = $user->barber;

        if ($barber) {
            $this->authorize('update', $barber);
        }

        $data = $request->validate([
            'name' => 'sometimes|string',
            'email' => 'sometimes|string|email|max:255|unique:users,email,'.$request->user()->id,
            'phone' => 'sometimes|nullable|string',
            'bio' => 'sometimes|string|nullable',
            'specialties' => 'sometimes|array',
            'specialties.*' => 'string|max:50',
            'experience_years' => 'sometimes|integer|min:0|max:80',
            'instagram_url' => 'sometimes|string|nullable',
            'avatar' => 'sometimes|nullable|image|max:5120',
            'cover_image' => 'sometimes|nullable|image|max:5120',
            'remove_avatar' => 'sometimes|nullable|boolean',
            'remove_cover_image' => 'sometimes|nullable|boolean',
            'bank_name' => 'sometimes|string|nullable|max:100',
            'account_name' => 'sometimes|string|nullable|max:100',
            'account_number' => 'sometimes|string|nullable|max:30',
        ]);

        $rawAvatar = null;
        $rawCover = null;
        if ($request->boolean('remove_avatar') || $request->input('remove_avatar') === '1' || $request->input('remove_avatar') === 'true') {
            $data['avatar'] = null;
        } elseif ($request->hasFile('avatar')) {
            $rawAvatar = $imageUpload->storeFast($request->file('avatar'), 'user-media/'.$user->id.'/avatar', 'local');
            $data['avatar'] = $rawAvatar;
        } else {
            unset($data['avatar']);
        }

        if ($request->boolean('remove_cover_image') || $request->input('remove_cover_image') === '1' || $request->input('remove_cover_image') === 'true') {
            $data['cover_image'] = null;
        } elseif ($request->hasFile('cover_image')) {
            $rawCover = $imageUpload->storeFast($request->file('cover_image'), 'user-media/'.$user->id.'/cover', 'local');
            $data['cover_image'] = $rawCover;
        } else {
            unset($data['cover_image']);
        }

        unset($data['remove_avatar'], $data['remove_cover_image']);

        $action->execute($user, $data);

        $recorder = app(MediaUploadActivityRecorder::class);

        if ($rawAvatar !== null) {
            $recorder->recordUpload(
                actor: $user,
                contextLabel: 'Barber Profile Photo',
                target: $user,
                file: $request->file('avatar'),
                actionUrl: '/superadmin/barbers',
            );

            $imageUpload->dispatchOptimization(
                rawPath: $rawAvatar,
                disk: 'local',
                modelClass: User::class,
                modelKey: $user->id,
                attribute: 'avatar',
                prefixStorage: false,
                actorUserId: $user->id,
                cacheEntity: 'barbers',
            );
        }
        if ($rawCover !== null) {
            $recorder->recordUpload(
                actor: $user,
                contextLabel: 'Barber Cover Photo',
                target: $user,
                file: $request->file('cover_image'),
                actionUrl: '/superadmin/barbers',
            );

            $imageUpload->dispatchOptimization(
                rawPath: $rawCover,
                disk: 'local',
                modelClass: User::class,
                modelKey: $user->id,
                attribute: 'cover_image',
                prefixStorage: false,
                actorUserId: $user->id,
                cacheEntity: 'barbers',
            );
        }

        return ApiResponse::success([
            'user' => new AuthUserResource($user->refresh()),
            'barber' => $barber ? new BarberResource($barber->refresh()) : null,
            'account_activities' => app(CustomerService::class)->recentAccountActivities($user),
        ], 'Account updated');
    }

    public function updateUsername(Request $request, UsernameIdentityService $service): JsonResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:30'],
        ]);

        try {
            $user = $service->updateUsername($request->user(), $validated['username']);
        } catch (\Exception $e) {
            return ApiResponse::error($e->getMessage(), [], 422, 'USERNAME_UPDATE_FAILED');
        }

        return ApiResponse::success(new AuthUserResource($user->refresh()), 'Username updated');
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $query = Barber::query()
            ->with(['user', 'workingHours', 'testimonials.customer']);

        if (! $request->is('api/v1/admin/barbers*')) {
            $query->activeForBooking();
        }

        $barber = $query->find($id);

        if (! $barber) {
            return ApiResponse::error("Barber #{$id} not found.", [], 404, 'RESOURCE_NOT_FOUND');
        }

        return ApiResponse::success(new BarberResource($barber), 'Barber details retrieved');
    }

    public function updateChairStatus(Request $request): JsonResponse
    {
        $user = $request->user();
        $barber = $user->barber;

        if (! $barber) {
            return ApiResponse::error('Authenticated user is not an active barber.', [], 403, 'FORBIDDEN_ROLE');
        }

        $this->authorize('update', $barber);

        if ($request->has('chair_status') && ! $request->has('status')) {
            $request->merge(['status' => $request->input('chair_status')]);
        }

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:free,busy,break,offline'],
        ]);

        $barber->update([
            'chair_status' => $validated['status'],
            'is_available' => $validated['status'] !== 'offline',
        ]);

        return ApiResponse::success(new BarberResource($barber->refresh()), 'Chair status updated successfully');
    }

    public function updateMyStatus(Request $request): JsonResponse
    {
        $user = $request->user();
        $barber = $user->barber;

        if (! $barber) {
            return ApiResponse::error('Authenticated user is not an active barber.', [], 403, 'FORBIDDEN_ROLE');
        }

        $this->authorize('update', $barber);

        $status = (string) $request->input('status', 'active');
        $isAvailable = $request->boolean('is_available', in_array($status, ['active', 'free'], true));
        $chairStatus = match ($status) {
            'active', 'free' => 'free',
            'on_leave', 'offline' => 'offline',
            'suspended' => 'offline',
            default => 'busy',
        };

        $barber->update([
            'is_available' => $isAvailable,
            'chair_status' => $chairStatus,
        ]);

        return ApiResponse::success([
            'status' => $isAvailable ? 'active' : 'on_leave',
            'is_available' => (bool) $barber->is_available,
            'chair_status' => $barber->chair_status,
        ], 'Barber status updated');
    }

    public function schedule(Request $request, GetBarberSchedule $action): JsonResponse
    {
        $user = $request->user();
        $barber = $user->barber;

        if (! $barber) {
            return ApiResponse::error('Authenticated user is not an active barber.', [], 403, 'FORBIDDEN_ROLE');
        }

        $schedule = $action->execute($barber);

        return ApiResponse::success($schedule, 'Barber schedule retrieved');
    }

    public function updateSchedule(Request $request, UpdateBarberSchedule $updateAction, GetBarberSchedule $getAction): JsonResponse
    {
        $user = $request->user();
        $barber = $user->barber;

        if (! $barber) {
            return ApiResponse::error('Authenticated user is not an active barber.', [], 403, 'FORBIDDEN_ROLE');
        }

        $this->authorize('update', $barber);

        $hours = $request->input('schedule', $request->input('working_hours', []));
        if (is_array($hours)) {
            $updateAction->execute($barber, $hours);
        }

        return ApiResponse::success($getAction->execute($barber), 'Barber schedule updated');
    }

    public function blockedPeriods(Request $request): JsonResponse
    {
        $user = $request->user();
        $barber = $user->barber;

        if (! $barber) {
            return ApiResponse::error('Authenticated user is not an active barber.', [], 403, 'FORBIDDEN_ROLE');
        }

        $periods = BlockedPeriod::where('barber_id', $barber->id)
            ->where('end_datetime', '>=', now()->startOfDay())
            ->orderBy('start_datetime')
            ->get();

        return ApiResponse::success($periods, 'Blocked periods retrieved');
    }

    public function storeBlockedPeriod(Request $request, StoreBlockedPeriod $action): JsonResponse
    {
        $user = $request->user();
        $barber = $user->barber;

        if (! $barber) {
            return ApiResponse::error('Authenticated user is not an active barber.', [], 403, 'FORBIDDEN_ROLE');
        }

        $this->authorize('update', $barber);

        $validated = $request->validate([
            'start_datetime' => ['required', 'date'],
            'end_datetime' => ['required', 'date', 'after:start_datetime'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $period = $action->execute($barber, $user->id, $validated);

        return ApiResponse::success($period, 'Time block created successfully', 201);
    }

    public function deleteBlockedPeriod(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $barber = $user->barber;

        if (! $barber) {
            return ApiResponse::error('Authenticated user is not an active barber.', [], 403, 'FORBIDDEN_ROLE');
        }

        $this->authorize('update', $barber);

        $period = BlockedPeriod::where('barber_id', $barber->id)->where('id', $id)->first();
        if (! $period) {
            return ApiResponse::error("Blocked period #{$id} not found.", [], 404, 'RESOURCE_NOT_FOUND');
        }

        $period->delete();

        return ApiResponse::success(null, 'Blocked period deleted successfully');
    }

    // CRUD Methods from AdminApiController

    public function store(Request $request, CreateBarber $action): JsonResponse
    {
        $this->authorize('create', Barber::class);

        $data = $request->validate([
            'name' => 'required|string|min:2',
            'email' => 'required|email',
            'password' => 'nullable|string|min:6',
            'phone' => 'nullable|string',
            'experience_years' => 'nullable|integer',
            'specialties' => 'nullable',
            'bio' => 'nullable|string',
            'status' => ['nullable', 'string', Rule::in(Barber::STATUSES)],
            'bank_name' => 'nullable|string|max:100',
            'account_name' => 'nullable|string|max:100',
            'account_number' => 'nullable|string|max:50',
        ]);

        $barber = $action->execute($data);
        CatalogueCache::bust('barbers');

        return ApiResponse::success(new BarberResource($barber), 'Barber created', 201);
    }

    public function update(Request $request, int $id, UpdateBarber $action): JsonResponse
    {
        $barber = Barber::findOrFail($id);
        $this->authorize('update', $barber);

        $data = $request->validate([
            'name' => 'sometimes|string',
            'email' => 'sometimes|email',
            'password' => 'nullable|string|min:6',
            'phone' => 'nullable|string',
            'experience_years' => 'nullable|integer',
            'specialties' => 'nullable',
            'bio' => 'nullable|string',
            'status' => ['sometimes', 'nullable', 'string', Rule::in(Barber::STATUSES)],
            'bank_name' => 'nullable|string|max:100',
            'account_name' => 'nullable|string|max:100',
            'account_number' => 'nullable|string|max:50',
        ]);

        $updatedBarber = $action->execute($id, $data);
        CatalogueCache::bust('barbers');

        return ApiResponse::success(new BarberResource($updatedBarber), 'Barber updated');
    }

    public function updateStatus(Request $request, int $id, UpdateBarberStatus $action): JsonResponse
    {
        $barber = Barber::findOrFail($id);
        $this->authorize('update', $barber);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(Barber::STATUSES)],
        ]);

        $status = $validated['status'];
        $updatedBarber = $action->execute($id, $status);
        CatalogueCache::bust('barbers');

        return ApiResponse::success(new BarberResource($updatedBarber), 'Barber status updated');
    }

    public function destroy(int $id, DeleteBarber $action): JsonResponse
    {
        $barber = Barber::findOrFail($id);
        $this->authorize('delete', $barber);

        $action->execute($id);
        CatalogueCache::bust('barbers');

        return ApiResponse::success(null, 'Barber deleted');
    }
}
