<?php

namespace App\Modules\Payment\Domain\Enums;

enum PaymentMethod: string
{
    case VirtualAccount = 'virtual_account';
    case Qris = 'qris';
}
