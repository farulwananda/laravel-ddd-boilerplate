<?php

namespace App\Modules\Payment\Domain\Enums;

enum VirtualAccountBank: string
{
    case Bca = 'bca';
    case Bri = 'bri';
    case Mandiri = 'mandiri';
    case Bni = 'bni';

    /**
     * DOKU channel id sent as additionalInfo.channel.
     */
    public function dokuChannel(): string
    {
        return match ($this) {
            self::Bca => 'VIRTUAL_ACCOUNT_BCA',
            self::Bri => 'VIRTUAL_ACCOUNT_BRI',
            self::Mandiri => 'VIRTUAL_ACCOUNT_BANK_MANDIRI',
            self::Bni => 'VIRTUAL_ACCOUNT_BNI',
        };
    }
}
