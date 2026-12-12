<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class RouteServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->configureRateLimiting();

        $this->routes(function (): void {
            Route::middleware('api')
                ->prefix('api/v1')
                ->name('api.v1.')
                ->group(base_path('routes/api/v1.php'));

            Route::middleware('web')->group(base_path('routes/web.php'));
        });
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(config('api.rate_limit'))
            ->by($request->user()?->id ?? $request->ip()));

        // Guards every endpoint that checks a password. The account is part of the key,
        // so one attacker cannot lock other people out from a different address.
        RateLimiter::for('password', function (Request $request): Limit {
            $email = $request->input('email');
            $account = $request->user()?->id ?? (is_string($email) ? Str::lower($email) : '');

            return Limit::perMinute(config('api.login_rate_limit'))->by("{$account}|{$request->ip()}");
        });
    }
}
