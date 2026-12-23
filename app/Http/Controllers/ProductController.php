<?php

namespace App\Http\Controllers;

use App\Data\Page;
use App\Data\Products\ProductDetail;
use App\Data\Products\ProductRow;
use App\Data\SizeGuides\SizeGuide;
use App\Enums\Products\ProductSort;
use App\Enums\Products\ProductStatus;
use App\Enums\Products\StockFilter;
use App\Exceptions\ShopifyApiException;
use App\Exceptions\ShopifyUserErrorException;
use App\Helpers\Gid;
use App\Http\Requests\ProductIndexRequest;
use App\Http\Requests\ProductStoreRequest;
use App\Http\Requests\ProductUpdateRequest;
use App\Services\ShopifyGraphQL;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;

class ProductController extends Controller
{
    /**
     * Shopify field name => form field name.
     * Left Shopify, Right Custom App
     */
    private const FIELD_MAP = [
        'title' => 'title',
        'descriptionHtml' => 'description',
        'productType' => 'productType',
        'vendor' => 'vendor',
        'status' => 'status',
        'price' => 'price',
    ];

    public function index(ProductIndexRequest $request, ShopifyGraphQL $shopify): View
    {
        $filters = $request->filters();
        $shop = Auth::user();

        try {
            $data = $shopify->run($shop, 'products/List', $filters->toVariables(config('shopify.per_page')));
            $page = Page::fromConnection($data['products'], $data['productsCount']['count'], ProductRow::fromNode(...));
            $vendors = $shopify->run($shop, 'products/Vendors')['productVendors']['nodes'];
        } catch (ShopifyApiException $exception) {
            report($exception);

            return view('products.index', [
                'page' => null,
                'filters' => $filters,
                'error' => "Couldn't load products from Shopify. Please try again.",
                'statuses' => ProductStatus::options(),
                'sorts' => ProductSort::options(),
                'stocks' => StockFilter::options(),
                'vendors' => [],
                'nextUrl' => null,
                'prevUrl' => null,
                'clearUrl' => URL::tokenRoute('products.index'),
            ]);
        }

        return view('products.index', [
            'page' => $page,
            'filters' => $filters,
            'error' => null,
            'statuses' => ProductStatus::options(),
            'sorts' => ProductSort::options(),
            'stocks' => StockFilter::options(),
            'vendors' => $vendors,
            'nextUrl' => $page->hasNext
                ? URL::tokenRoute('products.index', $filters->withCursor(after: $page->endCursor)->toQuery())
                : null,
            'prevUrl' => $page->hasPrevious
                ? URL::tokenRoute('products.index', $filters->withCursor(before: $page->startCursor)->toQuery())
                : null,
            'clearUrl' => URL::tokenRoute('products.index'),
        ]);
    }

    public function show(string $product, ShopifyGraphQL $shopify): View
    {
        try {
            $data = $shopify->run(Auth::user(), 'products/Show', ['id' => Gid::make('Product', $product)]);
        } catch (ShopifyApiException $exception) {
            report($exception);

            return view('products.show', [
                'detail' => null,
                'error' => "Couldn't load this product from Shopify. Please try again.",
            ]);
        }

        abort_if($data['product'] === null, 404);

        return view('products.show', [
            'detail' => ProductDetail::fromNode($data['product']),
            'error' => null,
        ]);
    }

    /**
     * show the empty product form.
     */
    public function create(): View
    {
        return view('products.create', [
            'statuses' => $this->editableStatuses(),
        ]);
    }

