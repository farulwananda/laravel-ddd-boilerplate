<?php

namespace App\Providers;

use App\Shared\Infrastructure\Mail\Smtp2goTransport;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Mail::extend('smtp2go', fn (array $config): Smtp2goTransport => new Smtp2goTransport(
            (string) ($config['api_key'] ?? '') ?: throw new InvalidArgumentException('SMTP2GO_API_KEY is not set.'),
        ));
    }
}
