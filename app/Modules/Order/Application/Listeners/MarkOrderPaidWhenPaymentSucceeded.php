<?php

namespace App\Modules\Order\Application\Listeners;

use App\Modules\Order\Application\Actions\MarkOrderAsPaidAction;
use App\Modules\Payment\Events\PaymentSucceeded;
use App\Shared\Messaging\Message;
use App\Shared\Messaging\MessageHandler;
use LogicException;

final class MarkOrderPaidWhenPaymentSucceeded implements MessageHandler
{
    public function __construct(private MarkOrderAsPaidAction $markPaid) {}

    public static function consumer(): string
    {
        return 'order.mark-paid';
    }

    public function handle(Message $message): void
    {
        $message instanceof PaymentSucceeded || throw new LogicException('Subscribe this handler to '.PaymentSucceeded::name().'.');
        $this->markPaid->execute($message->orderId);
    }
}
