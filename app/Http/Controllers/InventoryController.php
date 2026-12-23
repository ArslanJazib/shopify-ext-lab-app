<?php

namespace App\Http\Controllers;

use App\Data\Inventory\InventoryLevel;
use App\Enums\Inventory\AdjustmentReason;
use App\Exceptions\ShopifyApiException;
use App\Helpers\Gid;
use App\Http\Requests\InventoryAdjustRequest;
use App\Http\Requests\InventoryMoveRequest;
use App\Http\Requests\InventorySetRequest;
use App\Services\ShopifyGraphQL;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class InventoryController extends Controller
{
    private const UNTRACKED = "Inventory isn't tracked for this variant.";

    /**
     * stock per location, or an info banner (and no forms) when untracked.
     */
    public function show(string $variant, ShopifyGraphQL $shopify): View
    {
        try {
            $node = $this->variant($shopify, $variant);
            $locations = $shopify->run($this->shop(), 'inventory/Locations')['locations']['nodes'];
        } catch (ShopifyApiException $exception) {
            report($exception);

            return view('inventory.show', ['variant' => null, 'error' => "Couldn't load stock from Shopify. Please try again."]);
        }

        return view('inventory.show', [
            'variant' => $node,
            'error' => null,
            'isTracked' => $node['inventoryItem']['tracked'],
            'levels' => $this->levels($node),
            'locations' => collect($locations)
                ->where('isActive', true)
                ->mapWithKeys(fn (array $location): array => [Gid::id($location['id']) => $location['name']])
                ->all(),
            'reasons' => AdjustmentReason::options(),
            // A fresh key per form render: a double submit of the same form reuses it.
            'idempotencyKeys' => ['adjust' => (string) Str::uuid(), 'set' => (string) Str::uuid(), 'move' => (string) Str::uuid()],
        ]);
    }

    /**
     * adjust by a delta.
     */
    public function adjust(InventoryAdjustRequest $request, string $variant, ShopifyGraphQL $shopify): RedirectResponse
    {
        return $this->attemptWrite(function () use ($request, $variant, $shopify): RedirectResponse {
            $node = $this->variant($shopify, $variant);

            if (! $node['inventoryItem']['tracked']) {
                return $this->backWithError(self::UNTRACKED);
            }

            $shopify->mutate($this->shop(), 'inventory/Adjust', [
                'input' => $request->toShopifyInput($node['inventoryItem']['id']),
                'idempotencyKey' => $request->string('idempotencyKey')->toString(),
            ], 'inventoryAdjustQuantities');

            $delta = $request->integer('delta');

            return $this->redirectWithToast('inventory.show', ['variant' => $variant], 'Stock adjusted by '.($delta > 0 ? "+{$delta}" : $delta));
        }, ['delta' => 'delta', 'locationId' => 'locationId']);
    }

    /**
     * set an exact quantity, refused if the stock changed since the page loaded.
     */
    public function set(InventorySetRequest $request, string $variant, ShopifyGraphQL $shopify): RedirectResponse
    {
        return $this->attemptWrite(function () use ($request, $variant, $shopify): RedirectResponse {
            $node = $this->variant($shopify, $variant);

            if (! $node['inventoryItem']['tracked']) {
                return $this->backWithError(self::UNTRACKED);
            }

            $shopify->mutate($this->shop(), 'inventory/Set', [
                'input' => $request->toShopifyInput($node['inventoryItem']['id'], $request->currentQuantity()),
                'idempotencyKey' => $request->string('idempotencyKey')->toString(),
            ], 'inventorySetQuantities');

            return $this->redirectWithToast('inventory.show', ['variant' => $variant], 'Stock set to '.$request->integer('quantity'));
        }, ['quantity' => 'quantity', 'changeFromQuantity' => 'quantity', 'locationId' => 'locationId']);
    }

    /**
     * move stock between locations.
     */
    public function move(InventoryMoveRequest $request, string $variant, ShopifyGraphQL $shopify): RedirectResponse
    {
        return $this->attemptWrite(function () use ($request, $variant, $shopify): RedirectResponse {
            $node = $this->variant($shopify, $variant);

            if (! $node['inventoryItem']['tracked']) {
                return $this->backWithError(self::UNTRACKED);
            }

            $levels = collect($this->levels($node))->keyBy('locationId');
            $from = $levels->get($request->string('fromLocationId')->toString());
            $to = $levels->get($request->string('toLocationId')->toString());

            if ($from === null || $to === null) {
                return $this->backWithError('This variant isn\'t stocked at one of those locations.');
            }

            if ($request->integer('quantity') > $from->available) {
                return $this->backWithError("Only {$from->available} available at {$from->locationName}.");
            }

            $shopify->mutate($this->shop(), 'inventory/Adjust', [
                'input' => $request->toShopifyInput($node['inventoryItem']['id']),
                'idempotencyKey' => $request->string('idempotencyKey')->toString(),
            ], 'inventoryAdjustQuantities');

            return $this->redirectWithToast('inventory.show', ['variant' => $variant], "Moved {$request->integer('quantity')} to {$to->locationName}");
        });
    }

    /**
     * @return array<string, mixed>
     *
     * @throws ShopifyApiException
     */
    private function variant(ShopifyGraphQL $shopify, string $variant): array
    {
        $node = $shopify->run($this->shop(), 'inventory/VariantLevels', ['id' => Gid::make('ProductVariant', $variant)])['productVariant'];

        abort_if($node === null, 404);

        return $node;
    }

    /**
     * @param  array<string, mixed>  $node
     * @return list<InventoryLevel>
     */
    private function levels(array $node): array
    {
        return collect($node['inventoryItem']['inventoryLocationItems']['nodes'])
            ->where('active', true)
            ->map(InventoryLevel::fromNode(...))
            ->values()
            ->all();
    }
}
