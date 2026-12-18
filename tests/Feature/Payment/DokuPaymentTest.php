<?php

use App\Modules\Auth\Domain\Models\User;
use App\Modules\Order\Domain\Enums\OrderStatus;
use App\Modules\Order\Domain\Models\Order;
use App\Modules\Payment\Domain\Enums\PaymentStatus;
use App\Modules\Payment\Domain\Models\Payment;
use App\Modules\Payment\Infrastructure\Doku\DokuSnapSignature;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(fn () => useDokuSandbox());

it('creates a BCA virtual account payment with signed SNAP requests', function () {
    $user = User::factory()->create();
    $order = Order::factory()->forCustomer($user->id)->create(['total_amount' => 150000]);
    fakeDoku(['responseCode' => '2002700', 'virtualAccountData' => [
        'virtualAccountNo' => '   190080000000001',
        'expiredDate' => '2030-01-01T10:00:00+07:00',
    ]]);

    $this->actingAsApi($user)
        ->postJson("/api/v1/orders/{$order->public_id}/payments", ['method' => 'virtual_account', 'bank' => 'bca'])
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.virtual_account_number', '190080000000001')
        ->assertJsonPath('data.amount', 150000);

    Http::assertSent(function (Request $request): bool {
        if (! str_ends_with($request->url(), '/access-token/b2b')) {
            return false;
        }

        $stringToSign = 'BRN-TEST|'.$request->header('X-TIMESTAMP')[0];

        return openssl_verify($stringToSign, base64_decode($request->header('X-SIGNATURE')[0]), $this->publicKey, OPENSSL_ALGO_SHA256) === 1;
    });

    Http::assertSent(function (Request $request): bool {
        if (! str_ends_with($request->url(), '/transfer-va/create-va')) {
            return false;
        }

        $expected = DokuSnapSignature::forTransaction('POST', '/virtual-accounts/bi-snap-va/v1.1/transfer-va/create-va', 'b2b-token', $request->body(), $request->header('X-TIMESTAMP')[0], 'test-client-secret');

        return $request->header('X-SIGNATURE')[0] === $expected
            && $request['additionalInfo']['channel'] === 'VIRTUAL_ACCOUNT_BCA'
            && $request['totalAmount'] === ['value' => '150000.00', 'currency' => 'IDR']
            && $request['partnerServiceId'] === '   19008';
    });
});

it('sends DOKU a random unique customer number instead of the payment id', function () {
    $user = User::factory()->create();
    $orders = Order::factory()->forCustomer($user->id)->count(2)->create();
    fakeDoku(['responseCode' => '2002700', 'virtualAccountData' => ['virtualAccountNo' => '   190080000000001']]);

    foreach ($orders as $order) {
        $this->actingAsApi($user)
            ->postJson("/api/v1/orders/{$order->public_id}/payments", ['method' => 'virtual_account', 'bank' => 'bca'])
            ->assertCreated();
    }

    $payments = Payment::orderBy('id')->get();
    $numbers = $payments->pluck('virtual_account_customer_number');
    expect($numbers)->each->toMatch('/^\d{10}$/')
        ->and($numbers->unique())->toHaveCount(2)
        ->and($numbers->all())->not->toContain(str_pad((string) $payments[0]->id, 10, '0', STR_PAD_LEFT), str_pad((string) $payments[1]->id, 10, '0', STR_PAD_LEFT));

    foreach ($numbers as $number) {
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/transfer-va/create-va')
            && $request['customerNo'] === $number
            && $request['virtualAccountNo'] === '   19008'.$number);
    }
});

it('creates a QRIS payment', function () {
    $user = User::factory()->create();
    $order = Order::factory()->forCustomer($user->id)->create();
    fakeDoku(['responseCode' => '2004700', 'qrContent' => '00020101021226...']);

    $this->actingAsApi($user)
        ->postJson("/api/v1/orders/{$order->public_id}/payments", ['method' => 'qris'])
        ->assertCreated()
        ->assertJsonPath('data.qr_content', '00020101021226...');
});

