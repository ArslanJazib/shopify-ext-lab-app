<?php

use App\Http\Controllers\CollectionController;
use App\Http\Controllers\CollectionProductController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FileStatusController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductExportController;
use App\Http\Controllers\ProductImageController;
use App\Http\Controllers\ProductOptionController;
use App\Http\Controllers\ProductSizeGuideController;
use App\Http\Controllers\ProductVariantController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SizeGuideController;
use App\Http\Controllers\SwatchController;
use Illuminate\Support\Facades\Route;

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
    Route::post('/settings/swatch-field', [SettingsController::class, 'createSwatchField'])->name('settings.swatch-field');
    Route::post('/settings/size-guides', [SettingsController::class, 'createSizeGuideDefinition'])->name('settings.size-guides');
    Route::post('/settings/size-guide-field', [SettingsController::class, 'createSizeGuideField'])->name('settings.size-guide-field');

    // Size guides
    Route::resource('size-guides', SizeGuideController::class)
        ->except('show')
        ->parameters(['size-guides' => 'sizeGuide'])
        ->whereNumber('sizeGuide');

    // Bulk export
    Route::get('/exports/products', [ProductExportController::class, 'show'])->name('exports.products.show');
    Route::post('/exports/products', [ProductExportController::class, 'store'])->name('exports.products.store');
    Route::get('/exports/products/download', [ProductExportController::class, 'download'])->name('exports.products.download');

    // Orders
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])
        ->whereNumber('order')
        ->name('orders.show');
});