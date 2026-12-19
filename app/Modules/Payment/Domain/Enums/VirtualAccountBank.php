<?php

namespace App\Modules\Payment\Domain\Enums;

enum VirtualAccountBank: string
{
    case Bca = 'bca';
    case Bri = 'bri';
    case Mandiri = 'mandiri';
    case Bni = 'bni';
}
