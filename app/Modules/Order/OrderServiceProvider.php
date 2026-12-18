<?php

namespace App\Modules\Order;

use App\Modules\ModuleServiceProvider;
use App\Modules\Order\Application\Listeners\MarkOrderPaidWhenPaymentSucceeded;
use App\Modules\Order\Application\Listeners\SendOrderPaidEmail;
use App\Modules\Order\Application\Services\EloquentOrderPayments;
use App\Modules\Order\Console\ExpireOrdersCommand;
use App\Modules\Order\Contracts\OrderPayments;
use App\Modules\Order\Events\OrderPaid;
use App\Modules\Payment\Events\PaymentSucceeded;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;

class OrderServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(OrderPayments::class, EloquentOrderPayments::class);
    }

    protected function bootModule(): void
    {
        Event::listen(PaymentSucceeded::class, MarkOrderPaidWhenPaymentSucceeded::class);
        Event::listen(OrderPaid::class, SendOrderPaidEmail::class);

        $this->commands([ExpireOrdersCommand::class]);
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command(ExpireOrdersCommand::class)->everyMinute()->withoutOverlapping();
        });
    }
}
