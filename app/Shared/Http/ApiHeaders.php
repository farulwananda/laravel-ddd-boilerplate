<?php

namespace App\Shared\Http;

/** The request headers of this API beyond the HTTP ones; browsers may send only the ones CORS allows. */
final class ApiHeaders
{
    /** The app's key on every client and backoffice route (EnsureAppKey). */
    public const API_KEY = 'X-Api-Key';

    /** Makes a create safe to retry: the same key and payload return the same response (Idempotency). */
    public const IDEMPOTENCY_KEY = 'Idempotency-Key';

    /** Set on a response replayed for a repeated Idempotency-Key. */
    public const IDEMPOTENT_REPLAYED = 'Idempotent-Replayed';

    public const CORS_ALLOWED = ['Content-Type', 'Accept', 'Authorization', 'X-Requested-With', self::API_KEY, self::IDEMPOTENCY_KEY];
}
