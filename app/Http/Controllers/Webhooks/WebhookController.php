<?php

namespace App\Http\Controllers\Webhooks;

use App\Enums\Webhooks\WebhookStatus;
use App\Enums\Webhooks\WebhookTopic;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WebhookEvent;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * The single endpoint every webhook subscription in shopify.app.toml points at.
 *
 * The package's auth.webhook middleware has already checked the HMAC (401 on failure).
 * This only stores the event, queues its job and answers 200 within a few seconds;
 * the real work happens in the job.
 *
 * Why not the package's own /webhook/{type} route: it queues the whole payload, stores
 * nothing and has no duplicate check, and this app needs all three.
 *
 * Shopify retries a failed delivery 8 times over 4 hours and can remove a subscription
 * that keeps failing, so every expected case answers 200, including ones we ignore.
 */
class WebhookController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $topicHeader = (string) $request->header('X-Shopify-Topic');
        $domain = (string) $request->header('X-Shopify-Shop-Domain');
        $webhookId = (string) $request->header('X-Shopify-Webhook-Id');
        $context = ['topic' => $topicHeader, 'shop' => $domain, 'webhook_id' => $webhookId];

        $topic = WebhookTopic::tryFrom($topicHeader);
        $shop = User::withTrashed()->where('name', $domain)->first();

        if ($topic === null || $shop === null) {
            Log::warning('Webhook ignored: unknown topic or shop.', $context);

            return response('', 200);
        }

        $event = DB::transaction(fn (): WebhookEvent => $this->storeAndQueue($request, $shop, $topic, $webhookId));

        Log::info('Webhook received.', $context + ['event' => $event->id, 'status' => $event->status->value]);

        return response('', 200);
    }

    /**
     * Runs in one transaction: if the job can't be queued, the event isn't saved either, so
     * Shopify's retry is handled as new instead of being skipped as a duplicate. This relies on
     * the database queue using the app's own connection, with after_commit off.
     */
    private function storeAndQueue(Request $request, User $shop, WebhookTopic $topic, string $webhookId): WebhookEvent
    {
        $event = $this->store($request, $shop, $topic, $webhookId);

        if ($event->status === WebhookStatus::Queued) {
            $topic->jobClass()::dispatch($event->id);
        }

        return $event;
    }

    /**
     * Shopify keeps X-Shopify-Webhook-Id the same across retries of one delivery, so it is the
     * duplicate check. A duplicate is still recorded (without its payload) so it shows in the log.
     */
    private function store(Request $request, User $shop, WebhookTopic $topic, string $webhookId): WebhookEvent
    {
        $attributes = [
            'shop_id' => $shop->id,
            'topic' => $topic->value,
            'event_id' => $request->header('X-Shopify-Event-Id') ?: $webhookId,
            'webhook_id' => $webhookId !== '' ? $webhookId : null,
            'triggered_at' => $request->header('X-Shopify-Triggered-At'),
        ];
        $dedupeKey = $webhookId !== '' ? "{$shop->id}:{$webhookId}" : null;

        if ($dedupeKey === null || ! WebhookEvent::query()->where('dedupe_key', $dedupeKey)->exists()) {
            try {
                return WebhookEvent::create($attributes + [
                    'dedupe_key' => $dedupeKey,
                    'payload' => $request->json()->all(),
                    'status' => WebhookStatus::Queued,
                ]);
            } catch (UniqueConstraintViolationException) {
                // The same delivery arrived twice at the same moment: the other request stored it.
            }
        }

        return WebhookEvent::create($attributes + [
            'payload' => [],
            'status' => WebhookStatus::SkippedDuplicate,
            'processed_at' => now(),
        ]);
    }
}
