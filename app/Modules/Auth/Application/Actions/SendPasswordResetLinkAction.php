<?php

namespace App\Modules\Auth\Application\Actions;

use Illuminate\Support\Facades\Password;

final class SendPasswordResetLinkAction
{
    /**
     * Send a reset link if the email belongs to a user. Returns the password broker status.
     */
    public function execute(string $email): string
    {
        return Password::sendResetLink(['email' => $email]);
    }
}
