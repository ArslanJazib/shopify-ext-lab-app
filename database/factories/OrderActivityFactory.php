<?php

namespace Database\Factories;

use App\Models\OrderActivity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderActivity>
 */
class OrderActivityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $createdAt = fake()->dateTimeBetween('-30 days');

        return [
            'shop_id' => User::factory(),
            'order_id' => fake()->unique()->numberBetween(1_000_000, 9_999_999),
            'name' => '#'.fake()->unique()->numberBetween(1001, 9999),
            'total_price' => fake()->randomFloat(2, 100, 50_000),
            'currency' => 'PKR',
            'financial_status' => 'paid',
            'fulfillment_status' => null,
            'order_created_at' => $createdAt,
            'order_updated_at' => $createdAt,
        ];
    }
}
