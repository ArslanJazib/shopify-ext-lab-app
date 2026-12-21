<?php

namespace App\Http\Controllers;

use App\Data\Page;
use App\Data\Products\ProductDetail;
use App\Data\Products\ProductRow;
use App\Enums\Products\ProductSort;
use App\Enums\Products\ProductStatus;
use App\Enums\Products\StockFilter;
use App\Exceptions\ShopifyApiException;
use App\Helpers\Gid;
use App\Http\Requests\ProductIndexRequest;
use App\Services\ShopifyGraphQL;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;

class ProductController extends Controller
{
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
}
