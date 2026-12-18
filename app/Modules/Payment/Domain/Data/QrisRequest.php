<?php

namespace App\Modules\Payment\Domain\Data;

use Carbon\CarbonInterface;

final readonly class QrisRequest
{
    public function __construct(
        public string $reference,
        public int $amount,
        public CarbonInterface $expiresAt,
    ) {}
}
