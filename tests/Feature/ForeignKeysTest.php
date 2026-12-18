<?php

use App\Modules\Auth\Domain\Models\User;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Order\Domain\Models\Order;
use App\Modules\Order\Domain\Models\OrderItem;
use Illuminate\Database\QueryException;

it('keeps order lines when their product is deleted', function () {
    $product = Product::factory()->create();
    $order = Order::factory()->create();
    $line = $order->items()->create([
        'product_id' => $product->id,
        'product_public_id' => $product->public_id,
        'product_name' => $product->name,
        'unit_price' => $product->price,
        'quantity' => 1,
        'subtotal' => $product->price,
    ]);

    $product->delete();

    expect(OrderItem::find($line->id)->product_id)->toBeNull()
        ->and(OrderItem::find($line->id)->product_name)->toBe($product->name);
});

it('refuses to delete a user who has orders', function () {
    $order = Order::factory()->create();

    User::find($order->user_id)->delete();
})->throws(QueryException::class);
