<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PublicCacheHeaders
{
    public function handle(Request $request, Closure $next, int $maxAge = 60, int $staleWhileRevalidate = 300): Response
    {
        /** @var Response $response */
        $response = $next($request);

        if (
            $request->isMethod('GET')
            && $response->getStatusCode() === 200
            && ! $request->headers->has('Authorization')
        ) {
            $response->headers->set(
                'Cache-Control',
                "public, max-age={$maxAge}, stale-while-revalidate={$staleWhileRevalidate}"
            );
        }

        return $response;
    }
}
