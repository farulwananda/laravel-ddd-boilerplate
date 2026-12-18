<?php

use App\Modules\Auth\Domain\Enums\Role;
use App\Modules\Auth\Domain\Models\User;

dataset('backoffice endpoints', [
    '/api/backoffice/v1/users',
    '/api/backoffice/v1/categories',
    '/api/backoffice/v1/products',
    '/api/backoffice/v1/orders',
    '/api/backoffice/v1/payments',
]);

it('requires a token for the backoffice', function (string $uri) {
    $this->getJson($uri)->assertUnauthorized();
})->with('backoffice endpoints');

it('forbids customers from the backoffice', function (string $uri) {
    $this->actingAsApi(User::factory()->create())->getJson($uri)->assertForbidden();
})->with('backoffice endpoints');

it('lets admins into the backoffice', function (string $uri) {
    $this->actingAsApi(User::factory()->withRole(Role::Admin)->create())->getJson($uri)->assertOk();
})->with('backoffice endpoints');
