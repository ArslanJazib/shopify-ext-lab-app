<?php

namespace App\Http\Controllers;

use App\Exceptions\ShopifyApiException;
use App\Http\Requests\UpdateStorefrontSettingsRequest;
use App\Services\StorefrontSettings;
use App\Services\ThemeEmbedStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Settings the storefront reads, and whether the help button is on in the live theme.
 */
class StorefrontSettingsController extends Controller
{
    public function edit(StorefrontSettings $settings, ThemeEmbedStatus $embed): View
    {
        $view = ['settings' => null, 'embed' => null, 'editorUrl' => $embed->editorUrl($this->shop()), 'error' => null];

        try {
            $view['settings'] = $settings->get($this->shop());
            $view['embed'] = $embed->check($this->shop());
        } catch (ShopifyApiException $exception) {
            report($exception);
            $view['error'] = "Couldn't load everything on this page from Shopify. Please try again.";
        }

        return view('settings.storefront', $view);
    }

    public function update(UpdateStorefrontSettingsRequest $request, StorefrontSettings $settings): RedirectResponse
    {
        return $this->attemptWrite(function () use ($request, $settings): RedirectResponse {
            $settings->save($this->shop(), $request->settings());

            return $this->redirectWithToast('settings.storefront.edit', [], 'Settings saved');
        }, ['value' => 'general', 'ownerId' => 'general']);
    }
}
