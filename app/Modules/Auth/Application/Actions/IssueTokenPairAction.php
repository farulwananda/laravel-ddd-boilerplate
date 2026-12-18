<?php

namespace App\Modules\Auth\Application\Actions;

use App\Modules\Auth\Application\Data\TokenPairData;
use App\Modules\Auth\Domain\Enums\TokenAbility;
use App\Modules\Auth\Domain\Models\User;
use Illuminate\Support\Str;

final class IssueTokenPairAction
{
    /**
     * Issue a short-lived access token and a long-lived refresh token that share a family id,
     * so logout can revoke both. Pass the family of a refreshed session to keep it.
     */
    public function execute(User $user, string $deviceName, ?string $family = null): TokenPairData
    {
        $family ??= (string) Str::uuid();
        $accessExpiresAt = now()->addMinutes((int) config('sanctum.access_token_expiration'));
        $refreshExpiresAt = now()->addMinutes((int) config('sanctum.refresh_token_expiration'));

        $access = $user->createToken($deviceName, [TokenAbility::Access->value], $accessExpiresAt);
        $refresh = $user->createToken($deviceName, [TokenAbility::Refresh->value], $refreshExpiresAt);

        $user->tokens()->whereKey([$access->accessToken->getKey(), $refresh->accessToken->getKey()])->update(['family' => $family]);

        return new TokenPairData($user, $access->plainTextToken, $accessExpiresAt, $refresh->plainTextToken, $refreshExpiresAt);
    }
}
