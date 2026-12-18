<?php

namespace App\Modules\Order\Application\Data;

final readonly class OrderLineData
{
    public function __construct(
        public string $productId,
        public int $quantity,
    ) {}
}
