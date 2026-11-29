<?php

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
        // Herd share (Expose) terminates HTTPS and forwards to the Mac; trust its X-Forwarded-* headers
        // so links, assets and Livewire calls use the public https URL.
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [\App\Http\Middleware\RememberBrand::class]);
        // The brand cookie is a plain flag, readable before sign-in.
        $middleware->encryptCookies(except: [\App\Support\Brand::COOKIE]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
