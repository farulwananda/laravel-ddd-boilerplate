<?php

namespace App\Modules\Order\Events;

use App\Shared\Messaging\Message;

/**
 * Public message of the Order module: an order has been paid.
 */
final readonly class OrderPaid implements Message
{
    public function __construct(public string $orderId) {}

    public static function name(): string
    {
        return 'order.paid.v1';
    }

    public function toPayload(): array
    {
        return ['order_id' => $this->orderId];
    }

    public static function fromPayload(array $payload): static
    {
        return new self((string) $payload['order_id']);
    }
}
