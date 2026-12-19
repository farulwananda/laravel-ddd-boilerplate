<?php

namespace App\Modules\Order\Domain\Models;

use App\Modules\Order\Domain\Enums\OrderStatus;
use App\Modules\Order\Domain\Policies\OrderPolicy;
use App\Shared\Domain\HasPublicId;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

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

    public static function newNumber(): string
    {
        return 'ORD'.now()->format('ymd').Str::upper(Str::random(6));
    }

    /**
     * The stored status, except that a pending order past its deadline is already expired: orders:expire only
     * records it after a grace period, for late payment notifications.
     */
    public function currentStatus(): OrderStatus
    {
        return $this->status === OrderStatus::Pending && ! $this->expires_at->isFuture() ? OrderStatus::Expired : $this->status;
    }

    /**
     * Orders whose currentStatus() is the given one, for list filters.
     *
     * @param  Builder<Order>  $query
     */
    #[Scope]
    protected function whereCurrentStatus(Builder $query, OrderStatus $status): void
    {
        match ($status) {
            OrderStatus::Pending => $query->where('status', OrderStatus::Pending)->where('expires_at', '>', now()),
            OrderStatus::Expired => $query->where(fn (Builder $query) => $query->where('status', OrderStatus::Expired)
                ->orWhere(fn (Builder $query) => $query->where('status', OrderStatus::Pending)->where('expires_at', '<=', now()))),
            default => $query->where('status', $status),
        };
    }

    public function isPayable(): bool
    {
        return $this->currentStatus() === OrderStatus::Pending;
    }
}
