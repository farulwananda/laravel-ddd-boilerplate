<?php

namespace App\Modules\Order\Application\Actions;

use App\Modules\Auth\Contracts\CustomerDirectory;
use App\Modules\Catalog\Contracts\ProductCatalog;
use App\Modules\Catalog\Contracts\ProductSnapshot;
use App\Modules\Catalog\Contracts\ProductUnavailable;
use App\Modules\Order\Application\Data\OrderLineData;
use App\Modules\Order\Domain\Enums\OrderStatus;
use App\Modules\Order\Domain\Models\Order;
use Illuminate\Support\Facades\DB;
use Throwable;

final class PlaceOrderAction
{
    public function __construct(
        private ProductCatalog $catalog,
        private CustomerDirectory $customers,
    ) {}

    /**
     * Reserve stock, then create a pending order with price snapshots. Catalog reserves in its own transaction (no
     * transaction spans two modules), so an order that cannot be created gives the stock back.
     *
     * @param  list<OrderLineData>  $lines
     *
     * @throws ProductUnavailable
     */
    public function execute(int $customerId, array $lines): Order
    {
        $quantitiesByProductId = [];

        foreach ($lines as $line) {
            $quantitiesByProductId[$line->productId] = ($quantitiesByProductId[$line->productId] ?? 0) + $line->quantity;
        }

        $customer = $this->customers->find($customerId);

        $products = $this->catalog->reserveStock($quantitiesByProductId);

        try {
            return $this->create($customer->id, $customer->publicId, $quantitiesByProductId, $products);
        } catch (Throwable $exception) {
            $this->catalog->releaseStock($quantitiesByProductId);

            throw $exception;
        }
    }

    /**
     * @param  array<string, int>  $quantitiesByProductId
     * @param  array<string, ProductSnapshot>  $products
     */
    private function create(int $customerId, string $customerPublicId, array $quantitiesByProductId, array $products): Order
    {
        return DB::transaction(function () use ($customerId, $customerPublicId, $quantitiesByProductId, $products): Order {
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
                'user_id' => $customerId,
                'user_public_id' => $customerPublicId,
                'number' => Order::newNumber(),
                'status' => OrderStatus::Pending,
                'total_amount' => array_sum(array_column($items, 'subtotal')),
                'expires_at' => now()->addMinutes((int) config('orders.payment_window_minutes')),
            ]);

            $order->items()->createMany($items);

            return $order->load('items');
        });
    }
}
