<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Signs suspended users out on their next request, on pages and on the JSON API. */
class EnsureNotSuspended
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user?->isSuspended()) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['error' => 'This account is suspended.', 'code' => 'ACCOUNT_SUSPENDED'], 403);
        }

        return redirect('/auth?mode=login')->withErrors(['email' => 'This account is suspended. Please contact support.']);
    }
}
