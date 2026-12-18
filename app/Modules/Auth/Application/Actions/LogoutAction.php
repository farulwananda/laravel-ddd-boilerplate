<?php

namespace App\Modules\Auth\Application\Actions;

use App\Modules\Auth\Domain\Models\User;
use Laravel\Sanctum\Contracts\HasAbilities;
use Laravel\Sanctum\PersonalAccessToken;

final class LogoutAction
{
    /**
     * Revoke the current token and the other token of its pair. A token not stored in the database (a first-party
     * SPA session or a test double) has nothing to revoke.
     */
    public function execute(User $user, HasAbilities $currentToken): void
    {
        if (! $currentToken instanceof PersonalAccessToken) {
            return;
        }

        $user->tokens()
            ->where(fn ($query) => $query->whereKey($currentToken->getKey())->when(
                $currentToken->family,
                fn ($query, string $family) => $query->orWhere('family', $family),
            ))
            ->delete();
    }
}
