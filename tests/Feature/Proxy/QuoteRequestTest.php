<?php

namespace Tests\Feature\Proxy;

use App\Models\QuoteRequest;
use App\Models\User;
use App\Services\StorefrontSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Sending a quote request from the storefront.
 */
class QuoteRequestTest extends TestCase
{
    use RefreshDatabase;
    use SignsProxyRequests;

    private User $shop;

    protected function setUp(): void
    {
        parent::setUp();

        $this->shop = User::factory()->create(['name' => 'test-shop.myshopify.com']);
    }

    public function test_the_quote_page_is_sent_as_liquid(): void
    {
        $this->mock(StorefrontSettings::class)->shouldReceive('cached')->andReturn(['quoteButtonText' => 'Quote', 'showPrices' => false]);

        $response = $this->get($this->signedUrl('/proxy/quote', $this->shop->name, ['product' => 'red-shirt']))->assertOk();

        $this->assertSame('application/liquid', $response->headers->get('Content-Type'));
        $response->assertSee("all_products['red-shirt']", false)->assertSee('assign show_prices = false', false);
    }

    public function test_liquid_code_in_the_product_handle_is_not_printed(): void
    {
        $this->mock(StorefrontSettings::class)->shouldReceive('cached')->andReturn(StorefrontSettings::DEFAULTS);

        $this->get($this->signedUrl('/proxy/quote', $this->shop->name, ['product' => "x'] %}{{ shop.email }}"]))
            ->assertOk()
            ->assertDontSee('shop.email')
            ->assertDontSee('all_products', false);
    }

    public function test_a_valid_request_is_saved_for_the_signed_shop(): void
    {
        $this->send()->assertCreated()->assertJsonStructure(['message']);

        $this->assertDatabaseHas('quote_requests', [
            'shop_id' => $this->shop->id, 'customer_id' => null, 'email' => 'sara@example.com',
            'product_id' => 111, 'variant_id' => 222, 'quantity' => 3, 'status' => 'new',
        ]);
    }

    public function test_the_customer_id_comes_from_the_signed_query_and_never_the_form(): void
    {
        $this->send(['logged_in_customer_id' => '999', 'customer_id' => '999'])->assertCreated();
        $this->send(['logged_in_customer_id' => '999'], ['logged_in_customer_id' => '42'])->assertCreated();

        $this->assertSame([null, 42], QuoteRequest::query()->orderBy('id')->pluck('customer_id')->all());
    }

    public function test_invalid_input_gets_a_json_422(): void
    {
        $this->send(['email' => 'not-an-email', 'quantity' => '0'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'quantity']);

        $this->assertDatabaseEmpty('quote_requests');
    }

    public function test_a_filled_honeypot_saves_nothing(): void
    {
        $this->send(['extra_details' => 'spam'])->assertCreated();

        $this->assertDatabaseEmpty('quote_requests');
    }

    public function test_too_many_requests_from_one_customer_are_throttled(): void
    {
        // The last address is Shopify's server, the same for every customer.
        $first = ['X-Forwarded-For' => '203.0.113.1, 23.227.0.1'];
        $second = ['X-Forwarded-For' => '203.0.113.2, 23.227.0.1'];

        foreach (range(1, 5) as $attempt) {
            $this->send(headers: $first)->assertCreated();
        }

        $this->send(headers: $first)->assertTooManyRequests();
        $this->send(headers: $second)->assertCreated();
    }

    public function test_a_shop_that_has_uninstalled_gets_a_404(): void
    {
        $this->shop->delete();

        $this->send()->assertNotFound();
        $this->assertDatabaseEmpty('quote_requests');
    }

    /**
     * @param  array<string, string>  $fields
     * @param  array<string, string>  $query
     * @param  array<string, string>  $headers
     */
    private function send(array $fields = [], array $query = [], array $headers = []): TestResponse
    {
        return $this->post($this->signedUrl('/proxy/quote', 'test-shop.myshopify.com', $query), $fields + [
            'name' => 'Sara',
            'email' => 'Sara@Example.com',
            'productId' => '111',
            'variantId' => '222',
            'productTitle' => 'Red shirt',
            'quantity' => '3',
            'message' => 'For my team',
        ], $headers + ['Accept' => 'application/json']);
    }
}
