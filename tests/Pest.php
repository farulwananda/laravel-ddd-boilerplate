<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/**
 * Point the DOKU gateway at the sandbox with a throwaway RSA key and test credentials.
 */
function useDokuSandbox(): void
{
    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($key, $privateKeyPem);
    test()->publicKey = openssl_pkey_get_details($key)['key'];

    config(['services.doku' => array_replace_recursive(config('services.doku'), [
        'base_url' => 'https://api-sandbox.doku.com',
        'client_id' => 'BRN-TEST',
        'client_secret' => 'test-client-secret',
        'private_key' => $privateKeyPem,
        'virtual_account' => ['bca' => ['partner_service_id' => '19008']],
        'qris' => ['merchant_id' => 'M001', 'terminal_id' => 'T001', 'postal_code' => '12345'],
    ])]);
}

/**
 * Fake DOKU: the B2B token endpoint, then $transactionResponse for every other call.
 *
 * @param  array<string, mixed>  $transactionResponse
 */
function fakeDoku(array $transactionResponse): void
{
    Http::fake([
        '*/authorization/v1/access-token/b2b' => Http::response(['responseCode' => '2007300', 'accessToken' => 'b2b-token', 'expiresIn' => '900']),
        '*' => Http::response($transactionResponse),
    ]);
}
