<?php

namespace App\Modules\Payment\Events;

use App\Shared\Messaging\Message;

/**
 * Public message of the Payment module: the gateway took the money for an order.
 */
final readonly class PaymentSucceeded implements Message
{
    public function __construct(public string $orderId, public string $paymentId) {}

    public static function name(): string
    {
        return 'payment.succeeded.v1';
    }

    public function toPayload(): array
    {
        return ['order_id' => $this->orderId, 'payment_id' => $this->paymentId];
    }

    public static function fromPayload(array $payload): static
    {
        return new self((string) $payload['order_id'], (string) $payload['payment_id']);
    }
}
