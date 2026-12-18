<?php

namespace App\Modules\Payment\Application\Actions;

use App\Modules\Payment\Domain\Contracts\PaymentGateway;
use App\Modules\Payment\Domain\Enums\PaymentStatus;
use App\Modules\Payment\Domain\Exceptions\PaymentGatewayException;
use App\Modules\Payment\Domain\Models\Payment;

final class CheckPendingPaymentsAction
{
    public function __construct(
        private PaymentGateway $gateway,
        private SettlePaymentAction $settlePayment,
    ) {}

    /**
     * Fallback for lost notifications: ask the gateway about each pending payment at least a minute old (DOKU's
     * advice) and up to an hour past its expiry. Paid ones are settled; unpaid ones past expiry are marked expired.
     *
     * @return array{paid: int, expired: int}
     */
    public function execute(): array
    {
        $result = ['paid' => 0, 'expired' => 0];

        Payment::query()
            ->where('status', PaymentStatus::Pending)
            ->whereNotNull('gateway_payload')
            ->where('created_at', '<=', now()->subMinute())
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>=', now()->subHour()))
            ->chunkById(100, function ($payments) use (&$result): void {
                foreach ($payments as $payment) {
                    try {
                        $paid = $this->gateway->hasBeenPaid($payment);
                    } catch (PaymentGatewayException $exception) {
                        report($exception);

                        continue;
                    }

                    if ($paid) {
                        $this->settlePayment->execute($payment->reference, $payment->amount);
                        $result['paid']++;
                    } elseif ($payment->expires_at?->isPast()) {
                        $payment->update(['status' => PaymentStatus::Expired]);
                        $result['expired']++;
                    }
                }
            });

        return $result;
    }
}
