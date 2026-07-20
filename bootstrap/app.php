<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\NoCacheAuthPages;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware('web')->group(__DIR__.'/../routes/auth.php');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'no.cache' => NoCacheAuthPages::class,
        ]);

        // Apply no-cache headers to every web response so the browser cannot
        // restore authenticated pages from cache via the back/forward buttons
        // after the session has been destroyed.
        $middleware->appendToGroup('web', NoCacheAuthPages::class);

        $middleware->encryptCookies(except: [
            'booking_vehicle_id',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*')
                || $request->expectsJson(),
        );
    })->create();
