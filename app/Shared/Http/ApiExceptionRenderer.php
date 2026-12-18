<?php

namespace App\Shared\Http;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Renders every error in the ApiEnvelope, on every path (this app is an API only, so /up and unknown URLs answer JSON too). Only ApiException and validation errors carry their own text; any
 * other exception answers the generic text of its status, so framework and internal details never leak.
 */
final class ApiExceptionRenderer
{
    public static function register(Exceptions $exceptions): void
    {
        $exceptions->dontReport([ApiException::class]);
        $exceptions->shouldRenderJsonWhen(fn (): bool => true);
        $exceptions->render(fn (Throwable $e): JsonResponse => self::render($e));
    }

    private static function render(Throwable $e): JsonResponse
    {
        return match (true) {
            $e instanceof ApiException => ApiEnvelope::error($e->status, $e->getMessage()),
            $e instanceof ValidationException => ApiEnvelope::error($e->status, __('api.http.validation_failed'), $e->errors()),
            $e instanceof AuthenticationException => ApiEnvelope::error(401, __('api.http.unauthenticated')),
            $e instanceof ThrottleRequestsException => ApiEnvelope::error(429, __('api.http.too_many_attempts'), headers: $e->getHeaders()),
            $e instanceof HttpExceptionInterface => ApiEnvelope::error($e->getStatusCode(), self::genericMessage($e->getStatusCode()), headers: $e->getHeaders()),
            default => ApiEnvelope::error(500, __('api.http.server_error')),
        };
    }

    private static function genericMessage(int $status): string
    {
        return match (true) {
            $status === 400 => __('api.http.bad_request'),
            $status === 401 => __('api.http.unauthenticated'),
            $status === 403 => __('api.http.forbidden'),
            $status === 404 => __('api.http.not_found'),
            $status === 405 => __('api.http.method_not_allowed'),
            $status === 413 => __('api.http.payload_too_large'),
            $status === 503 => __('api.http.service_unavailable'),
            $status >= 500 => __('api.http.server_error'),
            default => __('api.http.not_processable'),
        };
    }
}
