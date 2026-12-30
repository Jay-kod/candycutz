<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Domain\System\Services\DocumentationCatalogService;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DocumentationApiController
{
    private const SECURITY_HEADERS = [
        'Cache-Control' => 'private, no-store, max-age=0',
        'X-Robots-Tag' => 'noindex, nofollow',
    ];

    public function index(Request $request, DocumentationCatalogService $catalog): JsonResponse
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:120',
        ]);

        return ApiResponse::success(
            $catalog->listDocuments(isset($validated['search']) ? (string) $validated['search'] : null),
            'Documentation catalog retrieved.',
            200,
            self::SECURITY_HEADERS
        );
    }

    public function show(string $slug, DocumentationCatalogService $catalog): JsonResponse
    {
        $document = $catalog->getDocument($slug);

        if ($document === null) {
            return ApiResponse::error(
                'Documentation page not found.',
                [],
                404,
                'DOC_NOT_FOUND',
                headers: self::SECURITY_HEADERS
            );
        }

        return ApiResponse::success(
            $document,
            'Documentation page retrieved.',
            200,
            self::SECURITY_HEADERS
        );
    }

    public function openApi(DocumentationCatalogService $catalog): JsonResponse
    {
        $spec = $catalog->getOpenApiSpec();

        if ($spec === null) {
            return ApiResponse::error(
                'OpenAPI specification not found.',
                [],
                404,
                'OPENAPI_NOT_FOUND',
                headers: self::SECURITY_HEADERS
            );
        }

        return ApiResponse::success(
            $spec,
            'OpenAPI specification retrieved.',
            200,
            self::SECURITY_HEADERS
        );
    }
}
