<?php

use App\Jobs\CatchUpRecentOrders;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Renew offline refresh tokens before they expire, so a shop nobody has opened for weeks
 * still has a working token when a webhook job needs to call Shopify. The command only
 * queues RefreshShopOfflineTokenJob for shops inside the renewal window
 * (SHOPIFY_OFFLINE_REFRESH_TOKEN_RENEWAL_DAYS, default 14), so it needs queue:work too.
 */
Schedule::command('shopify-app:refresh-expiring-offline-tokens')
    ->daily()
    ->withoutOverlapping();

/*
 * Fill gaps left by order webhooks that never arrived. Queues one job per installed shop
 * (uninstalled shops are soft-deleted, so the query skips them), so it needs queue:work too.
 */
Artisan::command('orders:catch-up', function () {
    User::query()->lazyById()->each(fn (User $shop) => CatchUpRecentOrders::dispatch($shop));
})->purpose('Queue a catch-up of recently updated orders for every installed shop');

Schedule::command('orders:catch-up')
    ->hourly()
    ->withoutOverlapping();
