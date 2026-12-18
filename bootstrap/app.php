<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            foreach (config('tenancy.central_domains') as $centralDomain) {
                Route::middleware('web')
                    ->domain($centralDomain)
                    ->group(base_path('routes/web.php'));
            }
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn (Request $request): string => $request->is('portal', 'portal/*')
            ? route('tenant.portal.login')
            : route('filament.dashboard.auth.login'));
        $middleware->redirectUsersTo(fn (Request $request): string => $request->is('portal', 'portal/*')
            ? route('tenant.portal.home')
            : route('filament.dashboard.pages.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
