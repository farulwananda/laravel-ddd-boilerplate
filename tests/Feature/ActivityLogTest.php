<?php

use App\Modules\Auth\Domain\Enums\Role;
use App\Modules\Auth\Domain\Models\User;
use App\Modules\Catalog\Domain\Models\Product;
use Spatie\Activitylog\Models\Activity;

it('logs who changed which product fields, from what to what', function () {
    $admin = User::factory()->withRole(Role::Admin)->create();
    $product = Product::factory()->create(['price' => 10000]);

    $this->actingAsApi($admin)->putJson("/api/backoffice/v1/products/{$product->public_id}", [
        'category_id' => $product->category->public_id,
        'name' => $product->name,
        'description' => $product->description,
        'price' => 12000,
        'stock' => $product->stock,
    ])->assertOk();

    $activity = Activity::inLog('catalog')->forSubject($product)->latest('id')->first();

    expect($activity->causer->is($admin))->toBeTrue()
        ->and($activity->attribute_changes['attributes'])->toBe(['price' => 12000])
        ->and($activity->attribute_changes['old'])->toBe(['price' => 10000]);
});

it('logs role changes with the staff member who made them', function () {
    $superAdmin = User::factory()->withRole(Role::SuperAdmin)->create();
    $customer = User::factory()->create();

    $this->actingAsApi($superAdmin)->putJson("/api/backoffice/v1/users/{$customer->public_id}/roles", ['roles' => ['support']])->assertOk();

    $activity = Activity::inLog('auth')->forSubject($customer)->sole();

    expect($activity->causer->is($superAdmin))->toBeTrue()
        ->and($activity->properties->all())->toBe(['old' => [], 'attributes' => ['support']]);
});
