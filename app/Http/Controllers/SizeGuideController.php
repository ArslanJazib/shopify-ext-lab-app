<?php

namespace App\Http\Controllers;

use App\Data\SizeGuides\SizeGuide;
use App\Exceptions\ShopifyApiException;
use App\Helpers\Gid;
use App\Http\Requests\SizeGuideRequest;
use App\Services\ShopifyGraphQL;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * size guide entries, stored as metaobjects of the app's size guide type.
 */
class SizeGuideController extends Controller
{
    public function index(ShopifyGraphQL $shopify): View
    {
        try {
            $data = $shopify->run($this->shop(), 'metaobjects/List', ['type' => config('shopify.size_guide.type'), 'first' => 50]);
        } catch (ShopifyApiException $exception) {
            report($exception);

            return view('size-guides.index', [
                'sizeGuides' => null,
                'error' => "Couldn't load size guides. If you haven't yet, set them up on the Settings page.",
            ]);
        }

        return view('size-guides.index', [
            'sizeGuides' => array_map(SizeGuide::fromNode(...), $data['metaobjects']['nodes']),
            'error' => null,
        ]);
    }

    public function create(): View
    {
        return view('size-guides.create');
    }

    public function store(SizeGuideRequest $request, ShopifyGraphQL $shopify): RedirectResponse
    {
        return $this->attemptWrite(function () use ($request, $shopify): RedirectResponse {
            $shopify->mutate($this->shop(), 'metaobjects/Create', ['metaobject' => [
                'type' => config('shopify.size_guide.type'),
                'fields' => $request->toShopifyFields(),
            ]], 'metaobjectCreate');

            return $this->redirectWithToast('size-guides.index', [], 'Size guide created');
        });
    }

    public function edit(string $sizeGuide, ShopifyGraphQL $shopify): View
    {
        try {
            $node = $shopify->run($this->shop(), 'metaobjects/Show', ['id' => Gid::make('Metaobject', $sizeGuide)])['metaobject'];
        } catch (ShopifyApiException $exception) {
            report($exception);

            return view('size-guides.edit', ['sizeGuide' => null, 'error' => "Couldn't load this size guide. Please try again."]);
        }

        abort_if($node === null, 404);

        return view('size-guides.edit', ['sizeGuide' => SizeGuide::fromNode($node), 'error' => null]);
    }

    public function update(SizeGuideRequest $request, string $sizeGuide, ShopifyGraphQL $shopify): RedirectResponse
    {
        return $this->attemptWrite(function () use ($request, $sizeGuide, $shopify): RedirectResponse {
            $shopify->mutate($this->shop(), 'metaobjects/Update', [
                'id' => Gid::make('Metaobject', $sizeGuide),
                'metaobject' => ['fields' => $request->toShopifyFields()],
            ], 'metaobjectUpdate');

            return $this->redirectWithToast('size-guides.index', [], 'Size guide saved');
        });
    }

    public function destroy(string $sizeGuide, ShopifyGraphQL $shopify): RedirectResponse
    {
        return $this->attemptWrite(function () use ($sizeGuide, $shopify): RedirectResponse {
            $shopify->mutate($this->shop(), 'metaobjects/Delete', ['id' => Gid::make('Metaobject', $sizeGuide)], 'metaobjectDelete');

            return $this->redirectWithToast('size-guides.index', [], 'Size guide deleted');
        }, failureMessage: "Couldn't delete the size guide. Please try again.");
    }
}
