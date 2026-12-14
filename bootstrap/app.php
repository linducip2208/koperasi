<?php

use App\Http\Middleware\RequirePair;
use App\Http\Middleware\ResolveTenantFromUser;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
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
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            RequirePair::class,
            ResolveTenantFromUser::class,
            SecurityHeaders::class,
            SetLocale::class,
        ]);
        // Webhook gateway tidak bisa kirim CSRF token — keamanan via
        // signature HMAC + idempotency di controller, bukan CSRF.
        $middleware->validateCsrfTokens(except: [
            'webhooks/payment/*',
        ]);
        $middleware->alias([
            'tenant' => ResolveTenantFromUser::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
