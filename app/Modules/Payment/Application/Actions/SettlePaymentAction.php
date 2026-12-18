<?php

namespace App\Modules\Payment\Application\Actions;

use App\Modules\Payment\Domain\Enums\PaymentStatus;
use App\Modules\Payment\Domain\Models\Payment;
use App\Modules\Payment\Events\PaymentSucceeded;
use Illuminate\Support\Facades\DB;

final class SettlePaymentAction
{
    /**
     * Mark the payment paid when the paid amount matches, from a gateway notification or a status check. Idempotent:
     * a payment that is already paid is returned as it is and no event is sent again. A payment marked expired is
     * still settled, since the gateway took the money.
     *
     * Returns null when no payment has the reference or the amount does not match.
     */
    public function execute(string $reference, int $paidAmount): ?Payment
    {
        $settled = DB::transaction(function () use ($reference, $paidAmount): ?array {
            $payment = Payment::where('reference', $reference)->lockForUpdate()->first();

            if ($payment === null || $payment->amount !== $paidAmount) {
                return null;
            }

            if ($payment->status === PaymentStatus::Paid) {
                return [$payment, false];
            }

            $payment->update(['status' => PaymentStatus::Paid, 'paid_at' => now()]);

            return [$payment, true];
        });

        if ($settled === null) {
            return null;
        }

        [$payment, $justPaid] = $settled;

        if ($justPaid) {
            PaymentSucceeded::dispatch($payment->id, $payment->order_id);
        }

        return $payment;
    }
}
