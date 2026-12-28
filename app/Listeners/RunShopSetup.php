<?php

namespace App\Listeners;

use App\Jobs\AfterAuthenticate\CreateMetafieldDefinitions;
use App\Models\User;
use Osiset\ShopifyApp\Messaging\Events\AppInstalledEvent;

/**
 * After a shop authenticates, note the time (see AppUninstalledJob) and queue the one-time setup.
 *
 * Uses the package's event instead of the after_authenticate_job config, which the
 * package marks deprecated. Auto-discovered from app/Listeners: don't also register it
 * in config/shopify-app.php, or it runs twice.
 */
class RunShopSetup
{
    public function handle(AppInstalledEvent $event): void
    {
        $shop = User::query()->find($event->shopId->toNative());

        if ($shop !== null) {
            $shop->forceFill(['installed_at' => now()])->save();

            CreateMetafieldDefinitions::dispatch($shop);
        }
    }
}
