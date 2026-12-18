<?php

namespace App\Modules\Payment\Domain\Data;

use App\Modules\Payment\Domain\Enums\VirtualAccountBank;
use Carbon\CarbonInterface;

final readonly class VirtualAccountRequest
{
    public function __construct(
        public string $reference,
        public int $amount,
        public VirtualAccountBank $bank,
        public string $customerNumber,
        public string $customerName,
        public string $customerEmail,
        public CarbonInterface $expiresAt,
    ) {}
}