    /**
     * create the product, then set the price on its default variant.
     * Shopify creates ONE default variant, and the price lives on the variant, not the product.
     */
    public function store(ProductStoreRequest $request, ShopifyGraphQL $shopify): RedirectResponse
    {
        return $this->attemptWrite(function () use ($request, $shopify): RedirectResponse {
            $payload = $shopify->mutate($this->shop(), 'products/Create', ['product' => $request->toShopifyInput()], 'productCreate');
            $productGid = $payload['product']['id'];
            $productId = Gid::id($productGid);

            try {
                $shopify->mutate($this->shop(), 'products/VariantsBulkUpdate', [
                    'productId' => $productGid,
                    'variants' => [['id' => $payload['product']['variants']['nodes'][0]['id'], 'price' => $request->price()]],
                ], 'productVariantsBulkUpdate');
            } catch (ShopifyApiException|ShopifyUserErrorException $exception) {
                report($exception);

                // The product exists now: say so honestly and send the merchant to fix the price.
                return $this->redirectWithToast('products.edit', ['product' => $productId], "Product created, but the price couldn't be saved");
            }

            return $this->redirectWithToast('products.show', ['product' => $productId], 'Product created');
        }, self::FIELD_MAP);
    }

    /**
     * show the edit form filled with the product's current values.
     */
    public function edit(string $product, ShopifyGraphQL $shopify): View
    {
        try {
            $data = $shopify->run($this->shop(), 'products/Show', ['id' => Gid::make('Product', $product)]);
        } catch (ShopifyApiException $exception) {
            report($exception);

            return view('products.edit', [
                'detail' => null,
                'error' => "Couldn't load this product from Shopify. Please try again.",
            ]);
        }

        abort_if($data['product'] === null, 404);

        return view('products.edit', [
            'detail' => ProductDetail::fromNode($data['product']),
            'error' => null,
            'statuses' => $this->editableStatuses(),
            'sizeGuides' => $this->sizeGuideOptions($shopify),
        ]);
    }

    /**
     * update the product, and the default variant's price when it changed.
     */
    public function update(ProductUpdateRequest $request, string $product, ShopifyGraphQL $shopify): RedirectResponse
    {
        return $this->attemptWrite(function () use ($request, $product, $shopify): RedirectResponse {
            $productGid = Gid::make('Product', $product);

            $shopify->mutate($this->shop(), 'products/Update', ['product' => $request->toShopifyInput($productGid)], 'productUpdate');

            if ($request->priceChanged()) {
                $shopify->mutate($this->shop(), 'products/VariantsBulkUpdate', [
                    'productId' => $productGid,
                    'variants' => [['id' => Gid::make('ProductVariant', $request->integer('defaultVariantId')), 'price' => $request->price()]],
                ], 'productVariantsBulkUpdate');
            }

            return $this->redirectWithToast('products.show', ['product' => $product], 'Product saved');
        }, self::FIELD_MAP);
    }

    /**
     * delete the product.
     */
    public function destroy(string $product, ShopifyGraphQL $shopify): RedirectResponse
    {
        return $this->attemptWrite(function () use ($product, $shopify): RedirectResponse {
            $shopify->mutate($this->shop(), 'products/Delete', ['input' => ['id' => Gid::make('Product', $product)]], 'productDelete');

            return $this->redirectWithToast('products.index', [], 'Product deleted');
        }, failureMessage: "Couldn't delete the product. Please try again.");
    }

    /**
     * The statuses a merchant can pick in the form (Archived is set in the Shopify admin).
     *
     * @return array<string, string>
     */
    private function editableStatuses(): array
    {
        return array_intersect_key(ProductStatus::options(), array_flip([ProductStatus::Active->value, ProductStatus::Draft->value]));
    }

    /**
     * size guides for the "Size guide" select. Empty until the definition is set up.
     *
     * @return array<string, string>
     */
    private function sizeGuideOptions(ShopifyGraphQL $shopify): array
    {
        try {
            $data = $shopify->run($this->shop(), 'metaobjects/List', ['type' => config('shopify.size_guide.type'), 'first' => 50]);
        } catch (ShopifyApiException) {
            return [];
        }

        return collect($data['metaobjects']['nodes'])
            ->map(SizeGuide::fromNode(...))
            ->mapWithKeys(fn (SizeGuide $guide): array => [$guide->id => $guide->name])
            ->all();
    }
}
