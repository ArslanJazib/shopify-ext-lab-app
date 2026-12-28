<?php

namespace App\Http\Controllers;

use App\Enums\Webhooks\WebhookStatus;
use App\Enums\Webhooks\WebhookTopic;
use App\Http\Requests\WebhookEventIndexRequest;
use App\Models\WebhookEvent;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

/**
 * The webhook log: this shop's received events, one event's details, and retrying a failure.
 */
class WebhookEventController extends Controller
{
    private const int PER_PAGE = 25;

    public function index(WebhookEventIndexRequest $request): View
    {
        // The list never needs the payload, so it isn't loaded (or decrypted).
        $events = WebhookEvent::query()
            ->forShop($this->shop())
            ->select(['id', 'topic', 'status', 'attempts', 'created_at'])
            ->when($request->topic(), fn ($query, WebhookTopic $topic) => $query->where('topic', $topic->value))
            ->when($request->status(), fn ($query, WebhookStatus $status) => $query->where('status', $status->value))
            ->latest('id')
            ->simplePaginate(self::PER_PAGE, page: (int) $request->input('page', 1));

        $filters = $request->filterQuery();

        return view('webhook-events.index', [
            'events' => $events,
            'topic' => $request->topic(),
            'status' => $request->status(),
            'isFiltered' => $request->isFiltered(),
            'topics' => WebhookTopic::options(),
            'statuses' => WebhookStatus::options(),
            'clearUrl' => URL::tokenRoute('webhook-events.index'),
            'prevUrl' => $events->onFirstPage()
                ? null
                : URL::tokenRoute('webhook-events.index', $filters + ['page' => $events->currentPage() - 1]),
            'nextUrl' => $events->hasMorePages()
                ? URL::tokenRoute('webhook-events.index', $filters + ['page' => $events->currentPage() + 1])
                : null,
        ]);
    }

    /**
     * Payload shown masked, with the processing result and error.
     */
    public function show(string $webhookEvent): View
    {
        return view('webhook-events.show', ['event' => $this->find($webhookEvent)]);
    }

    /**
     * Put a failed event back to queued and dispatch its job again.
     */
    public function retry(string $webhookEvent): RedirectResponse
    {
        $event = $this->find($webhookEvent);
        $topic = $event->topicCase();

        if (! $event->status->isRetryable() || $topic === null) {
            return $this->backWithError('Only failed events can be retried.');
        }

        // Both or neither: a queued event without a job could not be retried again.
        DB::transaction(function () use ($event, $topic): void {
            $event->markQueued();
            $topic->jobClass()::dispatch($event->id);
        });

        return $this->redirectWithToast('webhook-events.show', ['webhookEvent' => $event->id], 'Retry queued');
    }

    private function find(string $id): WebhookEvent
    {
        return WebhookEvent::query()->forShop($this->shop())->findOrFail($id);
    }
}
