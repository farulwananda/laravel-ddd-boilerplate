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

it('renames a category slug with its name but keeps a product slug, so product links stay valid', function () {
    $admin = User::factory()->withRole(Role::Admin)->create();
    $category = Category::factory()->create(['name' => 'Kopi']);
    $product = Product::factory()->for($category)->create(['name' => 'Kopi Gayo']);
    $productSlug = $product->slug;

    $this->actingAsApi($admin)->putJson("/api/backoffice/v1/categories/{$category->public_id}", ['name' => 'Kopi Nusantara'])
        ->assertJsonPath('data.slug', 'kopi-nusantara');
    $this->actingAsApi($admin)->putJson("/api/backoffice/v1/products/{$product->public_id}", [
        'category_id' => $category->public_id, 'name' => 'Kopi Gayo Premium', 'price' => 90000, 'stock' => 5,
    ])->assertOk()->assertJsonPath('data.slug', $productSlug);

    expect($productSlug)->toStartWith('kopi-gayo-');
});

it('keeps a hidden product hidden when an edit does not send is_active', function () {
    $admin = User::factory()->withRole(Role::Admin)->create();
    $product = Product::factory()->inactive()->create();

    $this->actingAsApi($admin)->putJson("/api/backoffice/v1/products/{$product->public_id}", [
        'category_id' => $product->category->public_id, 'name' => $product->name, 'price' => 5000, 'stock' => 1,
    ])->assertOk()->assertJsonPath('data.is_active', false);
});

it('refuses a category name that makes the same slug as another category', function () {
    $admin = User::factory()->withRole(Role::Admin)->create();
    Category::factory()->create(['name' => 'Kopi Susu']);

    $this->actingAsApi($admin)->postJson('/api/backoffice/v1/categories', ['name' => 'Kopi & Susu'])
        ->assertUnprocessable()->assertJsonValidationErrors('name', 'data');
});

it('answers 422 for a category name that is not text, and still slugs a name without letters', function () {
    $admin = User::factory()->withRole(Role::Admin)->create();

    $this->actingAsApi($admin)->postJson('/api/backoffice/v1/categories', ['name' => ['Kopi']])->assertUnprocessable();
    $this->actingAsApi($admin)->postJson('/api/backoffice/v1/categories', ['name' => '!!!'])->assertCreated();
    $this->actingAsApi($admin)->postJson('/api/backoffice/v1/categories', ['name' => '???'])->assertCreated();

    expect(Category::pluck('slug')->all())->each->toMatch('/^[a-z0-9]+(-[a-z0-9]+)*$/')
        ->and(Product::factory()->create(['name' => '!!!'])->slug)->toMatch('/^[a-z0-9]+$/');
});
