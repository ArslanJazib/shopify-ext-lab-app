<?php

namespace App\Http\Controllers;

use App\Enums\QuoteStatus;
use App\Helpers\AdminUrl;
use App\Helpers\Gid;
use App\Http\Requests\QuoteRequestIndexRequest;
use App\Http\Requests\UpdateQuoteStatusRequest;
use App\Models\QuoteRequest;
use App\Services\ShopifyGraphQL;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;

/**
 * The admin side of quote requests: list, details, status, and turning one into a draft order.
 */
class QuoteRequestController extends Controller
{
    private const int PER_PAGE = 25;

    public function index(QuoteRequestIndexRequest $request): View
    {
        $quotes = QuoteRequest::query()
            ->forShop($this->shop())
            ->select(['id', 'name', 'email', 'product_title', 'quantity', 'status', 'created_at'])
            ->when($request->search(), fn ($query, string $term) => $query->matching($term))
            ->when($request->status(), fn ($query, QuoteStatus $status) => $query->where('status', $status))
            ->latest('id')
            ->simplePaginate(self::PER_PAGE, page: (int) $request->input('page', 1));

        $filters = $request->filterQuery();

        return view('quotes.index', [
            'quotes' => $quotes,
            'search' => $request->search(),
            'status' => $request->status(),
            'isFiltered' => $request->isFiltered(),
            'statuses' => QuoteStatus::options(),
            'clearUrl' => URL::tokenRoute('quote-requests.index'),
            'prevUrl' => $quotes->onFirstPage()
                ? null
                : URL::tokenRoute('quote-requests.index', $filters + ['page' => $quotes->currentPage() - 1]),
            'nextUrl' => $quotes->hasMorePages()
                ? URL::tokenRoute('quote-requests.index', $filters + ['page' => $quotes->currentPage() + 1])
                : null,
        ]);
    }

    public function show(string $quoteRequest): View
    {
        $quote = $this->find($quoteRequest);

        return view('quotes.show', [
            'quote' => $quote,
            'statuses' => QuoteStatus::options(),
            'productUrl' => AdminUrl::product($quote->product_id),
        ]);
    }

    public function update(UpdateQuoteStatusRequest $request, string $quoteRequest): RedirectResponse
    {
        $quote = $this->find($quoteRequest);
        $quote->update(['status' => $request->status()]);

        return $this->redirectWithToast('quote-requests.show', ['quoteRequest' => $quote->id], 'Status updated');
    }

    /**
     * Turn the request into a draft order. A request that already has one opens it, and the
     * lock stops a double click from creating two.
     */
    public function storeDraftOrder(string $quoteRequest, ShopifyGraphQL $shopify): RedirectResponse
    {
        $id = $this->find($quoteRequest)->id;
        $lock = Cache::lock("quote-draft-order:{$id}", 30);

        if (! $lock->get()) {
            return $this->backWithError('The draft order is already being created.');
        }

        try {
            // Read again inside the lock: another request may have just finished.
            $quote = $this->find($quoteRequest);

            if ($quote->draft_order_id !== null) {
                return $this->redirectWithToast('draft-orders.show', ['draftOrder' => $quote->draft_order_id], 'This request already has a draft order');
            }

            if ($quote->variant_id === null) {
                return $this->backWithError("This request doesn't say which variant, so create the draft order by hand.");
            }

            return $this->attemptWrite(function () use ($quote, $shopify): RedirectResponse {
                $payload = $shopify->mutate($this->shop(), 'draft-orders/Create', ['input' => $this->draftOrderInput($quote)], 'draftOrderCreate');
                $draftOrderId = Gid::id($payload['draftOrder']['id']);
                $quote->update(['draft_order_id' => $draftOrderId]);

                return $this->redirectWithToast('draft-orders.show', ['draftOrder' => $draftOrderId], 'Draft order created');
            }, ['variantId' => 'general', 'quantity' => 'general', 'email' => 'general', 'lineItems' => 'general'], "Couldn't create the draft order in Shopify. Please try again.");
        } finally {
            $lock->release();
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function draftOrderInput(QuoteRequest $quote): array
    {
        $input = [
            'lineItems' => [['variantId' => Gid::make('ProductVariant', $quote->variant_id), 'quantity' => $quote->quantity]],
            'email' => $quote->email,
            'note' => trim("Quote request from {$quote->name}\n\n{$quote->message}"),
        ];

        if ($quote->customer_id !== null) {
            $input['purchasingEntity'] = ['customerId' => Gid::make('Customer', $quote->customer_id)];
            $input['useCustomerDefaultAddress'] = true;
        }

        return $input;
    }

    /**
     * Always through forShop(), so another shop's ID gives a 404.
     */
    private function find(string $id): QuoteRequest
    {
        return QuoteRequest::query()->forShop($this->shop())->findOrFail($id);
    }
}
