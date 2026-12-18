<?php

namespace App\Modules\Order\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Public event of the Order module: an order has been paid.
 */
final class OrderPaid
{
    use Dispatchable;

    public function __construct(public readonly int $orderId) {}
}
