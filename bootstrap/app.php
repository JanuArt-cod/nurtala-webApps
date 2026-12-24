<?php

use App\Http\Middleware\EnsureAdminAccess;
use App\Http\Middleware\EnsurePermission;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Global agar tetap berjalan pada redirect auth, 403, 404, dan seluruh response /admin/*
        $middleware->append(SecurityHeaders::class);

        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);

        $middleware->alias([
            'admin.access' => EnsureAdminAccess::class,
            'permission' => EnsurePermission::class,
        ]);

        $middleware->redirectGuestsTo(fn (Request $request) =>
            $request->is('admin') || $request->is('admin/*')
                ? '/admin/login'
                : '/'
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();