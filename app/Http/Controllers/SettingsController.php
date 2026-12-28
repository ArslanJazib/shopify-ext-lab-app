<?php

namespace App\Http\Controllers;

use App\Exceptions\ShopifyApiException;
use App\Services\ShopDefinitions;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Shows whether the app's metafield and metaobject definitions exist.
 *
 * They are created automatically after install (CreateMetafieldDefinitions); "Run setup again"
 * is only for a store where that job failed. Both use ShopDefinitions, which is safe to repeat.
 */
class SettingsController extends Controller
{
    public function index(ShopDefinitions $definitions): View
    {
        try {
            $status = $definitions->status($this->shop());
        } catch (ShopifyApiException $exception) {
            report($exception);

            return view('settings.index', ['status' => null, 'error' => "Couldn't load the settings from Shopify. Please try again."]);
        }

        return view('settings.index', ['status' => $status, 'error' => null]);
    }

    public function setup(ShopDefinitions $definitions): RedirectResponse
    {
        return $this->attemptWrite(function () use ($definitions): RedirectResponse {
            $definitions->ensureAll($this->shop());

            return $this->redirectWithToast('settings.index', [], 'Setup complete');
        }, failureMessage: "Couldn't finish the setup in Shopify. Please try again.");
    }
}
