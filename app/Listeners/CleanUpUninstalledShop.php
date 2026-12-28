<?php

namespace App\Listeners;

use App\Models\Export;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Osiset\ShopifyApp\Messaging\Events\AppUninstalledEvent;

/**
 * After the package has marked a shop uninstalled, remove what it no longer needs:
 * exports and their CSV files. Webhook history and order activity stay until shop/redact.
 *
 * No Shopify API calls here: the token is already invalid.
 */
class CleanUpUninstalledShop
{
    public function handle(AppUninstalledEvent $event): void
    {
        $shopId = $event->shop->getId()->toNative();

        Storage::deleteDirectory("exports/{$shopId}");
        $deleted = Export::query()->where('shop_id', $shopId)->delete();

        Log::info('Uninstalled shop cleaned up.', ['shop' => $event->shop->getDomain()->toNative(), 'exports' => $deleted]);
    }
}
