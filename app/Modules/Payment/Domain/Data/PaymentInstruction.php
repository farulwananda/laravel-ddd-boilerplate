<?php

namespace App\Modules\Payment\Domain\Data;

use Carbon\CarbonInterface;

/**
 * What the customer needs to pay: a virtual account number or a QRIS payload.
 */
final readonly class PaymentInstruction
{
    /**
     * @param  array<string, mixed>  $gatewayPayload  raw gateway response, kept for support and audits
     */
    public function __construct(
        public ?string $virtualAccountNumber,
        public ?string $qrContent,
        public ?CarbonInterface $expiresAt,
        public array $gatewayPayload,
    ) {}
}
