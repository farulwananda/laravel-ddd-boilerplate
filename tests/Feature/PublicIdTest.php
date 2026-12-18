<?php

use App\Modules\Auth\Domain\Models\User;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Order\Domain\Models\Order;

it('exposes a lowercase ULID as the id, never the numeric key', function () {
    $product = Product::factory()->create();

    expect($product->public_id)->toMatch('/^[0-9a-hjkmnp-tv-z]{26}$/');

    $this->getJson('/api/v1/products')->assertOk()->assertJsonPath('data.0.id', $product->public_id);
});

it('finds a record by its public id in either case and not by its numeric key', function () {
    $product = Product::factory()->create();

    $this->getJson("/api/v1/products/{$product->public_id}")->assertOk();
    $this->getJson('/api/v1/products/'.strtoupper($product->public_id))->assertOk();
    $this->getJson("/api/v1/products/{$product->id}")->assertNotFound();
});

it('copies the public ids of products and customers onto an order', function () {
    $customer = User::factory()->create();
    $product = Product::factory()->create(['stock' => 5]);

    $orderId = $this->actingAsApi($customer)
        ->postJson('/api/v1/orders', ['items' => [['product_id' => strtoupper($product->public_id), 'quantity' => 1]]])
        ->assertCreated()
        ->assertJsonPath('data.items.0.product_id', $product->public_id)
        ->json('data.id');

    expect(Order::firstWhere('public_id', $orderId)->user_public_id)->toBe($customer->public_id);
});
