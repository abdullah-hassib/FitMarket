<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AuthRateLimitServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('registration', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('login', function (Request $request): array {
            $username = $request->input('username');
            $username = is_string($username) ? Str::lower(substr($username, 0, 400)) : '';
            $ip = $request->ip();

            return [
                Limit::perMinute(30)->by("ip:$ip"),
                Limit::perMinute(6)->by("account:$ip:$username"),
            ];
        });
    }
}
