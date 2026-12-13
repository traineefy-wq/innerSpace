<?php

namespace App\Http\Middleware;

use App\Exceptions\AppException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Usage: ->middleware(['admin', 'admin.can:users.view']). Always after `admin`. */
class EnsureAdminPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        if ($request->user()?->hasPermission($permission)) {
            return $next($request);
        }

        if ($request->is('api/*') || $request->expectsJson()) {
            throw new AppException(403, 'You do not have permission to do that.', 'PERMISSION_DENIED');
        }

        return response()->view('admin.denied', [], 403);
    }
}
