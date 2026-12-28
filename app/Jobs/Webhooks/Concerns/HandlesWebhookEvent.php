<?php

namespace App\Jobs\Webhooks\Concerns;

use App\Enums\Webhooks\WebhookStatus;
use App\Models\User;
use App\Models\WebhookEvent;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * What every webhook job shares: load its stored event, record the outcome,
 * and refuse to call Shopify for a shop that has uninstalled.
 *
 * A job is given the event id, never the payload, so queue entries stay small
 * and a retry runs on exactly the data that was stored.
 */
trait HandlesWebhookEvent
{
    private ?WebhookEvent $loadedEvent = null;

    /**
     * Loads the event once per run and counts the run as an attempt.
     */
    protected function webhookEvent(): WebhookEvent
    {
        if ($this->loadedEvent === null) {
            $this->loadedEvent = WebhookEvent::query()->findOrFail($this->webhookEventId);
            $this->loadedEvent->increment('attempts');
        }

        return $this->loadedEvent;
    }

    /**
     * The event's shop, including an uninstalled (soft-deleted) one.
     */
    protected function shop(): User
    {
        return $this->webhookEvent()->shop;
    }

    /**
     * True when the event was already dealt with, so a second run does nothing.
     */
    protected function alreadyProcessed(): bool
    {
        return in_array($this->webhookEvent()->status, [
            WebhookStatus::Processed,
            WebhookStatus::SkippedDuplicate,
            WebhookStatus::SkippedStale,
        ], true);
    }

    /**
     * @param  array<string, mixed>  $result  shown on the webhook log screen; no personal data
     */
    protected function markProcessed(array $result = []): void
    {
        $this->webhookEvent()->update([
            'status' => WebhookStatus::Processed,
            'result' => $result,
            'error' => null,
            'processed_at' => now(),
        ]);
    }

    /**
     * For a webhook that newer information has already overtaken.
     */
    protected function markStale(string $note = 'A newer version of this order was already stored.'): void
    {
        $this->webhookEvent()->update([
            'status' => WebhookStatus::SkippedStale,
            'result' => ['note' => $note],
            'error' => null,
            'processed_at' => now(),
        ]);
    }

    /**
     * Must be checked before any Shopify API call: an uninstalled shop's token is invalid.
     */
    protected function shopIsInstalled(): bool
    {
        $shop = $this->shop();

        return ! $shop->trashed() && $shop->hasOfflineAccess();
    }

    /**
     * Runs after the last try: mark the event failed with the error message.
     * Logs topic, shop and event only, never the payload.
     */
    public function failed(?Throwable $exception): void
    {
        $event = WebhookEvent::query()->find($this->webhookEventId);

        $event?->update([
            'status' => WebhookStatus::Failed,
            'error' => Str::limit($exception?->getMessage() ?: 'The job failed.', 1000),
        ]);

        Log::error('Webhook job failed.', [
            'event' => $this->webhookEventId,
            'topic' => $event?->topic,
            'shop' => $event?->shop_id,
        ]);
    }
}
