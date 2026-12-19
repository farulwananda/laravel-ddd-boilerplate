<?php

namespace App\Modules\Auth\Contracts;

/**
 * Route middleware the Auth module registers for other modules' routes.
 */
final class AuthMiddleware
{
    /** Signed in with an access token; a refresh token is refused. */
    public const ACCESS_TOKEN = 'auth.access';
}
