<?php

namespace App\Modules\Payment\Http\Client\Resources;

use App\Modules\Payment\Domain\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Payment
 */
class PaymentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'order_id' => $this->order_public_id,
            'reference' => $this->reference,
            'method' => $this->method->value,
            'bank' => $this->bank?->value,
            'amount' => $this->amount,
            'status' => $this->status->value,
            'virtual_account_number' => $this->virtual_account_number,
            'qr_content' => $this->qr_content,
            'expires_at' => $this->expires_at?->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
        ];
    }
}
