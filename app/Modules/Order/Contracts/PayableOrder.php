<?php

namespace App\Modules\Order\Contracts;

final readonly class PayableOrder
{
    public function __construct(
        public int $id,
        public string $publicId,
        public string $number,
        public int $amount,
        /** ISO-8601 */
        public string $expiresAt,
    ) {}
}
