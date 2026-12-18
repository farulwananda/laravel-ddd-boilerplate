<?php

namespace App\Modules\Auth\Application\Actions;

use App\Modules\Auth\Application\Data\TokenPairData;
use App\Modules\Auth\Domain\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

final class RefreshTokenPairAction
{
    public function __construct(private IssueTokenPairAction $issueTokenPair) {}

    /**
     * Rotate: revoke every token of the refresh token's family (the refresh token itself and
     * its access token) and issue a new pair in the same family. A used refresh token stops working.
     */
    public function execute(User $user, PersonalAccessToken $refreshToken): TokenPairData
    {
        return DB::transaction(function () use ($user, $refreshToken): TokenPairData {
            $user->tokens()->where('family', $refreshToken->family)->delete();

            return $this->issueTokenPair->execute($user, $refreshToken->name, $refreshToken->family);
        });
    }
}
