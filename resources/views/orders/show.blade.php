@extends('layouts.shopify')

@section('page-content')
    <s-page heading="{{ $detail?->row->name ?? 'Order' }}">
        <s-link slot="breadcrumb-actions" href="{{ URL::tokenRoute('orders.index') }}">Orders</s-link>

        @if ($detail)
            <s-button slot="primary-action" variant="primary" href="{{ URL::tokenRoute('orders.fulfillment.show', ['order' => $detail->row->id]) }}">Fulfill items</s-button>
        @endif

        <x-error-banner :message="$error" />

        @if ($detail)
            <s-section heading="Summary">
                <s-stack direction="inline" gap="base">
                    @foreach (['Date' => $detail->row->date, 'Customer' => $detail->row->customer] as $label => $value)
                        <s-box padding="base" background="subdued" borderRadius="base">
                            <s-text>{{ $label }}</s-text>
                            <s-heading>{{ $value }}</s-heading>
                        </s-box>
                    @endforeach

                    <s-box padding="base" background="subdued" borderRadius="base">
                        <s-text>Payment</s-text>
                        <x-status-badge :label="$detail->row->financialLabel" :tone="$detail->row->financialTone" />
                    </s-box>

                    <s-box padding="base" background="subdued" borderRadius="base">
                        <s-text>Fulfillment</s-text>
                        <x-status-badge :label="$detail->row->fulfillmentLabel" :tone="$detail->row->fulfillmentTone" />
                    </s-box>
                </s-stack>

                <s-link href="{{ $detail->row->adminUrl }}">Open in Shopify admin</s-link>
            </s-section>

            <s-section heading="Items">
                <s-table>
                    <s-table-header-row>
                        <s-table-header listSlot="primary">Title</s-table-header>
                        <s-table-header>SKU</s-table-header>
                        <s-table-header format="numeric">Quantity</s-table-header>
                        <s-table-header format="currency">Total</s-table-header>
                    </s-table-header-row>

                    <s-table-body>
                        @foreach ($detail->lineItems as $item)
                            <s-table-row>
                                <s-table-cell>{{ $item['title'] }}</s-table-cell>
                                <s-table-cell>{{ $item['sku'] ?? '—' }}</s-table-cell>
                                <s-table-cell>{{ $item['quantity'] }}</s-table-cell>
                                <s-table-cell>{{ $item['totalLabel'] }}</s-table-cell>
                            </s-table-row>
                        @endforeach
                    </s-table-body>
                </s-table>
            </s-section>

            <s-section heading="Totals">
                <s-stack gap="small-200">
                    @foreach ([
                        'Subtotal' => $detail->subtotal,
                        'Shipping' => $detail->shipping,
                        'Tax' => $detail->tax,
                    ] as $label => $value)
                        <s-stack direction="inline" justifyContent="space-between">
                            <s-text>{{ $label }}</s-text>
                            <s-text>{{ $value }}</s-text>
                        </s-stack>
                    @endforeach

                    <s-divider></s-divider>

                    <s-stack direction="inline" justifyContent="space-between">
                        <s-text type="strong">Total</s-text>
                        <s-text type="strong">{{ $detail->row->totalLabel }}</s-text>
                    </s-stack>
                </s-stack>
            </s-section>
        @endif
    </s-page>
@endsection
