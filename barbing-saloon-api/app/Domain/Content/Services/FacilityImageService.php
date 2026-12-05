<?php

declare(strict_types=1);

namespace App\Domain\Content\Services;

use App\Domain\Shared\Actions\SecureImageUpload;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class FacilityImageService
{
    /** @return array{path: string, width: ?int, height: ?int} */
    public function store(UploadedFile $file): array
    {
        $path = (new SecureImageUpload)->execute($file, 'facilities', 'public');

        if (! str_ends_with(strtolower($path), '.webp')) {
            Storage::disk('public')->delete($path);
            throw ValidationException::withMessages([
                'image' => ['The image could not be safely converted to WebP.'],
            ]);
        }

        $contents = Storage::disk('public')->get($path);
        $dimensions = @getimagesizefromstring((string) $contents);

        return [
            'path' => $path,
            'width' => is_array($dimensions) ? (int) $dimensions[0] : null,
            'height' => is_array($dimensions) ? (int) $dimensions[1] : null,
        ];
    }

    public function delete(?string $path): void
    {
        if (! $path) {
            return;
        }

        Storage::disk('public')->delete($path);

        $normalized = ltrim($path, '/');
        $directory = dirname($normalized);
        $base = basename($normalized);
        $thumb = ($directory === '.' ? '' : $directory.'/').'thumb_'.$base;
        Storage::disk('public')->delete($thumb);
    }
}
