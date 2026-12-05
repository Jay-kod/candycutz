<?php

namespace App\Http\Resources;

use App\Models\Facility;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/** @mixin Facility */
class FacilityResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $full = $this->publicImageUrl($this->image_path);
        $thumb = $this->thumbnailUrl($this->image_path);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'image' => $full ? [
                'thumb' => $thumb,
                'full' => $full,
                'width' => $this->image_width,
                'height' => $this->image_height,
            ] : null,
            'image_alt' => $this->image_alt ?: $this->name,
            'is_active' => (bool) $this->is_active,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    private function publicImageUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return url('storage/'.ltrim($path, '/'));
    }

    private function thumbnailUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        $normalized = ltrim($path, '/');
        $directory = dirname($normalized);
        $base = basename($normalized);
        $thumb = ($directory === '.' ? '' : $directory.'/').(str_starts_with($base, 'thumb_') ? $base : 'thumb_'.$base);

        return Storage::disk('public')->exists($thumb)
            ? url('storage/'.$thumb)
            : $this->publicImageUrl($normalized);
    }
}
