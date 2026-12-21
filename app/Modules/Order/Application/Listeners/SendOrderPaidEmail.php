<?php

namespace App\Modules\Order\Application\Listeners;

use App\Modules\Auth\Contracts\CustomerDirectory;
use App\Modules\Order\Application\Mail\OrderPaidMail;
use App\Modules\Order\Domain\Models\Order;
use App\Modules\Order\Events\OrderPaid;
use App\Shared\Messaging\Message;
use App\Shared\Messaging\MessageHandler;
use Illuminate\Support\Facades\Mail;
use LogicException;

/**
 * Emails the customer a receipt, from the queue, so a slow mail server never holds up the payment notification.
 */
final class SendOrderPaidEmail implements MessageHandler
{
    public function __construct(private CustomerDirectory $customers) {}

    public static function consumer(): string
    {
        return 'order.send-paid-email';
    }

    public function handle(Message $message): void
    {
        $message instanceof OrderPaid || throw new LogicException('Subscribe this handler to '.OrderPaid::name().'.');
        $order = Order::with('items')->where('public_id', $message->orderId)->firstOrFail();
        $customer = $this->customers->find($order->user_id);

        Mail::to($customer->email)->send(new OrderPaidMail($order, $customer->name));
    }
}
