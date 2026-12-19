<?php

use App\Modules\Auth\Domain\Enums\Role;
use App\Modules\Auth\Domain\Models\User;
use App\Modules\Order\Domain\Models\Order;

it('lists every customer order to admins, filtered by status', function () {
    Order::factory()->create();
    $paid = Order::factory()->paid()->create();

    $this->actingAsApi(User::factory()->withRole(Role::Admin)->create())
        ->getJson('/api/backoffice/v1/orders?status=paid')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.user_id', $paid->user_public_id);
});

it('filters orders by the status staff see, counting a pending order past its deadline as expired', function () {
    $admin = User::factory()->withRole(Role::Admin)->create();
    $waiting = Order::factory()->create();
    $late = Order::factory()->expired()->create();

    $this->actingAsApi($admin)->getJson('/api/backoffice/v1/orders?status=pending')
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $waiting->public_id);
    $this->actingAsApi($admin)->getJson('/api/backoffice/v1/orders?status=expired')
        ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $late->public_id);
});