it('reuses a pending payment instead of creating another', function () {
    $user = User::factory()->create();
    $order = Order::factory()->forCustomer($user->id)->create();
    $payment = Payment::factory()->create(['order_id' => $order->id, 'user_id' => $user->id]);
    Http::fake();

    $this->actingAsApi($user)
        ->postJson("/api/v1/orders/{$order->public_id}/payments", ['method' => 'virtual_account', 'bank' => 'bca'])
        ->assertCreated()
        ->assertJsonPath('data.id', $payment->public_id);

    Http::assertNothingSent();
});

it('refuses to pay an order of another customer or an order already paid', function () {
    $user = User::factory()->create();
    $otherOrder = Order::factory()->forCustomer(User::factory()->create()->id)->create();
    $paidOrder = Order::factory()->forCustomer($user->id)->paid()->create();

    $this->actingAsApi($user)
        ->postJson("/api/v1/orders/{$otherOrder->public_id}/payments", ['method' => 'qris'])
        ->assertUnprocessable();

    $this->actingAsApi($user)
        ->postJson("/api/v1/orders/{$paidOrder->public_id}/payments", ['method' => 'qris'])
        ->assertUnprocessable();
});

it('marks the payment failed and answers 502 when DOKU rejects the request', function () {
    $user = User::factory()->create();
    $order = Order::factory()->forCustomer($user->id)->create();
    fakeDoku(['responseCode' => '4002701', 'responseMessage' => 'Invalid Field Format']);

    $this->actingAsApi($user)
        ->postJson("/api/v1/orders/{$order->public_id}/payments", ['method' => 'virtual_account', 'bank' => 'bca'])
        ->assertStatus(502);

    expect(Payment::first()->status)->toBe(PaymentStatus::Failed);
});

function sendVaNotification(array $body, ?string $signature = null)
{
    $path = '/api/webhooks/doku/virtual-account/notification';
    $json = DokuSnapSignature::minify($body);
    $timestamp = now()->toIso8601String();

    return test()->call('POST', $path, server: [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_AUTHORIZATION' => 'Bearer doku-token',
        'HTTP_X_TIMESTAMP' => $timestamp,
        'HTTP_X_SIGNATURE' => $signature ?? DokuSnapSignature::forTransaction('POST', $path, 'doku-token', $json, $timestamp, 'test-client-secret'),
        'HTTP_X_PARTNER_ID' => 'BRN-TEST',
    ], content: $json);
}

it('settles the payment and marks the order paid on a valid notification', function () {
    $order = Order::factory()->create(['total_amount' => 150000]);
    $payment = Payment::factory()->create(['order_id' => $order->id, 'reference' => 'ORD-REF-1', 'amount' => 150000]);
    $body = [
        'partnerServiceId' => '   19008',
        'customerNo' => '0000000001',
        'virtualAccountNo' => '   190080000000001',
        'virtualAccountName' => 'Budi',
        'trxId' => 'ORD-REF-1',
        'paymentRequestId' => 'PRQ-1',
        'paidAmount' => ['value' => '150000.00', 'currency' => 'IDR'],
        'additionalInfo' => ['channel' => 'VIRTUAL_ACCOUNT_BCA'],
    ];

    sendVaNotification($body)
        ->assertOk()
        ->assertJsonPath('responseCode', '2002500')
        ->assertJsonPath('virtualAccountData.paymentRequestId', 'PRQ-1');

    expect($payment->fresh()->status)->toBe(PaymentStatus::Paid)
        ->and($order->fresh()->status)->toBe(OrderStatus::Paid);

    sendVaNotification($body)->assertOk();
});

it('rejects a notification with a wrong signature', function () {
    $payment = Payment::factory()->create(['reference' => 'ORD-REF-1', 'amount' => 150000]);

    sendVaNotification(['trxId' => 'ORD-REF-1', 'paidAmount' => ['value' => '150000.00', 'currency' => 'IDR']], 'forged')
        ->assertUnauthorized();

    expect($payment->fresh()->status)->toBe(PaymentStatus::Pending);
});

it('rejects a notification whose amount does not match', function () {
    $payment = Payment::factory()->create(['reference' => 'ORD-REF-1', 'amount' => 150000]);

    sendVaNotification(['trxId' => 'ORD-REF-1', 'paidAmount' => ['value' => '1000.00', 'currency' => 'IDR']])
        ->assertNotFound();

    expect($payment->fresh()->status)->toBe(PaymentStatus::Pending);
});
