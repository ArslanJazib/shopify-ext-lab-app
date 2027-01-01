<?php

namespace Database\Factories;

use App\Enums\QuoteStatus;
use App\Models\QuoteRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuoteRequest>
 */
class QuoteRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'shop_id' => User::factory(),
            'customer_id' => null,
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'product_id' => fake()->numberBetween(1_000_000, 9_999_999),
            'variant_id' => fake()->numberBetween(1_000_000, 9_999_999),
            'product_title' => fake()->words(3, true),
            'quantity' => fake()->numberBetween(1, 50),
            'message' => fake()->sentence(),
            'status' => QuoteStatus::New,
            'draft_order_id' => null,
        ];
    }
}
