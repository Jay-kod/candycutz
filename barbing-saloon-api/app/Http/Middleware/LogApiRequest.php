<?php

namespace App\Http\Middleware;

use App\Domain\Shared\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogApiRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethod('get')) {
            $routeName = $request->route()?->getName();
            $module = $routeName ? explode('.', $routeName)[0] : explode('/', trim($request->path(), '/'))[1] ?? 'api';

            AuditLogger::log(
                action: $request->method().' '.$request->path(),
                module: $module,
            );
        }

        return $response;
    }
}
