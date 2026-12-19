<?php

namespace App\Modules;

use App\Modules\Auth\Contracts\AuthMiddleware;
use App\Modules\Auth\Contracts\AuthPermission;
use App\Shared\Http\Middleware\EnsureAppKey;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use LogicException;
use ReflectionClass;

/**
 * Base provider for a module: loads the routes of each HTTP channel from conventional
 * paths next to the provider class. Migrations live in database/migrations as usual.
 *
 *   Http/Client/routes.php      → /api/v1/...              (customer apps)
 *   Http/Backoffice/routes.php  → /api/backoffice/v1/...   (admin panel, needs backoffice.access)
 *   Http/Webhooks/routes.php    → /api/webhooks/...        (callbacks from third parties)
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $modulePath = dirname((new ReflectionClass(static::class))->getFileName() ?: throw new LogicException('A module service provider must live in a file.'));

        if (! $this->app->routesAreCached()) {
            $this->loadChannelRoutes($modulePath);
        }

        $this->bootModule();
    }

    /**
     * Module-specific boot logic (gates, listeners, macros).
     */
    protected function bootModule(): void
    {
        //
    }

    private function loadChannelRoutes(string $modulePath): void
    {
        $channels = [
            'Client' => ['prefix' => 'api/v1', 'as' => 'client.', 'middleware' => ['api', EnsureAppKey::ALIAS]],
            'Backoffice' => [
                'prefix' => 'api/backoffice/v1',
                'as' => 'backoffice.',
                'middleware' => ['api', EnsureAppKey::ALIAS, AuthMiddleware::ACCESS_TOKEN, 'can:'.AuthPermission::AccessBackoffice->value],
            ],
            'Webhooks' => ['prefix' => 'api/webhooks', 'as' => 'webhooks.', 'middleware' => ['api']],
        ];

        foreach ($channels as $channel => $attributes) {
            $routes = "{$modulePath}/Http/{$channel}/routes.php";

            if (file_exists($routes)) {
                Route::group($attributes, $routes);
            }
        }
    }
}
