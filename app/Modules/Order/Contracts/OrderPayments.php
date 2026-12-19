<?php

namespace App\Modules\Order\Contracts;

/**
 * Public API of the Order module for the Payment module.
 */
interface OrderPayments
{
    /**
     * @throws OrderNotPayable
     */
    public function payableOrder(string $orderPublicId, int $customerId): PayableOrder;
}
