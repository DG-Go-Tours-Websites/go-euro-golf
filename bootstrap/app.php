<?php

use App\Http\Middleware\CaptureTracking;
use App\Http\Middleware\EnsureAdminRole;
use App\Http\Middleware\MaintenanceMode;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [SecurityHeaders::class, MaintenanceMode::class, CaptureTracking::class]);
        // With a custom login address nothing may point to it: signed-out visitors get a plain 404 on /admin pages.
        $middleware->redirectGuestsTo(fn () => \App\Support\AdminLogin::custom() ? abort(404) : route('admin.login'));
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
        $middleware->alias(['admin.role' => EnsureAdminRole::class]);
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
