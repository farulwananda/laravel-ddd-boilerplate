<?php

namespace App\Modules\Order\Application\Actions;

use App\Modules\Order\Domain\Enums\OrderStatus;
use App\Modules\Order\Domain\Models\Order;
use App\Modules\Order\Events\OrderPaid;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class MarkOrderAsPaidAction
{
    /**
     * Idempotent: a paid or cancelled order is left as it is. An expired order is still marked paid, since the
     * customer has paid, but its stock was already released, so it is logged for staff to check.
     */
    public function execute(int $orderId): void
    {
        $paid = DB::transaction(function () use ($orderId): bool {
            $order = Order::lockForUpdate()->findOrFail($orderId);

            if (! in_array($order->status, [OrderStatus::Pending, OrderStatus::Expired], true)) {
                return false;
            }

            if ($order->status === OrderStatus::Expired) {
                Log::warning('Order paid after it expired; its stock was already released.', ['order' => $order->number]);
            }

            $order->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);

            return true;
        });

        if ($paid) {
            OrderPaid::dispatch($orderId);
        }
    }
}
