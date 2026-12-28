<?php

namespace App\Jobs\Webhooks;

use App\Jobs\Webhooks\Concerns\HandlesWebhookEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * customers/update: the app stores no customer data, so there is nothing to refresh.
 * Recorded so the event shows in the log, and as the place to react if that ever changes.
 */
class CustomersUpdateJob implements ShouldQueue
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

        $this->markProcessed(['note' => 'The app stores no customer data, so there was nothing to update.']);
    }
}
