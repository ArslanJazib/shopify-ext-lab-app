<?php

namespace App\Jobs\Webhooks;

use App\Jobs\Webhooks\Concerns\HandlesWebhookEvent;
use App\Models\OrderActivity;
use App\Models\QuoteRequest;
use App\Models\WebhookEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * customers/data_request: collect what the app stores about the customer (webhook events
 * that mention them, and their quote requests) and record a summary for the merchant in the event result. Never logs the data.
 */
class CustomersDataRequestJob implements ShouldQueue
{
    use HandlesWebhookEvent;
    use Queueable;

    public int $tries = 5;

    /**
     * @var list<int>
     */
    public array $backoff = [10, 60, 300, 900];

    public function __construct(public int $webhookEventId) {}

    /**
     * The report holds IDs and counts only, so the log screen can show it without exposing the data.
     */
    public function handle(): void
    {
        if ($this->alreadyProcessed()) {
            return;
        }

        $request = $this->webhookEvent();
        $customerId = (int) ($request->payload['customer']['id'] ?? 0);
        $email = $request->payload['customer']['email'] ?? null;
        $orderIds = array_map(intval(...), $request->payload['orders_requested'] ?? []);

        $eventIds = [];

        WebhookEvent::query()
            ->forShop($this->shop())
            ->whereKeyNot($request->id)
            ->lazyById(200)
            ->each(function (WebhookEvent $event) use ($customerId, $email, &$eventIds): void {
                if ($event->mentionsCustomer($customerId, $email)) {
                    $eventIds[] = $event->id;
                }
            });

        $this->markProcessed([
            'dataRequestId' => $request->payload['data_request']['id'] ?? null,
            'customerId' => $customerId,
            'webhookEventsWithTheirData' => $eventIds,
            'orderActivityRows' => OrderActivity::query()->forShop($this->shop())->whereIn('order_id', $orderIds)->pluck('order_id')->all(),
            'quoteRequests' => QuoteRequest::query()->forShop($this->shop())->forCustomer($customerId, $email)->pluck('id')->all(),
            'note' => 'Order activity rows hold no personal data. Webhook events listed here contain the customer in their payload. Quote requests listed here hold their name, email and message.',
        ]);
    }
}
