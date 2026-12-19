<?php

namespace App\Modules\Auth;

use App\Modules\Auth\Application\Services\EloquentCustomerDirectory;
use App\Modules\Auth\Console\SyncRolesCommand;
use App\Modules\Auth\Contracts\AuthMiddleware;
use App\Modules\Auth\Contracts\CustomerDirectory;
use App\Modules\Auth\Domain\Contracts\GoogleIdentityProvider;
use App\Modules\Auth\Domain\Enums\TokenAbility;
use App\Modules\Auth\Domain\Models\User;
use App\Modules\Auth\Infrastructure\Google\SocialiteGoogleIdentityProvider;
use App\Modules\ModuleServiceProvider;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

class AuthServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(GoogleIdentityProvider::class, SocialiteGoogleIdentityProvider::class);
        $this->app->bind(CustomerDirectory::class, EloquentCustomerDirectory::class);
    }

    protected function bootModule(): void
    {
        $this->commands([SyncRolesCommand::class]);

        Route::aliasMiddleware('abilities', CheckAbilities::class);
        Route::middlewareGroup(AuthMiddleware::ACCESS_TOKEN, ['auth:sanctum', 'abilities:'.TokenAbility::Access->value]);
        RateLimiter::for('auth', fn (Request $request): Limit => Limit::perMinute(10)->by($request->ip()));

        ResetPassword::createUrlUsing(fn (User $user, string $token): string => config('app.frontend_url')
            .'/reset-password?'.http_build_query(['token' => $token, 'email' => $user->email]));
    }
}
