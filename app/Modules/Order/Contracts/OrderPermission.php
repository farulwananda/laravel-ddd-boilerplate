<?php

namespace App\Modules\Order\Contracts;

enum OrderPermission: string
{
    case View = 'orders.view';
}
