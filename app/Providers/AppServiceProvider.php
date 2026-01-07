<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
        \App\Providers\Passport\LumenPassport::enablePasswordGrant(); // important - otherwise login doesnt work
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
