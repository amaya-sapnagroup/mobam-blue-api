<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        /* $middleware->alias([
            'cors' => \App\Http\Middleware\CorsMiddleware::class,
            'json.response' => \App\Http\Middleware\ForceJsonResponseMiddleware::class,
            'access' => \App\Http\Middleware\AccessMiddleware::class,
        ]); */

        $middleware->alias([
            'auth' => App\Http\Middleware\Authenticate::class,
            'client' => \Laravel\Passport\Http\Middleware\CheckClientCredentials::class,
            'cors' => \Illuminate\Http\Middleware\HandleCors::class,
            'access' => App\Http\Middleware\AccessMiddleware::class,
            'json.response' => \App\Http\Middleware\ForceJsonResponseMiddleware::class,
        ]);

    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
