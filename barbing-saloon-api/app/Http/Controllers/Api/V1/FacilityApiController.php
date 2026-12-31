<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Content\Services\FacilityImageService;
use App\Domain\Media\Services\MediaUploadActivityRecorder;
use App\Domain\Shared\Services\CatalogueCache;
use App\Http\Requests\Api\V1\Admin\StoreFacilityRequest;
use App\Http\Requests\Api\V1\Admin\UpdateFacilityRequest;
use App\Http\Resources\FacilityResource;
use App\Http\Responses\ApiResponse;
use App\Models\Facility;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FacilityApiController
{
    use AuthorizesRequests;

    public function index(): JsonResponse
    {
        $items = CatalogueCache::remember('facilities', 'public', function () {
            return FacilityResource::collection(
                Facility::query()
                    ->active()
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->get()
            )->resolve();
        });

        return ApiResponse::success($items, 'Facilities retrieved successfully');
    }

    public function adminIndex(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Facility::class);

        $query = Facility::query();
        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $paginator = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(
            min(100, max(1, $request->integer('per_page', 25)))
        );

        return ApiResponse::success([
            'items' => FacilityResource::collection($paginator->items())->resolve(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ], 'Facilities retrieved successfully');
    }

    public function store(StoreFacilityRequest $request, FacilityImageService $images): JsonResponse
    {
        $this->authorize('create', Facility::class);
        $validated = $request->validated();
        $image = $request->hasFile('image') ? $images->store($request->file('image')) : null;

        try {
            $facility = Facility::create([
                ...$validated,
                'image_path' => $image['path'] ?? null,
                'image_width' => $image['width'] ?? null,
                'image_height' => $image['height'] ?? null,
                'category' => 'amenity',
                'image_alt' => trim((string) $validated['name']),
                'is_active' => $request->boolean('is_active', false),
                'sort_order' => 0,
            ]);
        } catch (\Throwable $exception) {
            $images->delete($image['path'] ?? null);
            throw $exception;
        }

        $this->bustCache();

        if ($image !== null) {
            app(MediaUploadActivityRecorder::class)->recordUpload(
                actor: $request->user(),
                contextLabel: 'Facility Photo',
                target: $facility,
                targetLabel: $facility->name,
                file: $request->file('image'),
                actionUrl: '/superadmin/websites/about',
            );
        }

        return ApiResponse::success(new FacilityResource($facility), 'Facility created', 201);
    }

    public function show(Facility $facility): JsonResponse
    {
        $this->authorize('view', $facility);

        return ApiResponse::success(new FacilityResource($facility), 'Facility retrieved');
    }

    public function update(UpdateFacilityRequest $request, Facility $facility, FacilityImageService $images): JsonResponse
    {
        $this->authorize('update', $facility);
        $validated = $request->validated();
        $newImage = $request->hasFile('image') ? $images->store($request->file('image')) : null;
        $oldImage = $facility->image_path;

        try {
            $facility->fill($validated);
            $facility->image_alt = trim((string) $facility->name);
            if ($newImage) {
                $facility->image_path = $newImage['path'];
                $facility->image_width = $newImage['width'];
                $facility->image_height = $newImage['height'];
            }
            $facility->save();
        } catch (\Throwable $exception) {
            $images->delete($newImage['path'] ?? null);
            throw $exception;
        }

        if ($newImage) {
            $images->delete($oldImage);
            app(MediaUploadActivityRecorder::class)->recordUpload(
                actor: $request->user(),
                contextLabel: 'Facility Photo',
                target: $facility,
                targetLabel: $facility->name,
                file: $request->file('image'),
                actionUrl: '/superadmin/websites/about',
            );
        }
        $this->bustCache();

        return ApiResponse::success(new FacilityResource($facility->fresh()), 'Facility updated');
    }

    public function toggle(Facility $facility): JsonResponse
    {
        $this->authorize('update', $facility);
        $facility->update(['is_active' => ! $facility->is_active]);
        $this->bustCache();

        return ApiResponse::success(new FacilityResource($facility->fresh()), 'Facility status updated');
    }

    public function destroy(Facility $facility, FacilityImageService $images): JsonResponse
    {
        $this->authorize('delete', $facility);
        $oldImage = $facility->image_path;
        $facility->delete();
        $images->delete($oldImage);
        $this->bustCache();

        return ApiResponse::success(null, 'Facility deleted');
    }

    private function bustCache(): void
    {
        CatalogueCache::bust('facilities');
    }
}
