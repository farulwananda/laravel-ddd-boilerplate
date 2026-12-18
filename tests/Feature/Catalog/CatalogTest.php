<?php

use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;

it('lists active products to clients, filtered by category', function () {
    $category = Category::factory()->create();
    Product::factory()->for($category)->count(2)->create();
    Product::factory()->for($category)->inactive()->create();
    Product::factory()->create();

    $this->getJson('/api/v1/products?category_id='.$category->public_id)
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonMissingPath('data.0.stock')
        ->assertJsonPath('data.0.in_stock', true);
});

it('hides an inactive product from clients', function () {
    $product = Product::factory()->inactive()->create();

    $this->getJson("/api/v1/products/{$product->public_id}")->assertNotFound();
});

it('has no write endpoints on the client API', function () {
    $this->postJson('/api/v1/categories', ['name' => 'Minuman'])->assertMethodNotAllowed();
});
