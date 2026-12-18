<?php

namespace Database\Factories;

use App\Modules\Auth\Domain\Models\User;
use App\Modules\Order\Domain\Enums\OrderStatus;
use App\Modules\Order\Domain\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'user_public_id' => fn (array $attributes): string => User::findOrFail($attributes['user_id'])->public_id,
            'number' => 'ORD'.now()->format('ymd').Str::upper(Str::random(6)),
            'status' => OrderStatus::Pending,
            'total_amount' => fake()->numberBetween(10, 500) * 1000,
            'expires_at' => now()->addHour(),
        ];
    }

    public function forCustomer(int $userId): static
    {
        return $this->state(fn (array $attributes): array => ['user_id' => $userId]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => ['expires_at' => now()->subHour()]);
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => OrderStatus::Paid, 'paid_at' => now()]);
    }
}
