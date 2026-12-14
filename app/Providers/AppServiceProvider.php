<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('vote-payment-status', function (Request $request): array {
            $voter = $request->user()?->getAuthIdentifier() ?? $request->ip();
            $order = $request->route()->originalParameter('order');

            return [
                Limit::perMinute(36)->by('voter:'.$voter),
                Limit::perMinute(12)->by('order:'.$voter.':'.$order),
            ];
        });
    }
}
