<?php

namespace App\Modules\Payment;

use App\Modules\ModuleServiceProvider;
use App\Modules\Order\Events\OrderExpired;
use App\Modules\Payment\Application\Listeners\ExpirePaymentsWhenOrderExpired;
use App\Modules\Payment\Console\CheckPendingPaymentsCommand;
use App\Modules\Payment\Domain\Contracts\PaymentGateway;
use App\Modules\Payment\Infrastructure\Doku\DokuGateway;
use App\Shared\Messaging\Outbox;
use Illuminate\Console\Scheduling\Schedule;

class PaymentServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, fn (): DokuGateway => new DokuGateway(config('services.doku')));
    }

    protected function bootModule(): void
    {
        $this->app->make(Outbox::class)->subscribe(OrderExpired::class, ExpirePaymentsWhenOrderExpired::class);

        $this->commands([CheckPendingPaymentsCommand::class]);
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command(CheckPendingPaymentsCommand::class)->everyFiveMinutes()->withoutOverlapping();
        });
    }
}
