<?php

namespace App\Http\Controllers;

use App\Exceptions\ShopifyApiException;
use App\Exceptions\ShopifyUserErrorException;
use App\Helpers\EmbeddedUrl;
use App\Http\Requests\SwatchUpdateRequest;
use App\Services\ShopifyGraphQL;
use Illuminate\Http\RedirectResponse;

class SwatchController extends Controller
{
    /**
     * save swatch colours. A stale compareDigest means someone changed a colour
     * since the page loaded, so the save is refused instead of overwriting their change.
     */
    public function update(SwatchUpdateRequest $request, string $product, ShopifyGraphQL $shopify): RedirectResponse
    {
        $metafields = $request->toMetafields();

        if ($metafields === []) {
            return $this->backWithToast('No changes');
        }

        try {
            $shopify->mutate($this->shop(), 'metafields/Set', ['metafields' => $metafields], 'metafieldsSet');
        } catch (ShopifyUserErrorException $exception) {
            report($exception);

            if ($exception->hasCode('INVALID_COMPARE_DIGEST', 'STALE_OBJECT')) {
                return $this->backWithError('A colour was changed elsewhere. Reload the page and try again.');
            }

            throw $exception->toValidationException()->redirectTo(EmbeddedUrl::previous());
        } catch (ShopifyApiException $exception) {
            report($exception);

            return $this->backWithError("Couldn't save the colours. Please try again.");
        }

        return $this->redirectWithToast('products.edit', ['product' => $product], 'Swatch colours saved');
    }
}
