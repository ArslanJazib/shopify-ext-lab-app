<?php

namespace App\Http\Controllers;

use App\Data\Customers\CustomerDetail;
use App\Data\Customers\CustomerRow;
use App\Data\Page;
use App\Exceptions\ShopifyApiException;
use App\Helpers\Gid;
use App\Http\Requests\CustomerIndexRequest;
use App\Http\Requests\CustomerRequest;
use App\Services\ShopifyGraphQL;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\URL;

/**
 * Customers, always read live from Shopify. Nothing about customers is stored locally.
 */
class CustomerController extends Controller
{
    public function index(CustomerIndexRequest $request, ShopifyGraphQL $shopify): View
    {
        $filters = $request->filters();

        try {
            $data = $shopify->run($this->shop(), 'customers/List', $filters->toVariables(config('shopify.per_page')));
            $page = Page::fromConnection($data['customers'], $data['customersCount']['count'], CustomerRow::fromNode(...));
        } catch (ShopifyApiException $exception) {
            report($exception);

            return view('customers.index', [
                'page' => null,
                'filters' => $filters,
                'error' => "Couldn't load customers from Shopify. Please try again.",
                'nextUrl' => null,
                'prevUrl' => null,
                'clearUrl' => URL::tokenRoute('customers.index'),
            ]);
        }

        return view('customers.index', [
            'page' => $page,
            'filters' => $filters,
            'error' => null,
            'nextUrl' => $page->hasNext
                ? URL::tokenRoute('customers.index', $filters->withCursor(after: $page->endCursor)->toQuery())
                : null,
            'prevUrl' => $page->hasPrevious
                ? URL::tokenRoute('customers.index', $filters->withCursor(before: $page->startCursor)->toQuery())
                : null,
            'clearUrl' => URL::tokenRoute('customers.index'),
        ]);
    }

    /**
     * Contact info, order count, total spent, tags, recent orders and the registration field.
     */
    public function show(string $customer, ShopifyGraphQL $shopify): View
    {
        try {
            $detail = $this->detail($shopify, $customer);
        } catch (ShopifyApiException $exception) {
            report($exception);

            return view('customers.show', ['detail' => null, 'error' => "Couldn't load this customer from Shopify. Please try again."]);
        }

        return view('customers.show', [
            'detail' => $detail,
            'error' => null,
            'registrationLabel' => config('shopify.registration_field.name'),
        ]);
    }

    public function create(): View
    {
        return view('customers.create');
    }

    public function store(CustomerRequest $request, ShopifyGraphQL $shopify): RedirectResponse
    {
        return $this->attemptWrite(function () use ($request, $shopify): RedirectResponse {
            $payload = $shopify->mutate($this->shop(), 'customers/Create', ['input' => $request->toShopifyInput()], 'customerCreate');

            return $this->redirectWithToast('customers.show', ['customer' => Gid::id($payload['customer']['id'])], 'Customer created');
        });
    }

    public function edit(string $customer, ShopifyGraphQL $shopify): View
    {
        try {
            $detail = $this->detail($shopify, $customer);
        } catch (ShopifyApiException $exception) {
            report($exception);

            return view('customers.edit', ['detail' => null, 'error' => "Couldn't load this customer from Shopify. Please try again."]);
        }

        return view('customers.edit', ['detail' => $detail, 'error' => null]);
    }

    public function update(CustomerRequest $request, string $customer, ShopifyGraphQL $shopify): RedirectResponse
    {
        return $this->attemptWrite(function () use ($request, $customer, $shopify): RedirectResponse {
            $shopify->mutate($this->shop(), 'customers/Update', [
                'input' => $request->toShopifyInput(Gid::make('Customer', $customer)),
            ], 'customerUpdate');

            return $this->redirectWithToast('customers.show', ['customer' => $customer], 'Customer saved');
        });
    }

    /**
     * The customer with everything show and edit need; 404 when Shopify has no such customer.
     *
     * @throws ShopifyApiException
     */
    private function detail(ShopifyGraphQL $shopify, string $customer): CustomerDetail
    {
        $data = $shopify->run($this->shop(), 'customers/Show', [
            'id' => Gid::make('Customer', $customer),
            'registrationNamespace' => config('shopify.registration_field.namespace'),
            'registrationKey' => config('shopify.registration_field.key'),
        ]);

        abort_if($data['customer'] === null, 404);

        return CustomerDetail::fromNode($data['customer']);
    }
}
