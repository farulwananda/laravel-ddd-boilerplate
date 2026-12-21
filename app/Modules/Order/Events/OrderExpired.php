<?php

namespace App\Modules\Order\Events;

use App\Shared\Messaging\Message;

/**
 * Public message of the Order module: an unpaid order passed its deadline. Carries its lines, so Catalog can put
 * the stock back without reading Order's tables.
 */
final readonly class OrderExpired implements Message
{
    /** @param  array<string, int>  $quantitiesByProductId  product public id => quantity */
    public function __construct(public string $orderId, public array $quantitiesByProductId) {}

    public static function name(): string
    {
        return 'order.expired.v1';
    }

    public function toPayload(): array
    {
        $lines = [];
        foreach ($this->quantitiesByProductId as $productId => $quantity) {
            $lines[] = ['product_id' => (string) $productId, 'quantity' => $quantity];
        }

        return ['order_id' => $this->orderId, 'lines' => $lines];
    }

    public static function fromPayload(array $payload): static
    {
        $quantities = [];
        /** @var list<array{product_id: string, quantity: int}> $lines */
        $lines = $payload['lines'];
        foreach ($lines as $line) {
            $quantities[$line['product_id']] = (int) $line['quantity'];
        }

        return new self((string) $payload['order_id'], $quantities);
    }
}
