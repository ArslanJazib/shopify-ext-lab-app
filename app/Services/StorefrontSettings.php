<?php

namespace App\Services;

use App\Exceptions\ShopifyApiException;
use App\Exceptions\ShopifyUserErrorException;
use Illuminate\Support\Facades\Cache;
use Osiset\ShopifyApp\Contracts\ShopModel;

/**
 * Per-shop settings kept in one JSON app-data metafield on the app installation.
 *
 * The extension reads them in Liquid as app.metafields.<namespace>.<key>.value, so the
 * storefront never calls the app's server for them.
 */
class StorefrontSettings
{
    /**
     * Used until the merchant saves the page. The quote-button block has the same fallback text.
     *
     * @var array{quoteButtonText: string, showPrices: bool}
     */
    public const array DEFAULTS = [
        'quoteButtonText' => 'Request a quote',
        'showPrices' => true,
    ];

    public function __construct(private ShopifyGraphQL $shopify) {}

    /**
     * The saved settings on top of the defaults.
     *
     * @return array{quoteButtonText: string, showPrices: bool}
     *
     * @throws ShopifyApiException
     */
    public function get(ShopModel $shop): array
    {
        $installation = $this->installation($shop);
        $saved = json_decode($installation['metafield']['value'] ?? '', true);
        $saved = is_array($saved) ? $saved : [];

        return [
            'quoteButtonText' => (string) ($saved['quoteButtonText'] ?? self::DEFAULTS['quoteButtonText']),
            'showPrices' => (bool) ($saved['showPrices'] ?? self::DEFAULTS['showPrices']),
        ];
    }

    /**
     * For the storefront's quote page: no API call on most views, and the defaults if Shopify is down.
     *
     * @return array{quoteButtonText: string, showPrices: bool}
     */
    public function cached(ShopModel $shop): array
    {
        try {
            return Cache::remember($this->cacheKey($shop), now()->addHour(), fn (): array => $this->get($shop));
        } catch (ShopifyApiException $exception) {
            report($exception);

            return self::DEFAULTS;
        }
    }

    /**
     * The metafield's owner is the app installation, so its ID is needed first.
     *
     * @param  array{quoteButtonText: string, showPrices: bool}  $settings
     *
     * @throws ShopifyApiException
     * @throws ShopifyUserErrorException
     */
    public function save(ShopModel $shop, array $settings): void
    {
        $this->shopify->mutate($shop, 'app/SetSettings', ['metafields' => [[
            'ownerId' => $this->installation($shop)['id'],
            'namespace' => config('shopify.storefront.settings_namespace'),
            'key' => config('shopify.storefront.settings_key'),
            'type' => 'json',
            'value' => json_encode($settings, JSON_THROW_ON_ERROR),
        ]]], 'metafieldsSet');

        Cache::forget($this->cacheKey($shop));
    }

    /**
     * @return array{id: string, metafield: ?array{value: string}}
     *
     * @throws ShopifyApiException
     */
    private function installation(ShopModel $shop): array
    {
        return $this->shopify->run($shop, 'app/Installation', [
            'namespace' => config('shopify.storefront.settings_namespace'),
            'key' => config('shopify.storefront.settings_key'),
        ])['currentAppInstallation'];
    }

    private function cacheKey(ShopModel $shop): string
    {
        return 'storefront-settings:'.$shop->getId()->toNative();
    }
}
