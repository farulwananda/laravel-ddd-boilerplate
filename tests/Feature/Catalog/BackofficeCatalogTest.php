<?php

use App\Modules\Auth\Domain\Enums\Role;
use App\Modules\Auth\Domain\Models\User;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;

it('lets an admin create a product', function () {
    $category = Category::factory()->create();

    $this->actingAsApi(User::factory()->withRole(Role::Admin)->create())
        ->postJson('/api/backoffice/v1/products', [
            'category_id' => $category->public_id,
            'name' => 'Kopi Gayo',
            'price' => 85000,
            'stock' => 10,
        ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Kopi Gayo')
        ->assertJsonPath('data.stock', 10)
        ->assertJsonPath('data.category.id', $category->public_id);
});

it('lists inactive products to admins', function () {
    Product::factory()->inactive()->create();
    Product::factory()->create();

    $this->actingAsApi(User::factory()->withRole(Role::Admin)->create())
        ->getJson('/api/backoffice/v1/products?is_active=0')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.is_active', false);
});

it('lets an admin create a category and refuses to delete one with products', function () {
    $admin = User::factory()->withRole(Role::Admin)->create();

    $categoryId = $this->actingAsApi($admin)
        ->postJson('/api/backoffice/v1/categories', ['name' => 'Minuman Dingin'])
        ->assertCreated()
        ->assertJsonPath('data.slug', 'minuman-dingin')
        ->json('data.id');

    Product::factory()->for(Category::firstWhere('public_id', $categoryId))->create();

    $this->actingAsApi($admin)->deleteJson("/api/backoffice/v1/categories/{$categoryId}")->assertUnprocessable();
});
