<?php

namespace App\Modules\Order\Application\Mail;

use App\Modules\Order\Domain\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class OrderPaidMail extends Mailable
{
    public function __construct(public Order $order, public string $customerName) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.order_paid.subject', ['number' => $this->order->number]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.order-paid');
    }
}
