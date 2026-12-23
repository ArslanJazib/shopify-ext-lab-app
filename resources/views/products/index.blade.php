@extends('layouts.shopify')

@section('page-content')
    <s-page heading="Products">
        <s-button slot="primary-action" variant="primary" href="{{ URL::tokenRoute('products.create') }}">Add product</s-button>
        <s-button slot="secondary-actions" onclick="window.location.reload()">Refresh</s-button>

        <x-error-banner :message="$error" />

        @if ($page)
            <s-section>
                <x-filters-form :action="route('products.index')" :clear-url="$clearUrl" :is-filtered="$filters->isFiltered()">
                    <s-search-field name="q" label="Search" label-accessibility-visibility="exclusive" placeholder="Search by title" value="{{ $filters->q }}"></s-search-field>

                    <s-select name="status" label="Status" value="{{ $filters->status?->value }}">
                        <s-option value="">All statuses</s-option>
                        @foreach ($statuses as $value => $label)
                            <s-option value="{{ $value }}">{{ $label }}</s-option>
                        @endforeach
                    </s-select>

                    <s-select name="vendor" label="Vendor" value="{{ $filters->vendor }}">
                        <s-option value="">All vendors</s-option>
                        @foreach ($vendors as $vendor)
                            <s-option value="{{ $vendor }}">{{ $vendor }}</s-option>
                        @endforeach
                    </s-select>

                    <s-select name="stock" label="Stock" value="{{ $filters->stock?->value }}">
                        <s-option value="">Any stock</s-option>
                        @foreach ($stocks as $value => $label)
                            <s-option value="{{ $value }}">{{ $label }}</s-option>
                        @endforeach
                    </s-select>

                    <s-select name="sort" label="Sort" value="{{ $filters->sort->value }}">
                        @foreach ($sorts as $value => $label)
                            <s-option value="{{ $value }}">{{ $label }}</s-option>
                        @endforeach
                    </s-select>
                </x-filters-form>

                @if ($page->isEmpty() && $filters->isFiltered())
                    <x-empty-state
                        heading="No products match your filters"
                        text="Try changing or clearing the filters."
                        action-label="Clear filters"
                        :action-url="$clearUrl"
                    />
                @elseif ($page->isEmpty())
                    <x-empty-state
                        heading="No products yet"
                        text="Products you add are ready to sell across your sales channels."
                        action-label="Add product"
                        :action-url="App\Helpers\AdminUrl::newProduct()"
                    />
                @else
                    <s-table>
                        <s-table-header-row>
                            <s-table-header listSlot="primary">Title</s-table-header>
                            <s-table-header listSlot="inline">Status</s-table-header>
                            <s-table-header>Vendor</s-table-header>
                            <s-table-header>Inventory</s-table-header>
                            <s-table-header format="currency">Price from</s-table-header>
                        </s-table-header-row>

                        <s-table-body>
                            @foreach ($page->rows as $product)
                                <s-table-row>
                                    <s-table-cell>
                                        <s-link href="{{ URL::tokenRoute('products.show', ['product' => $product->id]) }}">{{ $product->title }}</s-link>
                                    </s-table-cell>
                                    <s-table-cell><x-status-badge :label="$product->statusLabel" :tone="$product->statusTone" /></s-table-cell>
                                    <s-table-cell>{{ $product->vendor ?: '—' }}</s-table-cell>
                                    <s-table-cell>
                                        @if ($product->isOutOfStock)
                                            <s-badge tone="warning">{{ $product->inventoryLabel }}</s-badge>
                                        @elseif (! $product->isTracked)
                                            <s-badge>{{ $product->inventoryLabel }}</s-badge>
                                        @else
                                            {{ $product->inventoryLabel }}
                                        @endif
                                    </s-table-cell>
                                    <s-table-cell>{{ $product->priceLabel }}</s-table-cell>
                                </s-table-row>
                            @endforeach
                        </s-table-body>
                    </s-table>

                    <x-result-count :shown="$page->shown()" :total="$page->matchingCount" noun="products" />
                    <x-pagination :prev-url="$prevUrl" :next-url="$nextUrl" />
                @endif
            </s-section>
        @endif
    </s-page>
@endsection
