<?php

namespace Tests\Feature\Proxy;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Only requests signed by Shopify reach the App Proxy routes.
 */
class ProxySignatureTest extends TestCase
{
    use RefreshDatabase;
    use SignsProxyRequests;

    private const string PING = '/proxy/ping';

    private const string SHOP = 'test-shop.myshopify.com';

    public function test_a_signed_request_is_accepted(): void
    {
        $this->get($this->signedUrl(self::PING, self::SHOP))->assertOk()->assertSee('pong');
    }

    public function test_an_unsigned_request_is_rejected(): void
    {
        $this->get('/proxy/ping?shop=test-shop.myshopify.com')->assertUnauthorized();
    }

    public function test_a_request_changed_after_signing_is_rejected(): void
    {
        $this->get($this->signedUrl(self::PING, self::SHOP).'&logged_in_customer_id=5')->assertUnauthorized();
    }

    public function test_the_signature_is_checked_before_the_rate_limit(): void
    {
        RateLimiter::for('quote-requests', fn (): Limit => Limit::perMinute(1)->by('same-key'));

        $this->post('/proxy/quote?shop=test-shop.myshopify.com')->assertUnauthorized();
        $this->post('/proxy/quote?shop=test-shop.myshopify.com')->assertUnauthorized();
    }
}
