<?php

namespace App\Providers;

use App\Shared\Console\RelayOutboxCommand;
use App\Shared\Infrastructure\Mail\Smtp2goTransport;
use App\Shared\Messaging\Outbox;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Outbox::class);
    }

    public function boot(): void
    {
        $this->commands([RelayOutboxCommand::class]);

        Mail::extend('smtp2go', fn (array $config): Smtp2goTransport => new Smtp2goTransport(
            (string) ($config['api_key'] ?? '') ?: throw new InvalidArgumentException('SMTP2GO_API_KEY is not set.'),
        ));
    }
}
