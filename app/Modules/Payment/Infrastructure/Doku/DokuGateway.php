<?php

namespace App\Modules\Payment\Infrastructure\Doku;

use App\Modules\Payment\Domain\Contracts\PaymentGateway;
use App\Modules\Payment\Domain\Data\PaymentInstruction;
use App\Modules\Payment\Domain\Data\QrisRequest;
use App\Modules\Payment\Domain\Data\VirtualAccountRequest;
use App\Modules\Payment\Domain\Enums\PaymentMethod;
use App\Modules\Payment\Domain\Enums\VirtualAccountBank;
use App\Modules\Payment\Domain\Exceptions\PaymentGatewayException;
use App\Modules\Payment\Domain\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use JsonException;

/**
 * DOKU Direct API over SNAP (Bank Indonesia standard).
 *
 * @see https://developers.doku.com/accept-payments/direct-api/snap/integration-guide/virtual-account
 * @see https://developers.doku.com/accept-payments/direct-api/snap/integration-guide/qris
 */
final class DokuGateway implements PaymentGateway
{
    private const string TOKEN_PATH = '/authorization/v1/access-token/b2b';

    private const string TOKEN_CACHE_KEY = 'doku:b2b-access-token';

    private const string CREATE_VA_PATH = '/virtual-accounts/bi-snap-va/v1.1/transfer-va/create-va';

    private const string GENERATE_QRIS_PATH = '/snap-adapter/b2b/v1.0/qr/qr-mpm-generate';

    private const string CHECK_VA_PATH = '/orders/v1.0/transfer-va/status';

    private const string QUERY_QRIS_PATH = '/snap-adapter/b2b/v1.0/qr/qr-mpm-query';

    /** SNAP `latestTransactionStatus` of a successful transaction. */
    private const string TRANSACTION_SUCCESS = '00';

    /**
     * @param  array{base_url: string, client_id: ?string, client_secret: ?string, private_key: ?string, private_key_passphrase: ?string, virtual_account: array<string, array{partner_service_id: ?string}>, qris: array{merchant_id: ?string, terminal_id: ?string, postal_code: ?string}}  $config
     */
    public function __construct(private array $config) {}

    public function createVirtualAccount(VirtualAccountRequest $request): PaymentInstruction
    {
        $partnerServiceId = str_pad(
            (string) ($this->config['virtual_account'][$request->bank->value]['partner_service_id'] ?? throw new PaymentGatewayException("DOKU partner service id for {$request->bank->value} is not configured.")),
            8,
            ' ',
            STR_PAD_LEFT,
        );

        $response = $this->transaction(self::CREATE_VA_PATH, [
            'partnerServiceId' => $partnerServiceId,
            'customerNo' => $request->customerNumber,
            'virtualAccountNo' => $partnerServiceId.$request->customerNumber,
            'virtualAccountName' => mb_substr($request->customerName, 0, 255),
            'virtualAccountEmail' => $request->customerEmail,
            'trxId' => $request->reference,
            'totalAmount' => $this->amount($request->amount),
            'additionalInfo' => [
                'channel' => $this->channel($request->bank),
                'virtualAccountConfig' => ['reusableStatus' => false],
            ],
            'virtualAccountTrxType' => 'C',
            'expiredDate' => $request->expiresAt->toIso8601String(),
        ]);

        $virtualAccount = $response['virtualAccountData'] ?? [];

        return new PaymentInstruction(
            virtualAccountNumber: trim((string) ($virtualAccount['virtualAccountNo'] ?? '')) ?: throw new PaymentGatewayException('DOKU returned no virtual account number.'),
            qrContent: null,
            expiresAt: isset($virtualAccount['expiredDate']) ? Carbon::parse($virtualAccount['expiredDate']) : $request->expiresAt,
            gatewayPayload: $response,
        );
    }

    public function createQris(QrisRequest $request): PaymentInstruction
    {
        $response = $this->transaction(self::GENERATE_QRIS_PATH, [
            'partnerReferenceNo' => $request->reference,
            'amount' => $this->amount($request->amount),
            'merchantId' => (string) $this->config['qris']['merchant_id'],
            'terminalId' => (string) $this->config['qris']['terminal_id'],
            'validityPeriod' => $request->expiresAt->toIso8601String(),
            'additionalInfo' => [
                'postalCode' => (string) $this->config['qris']['postal_code'],
                'feeType' => '1',
            ],
        ]);

        return new PaymentInstruction(
            virtualAccountNumber: null,
            qrContent: ($response['qrContent'] ?? null) ?: throw new PaymentGatewayException('DOKU returned no QRIS content.'),
            expiresAt: $request->expiresAt,
            gatewayPayload: $response,
        );
    }

