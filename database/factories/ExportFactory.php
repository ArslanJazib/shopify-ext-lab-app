<?php

namespace Database\Factories;

use App\Enums\Exports\ExportStatus;
use App\Models\Export;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Export>
 */
class ExportFactory extends Factory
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
            'operation_id' => 'gid://shopify/BulkOperation/'.fake()->unique()->numberBetween(1000, 999999),
            'status' => ExportStatus::Running,
            'error_code' => null,
            'object_count' => null,
            'file_path' => null,
        ];
    }

    public function ready(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ExportStatus::Ready,
            'object_count' => fake()->numberBetween(1, 500),
            'file_path' => 'exports/1/'.fake()->numberBetween(1, 1000).'.csv',
        ]);
    }
}
