<?php

use App\Modules\Auth\Domain\Models\User;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;

it('seeds staff with roles, a customer and a demo catalog', function () {
    $this->seed();

    expect(User::where('email', 'superadmin@example.com')->first()->hasRole('super-admin'))->toBeTrue()
        ->and(User::where('email', 'catalog@example.com')->first()->can('catalog.manage'))->toBeTrue()
        ->and(User::where('email', 'support@example.com')->first()->can('catalog.manage'))->toBeFalse()
        ->and(User::where('email', 'test@example.com')->first()->getRoleNames())->toBeEmpty()
        ->and(Category::count())->toBe(3)
        ->and(Product::count())->toBe(7);
});
