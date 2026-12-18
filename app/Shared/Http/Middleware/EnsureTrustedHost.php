<?php

namespace App\Shared\Http\Middleware;

use App\Shared\Http\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only `security.trusted_hosts` (lower case; `*.example.com` covers subdomains) when the list is set.
 * Requests from inside the container (the Docker healthcheck on /up) pass: REMOTE_ADDR is the TCP peer, not a header.
 */
class EnsureTrustedHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $trustedHosts = config('security.trusted_hosts');
        if ($trustedHosts === [] || in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true)) {
            return $next($request);
        }

        $host = strtolower($request->getHost());
        foreach ($trustedHosts as $trustedHost) {
            if ($trustedHost === $host || (str_starts_with($trustedHost, '*.') && str_ends_with($host, substr($trustedHost, 1)))) {
                return $next($request);
            }
        }

        throw new ApiException(400, __('api.http.host_invalid'));
    }
}
