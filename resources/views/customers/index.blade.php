@extends('layouts.shopify')

@section('page-content')
    <s-page heading="Customers">
        <s-button slot="primary-action" variant="primary" href="{{ URL::tokenRoute('customers.create') }}">Add customer</s-button>

        <x-error-banner :message="$error" />

        @if ($page)
            <s-section>
                <x-filters-form :action="route('customers.index')" :clear-url="$clearUrl" :is-filtered="$filters->isFiltered()">
                    <s-search-field name="q" label="Search" label-accessibility-visibility="exclusive" placeholder="Name, email, phone…" value="{{ $filters->q }}"></s-search-field>
                </x-filters-form>

                @if ($page->isEmpty() && $filters->isFiltered())
                    <x-empty-state
                        heading="No customers match your search"
                        text="Try a different name, email or phone number."
                        action-label="Clear search"
                        :action-url="$clearUrl"
                    />
                @elseif ($page->isEmpty())
                    <x-empty-state
                        heading="No customers yet"
                        text="Customers appear here when they order or when you add them."
                        action-label="Add customer"
                        :action-url="URL::tokenRoute('customers.create')"
                    />
                @else
                    <s-table>
                        <s-table-header-row>
                            <s-table-header listSlot="primary">Customer</s-table-header>
                            <s-table-header>Email</s-table-header>
                            <s-table-header format="numeric">Orders</s-table-header>
                            <s-table-header format="currency">Amount spent</s-table-header>
                        </s-table-header-row>

                        <s-table-body>
                            @foreach ($page->rows as $customer)
                                <s-table-row>
                                    <s-table-cell>
                                        <s-link href="{{ URL::tokenRoute('customers.show', ['customer' => $customer->id]) }}">{{ $customer->name }}</s-link>
                                    </s-table-cell>
                                    <s-table-cell>{{ $customer->email ?? '—' }}</s-table-cell>
                                    <s-table-cell>{{ $customer->ordersCount }}</s-table-cell>
                                    <s-table-cell>{{ $customer->amountSpentLabel }}</s-table-cell>
                                </s-table-row>
                            @endforeach
                        </s-table-body>
                    </s-table>

                    <x-result-count :shown="$page->shown()" :total="$page->matchingCount" noun="customers" />
                    <x-pagination :prev-url="$prevUrl" :next-url="$nextUrl" />
                @endif
            </s-section>
        @endif
    </s-page>
@endsection
