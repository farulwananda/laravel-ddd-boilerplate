<?php

namespace App\Modules\Auth\Application\Actions;

use App\Modules\Auth\Application\Data\RegisterUserData;
use App\Modules\Auth\Application\Data\TokenPairData;
use App\Modules\Auth\Domain\Models\User;
use Illuminate\Auth\Events\Registered;

final class RegisterUserAction
{
    public function __construct(private IssueTokenPairAction $issueTokenPair) {}

    public function execute(RegisterUserData $data, string $deviceName): TokenPairData
    {
        $user = User::create([
            'name' => $data->name,
            'email' => $data->email,
            'password' => $data->password,
        ]);

        event(new Registered($user));

        return $this->issueTokenPair->execute($user, $deviceName);
    }
}
