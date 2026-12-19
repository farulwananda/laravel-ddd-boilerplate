<?php

namespace App\Modules\Auth\Application\Actions;

use App\Modules\Auth\Domain\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

final class LogoutAction
{
    /**
     * Revoke the current token and the other token of its pair.
     */
    public function execute(User $user, PersonalAccessToken $currentToken): void
    {
        $user->tokens()
            ->where(fn ($query) => $query->whereKey($currentToken->getKey())->when(
                $currentToken->family,
                fn ($query, string $family) => $query->orWhere('family', $family),
            ))
            ->delete();
    }
}
