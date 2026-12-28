<?php

namespace Tests\Feature;

use App\Jobs\CatchUpRecentOrders;
use App\Models\OrderActivity;
use App\Models\User;
use App\Services\ShopifyGraphQL;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Mockery\MockInterface;
use Tests\TestCase;

class CatchUpRecentOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_missed_orders_from_every_page_are_recorded(): void
    {
        $this->travelTo('2026-12-28 12:00:00');
        $shop = User::factory()->create();
        $this->mock(ShopifyGraphQL::class, function (MockInterface $mock): void {
            $mock->shouldReceive('run')->once()
                ->withArgs(fn ($shop, $operation, $variables): bool => $variables['after'] === null
                    && $variables['query'] === "updated_at:>='2026-12-27T12:00:00Z'")
                ->andReturn($this->page([$this->node(1001, ['displayFulfillmentStatus' => 'PARTIALLY_FULFILLED'])], nextCursor: 'page-2'));
            $mock->shouldReceive('run')->once()
                ->withArgs(fn ($shop, $operation, $variables): bool => $variables['after'] === 'page-2')
                ->andReturn($this->page([$this->node(1002)]));
        });

        CatchUpRecentOrders::dispatchSync($shop);

        $this->assertDatabaseCount('order_activities', 2);
        $this->assertDatabaseHas('order_activities', [
            'shop_id' => $shop->id,
            'order_id' => 1001,
            'name' => '#1001',
            'total_price' => 2499,
            'currency' => 'PKR',
            'financial_status' => 'partially_paid',
            'fulfillment_status' => 'partial',
            'order_updated_at' => '2026-12-28 10:00:00',
        ]);
        $this->assertDatabaseHas('order_activities', ['order_id' => 1002, 'fulfillment_status' => null]);
    }

    public function test_newer_stored_data_is_not_overwritten(): void
    {
        $shop = User::factory()->create();
        OrderActivity::factory()->for($shop, 'shop')->create([
            'order_id' => 1001,
            'financial_status' => 'refunded',
            'order_updated_at' => '2026-12-28 11:00:00',
        ]);
        $this->mock(ShopifyGraphQL::class)->shouldReceive('run')->once()->andReturn($this->page([$this->node(1001)]));

        CatchUpRecentOrders::dispatchSync($shop);

        $this->assertSame('refunded', OrderActivity::query()->sole()->financial_status);
    }

    public function test_a_shop_that_uninstalled_after_queuing_is_not_called(): void
    {
        $shop = User::factory()->create(['deleted_at' => now()]);
        $this->mock(ShopifyGraphQL::class)->shouldNotReceive('run');

        CatchUpRecentOrders::dispatchSync($shop);

        $this->assertDatabaseCount('order_activities', 0);
    }

    public function test_the_command_queues_a_job_for_installed_shops_only(): void
    {
        Queue::fake();
        $installed = User::factory()->create();
        User::factory()->create(['deleted_at' => now()]);

        $this->artisan('orders:catch-up')->assertSuccessful();

        Queue::assertPushed(CatchUpRecentOrders::class, 1);
        Queue::assertPushed(CatchUpRecentOrders::class, fn (CatchUpRecentOrders $job): bool => $job->shop->is($installed));
    }

    /**
     * @param  list<array<string, mixed>>  $nodes
     * @return array<string, mixed>
     */
    private function page(array $nodes, ?string $nextCursor = null): array
    {
        return ['orders' => [
            'nodes' => $nodes,
            'pageInfo' => ['hasNextPage' => $nextCursor !== null, 'endCursor' => $nextCursor],
        ]];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function node(int $id, array $overrides = []): array
    {
        return $overrides + [
            'legacyResourceId' => (string) $id,
            'name' => "#{$id}",
            'createdAt' => '2026-12-28T09:00:00Z',
            'updatedAt' => '2026-12-28T10:00:00Z',
            'displayFinancialStatus' => 'PARTIALLY_PAID',
            'displayFulfillmentStatus' => 'UNFULFILLED',
            'totalPriceSet' => ['shopMoney' => ['amount' => '2499.0', 'currencyCode' => 'PKR']],
        ];
    }
}
