<?php

namespace App\Http\Controllers;

use App\Data\Fulfillment\FulfillmentOrder;
use App\Exceptions\ShopifyApiException;
use App\Helpers\Gid;
use App\Http\Requests\FulfillmentRequest;
use App\Services\ShopifyGraphQL;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Ship an order: its fulfillment orders, what's left to ship, and fulfilling with tracking.
 * The unfulfilled list is the existing orders list with fulfillment=unfulfilled.
 */
class OrderFulfillmentController extends Controller
{
    public function show(string $order, ShopifyGraphQL $shopify): View
    {
        try {
            $data = $shopify->run($this->shop(), 'fulfillment/FulfillmentOrders', ['id' => Gid::make('Order', $order)]);
        } catch (ShopifyApiException $exception) {
            report($exception);

            return view('fulfillment.show', [
                'orderId' => $order,
                'orderName' => null,
                'fulfillmentOrders' => [],
                'error' => "Couldn't load this order's fulfillment from Shopify. Please try again.",
            ]);
        }

        abort_if($data['order'] === null, 404);

        return view('fulfillment.show', [
            'orderId' => $order,
            'orderName' => $data['order']['name'],
            'fulfillmentOrders' => array_map(FulfillmentOrder::fromNode(...), $data['order']['fulfillmentOrders']['nodes']),
            'error' => null,
        ]);
    }

    /**
     * Fulfill some or all remaining line items, with tracking and an optional customer email.
     */
    public function store(FulfillmentRequest $request, string $order, ShopifyGraphQL $shopify): RedirectResponse
    {
        return $this->attemptWrite(function () use ($request, $order, $shopify): RedirectResponse {
            $shopify->mutate($this->shop(), 'fulfillment/Create', ['fulfillment' => $request->toShopifyInput()], 'fulfillmentCreate');

            return $this->redirectWithToast('orders.fulfillment.show', ['order' => $order], 'Items fulfilled');
        }, [
            'number' => 'trackingNumber',
            'company' => 'trackingCompany',
            'url' => 'trackingUrl',
            'fulfillmentOrderLineItems' => 'lines',
            'quantity' => 'lines',
        ], "Couldn't fulfill the items in Shopify. Please try again.");
    }
}
