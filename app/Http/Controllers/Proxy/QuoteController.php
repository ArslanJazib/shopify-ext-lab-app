<?php

namespace App\Http\Controllers\Proxy;

use App\Helpers\ProxyResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Proxy\StoreQuoteRequest;
use App\Models\QuoteRequest;
use App\Services\StorefrontSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Osiset\ShopifyApp\Contracts\ShopModel;

/**
 * The storefront side of quote requests, reached at /apps/ext-lab/quote through the App Proxy.
 *
 * auth.proxy has already checked the signature. Shopify strips cookies here, so there is
 * no session: never use session(), old(), flashed messages or redirects back.
 */
class QuoteController extends Controller
{
    /**
     * The quote page, returned as Liquid so the theme's header and footer appear.
     * An optional ?product=<handle> picks the product; otherwise the customer chooses one.
     */
    public function show(Request $request, StorefrontSettings $settings): Response
    {
        $shop = $this->installedShop($request);

        return ProxyResponse::liquid(view('proxy.quote', [
            'settings' => $settings->cached($shop),
            'productHandle' => $this->productHandle($request),
            'honeypot' => StoreQuoteRequest::HONEYPOT,
        ]));
    }

    /**
     * Save a request sent by the quote form and answer with JSON.
     */
    public function store(StoreQuoteRequest $request): JsonResponse
    {
        $shop = $this->installedShop($request);

        // A bot gets the same answer as a customer, so it can't tell that nothing was saved.
        if (! $request->isSpam()) {
            QuoteRequest::query()->create([
                'shop_id' => $shop->getId()->toNative(),
                'customer_id' => $request->customerId(),
                'name' => $request->validated('name'),
                'email' => $request->validated('email'),
                'product_id' => $request->validated('productId'),
                'variant_id' => $request->validated('variantId'),
                'product_title' => $request->validated('productTitle'),
                'quantity' => $request->validated('quantity'),
                'message' => $request->validated('message'),
            ]);
        }

        return ProxyResponse::json('Quote request received.', status: 201);
    }

    /**
     * auth.proxy also lets a correctly signed request through when the shop isn't in the
     * database (or has uninstalled), without logging anyone in.
     */
    private function installedShop(Request $request): ShopModel
    {
        $shop = Auth::user();

        abort_unless($shop instanceof ShopModel && $shop->getDomain()->toNative() === $request->query('shop'), 404);

        return $shop;
    }

    /**
     * The handle is printed inside Liquid code, so anything but letters, numbers,
     * hyphens and underscores is refused: quotes or braces could inject Liquid.
     */
    private function productHandle(Request $request): ?string
    {
        $handle = $request->query('product');

        return is_string($handle) && preg_match('/\A[\pL\pN_-]{1,255}\z/u', $handle) === 1 ? $handle : null;
    }
}
