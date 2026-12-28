@extends('layouts.shopify')

@section('page-content')
    <s-page heading="{{ $detail?->name ?? 'Draft order' }}">
        <s-link slot="breadcrumb-actions" href="{{ URL::tokenRoute('draft-orders.create') }}">Phone order</s-link>

        <x-error-banner :message="$error" />

        @if ($detail)
            <s-section heading="Summary">
                <s-stack gap="base">
                    <s-stack direction="inline" gap="base" alignItems="center">
                        <x-status-badge :label="$detail->statusLabel()" :tone="$detail->statusTone()" />
                        <s-text>Customer: {{ $detail->customerName ?? 'None' }}</s-text>
                    </s-stack>

                    @if ($detail->isCompleted())
                        @if ($detail->orderId)
                            <s-banner tone="success" heading="Order {{ $detail->orderName }} created">
                                <s-stack direction="inline" gap="base">
                                    <s-link href="{{ URL::tokenRoute('orders.show', ['order' => $detail->orderId]) }}">View the order</s-link>
                                    <s-link href="{{ $detail->orderAdminUrl }}">Open it in Shopify admin</s-link>
                                </s-stack>
                            </s-banner>
                        @endif
                    @else
                        <s-stack direction="inline" gap="base">
                            <x-shopify-form :action="route('draft-orders.complete', ['draftOrder' => $detail->id])">
                                <s-button type="submit" variant="primary">Mark as paid</s-button>
                            </x-shopify-form>

                            @if ($detail->customerName)
                                <x-shopify-form :action="route('draft-orders.invoice', ['draftOrder' => $detail->id])">
                                    <s-button type="submit">{{ $detail->status === 'INVOICE_SENT' ? 'Send invoice again' : 'Send invoice' }}</s-button>
                                </x-shopify-form>
                            @endif
                        </s-stack>

                        @if ($detail->invoiceUrl)
                            <s-text>Checkout link: <s-link href="{{ $detail->invoiceUrl }}" target="_blank">{{ $detail->invoiceUrl }}</s-link></s-text>
                        @endif
                    @endif

                    <s-link href="{{ $detail->adminUrl }}">Open the draft in Shopify admin</s-link>
                </s-stack>
            </s-section>

            <s-section heading="Items">
                <s-table>
                    <s-table-header-row>
                        <s-table-header listSlot="primary">Item</s-table-header>
                        <s-table-header>SKU</s-table-header>
                        <s-table-header format="numeric">Quantity</s-table-header>
                        <s-table-header format="currency">Total</s-table-header>
                    </s-table-header-row>

                    <s-table-body>
                        @foreach ($detail->lineItems as $item)
                            <s-table-row>
                                <s-table-cell>{{ $item['title'] }}</s-table-cell>
                                <s-table-cell>{{ $item['sku'] ?: '—' }}</s-table-cell>
                                <s-table-cell>{{ $item['quantity'] }}</s-table-cell>
                                <s-table-cell>{{ $item['totalLabel'] }}</s-table-cell>
                            </s-table-row>
                        @endforeach
                    </s-table-body>
                </s-table>
            </s-section>

            <s-section heading="Totals">
                <s-stack gap="small-200">
                    @foreach (['Subtotal' => $detail->subtotal, 'Discount' => $detail->discount, 'Shipping' => $detail->shipping, 'Tax' => $detail->tax] as $label => $value)
                        <s-stack direction="inline" justifyContent="space-between">
                            <s-text>{{ $label }}</s-text>
                            <s-text>{{ $value }}</s-text>
                        </s-stack>
                    @endforeach

                    <s-divider></s-divider>

                    <s-stack direction="inline" justifyContent="space-between">
                        <s-text type="strong">Total</s-text>
                        <s-text type="strong">{{ $detail->total }}</s-text>
                    </s-stack>
                </s-stack>
            </s-section>
        @endif
    </s-page>
@endsection
