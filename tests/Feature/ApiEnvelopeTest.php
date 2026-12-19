<?php

use App\Modules\Auth\Domain\Enums\Role;
use App\Modules\Auth\Domain\Models\User;
use App\Modules\Catalog\Domain\Models\Product;
use Illuminate\Support\Facades\Route;

it('wraps success responses in the code, success, message and server_time envelope', function () {
    Product::factory()->count(2)->create();

    $this->getJson('/api/v1/products')->assertOk()
        ->assertJsonPath('code', 200)->assertJsonPath('success', true)
        ->assertJsonStructure(['code', 'success', 'message', 'data', 'meta' => ['current_page', 'last_page', 'per_page', 'total'], 'server_time'])
        ->assertJsonMissingPath('links')
        ->assertJsonPath('meta.total', 2);
});

it('keeps the envelope keys in order', function () {
    $keys = array_keys($this->getJson('/api/v1/categories')->json());

    expect($keys)->toBe(['code', 'success', 'message', 'data', 'server_time']);
});

it('answers a created resource with 201 in the envelope', function () {
    $this->actingAsApi(User::factory()->withRole(Role::Admin)->create())
        ->postJson('/api/backoffice/v1/categories', ['name' => 'Kopi'])
        ->assertCreated()->assertJsonPath('code', 201)->assertJsonPath('data.name', 'Kopi');
});

it('renders validation, authentication and not found errors in the envelope', function () {
    $this->postJson('/api/v1/auth/login')->assertUnprocessable()
        ->assertJsonPath('code', 422)->assertJsonPath('success', false)
        ->assertJsonStructure(['message', 'data' => ['email', 'password'], 'server_time']);
    $this->getJson('/api/v1/auth/me')->assertUnauthorized()->assertJsonPath('code', 401)->assertJsonPath('success', false);
    $this->getJson('/api/v1/products/999')->assertNotFound()->assertJsonPath('code', 404)->assertDontSee('App\\\\Modules');
    $this->getJson('/api/v1/missing')->assertNotFound()->assertJsonPath('code', 404);
});

it('hides unexpected exception details even in debug mode', function () {
    Route::get('/api/failure-probe', fn () => throw new RuntimeException('private diagnostic'));

    $this->getJson('/api/failure-probe')->assertInternalServerError()
        ->assertJsonPath('code', 500)->assertDontSee('private diagnostic')->assertJsonMissingPath('trace');
});

it('answers the generic text of the status for aborts, never their own message', function () {
    Route::get('/api/conflict-probe', fn () => abort(409, 'Internal detail.'));

    $this->getJson('/api/conflict-probe')->assertConflict()
        ->assertJsonPath('success', false)->assertDontSee('Internal detail.');
});

it('keeps the retry header on throttled requests', function () {
    foreach (range(1, 10) as $attempt) {
        $this->postJson('/api/v1/auth/login');
    }

    $this->postJson('/api/v1/auth/login')->assertTooManyRequests()
        ->assertJsonPath('code', 429)->assertHeader('Retry-After');
});

it('answers 401 in the envelope when a client without an Accept header has no token', function () {
    $this->get('/api/v1/auth/me')->assertUnauthorized()->assertJsonPath('code', 401);
});
