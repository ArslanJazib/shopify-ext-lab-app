<?php

namespace Tests\Feature;

use App\Enums\QuoteStatus;
use App\Jobs\Webhooks\CustomersRedactJob;
use App\Jobs\Webhooks\ShopRedactJob;
use App\Models\QuoteRequest;
use App\Models\User;
use App\Models\WebhookEvent;
use App\Services\ShopifyGraphQL;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Osiset\ShopifyApp\Http\Middleware\VerifyShopify;
use Tests\TestCase;

/**
 * Managing quote requests in the admin, and deleting them for GDPR requests.
 */
class QuoteRequestAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $shop;

    protected function setUp(): void
    {
        parent::setUp();

        $this->shop = User::factory()->create();
        $this->actingAs($this->shop)->withoutMiddleware(VerifyShopify::class);
    }

    public function test_the_list_shows_only_this_shops_requests(): void
    {
        $this->quote(['name' => 'Our customer']);
        QuoteRequest::factory()->create(['name' => 'Their customer']);

        $this->get(route('quote-requests.index'))->assertOk()->assertSee('Our customer')->assertDontSee('Their customer');
    }

    public function test_search_and_status_stay_within_the_shop(): void
    {
        $this->quote(['name' => 'Sara Khan']);
        $this->quote(['name' => 'Sara Closed', 'status' => QuoteStatus::Closed]);
        $this->quote(['name' => 'Bilal']);
        QuoteRequest::factory()->create(['name' => 'Sara Elsewhere', 'email' => 'sara@example.com']);

        $this->get(route('quote-requests.index', ['q' => 'sara', 'status' => 'new']))
            ->assertOk()
            ->assertSee('Sara Khan')
            ->assertDontSee('Sara Closed')
            ->assertDontSee('Bilal')
            ->assertDontSee('Sara Elsewhere');
    }

    public function test_the_request_page_escapes_what_the_customer_typed(): void
    {
        $quote = $this->quote(['message' => '<script>alert(1)</script>']);

        $this->get(route('quote-requests.show', $quote))->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_another_shops_request_is_not_found(): void
    {
        $theirs = QuoteRequest::factory()->create();

        $this->get(route('quote-requests.show', $theirs))->assertNotFound();
        $this->put(route('quote-requests.update', $theirs), ['status' => 'closed'])->assertNotFound();
        $this->post(route('quote-requests.draft-order.store', $theirs))->assertNotFound();
        $this->assertSame(QuoteStatus::New, $theirs->refresh()->status);
    }

    public function test_the_status_can_be_changed(): void
    {
        $quote = $this->quote();

        $this->put(route('quote-requests.update', $quote), ['status' => 'contacted'])->assertRedirect();
        $this->assertSame(QuoteStatus::Contacted, $quote->refresh()->status);
    }

    public function test_a_request_becomes_a_draft_order_only_once(): void
    {
        $quote = $this->quote(['variant_id' => 222, 'quantity' => 3, 'customer_id' => 42]);
        $this->mock(ShopifyGraphQL::class)->shouldReceive('mutate')->once()
            ->withArgs(fn ($shop, string $operation, array $variables): bool => $operation === 'draft-orders/Create'
                && $variables['input']['lineItems'] === [['variantId' => 'gid://shopify/ProductVariant/222', 'quantity' => 3]]
                && $variables['input']['purchasingEntity'] === ['customerId' => 'gid://shopify/Customer/42'])
            ->andReturn(['draftOrder' => ['id' => 'gid://shopify/DraftOrder/77']]);

        $this->post(route('quote-requests.draft-order.store', $quote))->assertRedirect(route('draft-orders.show', 77));
        $this->post(route('quote-requests.draft-order.store', $quote))->assertRedirect(route('draft-orders.show', 77));
        $this->assertSame(77, $quote->refresh()->draft_order_id);
    }

    public function test_customers_redact_deletes_that_customers_requests(): void
    {
        $this->quote(['customer_id' => 42]);
        $this->quote(['email' => 'Sara@Example.com']);
        $kept = $this->quote(['email' => 'other@example.com']);
        $otherShop = QuoteRequest::factory()->create(['customer_id' => 42, 'email' => 'sara@example.com']);

        $event = WebhookEvent::factory()->for($this->shop, 'shop')->create([
            'topic' => 'customers/redact',
            'payload' => ['customer' => ['id' => 42, 'email' => 'SARA@example.com'], 'orders_to_redact' => []],
        ]);
        CustomersRedactJob::dispatchSync($event->id);

        $this->assertEqualsCanonicalizing([$kept->id, $otherShop->id], QuoteRequest::query()->pluck('id')->all());
        $this->assertSame(2, $event->refresh()->result['quoteRequestsDeleted']);
    }

    public function test_shop_redact_deletes_all_of_the_shops_requests(): void
    {
        $this->quote();
        $otherShop = QuoteRequest::factory()->create();
        $event = WebhookEvent::factory()->for($this->shop, 'shop')->create(['topic' => 'shop/redact']);
        $this->shop->delete();

        ShopRedactJob::dispatchSync($event->id);

        $this->assertSame([$otherShop->id], QuoteRequest::query()->pluck('id')->all());
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function quote(array $attributes = []): QuoteRequest
    {
        return QuoteRequest::factory()->for($this->shop, 'shop')->create($attributes);
    }
}
