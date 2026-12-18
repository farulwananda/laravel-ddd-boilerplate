<?php

$list = fn (?string $value): array => array_values(array_filter(array_map('trim', explode(',', (string) $value))));

return [
    // Browser origins allowed to call the API (EnsureCorsOrigin), e.g. https://app.example.com,https://admin.example.com.
    'allowed_origins' => $list(env('CORS_ALLOWED_ORIGINS')),

    // Hosts this API answers on (EnsureTrustedHost); `*.example.com` covers subdomains. Empty allows any host: set it in production.
    'trusted_hosts' => array_map(strtolower(...), $list(env('APP_TRUSTED_HOSTS'))),

    'headers' => [
        'hsts' => filter_var(env('SECURITY_HEADERS_HSTS', true), FILTER_VALIDATE_BOOL),
    ],
];
