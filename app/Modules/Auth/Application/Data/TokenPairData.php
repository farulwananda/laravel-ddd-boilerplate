<?php

namespace App\Modules\Auth\Application\Data;

use App\Modules\Auth\Domain\Models\User;
use Carbon\CarbonInterface;

final readonly class TokenPairData
{
    public function __construct(
        public User $user,
        public string $accessToken,
        public CarbonInterface $accessTokenExpiresAt,
        public string $refreshToken,
        public CarbonInterface $refreshTokenExpiresAt,
    ) {}
}
