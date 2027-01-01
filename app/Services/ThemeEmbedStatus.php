<?php

namespace App\Services;

use App\Exceptions\ShopifyApiException;
use Osiset\ShopifyApp\Contracts\ShopModel;

/**
 * Whether the help button app embed is on in the live theme, read from its settings_data.json.
 */
class ThemeEmbedStatus
{
    public function __construct(private ShopifyGraphQL $shopify) {}

    /**
     * On means: the theme's current settings have a block for our embed and it isn't disabled.
     * Never enabled = no block. Turned off later = the block stays, with "disabled": true.
     *
     * "enabled" is null when the theme's settings couldn't be read, so the page can say so
     * instead of claiming the embed is off.
     *
     * @return array{enabled: ?bool, themeName: ?string}
     *
     * @throws ShopifyApiException
     */
    public function check(ShopModel $shop): array
    {
        $theme = $this->shopify->run($shop, 'themes/MainThemeSettings')['themes']['nodes'][0] ?? null;
        $settings = $this->currentSettings($theme['files']['nodes'][0]['body']['content'] ?? null);

        return [
            'enabled' => $settings === null ? null : $this->hasActiveEmbed($settings['blocks'] ?? []),
            'themeName' => $theme['name'] ?? null,
        ];
    }

    /**
     * Opens the theme editor with the embed ready to turn on.
     */
    public function editorUrl(ShopModel $shop): string
    {
        $embed = config('shopify-app.api_key').'/'.config('shopify.storefront.embed_handle');

        return "https://{$shop->getDomain()->toNative()}/admin/themes/current/editor?context=apps&activateAppId={$embed}";
    }

    /**
     * Shopify puts a comment above the JSON, which json_decode rejects. "current" is either
     * the settings themselves or the name of a preset that holds them.
     *
     * @return array<string, mixed>|null
     */
    private function currentSettings(?string $json): ?array
    {
        $data = json_decode(preg_replace('~\A\s*/\*.*?\*/~s', '', $json ?? ''), true);
        $current = $data['current'] ?? null;

        if (is_string($current)) {
            $current = $data['presets'][$current] ?? null;
        }

        return is_array($current) ? $current : null;
    }

    /**
     * @param  array<string, array{type?: string, disabled?: bool}>  $blocks
     */
    private function hasActiveEmbed(array $blocks): bool
    {
        foreach ($blocks as $block) {
            if ($this->isOurEmbed($block['type'] ?? '') && ! ($block['disabled'] ?? false)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Matches a block type such as shopify://apps/ext-lab/blocks/help-button/<id>.
     * The app's handle is part of the match, since another app could also have a "help-button".
     */
    private function isOurEmbed(string $blockType): bool
    {
        $config = config('shopify.storefront');

        return str_starts_with($blockType, "shopify://apps/{$config['app_handle']}/blocks/{$config['embed_handle']}/");
    }
}
