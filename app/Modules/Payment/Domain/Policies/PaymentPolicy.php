<?php

namespace App\Modules\Payment\Domain\Policies;

use App\Modules\Payment\Domain\Models\Payment;
use Illuminate\Contracts\Auth\Authenticatable;

class PaymentPolicy
{
    public function view(Authenticatable $user, Payment $payment): bool
    {
        return $payment->user_id === $user->getAuthIdentifier();
    }
}
