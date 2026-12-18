<?php

namespace App\Modules\Auth\Infrastructure\Google;

use App\Modules\Auth\Domain\Contracts\GoogleIdentityProvider;
use App\Modules\Auth\Domain\Data\GoogleProfile;
use App\Modules\Auth\Domain\Exceptions\InvalidGoogleToken;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;
use LogicException;
use Throwable;

final class SocialiteGoogleIdentityProvider implements GoogleIdentityProvider
{
    public function profileFromAccessToken(string $accessToken): GoogleProfile
    {
        try {
            $googleUser = $this->google()->userFromToken($accessToken);
        } catch (Throwable $exception) {
            throw new InvalidGoogleToken(__('api.auth.google_token_invalid'), previous: $exception);
        }

        if (blank($googleUser->getEmail())) {
            throw new InvalidGoogleToken(__('api.auth.google_email_missing'));
        }

        return new GoogleProfile(
            id: (string) $googleUser->getId(),
            email: $googleUser->getEmail(),
            name: $googleUser->getName() ?: $googleUser->getEmail(),
        );
    }

    /**
     * The Google driver without session state: the frontend already holds the access token.
     */
    private function google(): GoogleProvider
    {
        $driver = Socialite::driver('google');

        return $driver instanceof GoogleProvider ? $driver->stateless() : throw new LogicException('The socialite google driver is not the Google provider.');
    }
}
