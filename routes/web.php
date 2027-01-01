<?php

use App\Http\Controllers\CollectionController;
use App\Http\Controllers\CollectionProductController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerRegistrationFieldController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DraftOrderController;
use App\Http\Controllers\FileStatusController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderFulfillmentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductExportController;
use App\Http\Controllers\ProductImageController;
use App\Http\Controllers\ProductOptionController;
use App\Http\Controllers\ProductSizeGuideController;
use App\Http\Controllers\ProductVariantController;
use App\Http\Controllers\Proxy\QuoteController;
use App\Http\Controllers\QuoteRequestController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SizeGuideController;
use App\Http\Controllers\StorefrontSettingsController;
use App\Http\Controllers\SwatchController;
use App\Http\Controllers\WebhookEventController;
use App\Http\Controllers\Webhooks\WebhookController;
use Illuminate\Support\Facades\Route;

// Webhooks: called by Shopify, not the embedded page, so no session token.
// auth.webhook checks the HMAC; CSRF is already off for every route in bootstrap/app.php.
Route::post('/webhooks', WebhookController::class)
    ->middleware('auth.webhook')
    ->name('webhooks.receive');

// App Proxy: https://{shop}/apps/ext-lab/* reaches /proxy/* here. No session token and no cookies;
// auth.proxy checks Shopify's signature instead.
Route::middleware('auth.proxy')->prefix('proxy')->name('proxy.')->group(function () {
    Route::get('/ping', fn () => response('pong'))->name('ping');
    Route::get('/quote', [QuoteController::class, 'show'])->name('quote.show');
    Route::post('/quote', [QuoteController::class, 'store'])->middleware('throttle:quote-requests')->name('quote.store');
});

Route::middleware(['verify.shopify'])->group(function () {
    Route::get('/', DashboardController::class)->name('home');

    // Products
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');

    Route::whereNumber(['product', 'file'])->group(function () {
        Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

        // Variants
        Route::post('/products/{product}/options', [ProductOptionController::class, 'store'])->name('products.options.store');
        Route::post('/products/{product}/variants', [ProductVariantController::class, 'store'])->name('products.variants.store');
        Route::put('/products/{product}/variants', [ProductVariantController::class, 'update'])->name('products.variants.update');
        Route::delete('/products/{product}/variants', [ProductVariantController::class, 'destroy'])->name('products.variants.destroy');

        // Swatches · Size guide link
        Route::put('/products/{product}/swatches', [SwatchController::class, 'update'])->name('products.swatches.update');
        Route::put('/products/{product}/size-guide', [ProductSizeGuideController::class, 'update'])->name('products.size-guide.update');

        // Images
        Route::post('/products/{product}/images', [ProductImageController::class, 'store'])->name('products.images.store');
        Route::post('/products/{product}/images/url', [ProductImageController::class, 'storeFromUrl'])->name('products.images.store-url');
        Route::delete('/products/{product}/images/{file}', [ProductImageController::class, 'destroy'])->name('products.images.destroy');
        Route::get('/files/{file}/status', FileStatusController::class)->name('files.status');
    });

    // Collections
    Route::resource('collections', CollectionController::class)->except('show')->whereNumber('collection');
    Route::post('/collections/{collection}/products', [CollectionProductController::class, 'store'])
        ->whereNumber('collection')
        ->name('collections.products.store');
    Route::delete('/collections/{collection}/products', [CollectionProductController::class, 'destroy'])
        ->whereNumber('collection')
        ->name('collections.products.destroy');

    // Inventory
    Route::prefix('/variants/{variant}/inventory')->whereNumber('variant')->name('inventory.')->group(function () {
        Route::get('/', [InventoryController::class, 'show'])->name('show');
        Route::post('/adjust', [InventoryController::class, 'adjust'])->name('adjust');
        Route::post('/set', [InventoryController::class, 'set'])->name('set');
        Route::post('/move', [InventoryController::class, 'move'])->name('move');
    });

    // Settings
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings/setup', [SettingsController::class, 'setup'])->name('settings.setup');
    Route::get('/settings/storefront', [StorefrontSettingsController::class, 'edit'])->name('settings.storefront.edit');
    Route::put('/settings/storefront', [StorefrontSettingsController::class, 'update'])->name('settings.storefront.update');

    // Size guides
    Route::resource('size-guides', SizeGuideController::class)
        ->except('show')
        ->parameters(['size-guides' => 'sizeGuide'])
        ->whereNumber('sizeGuide');

    // Bulk export
    Route::get('/exports/products', [ProductExportController::class, 'show'])->name('exports.products.show');
    Route::post('/exports/products', [ProductExportController::class, 'store'])->name('exports.products.store');
    Route::get('/exports/products/download', [ProductExportController::class, 'download'])->name('exports.products.download');
    Route::post('/exports/products/check', [ProductExportController::class, 'check'])->name('exports.products.check');

    // Orders · Fulfillment
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::whereNumber('order')->group(function () {
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::get('/orders/{order}/fulfillment', [OrderFulfillmentController::class, 'show'])->name('orders.fulfillment.show');
        Route::post('/orders/{order}/fulfillment', [OrderFulfillmentController::class, 'store'])->name('orders.fulfillment.store');
    });

    // Webhook log
    Route::get('/webhook-events', [WebhookEventController::class, 'index'])->name('webhook-events.index');
    Route::whereNumber('webhookEvent')->group(function () {
        Route::get('/webhook-events/{webhookEvent}', [WebhookEventController::class, 'show'])->name('webhook-events.show');
        Route::post('/webhook-events/{webhookEvent}/retry', [WebhookEventController::class, 'retry'])->name('webhook-events.retry');
    });

    // Customers
    Route::resource('customers', CustomerController::class)->except('destroy')->whereNumber('customer');
    Route::put('/customers/{customer}/registration-field', [CustomerRegistrationFieldController::class, 'update'])
        ->whereNumber('customer')
        ->name('customers.registration-field.update');

    // Draft orders
    Route::get('/draft-orders/create', [DraftOrderController::class, 'create'])->name('draft-orders.create');
    Route::get('/draft-orders/calculate', [DraftOrderController::class, 'calculate'])->name('draft-orders.calculate');
    Route::post('/draft-orders', [DraftOrderController::class, 'store'])->name('draft-orders.store');
    Route::whereNumber('draftOrder')->group(function () {
        Route::get('/draft-orders/{draftOrder}', [DraftOrderController::class, 'show'])->name('draft-orders.show');
        Route::post('/draft-orders/{draftOrder}/invoice', [DraftOrderController::class, 'sendInvoice'])->name('draft-orders.invoice');
        Route::post('/draft-orders/{draftOrder}/complete', [DraftOrderController::class, 'complete'])->name('draft-orders.complete');
    });

    // Quote requests
    Route::get('/quote-requests', [QuoteRequestController::class, 'index'])->name('quote-requests.index');
    Route::whereNumber('quoteRequest')->group(function () {
        Route::get('/quote-requests/{quoteRequest}', [QuoteRequestController::class, 'show'])->name('quote-requests.show');
        Route::put('/quote-requests/{quoteRequest}', [QuoteRequestController::class, 'update'])->name('quote-requests.update');
        Route::post('/quote-requests/{quoteRequest}/draft-order', [QuoteRequestController::class, 'storeDraftOrder'])->name('quote-requests.draft-order.store');
    });

    // Health
    Route::get('/health', HealthController::class)->name('health');
});
