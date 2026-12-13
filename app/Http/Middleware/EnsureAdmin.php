<?php

namespace App\Http\Middleware;

use App\Exceptions\AppException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Admin = email in ADMIN_EMAILS. No role column. */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $isApi = $request->is('api/*');

        if (! $user) {
            if ($isApi) {
                throw new AppException(401, 'Please sign in to continue.', 'AUTH_REQUIRED');
            }

            return redirect('/auth?mode=login&next=/admin');
        }

        if (! $user->isAdmin()) {
            if ($isApi) {
                throw new AppException(403, 'Admin access required.', 'ADMIN_REQUIRED');
            }

            return redirect('/admin-access-denied');
        }

        return $next($request);
    }
}
