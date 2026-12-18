<?php

namespace Database\Factories;

use App\Modules\Auth\Domain\Models\User;
use App\Modules\Order\Domain\Models\Order;
use App\Modules\Payment\Domain\Enums\PaymentMethod;
use App\Modules\Payment\Domain\Enums\PaymentStatus;
use App\Modules\Payment\Domain\Enums\VirtualAccountBank;
use App\Modules\Payment\Domain\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'order_public_id' => fn (array $attributes): string => Order::findOrFail($attributes['order_id'])->public_id,
            'user_id' => fn (array $attributes): int => Order::findOrFail($attributes['order_id'])->user_id,
            'user_public_id' => fn (array $attributes): string => User::findOrFail($attributes['user_id'])->public_id,
            'reference' => 'PAY'.Str::upper(Str::random(12)),
            'method' => PaymentMethod::VirtualAccount,
            'bank' => VirtualAccountBank::Bca,
            'amount' => 150000,
            'status' => PaymentStatus::Pending,
            'virtual_account_customer_number' => fn (): string => (string) fake()->unique()->numerify('##########'),
            'virtual_account_number' => fn (array $attributes): string => '19008'.$attributes['virtual_account_customer_number'],
            'expires_at' => now()->addHour(),
        ];
    }
}
