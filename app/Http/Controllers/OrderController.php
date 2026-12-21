<?php

namespace App\Http\Controllers;

use App\Data\Orders\OrderDetail;
use App\Data\Orders\OrderRow;
use App\Data\Page;
use App\Enums\Orders\FinancialStatus;
use App\Enums\Orders\FulfillmentStatus;
use App\Enums\Orders\OrderSort;
use App\Exceptions\ShopifyApiException;
use App\Helpers\Gid;
use App\Http\Requests\OrderIndexRequest;
use App\Services\ShopifyGraphQL;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;

class OrderController extends Controller
{
    public function index(OrderIndexRequest $request, ShopifyGraphQL $shopify): View
    {
        $filters = $request->filters();

        try {
            $data = $shopify->run(Auth::user(), 'orders/List', $filters->toVariables(config('shopify.per_page')));
            $page = Page::fromConnection($data['orders'], $data['ordersCount']['count'], OrderRow::fromNode(...));
        } catch (ShopifyApiException $exception) {
            report($exception);

            return view('orders.index', [
                'page' => null,
                'filters' => $filters,
                'error' => "Couldn't load orders from Shopify. Please try again.",
                'financialStatuses' => FinancialStatus::options(),
                'fulfillmentStatuses' => FulfillmentStatus::options(),
                'sorts' => OrderSort::options(),
                'nextUrl' => null,
                'prevUrl' => null,
                'clearUrl' => URL::tokenRoute('orders.index'),
            ]);
        }

        return view('orders.index', [
            'page' => $page,
            'filters' => $filters,
            'error' => null,
            'financialStatuses' => FinancialStatus::options(),
            'fulfillmentStatuses' => FulfillmentStatus::options(),
            'sorts' => OrderSort::options(),
            'nextUrl' => $page->hasNext
                ? URL::tokenRoute('orders.index', $filters->withCursor(after: $page->endCursor)->toQuery())
                : null,
            'prevUrl' => $page->hasPrevious
                ? URL::tokenRoute('orders.index', $filters->withCursor(before: $page->startCursor)->toQuery())
                : null,
            'clearUrl' => URL::tokenRoute('orders.index'),
        ]);
    }

    public function show(string $order, ShopifyGraphQL $shopify): View
    {
        try {
            $data = $shopify->run(Auth::user(), 'orders/Show', ['id' => Gid::make('Order', $order)]);
        } catch (ShopifyApiException $exception) {
            report($exception);

            return view('orders.show', [
                'detail' => null,
                'error' => "Couldn't load this order from Shopify. Please try again.",
            ]);
        }

        abort_if($data['order'] === null, 404);

        return view('orders.show', [
            'detail' => OrderDetail::fromNode($data['order']),
            'error' => null,
        ]);
    }
}
