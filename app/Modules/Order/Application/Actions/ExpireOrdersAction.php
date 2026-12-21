<?php

namespace App\Modules\Order\Application\Actions;

use App\Modules\Order\Domain\Enums\OrderStatus;
use App\Modules\Order\Domain\Models\Order;
use App\Modules\Order\Events\OrderExpired;
use App\Shared\Messaging\Outbox;
use Illuminate\Support\Facades\DB;

final class ExpireOrdersAction
{
    public function __construct(private Outbox $outbox) {}

    /**
     * Expire every pending order whose payment time (plus the grace period) has passed. `OrderExpired` tells Catalog
     * to put the stock back and Payment to expire the order's payments.
     *
     * @return int the number of orders expired
     */
    public function execute(): int
    {
        $expired = 0;

        Order::query()
            ->where('status', OrderStatus::Pending)
            ->where('expires_at', '<=', now()->subMinutes((int) config('orders.expiry_grace_minutes')))
            ->select('id')
            ->chunkById(100, function ($orders) use (&$expired): void {
                foreach ($orders as $order) {
                    if ($this->expire($order->id)) {
                        $expired++;
                    }
                }
            });

        return $expired;
    }

    private function expire(int $orderId): bool
    {
        return DB::transaction(function () use ($orderId): bool {
            $order = Order::with('items')->lockForUpdate()->find($orderId);

            if ($order === null || $order->status !== OrderStatus::Pending) {
                return false;
            }

            $order->update(['status' => OrderStatus::Expired]);
            $this->outbox->record(new OrderExpired($order->public_id, $order->items->groupBy('product_public_id')->map->sum('quantity')->all()));

            return true;
        });
    }
}
