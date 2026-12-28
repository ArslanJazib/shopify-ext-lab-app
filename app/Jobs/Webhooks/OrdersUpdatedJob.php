<?php

namespace App\Jobs\Webhooks;

use App\Jobs\Webhooks\Concerns\HandlesWebhookEvent;
use App\Models\OrderActivity;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * orders/updated: update the order activity row, unless this payload is older than the
 * stored one (out-of-order delivery), in which case mark the event skipped_stale.
 */
class OrdersUpdatedJob implements ShouldQueue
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

        $this->markProcessed([
            'order' => $payload['name'] ?? null,
            'financialStatus' => $payload['financial_status'] ?? null,
            'fulfillmentStatus' => $payload['fulfillment_status'] ?? null,
        ]);
    }
}
