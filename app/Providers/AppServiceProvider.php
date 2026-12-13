<?php

namespace App\Providers;

use App\Services\PlanCatalog;
use App\Services\SiteMedia;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PlanCatalog::class);
        $this->app->singleton(SiteMedia::class);
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Reset emails link to our single update-password page.
        ResetPassword::createUrlUsing(fn ($user, string $token) => url('/auth/update-password').'?'.http_build_query([
            'token' => $token,
            'email' => $user->getEmailForPasswordReset(),
        ]));

        // AI endpoints: per user (falls back to IP).
        RateLimiter::for('ai', fn (Request $request) => Limit::perMinute(max(1, (int) config('innerspace.ai_rate_limit_per_minute')))
            ->by('ai:'.($request->user()?->id ?? $request->ip())));

        // Public safety-check: per IP.
        RateLimiter::for('safety-check', fn (Request $request) => Limit::perMinute(30)->by('safety:'.$request->ip()));

        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(10)->by('auth:'.$request->ip()));
    }
}
