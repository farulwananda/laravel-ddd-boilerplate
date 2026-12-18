<?php

namespace App\Modules\Auth\Domain\Contracts;

use App\Modules\Auth\Domain\Data\GoogleProfile;
use App\Modules\Auth\Domain\Exceptions\InvalidGoogleToken;

interface GoogleIdentityProvider
{
    /**
     * Resolve the Google profile that owns the given OAuth access token.
     *
     * @throws InvalidGoogleToken
     */
    public function profileFromAccessToken(string $accessToken): GoogleProfile;
}
