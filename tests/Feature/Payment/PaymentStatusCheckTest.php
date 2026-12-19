<?php

use App\Modules\Auth\Domain\Models\User;
use App\Modules\Order\Application\Mail\OrderPaidMail;
use App\Modules\Order\Domain\Enums\OrderStatus;
use App\Modules\Order\Domain\Models\Order;
use App\Modules\Payment\Domain\Enums\PaymentMethod;
use App\Modules\Payment\Domain\Enums\PaymentStatus;
use App\Modules\Payment\Domain\Models\Payment;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

beforeEach(fn () => useDokuSandbox());

function qrisPayment(array $attributes = []): Payment
{
    return Payment::factory()->create([
        'method' => PaymentMethod::Qris,
        'bank' => null,
        'virtual_account_number' => null,
        'gateway_payload' => ['referenceNo' => 'DOKU-REF-1'],
        'created_at' => now()->subMinutes(5),
        ...$attributes,
    ]);
}

it('settles a QRIS payment the gateway reports as paid, marks the order paid and emails the customer', function () {
    Mail::fake();
    $customer = User::factory()->create(['email' => 'budi@example.com']);
    $order = Order::factory()->forCustomer($customer->id)->create(['total_amount' => 150000]);
    $payment = qrisPayment(['order_id' => $order->id, 'amount' => 150000]);
    fakeDoku(['responseCode' => '2005100', 'latestTransactionStatus' => '00', 'transactionStatusDesc' => 'Success']);

    $this->artisan('payments:check-pending')->expectsOutput('Settled 1 payment(s), expired 0.')->assertSuccessful();

    expect($payment->fresh()->status)->toBe(PaymentStatus::Paid)
        ->and($order->fresh()->status)->toBe(OrderStatus::Paid);
    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/snap-adapter/b2b/v1.0/qr/qr-mpm-query')
        && $request['originalReferenceNo'] === 'DOKU-REF-1' && $request['originalPartnerReferenceNo'] === $payment->reference);
    Mail::assertSent(OrderPaidMail::class, fn (OrderPaidMail $mail): bool => $mail->hasTo('budi@example.com')
        && $mail->order->is($order));
});

it('leaves an unpaid payment pending until it expires, then marks it expired', function () {
    $payment = qrisPayment(['expires_at' => now()->addMinutes(30)]);
    fakeDoku(['responseCode' => '2005100', 'latestTransactionStatus' => '03', 'transactionStatusDesc' => 'Pending']);

    $this->artisan('payments:check-pending')->assertSuccessful();
    expect($payment->fresh()->status)->toBe(PaymentStatus::Pending);

    $this->travel(31)->minutes();
    $this->artisan('payments:check-pending')->expectsOutput('Settled 0 payment(s), expired 1.');
    expect($payment->fresh()->status)->toBe(PaymentStatus::Expired);
});

it('keeps checking an expired payment for an hour and settles it if the gateway reports it paid', function () {
    $order = Order::factory()->expired()->create(['total_amount' => 150000]);
    $recent = qrisPayment(['order_id' => $order->id, 'amount' => 150000, 'status' => PaymentStatus::Expired, 'expires_at' => now()->subMinutes(20)]);
    $old = qrisPayment(['status' => PaymentStatus::Expired, 'expires_at' => now()->subMinutes(61)]);
    fakeDoku(['responseCode' => '2005100', 'latestTransactionStatus' => '00', 'transactionStatusDesc' => 'Success']);

    $this->artisan('payments:check-pending')->expectsOutput('Settled 1 payment(s), expired 0.');

    expect($recent->fresh()->status)->toBe(PaymentStatus::Paid)
        ->and($order->fresh()->status)->toBe(OrderStatus::Paid)
        ->and($old->fresh()->status)->toBe(PaymentStatus::Expired);
});

it('checks a virtual account and treats it as paid only with a payment request id', function () {
    $vaData = ['partnerServiceId' => '   19008', 'customerNo' => '0000000001', 'virtualAccountNo' => '   190080000000001'];
    $payment = Payment::factory()->create(['gateway_payload' => ['virtualAccountData' => $vaData], 'created_at' => now()->subMinutes(5)]);

    Http::fake([
        '*/authorization/v1/access-token/b2b' => Http::response(['responseCode' => '2007300', 'accessToken' => 'b2b-token']),
        '*/orders/v1.0/transfer-va/status' => Http::sequence()
            ->push(['responseCode' => '2002600', 'virtualAccountData' => [...$vaData, 'paymentFlagReason' => ['english' => 'Pending', 'indonesia' => 'Belum Terbayar']]])
            ->push(['responseCode' => '2002600', 'virtualAccountData' => [...$vaData, 'paymentRequestId' => 'PRQ-9', 'paymentFlagReason' => ['english' => 'Success', 'indonesia' => 'Sukses']]]),
    ]);

    $this->artisan('payments:check-pending');
    expect($payment->fresh()->status)->toBe(PaymentStatus::Pending);
    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/orders/v1.0/transfer-va/status')
        && $request['virtualAccountNo'] === '   190080000000001');

    $this->artisan('payments:check-pending');
    expect($payment->fresh()->status)->toBe(PaymentStatus::Paid);
});

it('skips payments younger than a minute and keeps going when the gateway fails', function () {
    $young = qrisPayment(['created_at' => now()]);
    $old = qrisPayment();
    fakeDoku(['responseCode' => '5005100', 'responseMessage' => 'General Error']);

    $this->artisan('payments:check-pending')->assertSuccessful();

    expect($young->fresh()->status)->toBe(PaymentStatus::Pending)->and($old->fresh()->status)->toBe(PaymentStatus::Pending);
    Http::assertSentCount(2);
});

it('renders the payment receipt email in Indonesian', function () {
    $order = Order::factory()->paid()->create(['number' => 'ORD261218ABCDEF', 'total_amount' => 150000]);
    $order->items()->create(['product_id' => null, 'product_public_id' => '01jfx3k9q2m8zb7t4r6wn5yh0c', 'product_name' => 'Kopi Gayo', 'unit_price' => 75000, 'quantity' => 2, 'subtotal' => 150000]);

    $mail = new OrderPaidMail($order->load('items'), 'Budi');

    $mail->assertHasSubject('Pembayaran pesanan ORD261218ABCDEF berhasil');
    $mail->assertSeeInHtml('Halo Budi,')->assertSeeInHtml('Kopi Gayo')->assertSeeInHtml('Rp150.000');
});
