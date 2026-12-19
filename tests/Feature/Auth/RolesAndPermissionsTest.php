<?php

use App\Modules\Auth\Domain\Enums\Role;
use App\Modules\Auth\Domain\Models\User;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Order\Domain\Models\Order;
use Spatie\Permission\Models\Role as SpatieRole;

it('lets a catalog manager manage the catalog but not see orders', function () {
    $manager = User::factory()->withRole(Role::CatalogManager)->create();

    $this->actingAsApi($manager)->postJson('/api/backoffice/v1/categories', ['name' => 'Minuman'])->assertCreated();
    $this->actingAsApi($manager)->getJson('/api/backoffice/v1/orders')->assertForbidden();
});

it('lets support read the catalog but not change it', function () {
    $support = User::factory()->withRole(Role::Support)->create();
    $category = Category::factory()->create();

    $this->actingAsApi($support)->getJson('/api/backoffice/v1/categories')->assertOk();
    $this->actingAsApi($support)->putJson("/api/backoffice/v1/categories/{$category->public_id}", ['name' => 'Baru'])->assertForbidden();
});

it('lets a super admin do everything in the backoffice and shows every permission', function () {
    $superAdmin = User::factory()->withRole(Role::SuperAdmin)->create();

    $this->actingAsApi($superAdmin)->getJson('/api/backoffice/v1/payments')->assertOk();
    $this->actingAsApi($superAdmin)->postJson('/api/backoffice/v1/categories', ['name' => 'Minuman'])->assertCreated();
    $this->actingAsApi($superAdmin)->getJson('/api/backoffice/v1/me')->assertJsonPath('data.permissions', Role::allPermissions());
});

it('does not let a super admin open another customer order on the client API', function () {
    $order = Order::factory()->create();

    $this->actingAsApi(User::factory()->withRole(Role::SuperAdmin)->create())
        ->getJson("/api/v1/orders/{$order->public_id}")
        ->assertForbidden();
});

it('creates the roles and permissions with auth:sync-roles, safely more than once', function () {
    $this->artisan('auth:sync-roles')->assertSuccessful();
    $this->artisan('auth:sync-roles')->assertSuccessful();

    expect(SpatieRole::findByName(Role::Support->value)->permissions->pluck('name')->all())->toEqualCanonicalizing(Role::Support->permissions())
        ->and(SpatieRole::count())->toBe(count(Role::cases()));
});

it('returns the staff member permissions for the admin panel', function () {
    $this->actingAsApi(User::factory()->withRole(Role::CatalogManager)->create())
        ->getJson('/api/backoffice/v1/me')
        ->assertOk()
        ->assertJsonPath('data.roles', ['catalog-manager'])
        ->assertJsonPath('data.permissions', ['backoffice.access', 'catalog.view', 'catalog.manage']);
});

it('lets an admin assign roles', function () {
    $customer = User::factory()->create();

    $this->actingAsApi(User::factory()->withRole(Role::Admin)->create())
        ->putJson("/api/backoffice/v1/users/{$customer->public_id}/roles", ['roles' => ['support']])
        ->assertOk()
        ->assertJsonPath('data.roles', ['support']);

    expect($customer->fresh()->can('orders.view'))->toBeTrue();
});

it('does not let an admin grant the super admin role', function () {
    $customer = User::factory()->create();

    $this->actingAsApi(User::factory()->withRole(Role::Admin)->create())
        ->putJson("/api/backoffice/v1/users/{$customer->public_id}/roles", ['roles' => ['super-admin']])
        ->assertForbidden();
});

it('does not let a super admin remove their own super admin role', function () {
    $superAdmin = User::factory()->withRole(Role::SuperAdmin)->create();

    $this->actingAsApi($superAdmin)
        ->putJson("/api/backoffice/v1/users/{$superAdmin->public_id}/roles", ['roles' => []])
        ->assertForbidden();
});

it('does not let support assign roles', function () {
    $customer = User::factory()->create();

    $this->actingAsApi(User::factory()->withRole(Role::Support)->create())
        ->putJson("/api/backoffice/v1/users/{$customer->public_id}/roles", ['roles' => ['admin']])
        ->assertForbidden();
});

it('rejects an unknown role', function () {
    $customer = User::factory()->create();

    $this->actingAsApi(User::factory()->withRole(Role::Admin)->create())
        ->putJson("/api/backoffice/v1/users/{$customer->public_id}/roles", ['roles' => ['owner']])
        ->assertUnprocessable();
});

it('filters staff by role and ignores an unknown role instead of failing', function () {
    $admin = User::factory()->withRole(Role::Admin)->create();
    User::factory()->withRole(Role::Support)->create();
    User::factory()->create();

    $this->actingAsApi($admin)->getJson('/api/backoffice/v1/users?role=support')->assertOk()->assertJsonCount(1, 'data');
    $this->actingAsApi($admin)->getJson('/api/backoffice/v1/users?role=unknown')->assertOk()->assertJsonCount(3, 'data');
});
