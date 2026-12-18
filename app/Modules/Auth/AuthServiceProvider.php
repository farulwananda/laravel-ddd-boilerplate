<?php

namespace App\Modules\Auth;

use App\Modules\Auth\Application\Services\EloquentCustomerDirectory;
use App\Modules\Auth\Contracts\CustomerDirectory;
use App\Modules\Auth\Domain\Contracts\GoogleIdentityProvider;
use App\Modules\Auth\Domain\Enums\Role;
use App\Modules\Auth\Domain\Models\User;
use App\Modules\Auth\Infrastructure\Google\SocialiteGoogleIdentityProvider;
use App\Modules\ModuleServiceProvider;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;

class AuthServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(GoogleIdentityProvider::class, SocialiteGoogleIdentityProvider::class);
        $this->app->bind(CustomerDirectory::class, EloquentCustomerDirectory::class);
    }

    protected function bootModule(): void
    {
        RateLimiter::for('auth', fn (Request $request): Limit => Limit::perMinute(10)->by($request->ip()));

        // Super admins may do everything. Returning null (not false) lets normal checks run for everyone else.
        Gate::before(fn (mixed $user): ?bool => $user instanceof User && $user->hasRole(Role::SuperAdmin->value) ? true : null);

        ResetPassword::createUrlUsing(fn (User $user, string $token): string => config('app.frontend_url')
            .'/reset-password?'.http_build_query(['token' => $token, 'email' => $user->email]));
    }
}
