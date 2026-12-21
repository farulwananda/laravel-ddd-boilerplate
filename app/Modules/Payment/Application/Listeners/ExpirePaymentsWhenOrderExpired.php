<?php

namespace App\Modules\Payment\Application\Listeners;

use App\Modules\Order\Events\OrderExpired;
use App\Modules\Payment\Domain\Enums\PaymentStatus;
use App\Modules\Payment\Domain\Models\Payment;
use App\Shared\Messaging\Message;
use App\Shared\Messaging\MessageHandler;
use LogicException;

final class ExpirePaymentsWhenOrderExpired implements MessageHandler
{
    public static function consumer(): string
    {
        return 'payment.expire-pending';
    }

    public function handle(Message $message): void
    {
        $message instanceof OrderExpired || throw new LogicException('Subscribe this handler to '.OrderExpired::name().'.');
        Payment::where('order_public_id', $message->orderId)
            ->where('status', PaymentStatus::Pending)
            ->update(['status' => PaymentStatus::Expired]);
    }
}
