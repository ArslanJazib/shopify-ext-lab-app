<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Osiset\ShopifyApp\Http\Middleware\VerifyShopify;
use Tests\TestCase;

/**
 * The package's token page cannot load the next page without host, so forms must pass it on.
 */
class EmbeddedHostTest extends TestCase
{
    use RefreshDatabase;

    private User $shop;

    protected function setUp(): void
    {
        parent::setUp();

        $this->shop = User::factory()->create(['name' => 'test-shop.myshopify.com']);
        $this->actingAs($this->shop)->withoutMiddleware(VerifyShopify::class);
    }

    public function test_write_and_filter_forms_send_the_host(): void
    {
        $query = ['shop' => $this->shop->name, 'host' => 'HOST123'];

        foreach (['exports.products.show', 'webhook-events.index'] as $route) {
            $this->get(route($route, $query))
                ->assertOk()
                ->assertSee('<input type="hidden" name="host" value="HOST123">', false);
        }
    }

    public function test_the_page_after_a_form_keeps_the_host(): void
    {
        $response = $this->post(route('exports.products.check'), ['token' => 'session-token', 'host' => 'HOST123']);

        $response->assertRedirect(route('exports.products.show', ['token' => 'session-token', 'host' => 'HOST123']));
    }
}
