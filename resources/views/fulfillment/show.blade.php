@extends('layouts.shopify')

@section('page-content')
    <s-page heading="Fulfill {{ $orderName ?? 'order' }}">
        <s-link slot="breadcrumb-actions" href="{{ URL::tokenRoute('orders.show', ['order' => $orderId]) }}">{{ $orderName ?? 'Order' }}</s-link>

        <x-error-banner :message="$error" />

        @if ($error === null && $fulfillmentOrders === [])
            <s-section>
                <x-empty-state heading="Nothing to ship" text="This order has no items that need shipping." />
            </s-section>
        @endif

        @foreach ($fulfillmentOrders as $fulfillmentOrder)
            <s-section heading="From {{ $fulfillmentOrder->locationName }}">
                <s-stack gap="base">
                    <s-badge tone="{{ $fulfillmentOrder->canFulfill() ? 'warning' : 'success' }}">{{ $fulfillmentOrder->statusLabel() }}</s-badge>

                    @if ($fulfillmentOrder->canFulfill())
                        <x-shopify-form :action="route('orders.fulfillment.store', ['order' => $orderId])">
                            <input type="hidden" name="fulfillmentOrderId" value="{{ $fulfillmentOrder->gid }}">

                            <s-stack gap="base">
                                <s-paragraph>Set how many of each item you're shipping now. Leave the rest for a later shipment.</s-paragraph>

                                @if ($errors->has('lines'))
                                    <s-text tone="critical">{{ $errors->first('lines') }}</s-text>
                                @endif

                                <s-table>
                                    <s-table-header-row>
                                        <s-table-header listSlot="primary">Item</s-table-header>
                                        <s-table-header>SKU</s-table-header>
                                        <s-table-header format="numeric">Left to ship</s-table-header>
                                        <s-table-header>Ship now</s-table-header>
                                    </s-table-header-row>

                                    <s-table-body>
                                        @foreach ($fulfillmentOrder->lineItems as $index => $item)
                                            <s-table-row>
                                                <s-table-cell>{{ $item['title'] }}</s-table-cell>
                                                <s-table-cell>{{ $item['sku'] ?: '—' }}</s-table-cell>
                                                <s-table-cell>{{ $item['remainingQuantity'] }}</s-table-cell>
                                                <s-table-cell>
                                                    <input type="hidden" name="lines[{{ $index }}][id]" value="{{ $item['id'] }}">
                                                    <s-number-field
                                                        name="lines[{{ $index }}][quantity]"
                                                        label="Quantity to ship"
                                                        label-accessibility-visibility="exclusive"
                                                        min="0"
                                                        max="{{ $item['remainingQuantity'] }}"
                                                        step="1"
                                                        value="{{ old("lines.{$index}.quantity", $item['remainingQuantity']) }}"
                                                        error="{{ $errors->first("lines.{$index}.quantity") }}"
                                                    ></s-number-field>
                                                </s-table-cell>
                                            </s-table-row>
                                        @endforeach
                                    </s-table-body>
                                </s-table>

                                <s-stack direction="inline" gap="base">
                                    <s-text-field name="trackingNumber" label="Tracking number" value="{{ old('trackingNumber') }}" error="{{ $errors->first('trackingNumber') }}"></s-text-field>
                                    <s-text-field name="trackingCompany" label="Shipping carrier" placeholder="e.g. DHL, TCS, Leopards" value="{{ old('trackingCompany') }}" error="{{ $errors->first('trackingCompany') }}"></s-text-field>
                                    <s-url-field name="trackingUrl" label="Tracking URL" value="{{ old('trackingUrl') }}" error="{{ $errors->first('trackingUrl') }}"></s-url-field>
                                </s-stack>

                                <s-checkbox name="notifyCustomer" value="1" label="Send a shipping confirmation email to the customer" @checked(old('notifyCustomer', '1') === '1')></s-checkbox>

                                <s-button type="submit" variant="primary">Fulfill items</s-button>
                            </s-stack>
                        </x-shopify-form>
                    @else
                        <s-table>
                            <s-table-header-row>
                                <s-table-header listSlot="primary">Item</s-table-header>
                                <s-table-header>SKU</s-table-header>
                            </s-table-header-row>

                            <s-table-body>
                                @foreach ($fulfillmentOrder->lineItems as $item)
                                    <s-table-row>
                                        <s-table-cell>{{ $item['title'] }}</s-table-cell>
                                        <s-table-cell>{{ $item['sku'] ?: '—' }}</s-table-cell>
                                    </s-table-row>
                                @endforeach
                            </s-table-body>
                        </s-table>
                    @endif
                </s-stack>
            </s-section>
        @endforeach
    </s-page>
@endsection
