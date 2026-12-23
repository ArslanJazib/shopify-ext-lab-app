<?php

namespace App\Http\Controllers;

use App\Data\Collections\CollectionDetail;
use App\Data\Collections\CollectionRow;
use App\Data\Page;
use App\Data\Products\ProductRow;
use App\Enums\Collections\RuleColumn;
use App\Enums\Collections\RuleRelation;
use App\Exceptions\ShopifyApiException;
use App\Helpers\Gid;
use App\Helpers\SearchQuery;
use App\Http\Requests\CollectionStoreRequest;
use App\Http\Requests\CollectionUpdateRequest;
use App\Http\Requests\Concerns\CleansSearchInput;
use App\Services\ShopifyGraphQL;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class CollectionController extends Controller
{
    use CleansSearchInput;

    /**
     * List collections, newest first, filtered by title only.
     */
    public function index(Request $request, ShopifyGraphQL $shopify): View
    {
        $q = $this->cleanSearch($request->string('q')->toString() ?: null);
        $after = $request->string('after')->toString() ?: null;
        $before = $request->string('before')->toString() ?: null;
        $perPage = config('shopify.per_page');

        $variables = ['query' => (new SearchQuery)->contains('title', $q)->toString()]
            + ($before !== null ? ['last' => $perPage, 'before' => $before] : ['first' => $perPage, 'after' => $after]);

        try {
            $data = $shopify->run($this->shop(), 'collections/List', $variables);
        } catch (ShopifyApiException $exception) {
            report($exception);

            return view('collections.index', ['page' => null, 'q' => $q, 'error' => "Couldn't load collections from Shopify. Please try again.", 'prevUrl' => null, 'nextUrl' => null]);
        }

        $page = Page::fromConnection($data['collections'], $data['collectionsCount']['count'], CollectionRow::fromNode(...));

        return view('collections.index', [
            'page' => $page,
            'q' => $q,
            'error' => null,
            'nextUrl' => $page->hasNext ? URL::tokenRoute('collections.index', array_filter(['q' => $q, 'after' => $page->endCursor])) : null,
            'prevUrl' => $page->hasPrevious ? URL::tokenRoute('collections.index', array_filter(['q' => $q, 'before' => $page->startCursor])) : null,
        ]);
    }

    public function create(): View
    {
        return view('collections.create', $this->ruleOptions());
    }

    /**
     * create a manual or smart collection, then go to edit (to add products next).
     */
    public function store(CollectionStoreRequest $request, ShopifyGraphQL $shopify): RedirectResponse
    {
        return $this->attemptWrite(function () use ($request, $shopify): RedirectResponse {
            $currency = $request->isSmart() ? $this->currencyCode($shopify) : '';

            $payload = $shopify->mutate($this->shop(), 'collections/Create', ['collection' => $request->toShopifyInput($currency)], 'collectionCreate');

            return $this->redirectWithToast('collections.edit', ['collection' => Gid::id($payload['collection']['id'])], 'Collection created');
        }, ['title' => 'title']);
    }

    /**
     * edit page. Manual collections also get a product search to add products from.
     */
    public function edit(Request $request, string $collection, ShopifyGraphQL $shopify): View
    {
        $q = $this->cleanSearch($request->string('q')->toString() ?: null);

        try {
            $detail = $this->detail($shopify, $collection);
            $results = (! $detail->isSmart && $q !== null) ? $this->searchProducts($shopify, $q) : [];
        } catch (ShopifyApiException $exception) {
            report($exception);

            return view('collections.edit', ['detail' => null, 'error' => "Couldn't load this collection from Shopify. Please try again."]);
        }

        return view('collections.edit', [
            'detail' => $detail,
            'error' => null,
            'q' => $q,
            'results' => $results,
            ...$this->ruleOptions(),
        ]);
    }

    /**
     * rename, and for smart collections replace the rules.
     */
    public function update(CollectionUpdateRequest $request, string $collection, ShopifyGraphQL $shopify): RedirectResponse
    {
        return $this->attemptWrite(function () use ($request, $collection, $shopify): RedirectResponse {
            $detail = $this->detail($shopify, $collection);

            $shopify->mutate($this->shop(), 'collections/Update', ['collection' => $request->toShopifyInput($detail->gid)], 'collectionUpdate');

            if ($detail->isSmart && $request->isSmart() && $detail->sourceId !== null) {
                $shopify->mutate($this->shop(), 'collections/SourceUpdate', ['input' => [
                    'id' => $detail->sourceId,
                    'inclusion' => [
                        'matchType' => $request->matchType(),
                        'conditionsToDelete' => array_column($detail->rules, 'id'),
                        'conditionsToCreate' => $request->conditionInputs($this->currencyCode($shopify)),
                    ],
                ]], 'collectionConditionsSourceUpdate');
            }

            return $this->redirectWithToast('collections.edit', ['collection' => $collection], 'Collection saved');
        }, ['title' => 'title']);
    }

    /**
     * delete the collection (its products stay).
     */
    public function destroy(string $collection, ShopifyGraphQL $shopify): RedirectResponse
    {
        return $this->attemptWrite(function () use ($collection, $shopify): RedirectResponse {
            $shopify->mutate($this->shop(), 'collections/Delete', ['input' => ['id' => Gid::make('Collection', $collection)]], 'collectionDelete');

            return $this->redirectWithToast('collections.index', [], 'Collection deleted');
        }, failureMessage: "Couldn't delete the collection. Please try again.");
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

    /**
     * @return list<ProductRow>
     *
     * @throws ShopifyApiException
     */
    private function searchProducts(ShopifyGraphQL $shopify, string $q): array
    {
        $data = $shopify->run($this->shop(), 'products/List', [
            'first' => 10,
            'query' => (new SearchQuery)->contains('title', $q)->toString(),
            'sortKey' => 'TITLE',
            'reverse' => false,
        ]);

        return array_map(ProductRow::fromNode(...), $data['products']['nodes']);
    }

    /**
     * Price rules need the shop's currency.
     *
     * @throws ShopifyApiException
     */
    private function currencyCode(ShopifyGraphQL $shopify): string
    {
        return $shopify->run($this->shop(), 'shop/Details')['shop']['currencyCode'];
    }

    /**
     * @return array{columns: array<string, string>, relations: array<string, string>, relationsByColumn: array<string, list<string>>}
     */
    private function ruleOptions(): array
    {
        return [
            'columns' => RuleColumn::options(),
            'relations' => RuleRelation::options(),
            'relationsByColumn' => collect(RuleColumn::cases())
                ->mapWithKeys(fn (RuleColumn $column): array => [$column->value => array_map(fn (RuleRelation $relation): string => $relation->value, $column->relations())])
                ->all(),
        ];
    }
}
