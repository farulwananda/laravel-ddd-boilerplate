<?php

namespace App\Modules\Auth\Application\Actions;

use App\Modules\Auth\Application\Data\TokenPairData;
use App\Modules\Auth\Domain\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class LoginAction
{
    public function __construct(private IssueTokenPairAction $issueTokenPair) {}

    /**
     * @throws ValidationException
     */
    public function execute(string $email, string $password, string $deviceName): TokenPairData
    {
        $user = User::where('email', $email)->first();

        if ($user === null || $user->password === null || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        return $this->issueTokenPair->execute($user, $deviceName);
    }
}
