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
        RateLimiter::for('login', function (Request $request): array {
            $rawIdentifier = (string) ($request->input('phone') ?? $request->input('email') ?? $request->input('identifier') ?? $request->input('login') ?? '');
            $normalizedIdentifier = mb_strtolower(trim($rawIdentifier));
            $ip = (string) ($request->ip() ?? 'unknown');

            return [
                Limit::perMinute(6)->by($normalizedIdentifier.'|'.$ip),
                Limit::perMinute(20)->by('ip:'.$ip),
            ];
        });

        RateLimiter::for('sync', function (Request $request): Limit {
            $key = $request->user()?->id !== null
                ? 'user:'.$request->user()->id
                : 'ip:'.($request->ip() ?? 'unknown');

            return Limit::perMinute(30)->by($key);
        });
    }
}
