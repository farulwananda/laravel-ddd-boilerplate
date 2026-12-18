<?php

namespace App\Modules\Payment\Console;

use App\Modules\Payment\Application\Actions\CheckPendingPaymentsAction;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('payments:check-pending')]
#[Description('Ask the payment gateway about pending payments whose notification may have been lost')]
class CheckPendingPaymentsCommand extends Command
{
    public function handle(CheckPendingPaymentsAction $checkPendingPayments): int
    {
        ['paid' => $paid, 'expired' => $expired] = $checkPendingPayments->execute();
        $this->info("Settled {$paid} payment(s), expired {$expired}.");

        return self::SUCCESS;
    }
}
