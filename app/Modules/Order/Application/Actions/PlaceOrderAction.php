<?php

namespace App\Modules\Order\Application\Actions;

use App\Modules\Auth\Contracts\CustomerDirectory;
use App\Modules\Catalog\Contracts\ProductCatalog;
use App\Modules\Catalog\Contracts\ProductUnavailable;
use App\Modules\Order\Application\Data\OrderLineData;
use App\Modules\Order\Domain\Enums\OrderStatus;
use App\Modules\Order\Domain\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class PlaceOrderAction
{
    public function __construct(
        private ProductCatalog $catalog,
        private CustomerDirectory $customers,
    ) {}

    /**
     * Reserve stock and create a pending order with price snapshots.
     *
     * @param  list<OrderLineData>  $lines
     *
     * @throws ProductUnavailable
     */
    public function execute(int $customerId, array $lines): Order
    {
        $quantitiesByProductId = [];

        foreach ($lines as $line) {
            $productId = strtolower($line->productId);
            $quantitiesByProductId[$productId] = ($quantitiesByProductId[$productId] ?? 0) + $line->quantity;
        }

        $customer = $this->customers->find($customerId);

        return DB::transaction(function () use ($customer, $quantitiesByProductId): Order {
            $products = $this->catalog->reserveStock($quantitiesByProductId);

            $items = [];

            foreach ($quantitiesByProductId as $productId => $quantity) {
                $product = $products[$productId];
                $items[] = [
                    'product_id' => $product->id,
                    'product_public_id' => $product->publicId,
                    'product_name' => $product->name,
                    'unit_price' => $product->price,
                    'quantity' => $quantity,
                    'subtotal' => $product->price * $quantity,
                ];
            }

            $order = Order::create([
                'user_id' => $customer->id,
                'user_public_id' => $customer->publicId,
                'number' => 'ORD'.now()->format('ymd').Str::upper(Str::random(6)),
                'status' => OrderStatus::Pending,
                'total_amount' => array_sum(array_column($items, 'subtotal')),
                'expires_at' => now()->addMinutes((int) config('orders.payment_window_minutes')),
            ]);

            $order->items()->createMany($items);

            return $order->load('items');
        });
    }
}
