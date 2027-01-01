<?php

namespace App\Jobs\Webhooks;

use App\Jobs\Webhooks\Concerns\HandlesWebhookEvent;
use App\Models\OrderActivity;
use App\Models\QuoteRequest;
use App\Models\WebhookEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * customers/redact: delete or anonymise that customer's data: webhook event payloads that
 * mention the customer ID or email, and their quote requests. Order activity holds no personal data.
 */
class CustomersRedactJob implements ShouldQueue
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
     * Payloads that mention the customer are replaced, keeping the log row itself;
     * the redact request's own payload goes too, since it carries the email and phone.
     */
    public function handle(): void
    {
        if ($this->alreadyProcessed()) {
            return;
        }

        $request = $this->webhookEvent();
        $customerId = (int) ($request->payload['customer']['id'] ?? 0);
        $email = $request->payload['customer']['email'] ?? null;
        $orderIds = array_map(intval(...), $request->payload['orders_to_redact'] ?? []);
        $redacted = ['redacted' => 'customers/redact', 'redactedAt' => now()->toIso8601String()];

        $redactedEvents = 0;

        WebhookEvent::query()
            ->forShop($this->shop())
            ->whereKeyNot($request->id)
            ->lazyById(200)
            ->each(function (WebhookEvent $event) use ($customerId, $email, $redacted, &$redactedEvents): void {
                if ($event->mentionsCustomer($customerId, $email)) {
                    $event->update(['payload' => $redacted]);
                    $redactedEvents++;
                }
            });

        $deletedOrders = OrderActivity::query()->forShop($this->shop())->whereIn('order_id', $orderIds)->delete();

        $deletedQuotes = QuoteRequest::query()->forShop($this->shop())->forCustomer($customerId, $email)->delete();

        $request->update(['payload' => $redacted + ['customerId' => $customerId]]);

        $this->markProcessed([
            'customerId' => $customerId,
            'webhookEventsRedacted' => $redactedEvents,
            'orderActivityRowsDeleted' => $deletedOrders,
            'quoteRequestsDeleted' => $deletedQuotes,
        ]);
    }
}
