<?php

namespace App\Modules\Payment\Application\Actions;

use App\Modules\Payment\Domain\Enums\PaymentStatus;
use App\Modules\Payment\Domain\Models\Payment;
use App\Modules\Payment\Events\PaymentSucceeded;
use App\Shared\Messaging\Outbox;
use Illuminate\Support\Facades\DB;

final class SettlePaymentAction
{
    public function __construct(private Outbox $outbox) {}

    /**
     * Mark the payment paid when the paid amount matches, from a gateway notification or a status check. Idempotent:
     * a payment that is already paid is returned as it is and `PaymentSucceeded` is not recorded again. A payment marked expired is
     * still settled, since the gateway took the money.
     *
     * Returns null when no payment has the reference or the amount does not match.
     */
    public function execute(string $reference, int $paidAmount): ?Payment
    {
        return DB::transaction(function () use ($reference, $paidAmount): ?Payment {
            $payment = Payment::where('reference', $reference)->lockForUpdate()->first();

            if ($payment === null || $payment->amount !== $paidAmount) {
                return null;
            }

            if ($payment->status !== PaymentStatus::Paid) {
                $payment->update(['status' => PaymentStatus::Paid, 'paid_at' => now()]);
                $this->outbox->record(new PaymentSucceeded($payment->order_public_id, $payment->public_id));
            }

            return $payment;
        });
    }
}
