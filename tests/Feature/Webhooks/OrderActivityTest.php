<?php

namespace Tests\Feature\Webhooks;

use App\Enums\Webhooks\WebhookStatus;
use App\Enums\Webhooks\WebhookTopic;
use App\Jobs\Webhooks\OrdersCreateJob;
use App\Jobs\Webhooks\OrdersUpdatedJob;
use App\Models\OrderActivity;
use App\Models\User;
use App\Models\WebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderActivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_orders_create_records_the_order_without_personal_data(): void
    {
        $shop = User::factory()->create();
        $event = WebhookEvent::factory()->for($shop, 'shop')->create([
            'topic' => WebhookTopic::OrdersCreate->value,
            'payload' => $this->orderPayload(updatedAt: '2026-12-24T10:00:00+05:00'),
        ]);

        OrdersCreateJob::dispatchSync($event->id);

        $activity = OrderActivity::query()->sole();
        $this->assertSame(1001, $activity->order_id);
        $this->assertSame('#1001', $activity->name);
        $this->assertSame('2499.00', $activity->total_price);
        $this->assertSame('paid', $activity->financial_status);
        $this->assertSame('2026-12-24 05:00:00', $activity->order_updated_at->toDateTimeString());
        $this->assertStringNotContainsString('jane', strtolower((string) json_encode($activity->getAttributes())));

        $this->assertSame(WebhookStatus::Processed, $event->refresh()->status);
        $this->assertSame(1, $event->attempts);
    }

    public function test_an_older_orders_updated_does_not_overwrite_newer_data(): void
    {
        $shop = User::factory()->create();
        OrderActivity::factory()->for($shop, 'shop')->create([
            'order_id' => 1001,
            'financial_status' => 'refunded',
            'order_updated_at' => '2026-12-24 12:00:00',
        ]);
        $event = WebhookEvent::factory()->for($shop, 'shop')->create([
            'topic' => WebhookTopic::OrdersUpdated->value,
            'payload' => $this->orderPayload(updatedAt: '2026-12-24T11:00:00Z'),
        ]);

        OrdersUpdatedJob::dispatchSync($event->id);

        $this->assertSame('refunded', OrderActivity::query()->sole()->financial_status);
        $this->assertSame(WebhookStatus::SkippedStale, $event->refresh()->status);
    }

    /**
     * @return array<string, mixed>
     */
    private function orderPayload(string $updatedAt): array
    {
        return [
            'id' => 1001,
            'name' => '#1001',
            'total_price' => '2499.00',
            'currency' => 'PKR',
            'financial_status' => 'paid',
            'fulfillment_status' => null,
            'created_at' => '2026-12-24T09:00:00+05:00',
            'updated_at' => $updatedAt,
            'email' => 'jane@example.com',
            'customer' => ['id' => 42, 'email' => 'jane@example.com', 'first_name' => 'Jane'],
        ];
    }
}
