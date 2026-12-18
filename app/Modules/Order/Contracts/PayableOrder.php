<?php

namespace App\Modules\Order\Contracts;

use Carbon\CarbonImmutable;

final readonly class PayableOrder
{
    public function __construct(
        public int $id,
        public string $publicId,
        public string $number,
        public int $amount,
        public CarbonImmutable $expiresAt,
    ) {}
}
