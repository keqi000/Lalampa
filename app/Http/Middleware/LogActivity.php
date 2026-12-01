<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->user() && in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true) && $response->getStatusCode() < 400) {
            $routeName = $request->route()?->getName();
            if ($routeName && str_starts_with($routeName, 'admin.')) {
                AuditLog::record(
                    'admin_action:' . $routeName,
                    null,
                    sprintf('%s %s', $request->method(), $request->path())
                );
            }
        }

        return $response;
    }
}
