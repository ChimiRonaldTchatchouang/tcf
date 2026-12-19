<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\TouchLastActive;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Front servi par le même domaine : session par cookie + CSRF (Sanctum SPA).
        $middleware->statefulApi();
        $middleware->api(append: [SetLocale::class]);
        // Le POST « un clic » des messageries (List-Unsubscribe-Post) n'a pas de jeton CSRF : l'URL signée suffit.
        $middleware->validateCsrfTokens(except: ['email/desabonnement/*']);
        $middleware->alias(['active' => TouchLastActive::class, 'admin' => EnsureAdmin::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
