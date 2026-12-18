<?php

return [
    // Cache store for replayed responses and the per-key lock; null uses the default store. Prefer Redis in production.
    'store' => env('IDEMPOTENCY_STORE') ?: null,

    'lifetime_seconds' => max(60, (int) env('IDEMPOTENCY_LIFETIME_SECONDS', 86400)),

    'lock_seconds' => max(1, (int) env('IDEMPOTENCY_LOCK_SECONDS', 30)),
];
