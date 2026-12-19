<?php

use App\Modules\Auth\Domain\Models\User;
use App\Modules\Catalog\Domain\Models\Product;
use App\Modules\Order\Domain\Enums\OrderStatus;
use App\Modules\Order\Domain\Models\Order;
use App\Modules\Payment\Domain\Enums\PaymentStatus;
use App\Modules\Payment\Domain\Models\Payment;

beforeEach(fn () => config(['orders.payment_window_minutes' => 60, 'orders.expiry_grace_minutes' => 5]));

it('gives a new order a payment deadline', function () {
    $product = Product::factory()->create(['stock' => 5]);

    $orderId = $this->actingAsApi(User::factory()->create())
        ->postJson('/api/v1/orders', ['items' => [['product_id' => $product->public_id, 'quantity' => 1]]])
        ->assertCreated()->json('data.id');

    expect(Order::firstWhere('public_id', $orderId)->expires_at->diffInMinutes(now()->addMinutes(60)))->toBeLessThan(1);
});

it('expires unpaid orders after their deadline and grace period, puts the stock back and expires their payments', function () {
    $customer = User::factory()->create();
    $product = Product::factory()->create(['stock' => 10]);
    $orderId = $this->actingAsApi($customer)
        ->postJson('/api/v1/orders', ['items' => [['product_id' => $product->public_id, 'quantity' => 3]]])
        ->json('data.id');
    $order = Order::firstWhere('public_id', $orderId);
    $payment = Payment::factory()->create(['order_id' => $order->id]);
    $paidOrder = Order::factory()->paid()->expired()->create();

    $this->travelTo($order->expires_at->addMinutes(2));
    $this->artisan('orders:expire')->assertSuccessful();
    expect($order->fresh()->status)->toBe(OrderStatus::Pending);

    $this->travelTo($order->expires_at->addMinutes(6));
    $this->artisan('orders:expire')->expectsOutput('Expired 1 order(s).')->assertSuccessful();

    expect($order->fresh()->status)->toBe(OrderStatus::Expired)
        ->and($product->fresh()->stock)->toBe(10)
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Expired)
        ->and($paidOrder->fresh()->status)->toBe(OrderStatus::Paid);
});

it('refuses to start a payment for an order past its deadline', function () {
    $customer = User::factory()->create();
    $order = Order::factory()->forCustomer($customer->id)->expired()->create();

    $this->actingAsApi($customer)
        ->postJson("/api/v1/orders/{$order->public_id}/payments", ['method' => 'qris'])
        ->assertUnprocessable()
        ->assertJsonPath('data.order.0', "Pesanan {$order->number} sudah kedaluwarsa dan tidak bisa dibayar.");
});

it('shows an order past its deadline as expired before orders:expire records it', function () {
    $customer = User::factory()->create();
    $order = Order::factory()->forCustomer($customer->id)->expired()->create();

    expect($order->status)->toBe(OrderStatus::Pending);
    $this->actingAsApi($customer)->getJson("/api/v1/orders/{$order->public_id}")->assertJsonPath('data.status', 'expired');
});
