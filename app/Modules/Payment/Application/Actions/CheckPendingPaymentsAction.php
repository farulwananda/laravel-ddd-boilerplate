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
     * Fallback for lost notifications: ask the gateway about each pending or expired payment at least a minute old
     * (DOKU's advice) until an hour past its expiry, so a payment made just before the deadline whose notification
     * was lost is still settled. Paid ones are settled; unpaid pending ones past expiry are marked expired.
     *
     * @return array{paid: int, expired: int}
     */
    public function execute(): array
    {
        $result = ['paid' => 0, 'expired' => 0];

        Payment::query()
            ->whereIn('status', [PaymentStatus::Pending, PaymentStatus::Expired])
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
                    } elseif ($payment->status === PaymentStatus::Pending && $payment->expires_at?->isPast()) {
                        $payment->update(['status' => PaymentStatus::Expired]);
                        $result['expired']++;
                    }
                }
            });

        return $result;
    }
}
