<?php

use App\Http\Middleware\PermissionMiddleware;
use App\Http\Middleware\PreventStaleAuthCache;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SetLocaleAndRuntimeConfig;
use App\Http\Middleware\SuperAdminMiddleware;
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
        $middleware->trustProxies(at: '*');

        $middleware->web(append: [
            SetLocaleAndRuntimeConfig::class,
            PreventStaleAuthCache::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request) {
            return ($request->is('user') || $request->is('user/*'))
                ? route('user.login')
                : route('login');
        });

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'super_admin' => SuperAdminMiddleware::class,
            'nocache' => PreventStaleAuthCache::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
