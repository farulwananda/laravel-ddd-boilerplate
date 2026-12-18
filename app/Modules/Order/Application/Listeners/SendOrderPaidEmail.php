<?php

namespace App\Modules\Order\Application\Listeners;

use App\Modules\Auth\Contracts\CustomerDirectory;
use App\Modules\Order\Application\Mail\OrderPaidMail;
use App\Modules\Order\Domain\Models\Order;
use App\Modules\Order\Events\OrderPaid;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

/**
 * Emails the customer a receipt. Queued, so a slow mail server never holds up the payment notification.
 */
final class SendOrderPaidEmail implements ShouldQueue
{
    public bool $afterCommit = true;

    public int $tries = 3;

    public function __construct(private CustomerDirectory $customers) {}

    public function handle(OrderPaid $event): void
    {
        $order = Order::with('items')->findOrFail($event->orderId);
        $customer = $this->customers->find($order->user_id);

        Mail::to($customer->email)->send(new OrderPaidMail($order, $customer->name));
    }
}
