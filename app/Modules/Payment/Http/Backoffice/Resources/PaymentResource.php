<?php

namespace App\Modules\Payment\Http\Backoffice\Resources;

use App\Modules\Payment\Domain\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Payment
 */
class PaymentResource extends JsonResource
{
    private bool $withGatewayPayload = false;

    /**
     * Include the raw gateway response, for support on the payment detail.
     */
    public function withGatewayPayload(): static
    {
        $this->withGatewayPayload = true;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'order_id' => $this->order_public_id,
            'user_id' => $this->user_public_id,
            'reference' => $this->reference,
            'method' => $this->method->value,
            'bank' => $this->bank?->value,
            'amount' => $this->amount,
            'status' => $this->status->value,
            'virtual_account_number' => $this->virtual_account_number,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'gateway_payload' => $this->when($this->withGatewayPayload, $this->gateway_payload),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
