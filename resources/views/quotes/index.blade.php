@extends('layouts.shopify')

@section('page-content')
    <s-page heading="Quote requests">
        <s-section>
            <x-filters-form :action="route('quote-requests.index')" :clear-url="$clearUrl" :is-filtered="$isFiltered">
                <s-search-field name="q" label="Search" label-accessibility-visibility="exclusive" placeholder="Name, email or product…" value="{{ $search }}"></s-search-field>

                <s-select name="status" label="Status" value="{{ $status?->value }}">
                    <s-option value="">Any status</s-option>
                    @foreach ($statuses as $value => $label)
                        <s-option value="{{ $value }}">{{ $label }}</s-option>
                    @endforeach
                </s-select>
            </x-filters-form>

            @if ($quotes->isEmpty() && $isFiltered)
                <x-empty-state
                    heading="No quote requests match your filters"
                    text="Try changing or clearing the filters."
                    action-label="Clear filters"
                    :action-url="$clearUrl"
                />
            @elseif ($quotes->isEmpty())
                <x-empty-state heading="No quote requests yet" text="Requests from your storefront's quote form will show up here." />
            @else
                <s-table>
                    <s-table-header-row>
                        <s-table-header listSlot="primary">Customer</s-table-header>
                        <s-table-header>Product</s-table-header>
                        <s-table-header format="numeric">Quantity</s-table-header>
                        <s-table-header>Received</s-table-header>
                        <s-table-header listSlot="inline">Status</s-table-header>
                    </s-table-header-row>

                    <s-table-body>
                        @foreach ($quotes as $quote)
                            <s-table-row>
                                <s-table-cell>
                                    <s-link href="{{ URL::tokenRoute('quote-requests.show', ['quoteRequest' => $quote->id]) }}">{{ $quote->name }}</s-link>
                                </s-table-cell>
                                <s-table-cell>{{ $quote->product_title }}</s-table-cell>
                                <s-table-cell>{{ $quote->quantity }}</s-table-cell>
                                <s-table-cell>{{ $quote->created_at->format('M j, Y H:i') }}</s-table-cell>
                                <s-table-cell><x-status-badge :label="$quote->status->label()" :tone="$quote->status->tone()" /></s-table-cell>
                            </s-table-row>
                        @endforeach
                    </s-table-body>
                </s-table>

                <x-pagination :prev-url="$prevUrl" :next-url="$nextUrl" />
            @endif
        </s-section>
    </s-page>
@endsection
