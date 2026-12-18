<?php

namespace App\Modules\Payment\Contracts;

enum PaymentPermission: string
{
    case View = 'payments.view';
}
