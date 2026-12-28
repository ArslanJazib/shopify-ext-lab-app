<?php

namespace App\Http\Controllers;

use App\Data\DraftOrders\DraftOrderCalculation;
use App\Data\DraftOrders\DraftOrderDetail;
use App\Data\DraftOrders\DraftOrderState;
use App\Exceptions\ShopifyApiException;
use App\Exceptions\ShopifyUserErrorException;
use App\Helpers\Gid;
use App\Helpers\Money;
use App\Http\Requests\DraftOrderRequest;
use App\Services\ShopifyGraphQL;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "Phone order": build a draft order, preview its totals, then send an invoice or complete it.
 *
 * Calculate is a GET: it saves nothing, and a failed validation can then redirect back to the
 * page the merchant was on with everything still in the URL.
 */
class DraftOrderController extends Controller
{
    /**
     * The builder form, with customer and variant search results for the pickers.
     */
    public function create(Request $request, ShopifyGraphQL $shopify): View
    {
        return $this->builder($request, $shopify);
    }

    /**
     * Preview subtotal, discount, shipping, tax and total without saving anything.
     * Re-renders the builder with the totals, so no redirect.
     */
    public function calculate(DraftOrderRequest $request, ShopifyGraphQL $shopify): View
    {
        return $this->builder($request, $shopify, $request);
    }

    public function store(DraftOrderRequest $request, ShopifyGraphQL $shopify): RedirectResponse
    {
        return $this->attemptWrite(function () use ($request, $shopify): RedirectResponse {
            $payload = $shopify->mutate($this->shop(), 'draft-orders/Create', [
                'input' => $request->toShopifyInput($this->currency($shopify)),
            ], 'draftOrderCreate');

            return $this->redirectWithToast('draft-orders.show', ['draftOrder' => Gid::id($payload['draftOrder']['id'])], 'Draft order created');
        }, failureMessage: "Couldn't create the draft order in Shopify. Please try again.");
    }

    /**
     * After completing, links to the new order in the admin.
     */
    public function show(string $draftOrder, ShopifyGraphQL $shopify): View
    {
        try {
            $data = $shopify->run($this->shop(), 'draft-orders/Show', ['id' => Gid::make('DraftOrder', $draftOrder)]);
        } catch (ShopifyApiException $exception) {
            report($exception);

            return view('draft-orders.show', ['detail' => null, 'error' => "Couldn't load this draft order from Shopify. Please try again."]);
        }

        abort_if($data['draftOrder'] === null, 404);

        return view('draft-orders.show', ['detail' => DraftOrderDetail::fromNode($data['draftOrder']), 'error' => null]);
    }

    /**
     * Shopify emails the checkout link to the customer's email address.
     */
    public function sendInvoice(string $draftOrder, ShopifyGraphQL $shopify): RedirectResponse
    {
        return $this->attemptWrite(function () use ($draftOrder, $shopify): RedirectResponse {
            $shopify->mutate($this->shop(), 'draft-orders/InvoiceSend', ['id' => Gid::make('DraftOrder', $draftOrder)], 'draftOrderInvoiceSend');

            return $this->redirectWithToast('draft-orders.show', ['draftOrder' => $draftOrder], 'Invoice sent');
        }, failureMessage: "Couldn't send the invoice. Please try again.");
    }

    /**
     * Mark as paid, which turns the draft into a real order.
     */
    public function complete(string $draftOrder, ShopifyGraphQL $shopify): RedirectResponse
    {
        return $this->attemptWrite(function () use ($draftOrder, $shopify): RedirectResponse {
            $shopify->mutate($this->shop(), 'draft-orders/Complete', ['id' => Gid::make('DraftOrder', $draftOrder)], 'draftOrderComplete');

            return $this->redirectWithToast('draft-orders.show', ['draftOrder' => $draftOrder], 'Order created');
        }, failureMessage: "Couldn't complete the draft order. Please try again.");
    }

    /**
     * One Builder query gives the shop currency and any search results; the calculation
     * (when asked for) needs that currency for the shipping price.
     */
    private function builder(Request $request, ShopifyGraphQL $shopify, ?DraftOrderRequest $toCalculate = null): View
    {
        $customerQuery = trim((string) $request->input('customerQuery'));
        $variantQuery = trim((string) $request->input('variantQuery'));
        $view = [
            'state' => DraftOrderState::fromRequest($request),
            'customerQuery' => $customerQuery,
            'variantQuery' => $variantQuery,
            'customers' => [],
            'variants' => [],
            'discountTypes' => DraftOrderRequest::DISCOUNT_TYPES,
            'currency' => null,
            'calculation' => null,
            'error' => null,
        ];

        try {
            $data = $this->builderData($shopify, $customerQuery, $variantQuery);
            $currency = $view['currency'] = $data['shop']['currencyCode'];
            $view['customers'] = $data['customers']['nodes'] ?? [];
            $view['variants'] = array_map(fn (array $variant): array => [
                'id' => $variant['id'],
                'title' => $variant['displayName'],
                'sku' => $variant['sku'],
                'priceLabel' => Money::format($variant['price'], $currency),
            ], $data['productVariants']['nodes'] ?? []);

            if ($toCalculate !== null) {
                $payload = $shopify->mutate($this->shop(), 'draft-orders/Calculate', ['input' => $toCalculate->toShopifyInput($currency)], 'draftOrderCalculate');
                $view['calculation'] = DraftOrderCalculation::fromNode($payload['calculatedDraftOrder']);
            }
        } catch (ShopifyUserErrorException $exception) {
            report($exception);
            $view['error'] = implode(' ', array_column($exception->userErrors, 'message'));
        } catch (ShopifyApiException $exception) {
            report($exception);
            $view['error'] = "Couldn't reach Shopify. Please try again.";
        }

        return view('draft-orders.create', $view);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws ShopifyApiException
     */
    private function builderData(ShopifyGraphQL $shopify, string $customerQuery = '', string $variantQuery = ''): array
    {
        return $shopify->run($this->shop(), 'draft-orders/Builder', [
            'customerQuery' => $customerQuery,
            'variantQuery' => $variantQuery,
            'searchCustomers' => $customerQuery !== '',
            'searchVariants' => $variantQuery !== '',
        ]);
    }

    /**
     * @throws ShopifyApiException
     */
    private function currency(ShopifyGraphQL $shopify): string
    {
        return $this->builderData($shopify)['shop']['currencyCode'];
    }
}
