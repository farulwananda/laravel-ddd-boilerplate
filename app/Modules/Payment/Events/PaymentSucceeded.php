<?php

namespace App\Modules\Payment\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Public event of the Payment module: a payment for an order has been settled.
 */
final class PaymentSucceeded
{
    use Dispatchable;

    public function __construct(
        public readonly int $paymentId,
        public readonly int $orderId,
    ) {}
}
