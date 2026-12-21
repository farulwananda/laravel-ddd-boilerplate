<?php

use App\Modules\Auth\Domain\Models\User;
use App\Modules\Order\Application\Mail\OrderPaidMail;
use App\Modules\Order\Domain\Enums\OrderStatus;
use App\Modules\Order\Domain\Models\Order;
use App\Modules\Order\Events\OrderExpired;
use App\Modules\Order\Events\OrderPaid;
use App\Modules\Payment\Application\Actions\SettlePaymentAction;
use App\Modules\Payment\Domain\Models\Payment;
use App\Modules\Payment\Events\PaymentSucceeded;
use App\Shared\Messaging\OutboxMessage;
use App\Shared\Messaging\ProcessedMessage;
use App\Shared\Messaging\RelayOutboxMessages;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

function paidPayment(): Payment
{
    $order = Order::factory()->forCustomer(User::factory()->create()->id)->create(['total_amount' => 150000]);

    return Payment::factory()->create(['order_id' => $order->id, 'order_public_id' => $order->public_id, 'amount' => 150000]);
}

it('sends module messages as versioned JSON with public ids', function () {
    Mail::fake();
    $payment = paidPayment();

    app(SettlePaymentAction::class)->execute($payment->reference, 150000);

    expect(OutboxMessage::query()->orderBy('id')->get(['name', 'payload'])->toArray())->toBe([
        ['name' => 'payment.succeeded.v1', 'payload' => ['order_id' => $payment->order_public_id, 'payment_id' => $payment->public_id]],
        ['name' => 'order.paid.v1', 'payload' => ['order_id' => $payment->order_public_id]],
    ]);
    expect(OutboxMessage::query()->whereNull('relayed_at')->count())->toBe(0);
});

it('reads back every message from its own payload', function (object $message) {
    expect($message::fromPayload(json_decode(json_encode($message->toPayload()), true)))->toEqual($message);
})->with([
    'payment succeeded' => fn () => new PaymentSucceeded('01jfx3k9q2m8zb7t4r6wn5yh0c', '01jfx3k9q2m8zb7t4r6wn5yh0d'),
    'order paid' => fn () => new OrderPaid('01jfx3k9q2m8zb7t4r6wn5yh0c'),
    'order expired' => fn () => new OrderExpired('01jfx3k9q2m8zb7t4r6wn5yh0c', ['01jfx3k9q2m8zb7t4r6wn5yh0e' => 2]),
]);

it('handles a message once even when it is relayed again', function () {
    Mail::fake();
    $payment = paidPayment();
    app(SettlePaymentAction::class)->execute($payment->reference, 150000);

    OutboxMessage::query()->update(['relayed_at' => null]);
    $this->artisan('messages:relay')->assertSuccessful();

    Mail::assertSentCount(1);
    expect(ProcessedMessage::query()->orderBy('consumer')->pluck('consumer')->all())->toBe(['order.mark-paid', 'order.send-paid-email']);
});

it('relays a message the commit could not hand over on the next run', function () {
    Mail::fake();
    Queue::fake([RelayOutboxMessages::class]);
    $payment = paidPayment();

    app(SettlePaymentAction::class)->execute($payment->reference, 150000);
    expect(Order::query()->sole()->status)->toBe(OrderStatus::Pending);

    $this->artisan('messages:relay')->assertSuccessful();
    // The order's own message was recorded by the delivery, after the fake relay: the next run sends it.
    $this->artisan('messages:relay')->assertSuccessful();

    expect(Order::query()->sole()->status)->toBe(OrderStatus::Paid);
    Mail::assertSent(OrderPaidMail::class);
});
