<?php

namespace App\Providers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register(): void
    {
        //
    }

    /**
     * Boot the authentication services for the application.
     *
     * @return void
     */
    public function boot(): void
    {
        // Here you may define how you wish users to be authenticated for your Lumen
        // application. The callback which receives the incoming request instance
        // should return either a User instance or null. You're free to obtain
        // the User instance via an API token or any other method necessary.

        // \App\Providers\Passport\LumenPassport::routes();

        /*

        //commented this as routes are added in web/routes folder

        \App\Providers\Passport\LumenPassport::routes(function ($router) {
            $router->forAccessTokens();
            $router->forPersonalAccessTokens();
            $router->forTransientTokens();
        });*/

        // \App\Providers\Passport\LumenPassport::enablePasswordGrant();

        \App\Providers\Passport\LumenPassport::tokensExpireIn(Carbon::now()->addMinutes((int) env('REACT_ADMIN_APP_TOKENTIME')));

        \App\Providers\Passport\LumenPassport::refreshTokensExpireIn(Carbon::now()->addMinutes((int) env('REACT_ADMIN_APP_REFRESH_TOKENTIME')));

        $this->app['auth']->viaRequest('api', function ($request) {
            if ($request->input('api_token')) {
                return User::where('api_token', $request->input('api_token'))->first();
            }
        });
    }
}
