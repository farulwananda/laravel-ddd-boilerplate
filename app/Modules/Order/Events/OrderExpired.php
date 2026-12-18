<?php

namespace App\Modules\Order\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Public event of the Order module: an unpaid order ran out of time and its stock went back to the catalog.
 */
final class OrderExpired
{
    use Dispatchable;

    public function __construct(public readonly int $orderId) {}
}
