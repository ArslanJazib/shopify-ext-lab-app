<?php

namespace App\Jobs\Webhooks;

use App\Jobs\Webhooks\Concerns\HandlesWebhookEvent;
use App\Models\Export;
use App\Models\OrderActivity;
use App\Models\QuoteRequest;
use App\Models\WebhookEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * shop/redact (48 hours after uninstall): delete every row the app holds for the shop,
 * its export files, and finally the shop itself.
 */
class ShopRedactJob implements ShouldQueue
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
     * Deleting the shop row also deletes this event (cascade), so the outcome is logged, not stored.
     */
    public function handle(): void
    {
        if ($this->alreadyProcessed()) {
            return;
        }

        $shop = $this->shop();

        if (! $shop->trashed()) {
            $this->markProcessed(['note' => 'The shop has installed the app again, so nothing was deleted.']);

            return;
        }

        $shopId = $shop->id;

        Storage::deleteDirectory("exports/{$shopId}");
        Export::query()->where('shop_id', $shopId)->delete();
        OrderActivity::query()->where('shop_id', $shopId)->delete();
        QuoteRequest::query()->where('shop_id', $shopId)->delete();
        WebhookEvent::query()->where('shop_id', $shopId)->delete();
        $shop->forceDelete();

        Log::info('Shop redacted: all of its data was deleted.', ['shop' => $shop->name, 'event' => $this->webhookEventId]);
    }
}
