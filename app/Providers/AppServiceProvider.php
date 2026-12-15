<?php

namespace App\Providers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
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
        if (config('session.secure') === null) {
            config(['session.secure' => app()->environment('production')]);
        }

        Cookie::setDefaultPathAndDomain(
            config('session.path'),
            config('session.domain'),
            config('session.secure'),
            config('session.same_site')
        );

        Auth::guard('web')->setRememberDuration(config('auth.guards.web.remember', 43200));
    }
}
