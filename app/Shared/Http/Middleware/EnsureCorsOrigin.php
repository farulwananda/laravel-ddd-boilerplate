<?php

namespace App\Shared\Http\Middleware;

use App\Shared\Http\ApiException;
use App\Shared\Http\ApiHeaders;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Answers CORS in place of Laravel's HandleCors and rejects browser requests from origins outside
 * `security.allowed_origins`.
 */
class EnsureCorsOrigin
{
    public function handle(Request $request, Closure $next): Response
    {
        $origin = trim((string) $request->headers->get('Origin', ''));

        // No Origin header means a same-origin call, a server (such as a DOKU webhook) or a native app, none of
        // which CORS protects against; the app key and bearer token guard those.
        if ($origin === '') {
            return $next($request);
        }

        if (! in_array($origin, config('security.allowed_origins'), true)) {
            throw new ApiException(403, __('api.http.cors_denied'));
        }

        if ($request->isMethod('OPTIONS')) {
            return $this->withCorsHeaders(response()->noContent(), $origin);
        }

        return $this->withCorsHeaders($next($request), $origin);
    }

    private function withCorsHeaders(Response $response, string $origin): Response
    {
        $response->headers->set('Access-Control-Allow-Origin', $origin);
        $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
        $response->headers->set('Access-Control-Allow-Headers', implode(', ', ApiHeaders::CORS_ALLOWED));
        $response->headers->set('Access-Control-Expose-Headers', ApiHeaders::IDEMPOTENT_REPLAYED);
        $response->headers->set('Access-Control-Max-Age', '600');
        $response->headers->set('Vary', 'Origin');

        return $response;
    }
}
