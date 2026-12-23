<?php

namespace App\Http\Controllers;

use App\Data\Collections\CollectionDetail;
use App\Exceptions\ShopifyApiException;
use App\Helpers\Gid;
use App\Http\Requests\CollectionProductsRequest;
use App\Services\ShopifyGraphQL;
use Illuminate\Http\RedirectResponse;

/**
 * pick products for a manual collection. In API 2027-01 these are "selections"
 * on the collection's conditions source, not a products list on the collection.
 */
class CollectionProductController extends Controller
{
    public function store(CollectionProductsRequest $request, string $collection, ShopifyGraphQL $shopify): RedirectResponse
    {
        return $this->attemptWrite(function () use ($request, $collection, $shopify): RedirectResponse {
            $detail = $this->detail($shopify, $collection);

            if ($detail->isSmart) {
                return $this->backWithError('Smart collections choose their products by rules.');
            }

            if ($detail->sourceId === null) {
                // The first products of a manual collection create its source.
                $shopify->mutate($this->shop(), 'collections/Update', ['collection' => [
                    'id' => $detail->gid,
                    'sourcesToCreate' => [['source' => [
                        'title' => 'Picked products',
                        'inclusion' => ['selections' => $request->selections()],
                    ]]],
                ]], 'collectionUpdate');
            } else {
                $shopify->mutate($this->shop(), 'collections/SourceUpdate', ['input' => [
                    'id' => $detail->sourceId,
                    'inclusion' => ['selectionsToAdd' => $request->selections()],
                ]], 'collectionConditionsSourceUpdate');
            }

            return $this->redirectWithToast('collections.edit', ['collection' => $collection], count($request->selections()).' products added');
        });
    }

    /**
     * Removing can take Shopify a moment to apply, so the toast doesn't promise it's instant.
     */
    public function destroy(CollectionProductsRequest $request, string $collection, ShopifyGraphQL $shopify): RedirectResponse
    {
        return $this->attemptWrite(function () use ($request, $collection, $shopify): RedirectResponse {
            $detail = $this->detail($shopify, $collection);

            if ($detail->sourceId === null) {
                return $this->backWithError('This collection has no picked products to remove.');
            }

            $shopify->mutate($this->shop(), 'collections/SourceUpdate', ['input' => [
                'id' => $detail->sourceId,
                'inclusion' => ['selectionsToRemove' => $request->selections()],
            ]], 'collectionConditionsSourceUpdate');

            return $this->redirectWithToast('collections.edit', ['collection' => $collection], 'Removing products… the list updates shortly');
        });
    }

    /**
     * @throws ShopifyApiException
     */
    private function detail(ShopifyGraphQL $shopify, string $collection): CollectionDetail
    {
        $node = $shopify->run($this->shop(), 'collections/Show', ['id' => Gid::make('Collection', $collection)])['collection'];

        abort_if($node === null, 404);

        return CollectionDetail::fromNode($node);
    }
}
