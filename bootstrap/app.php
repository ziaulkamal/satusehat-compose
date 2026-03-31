<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\VerifyClientSignature;
use App\Http\Middleware\LogApiRequestResponse;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php', // Enables the routes/api.php file
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        // 1. Register as aliases so you can attach them to specific routes
        $middleware->alias([
            'client.signature' => VerifyClientSignature::class,
            'api.log'          => LogApiRequestResponse::class,
        ]);

        /* * OPTIONAL: If you want these middlewares to run on EVERY single
         * route inside routes/api.php automatically, uncomment this instead:
         *
         * $middleware->api(append: [
         * VerifyClientSignature::class,
         * LogApiRequestResponse::class,
         * ]);
         */
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
