<?php

namespace App\Modules\Auth\Application\Services;

use App\Modules\Auth\Contracts\CustomerDirectory;
use App\Modules\Auth\Contracts\CustomerProfile;
use App\Modules\Auth\Domain\Models\User;

final class EloquentCustomerDirectory implements CustomerDirectory
{
    public function find(int $customerId): CustomerProfile
    {
        $user = User::findOrFail($customerId);

        return new CustomerProfile($user->id, $user->public_id, $user->name, $user->email);
    }
}
