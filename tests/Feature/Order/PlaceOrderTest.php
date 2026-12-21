<?php

use App\Modules\Auth\Domain\Models\User;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Order\Domain\Models\Order;

it('places an order, snapshots prices and reserves stock', function () {
    $user = User::factory()->create();
    $coffee = Product::factory()->create(['price' => 50000, 'stock' => 10]);
    $tea = Product::factory()->create(['price' => 20000, 'stock' => 5]);

    $this->actingAsApi($user)->postJson('/api/v1/orders', [
        'items' => [
            ['product_id' => $coffee->public_id, 'quantity' => 2],
            ['product_id' => $tea->public_id, 'quantity' => 1],
            ['product_id' => $coffee->public_id, 'quantity' => 1],
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.total_amount', 170000)
        ->assertJsonCount(2, 'data.items');

    expect($coffee->fresh()->stock)->toBe(7)
        ->and($tea->fresh()->stock)->toBe(4);
});

it('rejects an order above the available stock and keeps stock unchanged', function () {
    $user = User::factory()->create();
    $coffee = Product::factory()->create(['stock' => 1]);
    $tea = Product::factory()->create(['stock' => 5]);

    $this->actingAsApi($user)->postJson('/api/v1/orders', [
        'items' => [
            ['product_id' => $tea->public_id, 'quantity' => 2],
            ['product_id' => $coffee->public_id, 'quantity' => 3],
        ],
    ])->assertUnprocessable()->assertJsonValidationErrors('items', 'data');

    expect($tea->fresh()->stock)->toBe(5)
        ->and(Order::count())->toBe(0);
});

it('rejects inactive products', function () {
    $product = Product::factory()->inactive()->create();

    $this->actingAsApi(User::factory()->create())
        ->postJson('/api/v1/orders', ['items' => [['product_id' => $product->public_id, 'quantity' => 1]]])
        ->assertUnprocessable();
});

it('shows an order only to its owner', function () {
    $owner = User::factory()->create();
    $order = Order::factory()->forCustomer($owner->id)->create();

    $this->actingAsApi($owner)->getJson("/api/v1/orders/{$order->public_id}")->assertOk();
    $this->actingAsApi(User::factory()->create())->getJson("/api/v1/orders/{$order->public_id}")->assertForbidden();
});

it('gives the reserved stock back when the order cannot be created', function () {
    $coffee = Product::factory()->create(['stock' => 10]);
    Order::creating(fn () => throw new RuntimeException('database down'));

    expect(fn () => $this->withoutExceptionHandling()->actingAsApi(User::factory()->create())
        ->postJson('/api/v1/orders', ['items' => [['product_id' => $coffee->public_id, 'quantity' => 3]]]))
        ->toThrow(RuntimeException::class, 'database down');

    expect($coffee->fresh()->stock)->toBe(10);
});
