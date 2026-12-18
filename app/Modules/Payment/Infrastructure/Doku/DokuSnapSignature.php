<?php

namespace App\Modules\Payment\Infrastructure\Doku;

use App\Modules\Payment\Domain\Exceptions\PaymentGatewayException;

/**
 * DOKU SNAP signatures.
 *
 * @see https://developers.doku.com/get-started-with-doku-api/signature-component/snap/asymmetric-signature
 * @see https://developers.doku.com/get-started-with-doku-api/signature-component/snap/symmetric-signature
 */
final class DokuSnapSignature
{
    /**
     * X-SIGNATURE for the B2B access token: SHA256withRSA over "clientId|timestamp", base64.
     */
    public static function forAccessToken(string $clientId, string $timestamp, string $privateKeyPem, ?string $passphrase = null): string
    {
        $privateKey = openssl_pkey_get_private($privateKeyPem, $passphrase ?? '')
            ?: throw new PaymentGatewayException('The DOKU private key cannot be read.');

        if (! openssl_sign($clientId.'|'.$timestamp, $signature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new PaymentGatewayException('Signing the DOKU access token request failed.');
        }

        return base64_encode($signature);
    }

    /**
     * X-SIGNATURE for transactions and notifications: HMAC-SHA512 with the client secret over
     * "METHOD:path:accessToken:lowercase(hex(sha256(minifiedBody))):timestamp", base64.
     */
    public static function forTransaction(string $method, string $path, string $accessToken, string $minifiedBody, string $timestamp, string $clientSecret): string
    {
        $stringToSign = implode(':', [
            strtoupper($method),
            $path,
            $accessToken,
            strtolower(hash('sha256', $minifiedBody)),
            $timestamp,
        ]);

        return base64_encode(hash_hmac('sha512', $stringToSign, $clientSecret, true));
    }

    /**
     * Encode a body the same way for sending and for signing.
     *
     * @param  array<string, mixed>  $body
     */
    public static function minify(array $body): string
    {
        return json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
