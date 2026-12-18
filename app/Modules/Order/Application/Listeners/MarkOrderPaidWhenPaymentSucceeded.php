<?php

namespace App\Modules\Order\Application\Listeners;

use App\Modules\Order\Application\Actions\MarkOrderAsPaidAction;
use App\Modules\Payment\Events\PaymentSucceeded;

final class MarkOrderPaidWhenPaymentSucceeded
{
    public function __construct(private MarkOrderAsPaidAction $markOrderAsPaid) {}

    public function handle(PaymentSucceeded $event): void
    {
        $this->markOrderAsPaid->execute($event->orderId);
    }
}
