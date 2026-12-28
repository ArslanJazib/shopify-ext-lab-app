<?php

namespace App\Jobs\Webhooks;

use App\Jobs\Webhooks\Concerns\HandlesWebhookEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Osiset\ShopifyApp\Messaging\Jobs\AppUninstalledJob as MarkShopUninstalled;

/**
 * app/uninstalled: mark the shop uninstalled through the package, which fires
 * AppUninstalledEvent for the clean-up listener. Never calls Shopify: the token is already invalid.
 */
class AppUninstalledJob implements ShouldQueue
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
     * Runs the package's own uninstall job right here (not queued again): it cancels the plan,
     * clears the token, soft-deletes the shop and fires AppUninstalledEvent.
     */
    public function handle(): void
    {
        if ($this->alreadyProcessed()) {
            return;
        }

        $shop = $this->shop();

        if ($shop->trashed()) {
            $this->markProcessed(['note' => 'The shop was already marked uninstalled.']);

            return;
        }

        if ($this->isFromAnEarlierInstall()) {
            $this->markStale('The shop has reinstalled since this uninstall.');

            return;
        }

        MarkShopUninstalled::dispatchSync($shop->getDomain()->toNative(), (object) $this->webhookEvent()->payload);

        $this->markProcessed(['note' => 'Shop marked uninstalled and its exports removed.']);
    }

    /**
     * True for a late delivery, or a retry from the webhook log, after the shop has reinstalled.
     * Processing it would clear the new token. If either time is unknown, the uninstall goes ahead.
     */
    private function isFromAnEarlierInstall(): bool
    {
        $uninstalledAt = $this->webhookEvent()->triggered_at;
        $installedAt = $this->shop()->installed_at;

        return $uninstalledAt !== null && $installedAt !== null && $uninstalledAt->lessThan($installedAt);
    }
}
