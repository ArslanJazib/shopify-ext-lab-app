<?php

namespace Tests\Feature;

use App\Exceptions\ShopifyApiException;
use App\Models\User;
use App\Services\ShopifyGraphQL;
use App\Services\StorefrontSettings;
use App\Services\ThemeEmbedStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Osiset\ShopifyApp\Http\Middleware\VerifyShopify;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Settings the storefront reads, and the help button's status in the live theme.
 */
class StorefrontSettingsTest extends TestCase
{
    use RefreshDatabase;

    private const string EMBED = 'shopify://apps/ext-lab/blocks/help-button/123';

    public function test_defaults_are_used_until_the_merchant_saves(): void
    {
        $this->mock(ShopifyGraphQL::class)->shouldReceive('run')->andReturn($this->installation(null));

        $this->assertSame(StorefrontSettings::DEFAULTS, app(StorefrontSettings::class)->get(User::factory()->make()));
    }

    public function test_saving_writes_to_the_app_installation_and_refreshes_the_cache(): void
    {
        $shop = User::factory()->create();
        $new = ['quoteButtonText' => 'Ask us', 'showPrices' => false];

        $shopify = $this->mock(ShopifyGraphQL::class);
        $shopify->shouldReceive('run')->andReturn($this->installation(null), $this->installation(null), $this->installation(json_encode($new)));
        $shopify->shouldReceive('mutate')->once()->withArgs(fn ($shop, string $operation, array $variables): bool => $operation === 'app/SetSettings'
            && $variables['metafields'][0]['ownerId'] === 'gid://shopify/AppInstallation/1'
            && json_decode($variables['metafields'][0]['value'], true) === $new)->andReturn([]);

        $settings = app(StorefrontSettings::class);
        $this->assertSame(StorefrontSettings::DEFAULTS, $settings->cached($shop));
        $settings->save($shop, $new);
        $this->assertSame($new, $settings->cached($shop));
    }

    public function test_the_quote_page_falls_back_to_the_defaults_when_shopify_is_down(): void
    {
        $this->mock(ShopifyGraphQL::class)->shouldReceive('run')->andThrow(new ShopifyApiException(operation: 'app/Installation'));

        $this->assertSame(StorefrontSettings::DEFAULTS, app(StorefrontSettings::class)->cached(User::factory()->create()));
    }

    public function test_the_settings_page_shows_the_embed_status(): void
    {
        $this->mock(ShopifyGraphQL::class)->shouldReceive('run')->andReturn(
            $this->installation(null),
            ['themes' => ['nodes' => [['name' => 'Dawn', 'files' => ['nodes' => [['body' => ['content' => '{"current": {}}']]]]]]]],
        );

        $this->actingAs(User::factory()->create(['name' => 'test-shop.myshopify.com']))->withoutMiddleware(VerifyShopify::class)
            ->get(route('settings.storefront.edit'))
            ->assertOk()
            ->assertSee('In your live theme, Dawn')
            ->assertSee('Request a quote');
    }

    public function test_an_unticked_checkbox_turns_prices_off(): void
    {
        $this->mock(StorefrontSettings::class)->shouldReceive('save')->once()
            ->withArgs(fn ($shop, array $settings): bool => $settings === ['quoteButtonText' => 'Ask us', 'showPrices' => false]);

        $this->actingAs(User::factory()->create())->withoutMiddleware()
            ->put(route('settings.storefront.update'), ['quoteButtonText' => 'Ask us'])
            ->assertRedirect();
    }

    /**
     * @param  array<string, mixed>|null  $settings
     */
    #[DataProvider('themeSettings')]
    public function test_the_embed_status_is_read_from_the_theme(?array $settings, ?bool $expected): void
    {
        $content = $settings === null ? 'not json' : "/*\n * auto-generated\n */\n".json_encode($settings);
        $this->mock(ShopifyGraphQL::class)->shouldReceive('run')->andReturn(['themes' => ['nodes' => [
            ['name' => 'Dawn', 'files' => ['nodes' => [['body' => ['content' => $content]]]]],
        ]]]);

        $this->assertSame(['enabled' => $expected, 'themeName' => 'Dawn'], app(ThemeEmbedStatus::class)->check(User::factory()->make()));
    }

    /**
     * @return array<string, array{?array<string, mixed>, ?bool}>
     */
    public static function themeSettings(): array
    {
        $blocks = fn (string $type, bool $disabled): array => ['blocks' => ['1' => ['type' => $type, 'disabled' => $disabled]]];

        return [
            'on' => [['current' => $blocks(self::EMBED, false)], true],
            'turned off' => [['current' => $blocks(self::EMBED, true)], false],
            'never enabled' => [['current' => ['logo_width' => 50]], false],
            'on, inside a named preset' => [['current' => 'Default', 'presets' => ['Default' => $blocks(self::EMBED, false)]], true],
            'another app\'s help button' => [['current' => $blocks('shopify://apps/other/blocks/help-button/9', false)], false],
            'unreadable' => [null, null],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function installation(?string $value): array
    {
        return ['currentAppInstallation' => [
            'id' => 'gid://shopify/AppInstallation/1',
            'metafield' => $value === null ? null : ['value' => $value],
        ]];
    }
}
