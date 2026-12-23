<?php

namespace App\Http\Controllers;

use App\Helpers\Gid;
use App\Http\Requests\VariantBulkDestroyRequest;
use App\Http\Requests\VariantBulkStoreRequest;
use App\Http\Requests\VariantBulkUpdateRequest;
use App\Services\ShopifyGraphQL;
use Illuminate\Http\RedirectResponse;

class ProductVariantController extends Controller
{
    /**
     * bulk-create variants for one option. REMOVE_STANDALONE_VARIANT drops the
     * "Default Title" variant a single-variant product starts with.
     */
    public function store(VariantBulkStoreRequest $request, string $product, ShopifyGraphQL $shopify): RedirectResponse
    {
        return $this->attemptWrite(function () use ($request, $product, $shopify): RedirectResponse {
            $variants = $request->toShopifyVariants($request->string('optionName')->toString());

            $shopify->mutate($this->shop(), 'products/VariantsBulkCreate', [
                'productId' => Gid::make('Product', $product),
                'variants' => $variants,
                'strategy' => 'REMOVE_STANDALONE_VARIANT',
            ], 'productVariantsBulkCreate');

            return $this->redirectWithToast('products.edit', ['product' => $product], count($variants).' variants created');
        });
    }

    /**
     * bulk-edit price and SKU, sending only the rows that changed.
     */
    public function update(VariantBulkUpdateRequest $request, string $product, ShopifyGraphQL $shopify): RedirectResponse
    {
        $variants = $request->toShopifyVariants();

        if ($variants === []) {
            return $this->backWithToast('No changes');
        }

        return $this->attemptWrite(function () use ($variants, $product, $shopify): RedirectResponse {
            $shopify->mutate($this->shop(), 'products/VariantsBulkUpdate', [
                'productId' => Gid::make('Product', $product),
                'variants' => $variants,
            ], 'productVariantsBulkUpdate');

            return $this->redirectWithToast('products.edit', ['product' => $product], 'Variants saved');
        });
    }

    /**
     * delete the selected variants, but never all of them.
     */
    public function destroy(VariantBulkDestroyRequest $request, string $product, ShopifyGraphQL $shopify): RedirectResponse
    {
        return $this->attemptWrite(function () use ($request, $product, $shopify): RedirectResponse {
            $productGid = Gid::make('Product', $product);
            $variantGids = $request->variantGids();

            $total = $shopify->run($this->shop(), 'products/VariantsCount', ['id' => $productGid])['product']['variantsCount']['count'] ?? 0;

            if (count($variantGids) >= $total) {
                return $this->backWithError('A product needs at least one variant. Keep at least one.');
            }

            $shopify->mutate($this->shop(), 'products/VariantsBulkDelete', [
                'productId' => $productGid,
                'variantsIds' => $variantGids,
            ], 'productVariantsBulkDelete');

            return $this->redirectWithToast('products.edit', ['product' => $product], count($variantGids).' variants deleted');
        });
    }
}
