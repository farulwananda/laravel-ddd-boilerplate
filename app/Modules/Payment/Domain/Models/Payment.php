<?php

namespace App\Modules\Payment\Domain\Models;

use App\Modules\Payment\Domain\Enums\PaymentMethod;
use App\Modules\Payment\Domain\Enums\PaymentStatus;
use App\Modules\Payment\Domain\Enums\VirtualAccountBank;
use App\Modules\Payment\Domain\Policies\PaymentPolicy;
use App\Shared\Domain\HasPublicId;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'order_id', 'order_public_id', 'user_id', 'user_public_id', 'reference', 'method', 'bank', 'amount', 'status',
    'virtual_account_customer_number', 'virtual_account_number', 'qr_content', 'expires_at', 'paid_at', 'gateway_payload',
])]
#[Hidden(['gateway_payload'])]
#[UseFactory(PaymentFactory::class)]
#[UsePolicy(PaymentPolicy::class)]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory, HasPublicId;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'method' => PaymentMethod::class,
            'bank' => VirtualAccountBank::class,
            'status' => PaymentStatus::class,
            'amount' => 'integer',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'gateway_payload' => 'array',
        ];
    }

    public function isAwaitingPayment(): bool
    {
        return $this->status === PaymentStatus::Pending
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }
}
