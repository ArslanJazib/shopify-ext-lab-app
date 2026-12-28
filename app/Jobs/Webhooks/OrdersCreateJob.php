<?php

namespace App\Jobs\Webhooks;

use App\Jobs\Webhooks\Concerns\HandlesWebhookEvent;
use App\Models\OrderActivity;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * orders/create: record the order in order_activities. No API call, no personal data kept.
 */
class OrdersCreateJob implements ShouldQueue
{
    use HandlesWebhookEvent;
    use Queueable;

    public int $tries = 5;

    /**
     * @var list<int>
     */
    public array $backoff = [10, 60, 300, 900];

    public function __construct(public int $webhookEventId) {}

    public function handle(): void
    {
        if ($this->alreadyProcessed()) {
            return;
        }

        $payload = $this->webhookEvent()->payload;

        if (! OrderActivity::recordFromWebhook($this->shop(), $payload)) {
            $this->markStale();

            return;
        }

        $this->markProcessed(['order' => $payload['name'] ?? null]);
    }
}
