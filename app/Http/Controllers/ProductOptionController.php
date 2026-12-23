<?php

namespace App\Http\Controllers;

use App\Helpers\Gid;
use App\Http\Requests\OptionStoreRequest;
use App\Services\ShopifyGraphQL;
use Illuminate\Http\RedirectResponse;

class ProductOptionController extends Controller
{
    /**
     * add an option. With variantStrategy CREATE, Shopify also creates a variant per value.
     */
    public function store(OptionStoreRequest $request, string $product, ShopifyGraphQL $shopify): RedirectResponse
    {
        return $this->attemptWrite(function () use ($request, $product, $shopify): RedirectResponse {
            $shopify->mutate($this->shop(), 'products/OptionsCreate', [
                'productId' => Gid::make('Product', $product),
                'options' => [[
                    'name' => $request->string('name')->toString(),
                    'values' => array_map(fn (string $value): array => ['name' => $value], $request->values()),
                ]],
                'variantStrategy' => $request->variantStrategy(),
            ], 'productOptionsCreate');

            return $this->redirectWithToast('products.edit', ['product' => $product], 'Option added');
        }, ['name' => 'name', 'values' => 'values']);
    }
}
