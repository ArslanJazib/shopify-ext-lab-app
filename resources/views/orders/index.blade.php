@extends('layouts.shopify')

@section('page-content')
    <s-page heading="Orders">
        <s-button slot="primary-action" variant="primary" onclick="window.location.reload()">Refresh</s-button>

        <x-error-banner :message="$error" />

        @if ($page)
            <s-section>
                <x-filters-form :action="route('orders.index')" :clear-url="$clearUrl" :is-filtered="$filters->isFiltered()">
                    <s-search-field name="q" label="Search" label-accessibility-visibility="exclusive" placeholder="Order number, customer…" value="{{ $filters->q }}"></s-search-field>

                    <s-select name="financial" label="Payment" value="{{ $filters->financialStatus?->value }}">
                        <s-option value="">Any payment status</s-option>
                        @foreach ($financialStatuses as $value => $label)
                            <s-option value="{{ $value }}">{{ $label }}</s-option>
                        @endforeach
                    </s-select>

                    <s-select name="fulfillment" label="Fulfillment" value="{{ $filters->fulfillmentStatus?->value }}">
                        <s-option value="">Any fulfillment status</s-option>
                        @foreach ($fulfillmentStatuses as $value => $label)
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
                        heading="No orders match your filters"
                        text="Try changing or clearing the filters."
                        action-label="Clear filters"
                        :action-url="$clearUrl"
                    />
                @elseif ($page->isEmpty())
                    <x-empty-state heading="No orders yet" text="Orders from your store will show up here." />
                @else
                    <s-table>
                        <s-table-header-row>
                            <s-table-header listSlot="primary">Order</s-table-header>
                            <s-table-header>Date</s-table-header>
                            <s-table-header>Customer</s-table-header>
                            <s-table-header format="currency">Total</s-table-header>
                            <s-table-header listSlot="inline">Payment</s-table-header>
                            <s-table-header>Fulfillment</s-table-header>
                        </s-table-header-row>

                        <s-table-body>
                            @foreach ($page->rows as $order)
                                <s-table-row>
                                    <s-table-cell>
                                        <s-link href="{{ URL::tokenRoute('orders.show', ['order' => $order->id]) }}">{{ $order->name }}</s-link>
                                    </s-table-cell>
                                    <s-table-cell>{{ $order->date }}</s-table-cell>
                                    <s-table-cell>{{ $order->customer }}</s-table-cell>
                                    <s-table-cell>{{ $order->totalLabel }}</s-table-cell>
                                    <s-table-cell><x-status-badge :label="$order->financialLabel" :tone="$order->financialTone" /></s-table-cell>
                                    <s-table-cell><x-status-badge :label="$order->fulfillmentLabel" :tone="$order->fulfillmentTone" /></s-table-cell>
                                </s-table-row>
                            @endforeach
                        </s-table-body>
                    </s-table>

                    <x-result-count :shown="$page->shown()" :total="$page->matchingCount" noun="orders" />
                    <x-pagination :prev-url="$prevUrl" :next-url="$nextUrl" />
                @endif
            </s-section>
        @endif
    </s-page>
@endsection
