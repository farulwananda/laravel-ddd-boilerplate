<?php

namespace App\Modules\Order\Application\Services;

use App\Modules\Order\Contracts\OrderNotPayable;
use App\Modules\Order\Contracts\OrderPayments;
use App\Modules\Order\Contracts\PayableOrder;
use App\Modules\Order\Domain\Models\Order;

final class EloquentOrderPayments implements OrderPayments
{
    public function payableOrder(string $orderPublicId, int $customerId): PayableOrder
    {
        $order = Order::where('public_id', $orderPublicId)->where('user_id', $customerId)->first()
            ?? throw new OrderNotPayable(__('api.orders.not_found'));

        if (! $order->isPayable()) {
            throw new OrderNotPayable(__('api.orders.not_payable', [
                'number' => $order->number,
                'status' => $order->currentStatus()->label(),
            ]));
        }

        return new PayableOrder($order->id, $order->public_id, $order->number, $order->total_amount, $order->expires_at->toIso8601String());
    }
}
