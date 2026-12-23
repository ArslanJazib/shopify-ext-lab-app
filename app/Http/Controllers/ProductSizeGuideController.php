<?php

namespace App\Http\Controllers;

use App\Helpers\Gid;
use App\Http\Requests\ProductSizeGuideRequest;
use App\Services\ShopifyGraphQL;
use Illuminate\Http\RedirectResponse;

class ProductSizeGuideController extends Controller
{
    /**
     * link a size guide to the product (metaobject_reference metafield), or unlink it.
     */
    public function update(ProductSizeGuideRequest $request, string $product, ShopifyGraphQL $shopify): RedirectResponse
    {
        return $this->attemptWrite(function () use ($request, $product, $shopify): RedirectResponse {
            $config = config('shopify.size_guide');
            $metafield = [
                'ownerId' => Gid::make('Product', $product),
                'namespace' => $config['link_namespace'],
                'key' => $config['link_key'],
            ];

            if ($request->sizeGuideGid() === null) {
                $shopify->mutate($this->shop(), 'metafields/Delete', ['metafields' => [$metafield]], 'metafieldsDelete');

                return $this->redirectWithToast('products.edit', ['product' => $product], 'Size guide removed');
            }

            $shopify->mutate($this->shop(), 'metafields/Set', ['metafields' => [$metafield + [
                'type' => 'metaobject_reference',
                'value' => $request->sizeGuideGid(),
            ]]], 'metafieldsSet');

            return $this->redirectWithToast('products.edit', ['product' => $product], 'Size guide linked');
        }, ['value' => 'sizeGuideId']);
    }
}
