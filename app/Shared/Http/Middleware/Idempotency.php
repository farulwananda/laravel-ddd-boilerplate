<?php

namespace App\Shared\Http\Middleware;

use App\Shared\Http\ApiEnvelope;
use App\Shared\Http\ApiHeaders;
use Closure;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use LogicException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Idempotency-Key (Stripe-style): a create sent again with the same key and body
 * returns the first response (with `Idempotent-Replayed: true`) instead of running twice. Requests without the header
 * pass through. The same key with another body answers 422; a request still running with the key answers 409.
 * 5xx and 422 answers are not stored, so the client may retry them.
 */
class Idempotency
{
    public const ALIAS = 'idempotency';

    private const KEY_PATTERN = '/^[A-Za-z0-9_\-]{1,255}$/';

    public function handle(Request $request, Closure $next): Response
    {
        $key = trim((string) $request->header(ApiHeaders::IDEMPOTENCY_KEY, ''));
        if ($key === '' || ! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $next($request);
        }

        if (preg_match(self::KEY_PATTERN, $key) !== 1) {
            return ApiEnvelope::error(422, __('api.idempotency.key_invalid'));
        }

        $scope = $request->user() !== null ? 'u:'.$request->user()->getAuthIdentifier() : 'ip:'.$request->ip();
        $cacheKey = 'idempotency:'.$scope.':'.hash('sha256', $key);
        $signature = hash('sha256', $request->method().' '.$request->path().' '.$request->getContent());

        if (($replay = $this->storedResponse($cacheKey, $signature)) !== null) {
            return $replay;
        }

        $lock = $this->lockProvider()->lock($cacheKey.':lock', (int) config('idempotency.lock_seconds'));
        if (! $lock->get()) {
            return ApiEnvelope::error(409, __('api.idempotency.in_progress'));
        }

        try {
            // Another request may have finished between the first look and taking the lock.
            if (($replay = $this->storedResponse($cacheKey, $signature)) !== null) {
                return $replay;
            }

            $response = $next($request);
            $status = $response->getStatusCode();

            if ($status < 500 && $status !== 422) {
                $this->store()->put($cacheKey, [
                    'signature' => $signature,
                    'status' => $status,
                    'headers' => array_diff_key($response->headers->all(), array_flip(['date', 'set-cookie'])),
                    'body' => (string) $response->getContent(),
                ], (int) config('idempotency.lifetime_seconds'));
            }

            return $response;
        } finally {
            $lock->release();
        }
    }

    private function store(): Repository
    {
        return Cache::store(config('idempotency.store'));
    }

    private function lockProvider(): LockProvider
    {
        $store = $this->store()->getStore();

        return $store instanceof LockProvider ? $store : throw new LogicException('The idempotency cache store must support locks.');
    }

    /**
     * The stored answer for this key, a 422 when the key was used for another body, or null when nothing is stored.
     *
     * @phpstan-impure reads the cache, which another request may fill in the meantime
     */
    private function storedResponse(string $cacheKey, string $signature): ?Response
    {
        $cached = $this->store()->get($cacheKey);

        if (! is_array($cached)) {
            return null;
        }

        if ($cached['signature'] !== $signature) {
            return ApiEnvelope::error(422, __('api.idempotency.key_reused'));
        }

        $response = response($cached['body'], $cached['status'], $cached['headers']);
        $response->headers->set(ApiHeaders::IDEMPOTENT_REPLAYED, 'true');

        return $response;
    }
}
