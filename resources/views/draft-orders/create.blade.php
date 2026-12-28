@extends('layouts.shopify')

{{-- A link back to the builder with one more thing picked (or removed). --}}
@php($builderUrl = fn (\App\Data\DraftOrders\DraftOrderState $next, array $extra = []): string => URL::tokenRoute('draft-orders.create', $next->toQuery() + $extra))

@section('page-content')
    <s-page heading="Phone order">
        <x-error-banner :message="$error" />

        <s-section heading="Customer">
            <s-stack gap="base">
                @if ($state->customerId)
                    <s-stack direction="inline" gap="base" alignItems="center">
                        <s-text type="strong">{{ $state->customerName ?? 'Chosen customer' }}</s-text>
                        <s-link href="{{ $builderUrl($state->withCustomer(null, null)) }}">Remove</s-link>
                    </s-stack>
                @else
                    <s-paragraph>Optional. Without a customer the draft can still be completed, but no invoice can be emailed.</s-paragraph>
                @endif

                <form method="GET" action="{{ route('draft-orders.create') }}">
                    <x-session-fields />
                    <x-hidden-inputs :values="$state->toQuery()" />

                    <s-stack direction="inline" gap="base" alignItems="end">
                        <s-search-field name="customerQuery" label="Find a customer" placeholder="Name or email" value="{{ $customerQuery }}"></s-search-field>
                        <s-button type="submit">Search</s-button>
                    </s-stack>
                </form>

                @if ($customerQuery !== '' && $customers === [])
                    <s-text>No customers match "{{ $customerQuery }}".</s-text>
                @endif

                @foreach ($customers as $customer)
                    <s-stack direction="inline" gap="base" alignItems="center">
                        <s-text>{{ $customer['displayName'] }}</s-text>
                        <s-link href="{{ $builderUrl($state->withCustomer($customer['id'], $customer['displayName'])) }}">Choose</s-link>
                    </s-stack>
                @endforeach
            </s-stack>
        </s-section>

        <s-section heading="Products">
            <s-stack gap="base">
                <form method="GET" action="{{ route('draft-orders.create') }}">
                    <x-session-fields />
                    <x-hidden-inputs :values="$state->toQuery()" />

                    <s-stack direction="inline" gap="base" alignItems="end">
                        <s-search-field name="variantQuery" label="Find a product" placeholder="Title or SKU" value="{{ $variantQuery }}"></s-search-field>
                        <s-button type="submit">Search</s-button>
                    </s-stack>
                </form>

                @if ($variantQuery !== '' && $variants === [])
                    <s-text>No products match "{{ $variantQuery }}".</s-text>
                @endif

                @if ($variants !== [])
                    <s-table>
                        <s-table-header-row>
                            <s-table-header listSlot="primary">Product</s-table-header>
                            <s-table-header>SKU</s-table-header>
                            <s-table-header format="currency">Price</s-table-header>
                            <s-table-header></s-table-header>
                        </s-table-header-row>

                        <s-table-body>
                            @foreach ($variants as $variant)
                                <s-table-row>
                                    <s-table-cell>{{ $variant['title'] }}</s-table-cell>
                                    <s-table-cell>{{ $variant['sku'] ?: '—' }}</s-table-cell>
                                    <s-table-cell>{{ $variant['priceLabel'] }}</s-table-cell>
                                    <s-table-cell>
                                        <s-link href="{{ $builderUrl($state->withVariant($variant['id'], $variant['title']), ['variantQuery' => $variantQuery]) }}">Add</s-link>
                                    </s-table-cell>
                                </s-table-row>
                            @endforeach
                        </s-table-body>
                    </s-table>
                @endif
            </s-stack>
        </s-section>

        <s-section heading="Order">
            <form method="GET" action="{{ route('draft-orders.calculate') }}">
                <x-session-fields />
                <x-hidden-inputs :values="array_filter(['customerId' => $state->customerId, 'customerName' => $state->customerName])" />

                <s-stack gap="base">
                    @if ($errors->has('lines'))
                        <s-text tone="critical">{{ $errors->first('lines') }}</s-text>
                    @endif

                    @if ($state->lines === [])
                        <s-paragraph>Search for products above and add them here.</s-paragraph>
                    @else
                        <s-table>
                            <s-table-header-row>
                                <s-table-header listSlot="primary">Item</s-table-header>
                                <s-table-header>Quantity</s-table-header>
                                <s-table-header></s-table-header>
                            </s-table-header-row>

                            <s-table-body>
                                @foreach ($state->lines as $index => $line)
                                    <s-table-row>
                                        <s-table-cell>
                                            {{ $line['title'] }}
                                            <input type="hidden" name="lines[{{ $index }}][variantId]" value="{{ $line['variantId'] }}">
                                            <input type="hidden" name="lines[{{ $index }}][title]" value="{{ $line['title'] }}">
                                        </s-table-cell>
                                        <s-table-cell>
                                            <s-number-field
                                                name="lines[{{ $index }}][quantity]"
                                                label="Quantity"
                                                label-accessibility-visibility="exclusive"
                                                min="1"
                                                step="1"
                                                value="{{ $line['quantity'] }}"
                                                error="{{ $errors->first("lines.{$index}.quantity") }}"
                                            ></s-number-field>
                                        </s-table-cell>
                                        <s-table-cell>
                                            <s-link href="{{ $builderUrl($state->withoutLine($index)) }}">Remove</s-link>
                                        </s-table-cell>
                                    </s-table-row>
                                @endforeach
                            </s-table-body>
                        </s-table>
                    @endif

                    <s-stack direction="inline" gap="base">
                        <s-select name="discountType" label="Discount" value="{{ old('discountType', $state->discountType) }}" error="{{ $errors->first('discountType') }}">
                            <s-option value="">No discount</s-option>
                            @foreach ($discountTypes as $value => $label)
                                <s-option value="{{ $value }}">{{ $label }}</s-option>
                            @endforeach
                        </s-select>
                        <s-number-field name="discountValue" label="Discount value" min="0" step="0.01" value="{{ old('discountValue', $state->discountValue) }}" error="{{ $errors->first('discountValue') }}"></s-number-field>
                    </s-stack>

                    <s-stack direction="inline" gap="base">
                        <s-text-field name="shippingTitle" label="Shipping method" placeholder="e.g. Standard" value="{{ old('shippingTitle', $state->shippingTitle) }}" error="{{ $errors->first('shippingTitle') }}"></s-text-field>
                        <s-number-field name="shippingPrice" label="Shipping price{{ $currency ? " ({$currency})" : '' }}" min="0" step="0.01" value="{{ old('shippingPrice', $state->shippingPrice) }}" error="{{ $errors->first('shippingPrice') }}"></s-number-field>
                    </s-stack>

                    <s-button type="submit" variant="{{ $calculation ? 'secondary' : 'primary' }}">Calculate totals</s-button>
                </s-stack>
            </form>
        </s-section>

        @if ($calculation)
            <s-section heading="Totals">
                <s-stack gap="small-200">
                    @foreach ($calculation->lineItems as $item)
                        <s-stack direction="inline" justifyContent="space-between">
                            <s-text>{{ $item['quantity'] }} × {{ $item['title'] }}</s-text>
                            <s-text>{{ $item['totalLabel'] }}</s-text>
                        </s-stack>
                    @endforeach

                    <s-divider></s-divider>

                    @foreach (array_filter([
                        'Subtotal' => $calculation->subtotal,
                        'Discount' => $calculation->discount ? '− '.$calculation->discount : null,
                        'Shipping' => $calculation->shipping,
                        'Tax' => $calculation->tax,
                    ]) as $label => $value)
                        <s-stack direction="inline" justifyContent="space-between">
                            <s-text>{{ $label }}</s-text>
                            <s-text>{{ $value }}</s-text>
                        </s-stack>
                    @endforeach

                    <s-stack direction="inline" justifyContent="space-between">
                        <s-text type="strong">Total</s-text>
                        <s-text type="strong">{{ $calculation->total }}</s-text>
                    </s-stack>
                </s-stack>

                <x-shopify-form :action="route('draft-orders.store')">
                    <x-hidden-inputs :values="$state->toQuery()" />
                    <s-button type="submit" variant="primary">Create draft order</s-button>
                </x-shopify-form>
            </s-section>
        @endif
    </s-page>
@endsection
