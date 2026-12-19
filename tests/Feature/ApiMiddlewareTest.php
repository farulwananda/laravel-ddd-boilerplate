<?php

use App\Modules\Auth\Domain\Enums\Role;
use App\Modules\Auth\Domain\Models\User;
use App\Modules\Catalog\Domain\Models\Category;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Order\Domain\Models\Order;
use App\Shared\Http\ApiHeaders;

it('adds security headers to every response', function () {
    $this->getJson('/api/v1/categories')->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
});

it('refuses client and backoffice calls without the right app key, and fails closed when none is configured', function (string $configured, string $sent) {
    config(['app.api_key' => $configured]);

    $this->withHeader(ApiHeaders::API_KEY, $sent)->getJson('/api/v1/categories')
        ->assertUnauthorized()->assertJsonPath('message', 'Aplikasi ini tidak dikenali. Muat ulang halaman lalu coba lagi.');
    $this->withHeader(ApiHeaders::API_KEY, $sent)->getJson('/api/backoffice/v1/me')->assertUnauthorized();
})->with([['secret', ''], ['secret', 'wrong'], ['', '']]);

it('lets DOKU webhooks through without the app key', function () {
    $this->withHeader(ApiHeaders::API_KEY, '')->postJson('/api/webhooks/doku/virtual-account/notification', [])
        ->assertStatus(401)->assertJsonPath('responseCode', '4012500');
});

it('rejects untrusted hosts and browser origins outside the allowed list', function () {
    config(['security.trusted_hosts' => ['api.example.com'], 'security.allowed_origins' => ['https://app.example.com']]);
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5']);

    $this->getJson('http://evil.example.net/api/v1/categories')->assertBadRequest()->assertJsonPath('code', 400);
    $this->getJson('http://api.example.com/api/v1/categories', ['Origin' => 'https://evil.example.net'])->assertForbidden();
    $this->getJson('http://api.example.com/api/v1/categories', ['Origin' => 'https://app.example.com'])->assertOk()
        ->assertHeader('Access-Control-Allow-Origin', 'https://app.example.com');
    $this->options('http://api.example.com/api/v1/orders', [], ['Origin' => 'https://app.example.com', 'Access-Control-Request-Method' => 'POST'])
        ->assertNoContent()->assertHeader('Access-Control-Allow-Headers');
});

it('lets the container healthcheck reach /up on 127.0.0.1 when trusted hosts are set', function () {
    config(['security.trusted_hosts' => ['api.example.com']]);

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5'])->get('http://127.0.0.1/up')->assertBadRequest();
    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->get('http://127.0.0.1/up')->assertOk();
});

it('reads "false" and "0" in an is_* query as a boolean', function () {
    Product::factory()->create();
    Product::factory()->inactive()->create();
    $admin = User::factory()->withRole(Role::Admin)->create();

    $this->actingAsApi($admin)->getJson('/api/backoffice/v1/products?is_active=false')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.is_active', false);
    $this->actingAsApi($admin)->getJson('/api/backoffice/v1/products?is_active=1')->assertJsonPath('data.0.is_active', true);
});

it('reads a text boolean in a JSON body as a boolean', function () {
    $admin = User::factory()->withRole(Role::Admin)->create();

    $this->actingAsApi($admin)->postJson('/api/backoffice/v1/products', [
        'category_id' => Category::factory()->create()->public_id, 'name' => 'Teh Melati', 'price' => 25000, 'stock' => 3, 'is_active' => 'false',
    ])->assertCreated()->assertJsonPath('data.is_active', false);
});

it('places an order once when the same Idempotency-Key is sent twice', function () {
    $customer = User::factory()->create();
    $product = Product::factory()->create(['stock' => 10]);
    $payload = ['items' => [['product_id' => $product->public_id, 'quantity' => 2]]];

    $first = $this->actingAsApi($customer)->withHeader(ApiHeaders::IDEMPOTENCY_KEY, 'order-key-1')->postJson('/api/v1/orders', $payload)->assertCreated();
    $this->actingAsApi($customer)->withHeader(ApiHeaders::IDEMPOTENCY_KEY, 'order-key-1')->postJson('/api/v1/orders', $payload)
        ->assertCreated()->assertHeader(ApiHeaders::IDEMPOTENT_REPLAYED, 'true')->assertJsonPath('data.id', $first->json('data.id'));

    expect(Order::count())->toBe(1)->and($product->fresh()->stock)->toBe(8);

    $this->actingAsApi($customer)->withHeader(ApiHeaders::IDEMPOTENCY_KEY, 'order-key-1')
        ->postJson('/api/v1/orders', ['items' => [['product_id' => $product->public_id, 'quantity' => 1]]])
        ->assertUnprocessable()->assertJsonPath('success', false);
});
