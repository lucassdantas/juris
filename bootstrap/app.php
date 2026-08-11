<?php

use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\EnsureWorkspaceBillingIsCurrent;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            AssignRequestId::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            EnsureUserIsActive::class,
            EnsureWorkspaceBillingIsCurrent::class,
        ]);

        // Quem chama o webhook é o Asaas, não um browser com sessão — não
        // há token CSRF possível. Autenticado por header, ver
        // AsaasWebhookController.
        $middleware->validateCsrfTokens(except: [
            'webhooks/asaas',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
