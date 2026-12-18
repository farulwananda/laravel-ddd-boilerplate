<?php

namespace App\Modules\Order\Console;

use App\Modules\Order\Application\Actions\ExpireOrdersAction;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('orders:expire')]
#[Description('Expire unpaid orders whose payment time has passed and put their stock back')]
class ExpireOrdersCommand extends Command
{
    public function handle(ExpireOrdersAction $expireOrders): int
    {
        $this->info("Expired {$expireOrders->execute()} order(s).");

        return self::SUCCESS;
    }
}
