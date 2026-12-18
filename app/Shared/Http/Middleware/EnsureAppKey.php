<?php

namespace App\Shared\Http\Middleware;

use App\Shared\Http\ApiException;
use App\Shared\Http\ApiHeaders;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only the app's own clients (frontend, mobile, backoffice) may call the client and backoffice routes: they send
 * `app.api_key` in the X-Api-Key header. Fails closed: with no key configured every request is refused.
 */
class EnsureAppKey
{
    public const ALIAS = 'private.api';

    public function handle(Request $request, Closure $next): Response
    {
        $apiKey = trim((string) $request->header(ApiHeaders::API_KEY));
        $validApiKey = trim((string) config('app.api_key'));

        if ($validApiKey === '' || $apiKey === '' || ! hash_equals($validApiKey, $apiKey)) {
            throw new ApiException(401, __('api.http.api_key_invalid'));
        }

        return $next($request);
    }
}
