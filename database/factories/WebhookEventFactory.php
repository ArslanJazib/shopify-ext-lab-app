<?php

namespace Database\Factories;

use App\Enums\Webhooks\WebhookStatus;
use App\Enums\Webhooks\WebhookTopic;
use App\Models\User;
use App\Models\WebhookEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WebhookEvent>
 */
class WebhookEventFactory extends Factory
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
            'topic' => WebhookTopic::OrdersCreate->value,
            'event_id' => fake()->uuid(),
            'webhook_id' => fake()->uuid(),
            'dedupe_key' => null,
            'triggered_at' => now(),
            'payload' => [],
            'status' => WebhookStatus::Queued,
            'attempts' => 0,
            'result' => null,
            'error' => null,
            'processed_at' => null,
        ];
    }

    public function processed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => WebhookStatus::Processed,
            'attempts' => 1,
            'result' => [],
            'processed_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => WebhookStatus::Failed,
            'attempts' => 5,
            'error' => 'Something went wrong.',
        ]);
    }
}