    /**
     * VA: DOKU documents only unpaid answers (`paymentFlagReason.english` "Pending"); `paymentRequestId` is
     * "mandatory if payment happened", so a VA counts as paid only with that id and a reason other than Pending.
     * Confirm against a paid sandbox VA before relying on it. QRIS: `latestTransactionStatus` "00" is paid.
     *
     * @see https://developers.doku.com/get-started-with-doku-api/check-status-api/snap
     * @see https://developers.doku.com/accept-payments/direct-api/snap/integration-guide/qris
     */
    public function hasBeenPaid(Payment $payment): bool
    {
        $created = $payment->gateway_payload ?? [];

        if ($payment->method === PaymentMethod::Qris) {
            $response = $this->transaction(self::QUERY_QRIS_PATH, [
                'originalReferenceNo' => (string) ($created['referenceNo'] ?? throw new PaymentGatewayException("Payment {$payment->reference} has no DOKU QRIS reference.")),
                'originalPartnerReferenceNo' => $payment->reference,
                'serviceCode' => '47',
                'merchantId' => (string) $this->config['qris']['merchant_id'],
            ]);

            return ($response['latestTransactionStatus'] ?? null) === self::TRANSACTION_SUCCESS;
        }

        $virtualAccount = $created['virtualAccountData'] ?? throw new PaymentGatewayException("Payment {$payment->reference} has no DOKU virtual account data.");
        $response = $this->transaction(self::CHECK_VA_PATH, [
            'partnerServiceId' => (string) $virtualAccount['partnerServiceId'],
            'customerNo' => (string) $virtualAccount['customerNo'],
            'virtualAccountNo' => (string) $virtualAccount['virtualAccountNo'],
            'additionalInfo' => (object) [],
        ]);

        $data = $response['virtualAccountData'] ?? [];

        return filled($data['paymentRequestId'] ?? null)
            && strcasecmp((string) ($data['paymentFlagReason']['english'] ?? 'Pending'), 'Pending') !== 0;
    }

    public function hasValidNotificationSignature(string $method, string $path, array $headers, string $rawBody): bool
    {
        $signature = $headers['x-signature'] ?? '';
        $timestamp = $headers['x-timestamp'] ?? '';
        $accessToken = trim(preg_replace('/^Bearer\s+/i', '', $headers['authorization'] ?? '') ?? '');

        if ($signature === '' || $timestamp === '' || blank($this->config['client_secret'])) {
            return false;
        }

        try {
            $bodies = array_unique([$rawBody, DokuSnapSignature::minify(json_decode($rawBody, true, flags: JSON_THROW_ON_ERROR))]);
        } catch (JsonException) {
            return false;
        }

        foreach ($bodies as $body) {
            $expected = DokuSnapSignature::forTransaction($method, $path, $accessToken, $body, $timestamp, $this->config['client_secret']);

            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     *
     * @throws PaymentGatewayException
     */
    private function transaction(string $path, array $body): array
    {
        $accessToken = $this->accessToken();
        $timestamp = now()->toIso8601String();
        $json = DokuSnapSignature::minify($body);

        $response = $this->send($path, $json, [
            'Authorization' => 'Bearer '.$accessToken,
            'X-TIMESTAMP' => $timestamp,
            'X-SIGNATURE' => DokuSnapSignature::forTransaction('POST', $path, $accessToken, $json, $timestamp, (string) $this->config['client_secret']),
            'X-PARTNER-ID' => (string) $this->config['client_id'],
            'X-EXTERNAL-ID' => now()->format('YmdHis').random_int(100000, 999999),
            'CHANNEL-ID' => 'H2H',
        ]);

        if (! str_starts_with((string) $response->json('responseCode'), '200')) {
            throw new PaymentGatewayException('DOKU rejected the request: '.$response->json('responseMessage', $response->body()));
        }

        return $response->json();
    }

    /**
     * B2B access token, cached until a minute before the `expiresIn` DOKU gives it.
     */
    private function accessToken(): string
    {
        if (is_string($cached = Cache::get(self::TOKEN_CACHE_KEY))) {
            return $cached;
        }

        $timestamp = now()->toIso8601String();

        $response = $this->send(self::TOKEN_PATH, DokuSnapSignature::minify(['grantType' => 'client_credentials']), [
            'X-CLIENT-KEY' => (string) $this->config['client_id'],
            'X-TIMESTAMP' => $timestamp,
            'X-SIGNATURE' => DokuSnapSignature::forAccessToken(
                (string) $this->config['client_id'],
                $timestamp,
                $this->privateKey(),
                $this->config['private_key_passphrase'],
            ),
        ]);

        $token = $response->json('accessToken') ?: throw new PaymentGatewayException('DOKU returned no access token: '.$response->json('responseMessage', $response->body()));
        Cache::put(self::TOKEN_CACHE_KEY, $token, max(0, (int) $response->json('expiresIn', 900) - 60));

        return $token;
    }

    /**
     * @param  array<string, string>  $headers
     *
     * @throws PaymentGatewayException
     */
    private function send(string $path, string $json, array $headers): Response
    {
        try {
            return Http::baseUrl($this->config['base_url'])
                ->acceptJson()
                ->timeout(30)
                ->withHeaders($headers)
                ->withBody($json, 'application/json')
                ->post($path);
        } catch (ConnectionException $exception) {
            throw new PaymentGatewayException('DOKU is unreachable.', previous: $exception);
        }
    }

    private function privateKey(): string
    {
        $key = (string) $this->config['private_key'];

        return is_file($key) ? (string) file_get_contents($key) : $key;
    }

    /**
     * DOKU channel id sent as additionalInfo.channel.
     */
    private function channel(VirtualAccountBank $bank): string
    {
        return match ($bank) {
            VirtualAccountBank::Bca => 'VIRTUAL_ACCOUNT_BCA',
            VirtualAccountBank::Bri => 'VIRTUAL_ACCOUNT_BRI',
            VirtualAccountBank::Mandiri => 'VIRTUAL_ACCOUNT_BANK_MANDIRI',
            VirtualAccountBank::Bni => 'VIRTUAL_ACCOUNT_BNI',
        };
    }

    /**
     * @return array{value: string, currency: string}
     */
    private function amount(int $rupiah): array
    {
        return ['value' => number_format($rupiah, 2, '.', ''), 'currency' => 'IDR'];
    }
}
