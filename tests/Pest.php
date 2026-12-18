<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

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
