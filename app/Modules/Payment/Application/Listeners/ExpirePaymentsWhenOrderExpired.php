<?php

namespace App\Modules\Payment\Application\Listeners;

use App\Modules\Order\Events\OrderExpired;
use App\Modules\Payment\Domain\Enums\PaymentStatus;
use App\Modules\Payment\Domain\Models\Payment;

final class ExpirePaymentsWhenOrderExpired
{
    public function handle(OrderExpired $event): void
    {
        Payment::where('order_id', $event->orderId)
            ->where('status', PaymentStatus::Pending)
            ->update(['status' => PaymentStatus::Expired]);
    }
}
