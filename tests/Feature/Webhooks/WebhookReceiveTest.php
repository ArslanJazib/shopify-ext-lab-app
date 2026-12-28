<?php

namespace Tests\Feature\Webhooks;

use App\Enums\Webhooks\WebhookStatus;
use App\Jobs\Webhooks\OrdersCreateJob;
use App\Models\User;
use App\Models\WebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class WebhookReceiveTest extends TestCase
{
    use RefreshDatabase;

    private const string SECRET = 'test-webhook-secret';

    private User $shop;

    protected function setUp(): void
    {
        parent::setUp();

        config(['shopify-app.api_secret' => self::SECRET]);
        Queue::fake();
        $this->shop = User::factory()->create(['name' => 'test-shop.myshopify.com']);
    }

    public function test_a_webhook_with_an_invalid_signature_is_rejected(): void
    {
        $this->sendWebhook('orders/create', ['id' => 1], signature: 'not-the-right-signature')
            ->assertUnauthorized();

        $this->assertDatabaseCount('webhook_events', 0);
        Queue::assertNothingPushed();
    }

    public function test_a_valid_webhook_is_stored_and_its_job_queued(): void
    {
        $this->sendWebhook('orders/create', ['id' => 1001, 'email' => 'jane@example.com'])
            ->assertOk();

        $event = WebhookEvent::query()->sole();

        $this->assertSame($this->shop->id, $event->shop_id);
        $this->assertSame('orders/create', $event->topic);
        $this->assertSame(WebhookStatus::Queued, $event->status);
        $this->assertSame(['id' => 1001, 'email' => 'jane@example.com'], $event->payload);
        $this->assertStringNotContainsString('jane@example.com', (string) $event->getRawOriginal('payload'), 'The payload is stored encrypted.');
        Queue::assertPushed(OrdersCreateJob::class, fn (OrdersCreateJob $job): bool => $job->webhookEventId === $event->id);
    }

    public function test_a_duplicate_delivery_is_recorded_but_not_processed_twice(): void
    {
        $this->sendWebhook('orders/create', ['id' => 1001], webhookId: 'delivery-1')->assertOk();
        $this->sendWebhook('orders/create', ['id' => 1001], webhookId: 'delivery-1')->assertOk();

        $this->assertSame(1, WebhookEvent::query()->where('status', WebhookStatus::Queued)->count());
        $this->assertSame(1, WebhookEvent::query()->where('status', WebhookStatus::SkippedDuplicate)->count());
        Queue::assertPushed(OrdersCreateJob::class, 1);
    }

    public function test_a_retry_is_processed_when_the_first_delivery_could_not_be_queued(): void
    {
        $this->useDatabaseQueue();

        Schema::rename('jobs', 'jobs_unavailable');
        $this->sendWebhook('orders/create', ['id' => 1001], webhookId: 'delivery-1')->assertServerError();
        $this->assertDatabaseCount('webhook_events', 0);

        Schema::rename('jobs_unavailable', 'jobs');
        $this->sendWebhook('orders/create', ['id' => 1001], webhookId: 'delivery-1')->assertOk();

        $this->assertSame(WebhookStatus::Queued, WebhookEvent::query()->sole()->status);
        $this->assertDatabaseCount('jobs', 1);
    }

    public function test_an_unknown_topic_is_acknowledged_without_a_job(): void
    {
        $this->sendWebhook('products/create', ['id' => 1])->assertOk();

        $this->assertDatabaseCount('webhook_events', 0);
        Queue::assertNothingPushed();
    }

    /**
     * Replaces the fake from setUp() with the real database queue the app runs on.
     */
    private function useDatabaseQueue(): void
    {
        config(['queue.default' => 'database']);
        $this->app->forgetInstance('queue');
        Queue::clearResolvedInstance('queue');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function sendWebhook(string $topic, array $payload, string $webhookId = 'delivery-id', ?string $signature = null): TestResponse
    {
        $body = (string) json_encode($payload);

        return $this->call('POST', route('webhooks.receive'), server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SHOPIFY_TOPIC' => $topic,
            'HTTP_X_SHOPIFY_SHOP_DOMAIN' => $this->shop->name,
            'HTTP_X_SHOPIFY_WEBHOOK_ID' => $webhookId,
            'HTTP_X_SHOPIFY_EVENT_ID' => 'event-id',
            'HTTP_X_SHOPIFY_HMAC_SHA256' => $signature ?? base64_encode(hash_hmac('sha256', $body, self::SECRET, true)),
        ], content: $body);
    }
}
