<?php

use App\Shared\Http\ApiExceptionRenderer;
use App\Shared\Http\Middleware\EnsureAppKey;
use App\Shared\Http\Middleware\EnsureCorsOrigin;
use App\Shared\Http\Middleware\EnsureTrustedHost;
use App\Shared\Http\Middleware\Idempotency;
use App\Shared\Http\Middleware\NormalizeInput;
use App\Shared\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\HandleCors;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->remove(HandleCors::class);
        $middleware->redirectGuestsTo(fn () => null);
        $middleware->append([SecurityHeaders::class, EnsureTrustedHost::class, EnsureCorsOrigin::class]);
        $middleware->api(prepend: [NormalizeInput::class]);

        $middleware->alias([
            EnsureAppKey::ALIAS => EnsureAppKey::class,
            Idempotency::ALIAS => Idempotency::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        ApiExceptionRenderer::register($exceptions);
    })->create();
