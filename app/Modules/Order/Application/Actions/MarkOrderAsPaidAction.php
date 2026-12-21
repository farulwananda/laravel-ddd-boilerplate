<?php

namespace App\Modules\Order\Application\Actions;

use App\Modules\Order\Domain\Enums\OrderStatus;
use App\Modules\Order\Domain\Models\Order;
use App\Modules\Order\Events\OrderPaid;
use App\Shared\Messaging\Outbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

final class MarkOrderAsPaidAction
{
    public function __construct(private Outbox $outbox) {}

    /**
     * Idempotent: a paid order is left as it is. An expired order is still marked paid, since the
     * customer has paid, but its stock was already released, so it is logged for staff to check.
     */
    public function execute(string $orderPublicId): void
    {
        DB::transaction(function () use ($orderPublicId): void {
            $order = Order::where('public_id', $orderPublicId)->lockForUpdate()->firstOrFail();

            if ($order->status === OrderStatus::Paid) {
                return;
            }

            if ($order->status === OrderStatus::Expired) {
                Log::warning('Order paid after it expired; its stock was already released.', ['order' => $order->number]);
            }

            $order->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);
            $this->outbox->record(new OrderPaid($order->public_id));
        });
    }
}
