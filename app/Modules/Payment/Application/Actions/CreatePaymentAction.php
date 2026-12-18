<?php

namespace App\Modules\Payment\Application\Actions;

use App\Modules\Auth\Contracts\CustomerDirectory;
use App\Modules\Order\Contracts\OrderNotPayable;
use App\Modules\Order\Contracts\OrderPayments;
use App\Modules\Payment\Domain\Contracts\PaymentGateway;
use App\Modules\Payment\Domain\Data\QrisRequest;
use App\Modules\Payment\Domain\Data\VirtualAccountRequest;
use App\Modules\Payment\Domain\Enums\PaymentMethod;
use App\Modules\Payment\Domain\Enums\PaymentStatus;
use App\Modules\Payment\Domain\Enums\VirtualAccountBank;
use App\Modules\Payment\Domain\Exceptions\PaymentGatewayException;
use App\Modules\Payment\Domain\Models\Payment;
use Illuminate\Support\Str;
use LogicException;

final class CreatePaymentAction
{
    public function __construct(
        private OrderPayments $orders,
        private CustomerDirectory $customers,
        private PaymentGateway $gateway,
    ) {}

    /**
     * Create a VA or QRIS payment for an order. An unexpired pending payment with the same
     * method and bank is returned instead of creating a second one.
     *
     * @throws OrderNotPayable
     * @throws PaymentGatewayException
     */
    public function execute(string $orderPublicId, int $customerId, PaymentMethod $method, ?VirtualAccountBank $bank): Payment
    {
        $order = $this->orders->payableOrder($orderPublicId, $customerId);

        $existing = Payment::where('order_id', $order->id)
            ->where('method', $method)
            ->where('bank', $bank)
            ->where('status', PaymentStatus::Pending)
            ->latest('id')
            ->first();

        if ($existing?->isAwaitingPayment()) {
            return $existing;
        }

        $customer = $this->customers->find($customerId);

        $payment = Payment::create([
            'order_id' => $order->id,
            'order_public_id' => $order->publicId,
            'user_id' => $customer->id,
            'user_public_id' => $customer->publicId,
            'reference' => $order->number.'-'.Str::upper(Str::random(4)),
            'method' => $method,
            'bank' => $bank,
            'amount' => $order->amount,
            'status' => PaymentStatus::Pending,
            'virtual_account_customer_number' => $method === PaymentMethod::VirtualAccount ? $this->newCustomerNumber() : null,
        ]);

        $expiresAt = now()->addMinutes((int) config('services.doku.payment_expiry_minutes', 60))->min($order->expiresAt);

        try {
            $instruction = match ($method) {
                PaymentMethod::VirtualAccount => $this->gateway->createVirtualAccount(new VirtualAccountRequest(
                    reference: $payment->reference,
                    amount: $payment->amount,
                    bank: $bank ?? throw new LogicException('A virtual account payment needs a bank.'),
                    customerNumber: $payment->virtual_account_customer_number ?? throw new LogicException('A virtual account payment needs a customer number.'),
                    customerName: $customer->name,
                    customerEmail: $customer->email,
                    expiresAt: $expiresAt,
                )),
                PaymentMethod::Qris => $this->gateway->createQris(new QrisRequest($payment->reference, $payment->amount, $expiresAt)),
            };
        } catch (PaymentGatewayException $exception) {
            $payment->update(['status' => PaymentStatus::Failed]);

            throw $exception;
        }

        $payment->update([
            'virtual_account_number' => $instruction->virtualAccountNumber,
            'qr_content' => $instruction->qrContent,
            'expires_at' => $instruction->expiresAt,
            'gateway_payload' => $instruction->gatewayPayload,
        ]);

        return $payment;
    }

    /**
     * DOKU's customerNo must be digits, so a ULID won't do. Random rather than the payment id, which would let a
     * customer guess how many payments exist; the unique index stops the (1 in 10^10) collision a race could miss.
     */
    private function newCustomerNumber(): string
    {
        do {
            $number = str_pad((string) random_int(0, 9_999_999_999), 10, '0', STR_PAD_LEFT);
        } while (Payment::where('virtual_account_customer_number', $number)->exists());

        return $number;
    }
}
