<?php

namespace App\Modules\Order\Contracts;

/**
 * Public API of the Order module for the Payment module.
 */
interface OrderPayments
{
    /**
     * Get an order of the given customer that can still be paid.
     *
     * @throws OrderNotPayable
     */
    public function payableOrder(string $orderPublicId, int $customerId): PayableOrder;
}
