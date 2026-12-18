<?php

namespace App\Modules\Order\Domain\Models;

use App\Modules\Order\Domain\Enums\OrderStatus;
use App\Modules\Order\Domain\Policies\OrderPolicy;
use App\Shared\Domain\HasPublicId;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'user_public_id', 'number', 'status', 'total_amount', 'expires_at', 'paid_at'])]
#[UseFactory(OrderFactory::class)]
#[UsePolicy(OrderPolicy::class)]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory, HasPublicId;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'total_amount' => 'integer',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * A new payment may be started only while the order waits for payment and its time has not run out.
     */
    public function isPayable(): bool
    {
        return $this->status === OrderStatus::Pending && $this->expires_at->isFuture();
    }
}
