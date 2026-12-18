<?php

namespace App\Modules\Order\Domain\Policies;

use App\Modules\Order\Domain\Models\Order;
use Illuminate\Contracts\Auth\Authenticatable;

class OrderPolicy
{
    public function view(Authenticatable $user, Order $order): bool
    {
        return $order->user_id === $user->getAuthIdentifier();
    }
}
