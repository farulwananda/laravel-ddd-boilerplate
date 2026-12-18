<?php

use App\Shared\Http\ApiExceptionRenderer;
use App\Shared\Http\Middleware\EnsureAppKey;
use App\Shared\Http\Middleware\EnsureCorsOrigin;
use App\Shared\Http\Middleware\EnsureTrustedHost;
use App\Shared\Http\Middleware\Idempotency;
use App\Shared\Http\Middleware\NormalizeBooleanInput;
use App\Shared\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\HandleCors;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // EnsureCorsOrigin answers CORS (and rejects unknown origins), so Laravel's HandleCors is off.
        $middleware->remove(HandleCors::class);
        $middleware->append([SecurityHeaders::class, EnsureTrustedHost::class, EnsureCorsOrigin::class]);
        $middleware->api(append: [NormalizeBooleanInput::class]);

        $middleware->alias([
            'abilities' => CheckAbilities::class,
            EnsureAppKey::ALIAS => EnsureAppKey::class,
            Idempotency::ALIAS => Idempotency::class,
        ]);

        // Authenticated API routes accept access tokens only, never refresh tokens.
        $middleware->group('auth.access', ['auth:sanctum', 'abilities:access']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        ApiExceptionRenderer::register($exceptions);
    })->create();
