<?php

namespace App\Providers;

use App\Helpers\ResponseUtil;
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
        RateLimiter::for('shortlinks-create', function (Request $request) {
            return Limit::perMinute((int) config('shortlinks.create_rate_limit', 30))
                ->by((string) $request->ip())
                ->response(function (Request $request, array $headers) {
                    return response()->json(ResponseUtil::makeError('Too many requests'), 429, $headers);
                });
        });
    }
}
