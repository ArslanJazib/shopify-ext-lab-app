<?php

namespace App\Http\Controllers;

use App\Exceptions\ShopifyApiException;
use App\Exceptions\ShopifyUserErrorException;
use App\Helpers\Gid;
use App\Http\Requests\ImageUploadRequest;
use App\Http\Requests\ImageUrlRequest;
use App\Services\ShopifyGraphQL;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Http;

class ProductImageController extends Controller
{
    /**
     * upload from the merchant's computer in 3 steps.
     */
    public function store(ImageUploadRequest $request, string $product, ShopifyGraphQL $shopify): RedirectResponse
    {
        return $this->attemptWrite(function () use ($request, $product, $shopify): RedirectResponse {
            $file = $request->file('image');

            // Step 1: ask Shopify where to upload.
            $target = $shopify->mutate($this->shop(), 'files/StagedUploadsCreate', ['input' => [[
                'filename' => $file->getClientOriginalName(),
                'mimeType' => $file->getMimeType(),
                'fileSize' => (string) $file->getSize(),
                'resource' => 'IMAGE',
                'httpMethod' => 'POST',
            ]]], 'stagedUploadsCreate')['stagedTargets'][0];

            // Step 2: upload the bytes there, not through GraphQL. The signed parameters
            // must come first and the file field ("file") last.
            $multipart = array_map(fn (array $parameter): array => [
                'name' => $parameter['name'],
                'contents' => $parameter['value'],
            ], $target['parameters']);
            $multipart[] = ['name' => 'file', 'contents' => fopen($file->getRealPath(), 'r'), 'filename' => $file->getClientOriginalName()];

            try {
                $upload = Http::timeout(60)->asMultipart()->post($target['url'], $multipart);
            } catch (ConnectionException $exception) {
                report($exception);

                return $this->backWithError('Upload failed. Please try again.');
            }

            if ($upload->failed()) {
                report(new \RuntimeException("Staged upload failed with HTTP {$upload->status()}: ".mb_substr($upload->body(), 0, 500)));

                return $this->backWithError('Upload failed. Please try again.');
            }

            // Step 3: attach it to the product.
            return $this->attach($shopify, $product, $target['resourceUrl'], $request->input('alt'));
        }, ['alt' => 'alt', 'originalSource' => 'image']);
    }

    /**
     * add an image from a URL: no upload steps, Shopify fetches it.
     */
    public function storeFromUrl(ImageUrlRequest $request, string $product, ShopifyGraphQL $shopify): RedirectResponse
    {
        return $this->attemptWrite(
            fn (): RedirectResponse => $this->attach($shopify, $product, $request->string('url')->toString(), $request->input('alt')),
            ['alt' => 'alt', 'originalSource' => 'url'],
        );
    }

    /**
     * detach the image from the product. The file stays in Settings → Files (safer than deleting).
     */
    public function destroy(string $product, string $file, ShopifyGraphQL $shopify): RedirectResponse
    {
        return $this->attemptWrite(function () use ($product, $file, $shopify): RedirectResponse {
            $shopify->mutate($this->shop(), 'files/ProductMediaDetach', ['files' => [[
                'id' => Gid::make('MediaImage', $file),
                'referencesToRemove' => [Gid::make('Product', $product)],
            ]]], 'fileUpdate');

            return $this->redirectWithToast('products.show', ['product' => $product], 'Image removed');
        }, failureMessage: "Couldn't remove the image. Please try again.");
    }

    /**
     * Attach media through productUpdate(media:). fileCreate + fileUpdate(referencesToAdd)
     * doesn't work here: Shopify refuses references on files that are still processing.
     *
     * @throws ShopifyApiException
     * @throws ShopifyUserErrorException
     */
    private function attach(ShopifyGraphQL $shopify, string $product, string $source, ?string $alt): RedirectResponse
    {
        $payload = $shopify->mutate($this->shop(), 'files/ProductMediaAttach', [
            'product' => ['id' => Gid::make('Product', $product)],
            'media' => [array_filter(['originalSource' => $source, 'mediaContentType' => 'IMAGE', 'alt' => $alt])],
        ], 'productUpdate');

        $mediaGid = $payload['product']['media']['nodes'][0]['id'] ?? null;

        return $this->redirectWithToast('products.show', ['product' => $product], 'Image uploading…')
            ->with('pendingFileId', $mediaGid === null ? null : Gid::id($mediaGid));
    }
}
