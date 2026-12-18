<?php

namespace App\Modules\Payment\Domain\Contracts;

use App\Modules\Payment\Domain\Data\PaymentInstruction;
use App\Modules\Payment\Domain\Data\QrisRequest;
use App\Modules\Payment\Domain\Data\VirtualAccountRequest;
use App\Modules\Payment\Domain\Exceptions\PaymentGatewayException;
use App\Modules\Payment\Domain\Models\Payment;

interface PaymentGateway
{
    /**
     * @throws PaymentGatewayException
     */
    public function createVirtualAccount(VirtualAccountRequest $request): PaymentInstruction;

    /**
     * @throws PaymentGatewayException
     */
    public function createQris(QrisRequest $request): PaymentInstruction;

    /**
     * Ask the gateway whether the payment has been paid, for a payment whose notification may have been lost.
     *
     * @throws PaymentGatewayException
     */
    public function hasBeenPaid(Payment $payment): bool;

    /**
     * Check that an incoming notification was signed by the gateway.
     *
     * @param  array<string, string>  $headers  lower-cased header names
     */
    public function hasValidNotificationSignature(string $method, string $path, array $headers, string $rawBody): bool;
}
