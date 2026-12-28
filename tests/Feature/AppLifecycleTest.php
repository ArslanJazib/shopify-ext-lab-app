<?php

namespace Tests\Feature;

use App\Enums\Webhooks\WebhookStatus;
use App\Enums\Webhooks\WebhookTopic;
use App\Jobs\AfterAuthenticate\CreateMetafieldDefinitions;
use App\Jobs\Webhooks\AppUninstalledJob;
use App\Jobs\Webhooks\CustomersRedactJob;
use App\Jobs\Webhooks\ShopRedactJob;
use App\Models\Export;
use App\Models\OrderActivity;
use App\Models\User;
use App\Models\WebhookEvent;
use Gnikyt\BasicShopifyAPI\ResponseAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Osiset\ShopifyApp\Actions\InstallShop;
use Osiset\ShopifyApp\Contracts\ApiHelper;
use Osiset\ShopifyApp\Messaging\Events\AppInstalledEvent;
use Osiset\ShopifyApp\Objects\Values\ShopDomain;
use Tests\TestCase;

class AppLifecycleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The shop factory's token is fake, so any Shopify API call would fail the job, and the test.
     */
    public function test_uninstall_marks_the_shop_and_removes_its_exports(): void
    {
        Storage::fake();
        $shop = User::factory()->create(['name' => 'test-shop.myshopify.com']);
        $export = Export::factory()->for($shop, 'shop')->create(['file_path' => "exports/{$shop->id}/1.csv"]);
        Storage::put($export->file_path, 'csv');
        $event = $this->webhookEvent($shop, WebhookTopic::AppUninstalled, ['id' => 1, 'domain' => $shop->name]);

        AppUninstalledJob::dispatchSync($event->id);

        $shop->refresh();
        $this->assertTrue($shop->trashed());
        $this->assertSame('', $shop->password);
        $this->assertDatabaseCount('exports', 0);
        Storage::assertMissing($export->file_path);
        $this->assertSame(WebhookStatus::Processed, $event->refresh()->status);
    }

    public function test_reinstall_restores_the_shop_without_duplicate_rows(): void
    {
        $shop = User::factory()->create(['name' => 'test-shop.myshopify.com']);
        $uninstall = $this->webhookEvent($shop, WebhookTopic::AppUninstalled, ['id' => 1]);
        AppUninstalledJob::dispatchSync($uninstall->id);

        $api = Mockery::mock(ApiHelper::class);
        $api->shouldReceive('make')->andReturnSelf();
        $api->shouldReceive('performOfflineTokenExchange')->andReturn(new ResponseAccess(['access_token' => 'new-token', 'scope' => 'read_products']));
        $this->app->instance(ApiHelper::class, $api);

        $result = app(InstallShop::class)(ShopDomain::fromNative($shop->name), idToken: 'session-token');

        $this->assertTrue($result['completed']);
        $this->assertSame(1, User::withTrashed()->where('name', $shop->name)->count());
        $restored = User::query()->where('name', $shop->name)->sole();
        $this->assertSame($shop->id, $restored->id);
        $this->assertSame('new-token', $restored->password);
    }

    public function test_an_uninstall_from_before_a_reinstall_is_skipped(): void
    {
        Queue::fake([CreateMetafieldDefinitions::class]);
        $this->travelTo('2026-12-28 12:00:00');
        $shop = User::factory()->create(['name' => 'test-shop.myshopify.com', 'password' => 'new-token']);
        event(new AppInstalledEvent($shop->getId()));
        $late = $this->webhookEvent($shop, WebhookTopic::AppUninstalled, ['id' => 1], triggeredAt: '2026-12-28 11:59:00');
        $current = $this->webhookEvent($shop, WebhookTopic::AppUninstalled, ['id' => 1], triggeredAt: '2026-12-28 12:01:00');

        AppUninstalledJob::dispatchSync($late->id);

        $this->assertSame(WebhookStatus::SkippedStale, $late->refresh()->status);
        $this->assertFalse($shop->refresh()->trashed());
        $this->assertSame('new-token', $shop->password);

        AppUninstalledJob::dispatchSync($current->id);

        $this->assertSame(WebhookStatus::Processed, $current->refresh()->status);
        $this->assertTrue($shop->refresh()->trashed());
    }

    public function test_shop_redact_deletes_all_of_the_shops_data(): void
    {
        Storage::fake();
        $shop = User::factory()->create(['deleted_at' => now()]);
        $otherShop = User::factory()->create();
        Storage::put("exports/{$shop->id}/1.csv", 'csv');
        Export::factory()->for($shop, 'shop')->create();
        OrderActivity::factory()->for($shop, 'shop')->create();
        OrderActivity::factory()->for($otherShop, 'shop')->create();
        $this->webhookEvent($otherShop, WebhookTopic::OrdersCreate, ['id' => 1]);
        $event = $this->webhookEvent($shop, WebhookTopic::ShopRedact, ['shop_id' => 1, 'shop_domain' => $shop->name]);

        ShopRedactJob::dispatchSync($event->id);

        $this->assertNull(User::withTrashed()->find($shop->id));
        $this->assertSame(0, Export::query()->where('shop_id', $shop->id)->count());
        $this->assertSame(0, OrderActivity::query()->where('shop_id', $shop->id)->count());
        $this->assertSame(0, WebhookEvent::query()->where('shop_id', $shop->id)->count());
        Storage::assertMissing("exports/{$shop->id}/1.csv");

        $this->assertNotNull($otherShop->fresh());
        $this->assertSame(1, OrderActivity::query()->where('shop_id', $otherShop->id)->count());
        $this->assertSame(1, WebhookEvent::query()->where('shop_id', $otherShop->id)->count());
    }

    public function test_customers_redact_removes_that_customers_data_only(): void
    {
        $shop = User::factory()->create();
        $theirOrder = $this->webhookEvent($shop, WebhookTopic::OrdersCreate, ['id' => 501, 'customer' => ['id' => 42, 'email' => 'jane@example.com']]);
        $theirProfile = $this->webhookEvent($shop, WebhookTopic::CustomersUpdate, ['id' => 42, 'email' => 'jane@example.com']);
        $someoneElse = $this->webhookEvent($shop, WebhookTopic::OrdersCreate, ['id' => 502, 'customer' => ['id' => 43, 'email' => 'ali@example.com']]);
        OrderActivity::factory()->for($shop, 'shop')->create(['order_id' => 501]);
        OrderActivity::factory()->for($shop, 'shop')->create(['order_id' => 502]);
        $request = $this->webhookEvent($shop, WebhookTopic::CustomersRedact, [
            'customer' => ['id' => 42, 'email' => 'jane@example.com', 'phone' => '+923001234567'],
            'orders_to_redact' => [501],
        ]);

        CustomersRedactJob::dispatchSync($request->id);

        $this->assertArrayHasKey('redacted', $theirOrder->refresh()->payload);
        $this->assertArrayHasKey('redacted', $theirProfile->refresh()->payload);
        $this->assertStringNotContainsString('jane@example.com', (string) json_encode($request->refresh()->payload));
        $this->assertSame(['id' => 502, 'customer' => ['id' => 43, 'email' => 'ali@example.com']], $someoneElse->refresh()->payload);
        $this->assertSame([502], OrderActivity::query()->pluck('order_id')->all());
        $this->assertSame(2, $request->result['webhookEventsRedacted']);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function webhookEvent(User $shop, WebhookTopic $topic, array $payload, ?string $triggeredAt = null): WebhookEvent
    {
        return WebhookEvent::factory()->for($shop, 'shop')->create([
            'topic' => $topic->value,
            'payload' => $payload,
            'triggered_at' => $triggeredAt ?? now(),
        ]);
    }
}
