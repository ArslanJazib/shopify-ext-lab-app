<?php

namespace App\Jobs;

use App\Models\OrderActivity;
use App\Models\User;
use App\Services\ShopifyGraphQL;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Fills gaps left by order webhooks that never arrived: reads one shop's recently updated
 * orders and records them the same way the webhooks do. Read-only on the Shopify side.
 */
class CatchUpRecentOrders implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /**
     * Much longer than the hourly schedule, so a day without a worker or scheduler is still covered.
     */
    private const int HOURS_BACK = 24;

    private const int PER_PAGE = 100;

    public int $tries = 3;

    /**
     * Below the queue's retry_after (90 seconds), so a slow run is never picked up twice.
     */
    public int $timeout = 80;

    public int $uniqueFor = 3600;

    public bool $deleteWhenMissingModels = true;

    /**
     * @var list<int>
     */
    public array $backoff = [60, 300];

    public function __construct(public User $shop) {}

    public function uniqueId(): string
    {
        return (string) $this->shop->id;
    }

    public function handle(ShopifyGraphQL $shopify): void
    {
        if ($this->shop->trashed() || ! $this->shop->hasOfflineAccess()) {
            return;
        }

        $since = now()->utc()->subHours(self::HOURS_BACK)->format('Y-m-d\TH:i:s\Z');
        $after = null;

        do {
            $orders = $shopify->run($this->shop, 'orders/RecentlyUpdated', [
                'first' => self::PER_PAGE,
                'after' => $after,
                'query' => "updated_at:>='{$since}'",
            ])['orders'];

            foreach ($orders['nodes'] as $node) {
                OrderActivity::recordFromApi($this->shop, $node);
            }

            $after = $orders['pageInfo']['endCursor'];
        } while ($orders['pageInfo']['hasNextPage']);
    }
}
